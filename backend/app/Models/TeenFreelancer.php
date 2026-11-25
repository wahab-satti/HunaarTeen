<?php
declare(strict_types=1);
namespace App\Models;
final class TeenFreelancer extends BaseUser {
    public static function isEligibleAge(string $dob): bool { $age=(new \DateTimeImmutable($dob))->diff(new \DateTimeImmutable('today'))->y; return $age>=15&&$age<=19; }
    public function canAcceptGig(bool $approved): bool { return $approved; }
}
