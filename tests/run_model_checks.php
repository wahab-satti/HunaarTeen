<?php
declare(strict_types=1);

use App\Core\InputValidator;
use App\Models\BaseUser;
use App\Models\CreativeDesignGig;
use App\Models\TeenFreelancer;
use App\Models\TechTutoringGig;
use App\Services\SkillBadgeService;

$backend = dirname(__DIR__) . '/backend';
require_once $backend . '/app/Core/Api.php';
require_once $backend . '/app/Core/InputValidator.php';
require_once $backend . '/app/Models/BaseUser.php';
require_once $backend . '/app/Models/TeenFreelancer.php';
require_once $backend . '/app/Models/MicroGig.php';
require_once $backend . '/app/Models/CreativeDesignGig.php';
require_once $backend . '/app/Models/TechTutoringGig.php';
require_once $backend . '/app/Services/SkillBadgeService.php';

if (isset($argv[1])) {
    match ($argv[1]) {
        'bad-email' => InputValidator::email('not-an-email'),
        'bad-phone' => InputValidator::phone('12345'),
        'zero-budget' => InputValidator::money('0'),
        'bad-wallet-provider' => InputValidator::wallet(['wallet_provider'=>'Other','wallet_number'=>'03001234567','wallet_account_name'=>'A User']),
        default => exit(2),
    };
    exit(0);
}

$checks = [];
$check = static function (string $name, bool $passed, string $actual) use (&$checks): void {
    $checks[] = [$name, $passed, $actual];
};

$runRejectedInput = static function (string $mode, string $expectedCode): bool {
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, $mode], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) return false;
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    proc_close($process);
    $response = json_decode((string)$out, true);
    return is_array($response) && ($response['success'] ?? true) === false
        && ($response['error_code'] ?? '') === $expectedCode && trim((string)$err) === '';
};

$today = new DateTimeImmutable('today');
$dobAtAge = static fn(int $age): string => $today->sub(new DateInterval('P' . $age . 'Y'))->format('Y-m-d');
$check('Valid email normalization', InputValidator::email('  User@Example.com ') === 'user@example.com', 'Normalized to lowercase.');
$check('Malformed email rejection', $runRejectedInput('bad-email', 'request_error'), 'API returned a validation error.');
$check('Valid Pakistani mobile number', InputValidator::phone('03001234567') === '03001234567', 'Accepted.');
$check('Malformed mobile number rejection', $runRejectedInput('bad-phone', 'request_error'), 'API returned a validation error.');
$check('Positive PKR budget', InputValidator::money('2500') === 2500.0, 'Accepted as 2500.00.');
$check('Zero budget rejection', $runRejectedInput('zero-budget', 'request_error'), 'API returned a validation error.');
$wallet = InputValidator::wallet(['wallet_provider'=>'EasyPaisa','wallet_number'=>'03001234567','wallet_account_name'=>'A User']);
$check('Valid wallet details', $wallet['provider']==='EasyPaisa' && $wallet['number']==='03001234567' && $wallet['account_name']==='A User', 'Accepted and normalized.');
$check('Unsupported wallet provider rejection', $runRejectedInput('bad-wallet-provider', 'request_error'), 'API returned a validation error.');
$schema = file_get_contents($backend . '/database/schema.sql') ?: '';
$marketplaceUpgrade = file_get_contents($backend . '/database/upgrade_marketplace_workflows.sql') ?: '';
$check('Fresh schema supports adult freelancer email OTP', str_contains($schema, "role ENUM('teen','freelancer','parent','client')"), 'Role enum includes freelancer.');
$check('Existing database migration supports adult freelancer email OTP', str_contains($marketplaceUpgrade, "MODIFY role ENUM('teen','freelancer','parent','client')"), 'Upgrade modifies the pending-registration role enum.');
$check('Teen age lower boundary, 15', TeenFreelancer::isEligibleAge($dobAtAge(15)), 'Eligible.');
$check('Below teen age boundary, 14', !TeenFreelancer::isEligibleAge($dobAtAge(14)), 'Rejected.');
$check('Teen age upper boundary, 19', TeenFreelancer::isEligibleAge($dobAtAge(19)), 'Eligible.');
$check('Above teen age boundary, 20', !TeenFreelancer::isEligibleAge($dobAtAge(20)), 'Rejected from teen role.');
$teen = new TeenFreelancer(1, 'Test Teen', 'teen@example.test', 'teen');
$check('Guardian rule blocks an unapproved teen', !$teen->canAcceptGig(false), 'Acceptance denied.');
$passwordHash = BaseUser::hashPassword('CorrectHorse7');
$check('Correct password hash verification', BaseUser::verifyPassword('CorrectHorse7', $passwordHash), 'Matched.');
$check('Wrong password hash verification', !BaseUser::verifyPassword('WrongHorse7', $passwordHash), 'Did not match.');
$design = new CreativeDesignGig(1000.0);
$check('Design payout at 5% fee', $design->calculatePayout(5) === 950.0, 'Calculated PKR 950.00.');
$check('Watermarked design preview', $design->validateDeliverable(['watermark_applied' => true]), 'Accepted.');
$check('Unwatermarked design preview', !$design->validateDeliverable(['watermark_applied' => false]), 'Rejected.');
$tutoring = new TechTutoringGig(100.0, 10);
$check('Tutoring payout for verified minutes', $tutoring->calculatePayout(5) === 950.0, 'Calculated PKR 950.00.');
$check('Tutoring with verified minutes', $tutoring->validateDeliverable([]), 'Accepted.');
$noMinutes = new TechTutoringGig(100.0, 0);
$check('Tutoring without verified minutes', !$noMinutes->validateDeliverable([]), 'Rejected.');
$quiz = new SkillBadgeService();
$check('Skill quiz score, 100%', $quiz->score(['1'=>'a','2'=>'b','3'=>'c','4'=>'a','5'=>'b']) === 100, 'Calculated 100.');
$check('Skill quiz threshold, exactly 80%', !$quiz->passed(80), 'Not passed; rule requires above 80%.');
$authSource = file_get_contents($backend . '/app/Controllers/AuthController.php') ?: '';
$check('Wrong login maps to HTTP 401', str_contains($authSource, "Api::fail('Email or password is incorrect.',401,'invalid_credentials')"), 'Code inspection confirms 401 response; database login integration was not run.');

$failures = array_filter($checks, static fn(array $row): bool => !$row[1]);
foreach ($checks as [$name, $passed, $actual]) {
    echo ($passed ? 'PASS' : 'FAIL') . "\t{$name}\t{$actual}\n";
}
echo 'SUMMARY' . "\t" . count($checks) . ' checks, ' . count($checks) - count($failures) . ' passed, ' . count($failures) . " failed\n";
exit($failures === [] ? 0 : 1);
