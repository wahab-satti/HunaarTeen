<?php
declare(strict_types=1);
namespace App\Core;
final class InputValidator {
    public static function text(mixed $v,string $label,int $max=200): string { $v=trim((string)$v); if($v===''||mb_strlen($v)>$max) Api::fail("$label is required (maximum $max characters)."); return $v; }
    public static function email(mixed $v): string { $e=filter_var(trim((string)$v),FILTER_VALIDATE_EMAIL); if(!$e) Api::fail('Enter a valid email address.'); return strtolower($e); }
    public static function phone(mixed $v): string { $p=preg_replace('/[\s-]/','',(string)$v); if(!preg_match('/^03\d{9}$/',$p)) Api::fail('Enter a Pakistani number like 03001234567.'); return $p; }
    public static function money(mixed $v): float { if(!is_numeric($v)||(float)$v<=0||(float)$v>10000000) Api::fail('Budget must be between PKR 0.01 and PKR 10,000,000.'); return round((float)$v,2); }
    public static function wallet(array $input): array {
        $provider=(string)($input['wallet_provider']??'');
        if(!in_array($provider,['JazzCash','EasyPaisa'],true)) Api::fail('Choose JazzCash or EasyPaisa.');
        return [
            'provider'=>$provider,
            'number'=>self::phone($input['wallet_number']??''),
            'account_name'=>self::text($input['wallet_account_name']??'','Wallet account holder name',100),
        ];
    }
}
