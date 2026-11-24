<?php
declare(strict_types=1);
namespace App\Core;
final class Auth {
    public static function issue(array $u): string {
        $head=self::enc('{"alg":"HS256","typ":"JWT"}');
        $body=self::enc(json_encode(['sub'=>(int)$u['id'],'role'=>$u['role'],'name'=>$u['name'],'email'=>$u['email'],'exp'=>time()+43200]));
        $base=$head.'.'.$body; return $base.'.'.self::enc(hash_hmac('sha256',$base,self::key(),true));
    }
    public static function user(): array {
        if(!preg_match('/^Bearer\s+(.+)$/i',$_SERVER['HTTP_AUTHORIZATION']??'',$m)) Api::fail('Please sign in.',401,'unauthorized');
        $p=explode('.',$m[1]); if(count($p)!==3) Api::fail('Invalid session. Sign in again.',401,'unauthorized');
        [$h,$b,$s]=$p; if(!hash_equals(self::enc(hash_hmac('sha256',"$h.$b",self::key(),true)),$s)) Api::fail('Invalid session.',401,'unauthorized');
        $d=json_decode((string)self::dec($b),true); if(!is_array($d)||(int)($d['exp']??0)<time()) Api::fail('Session expired. Sign in again.',401,'unauthorized');
        return ['id'=>(int)$d['sub'],'role'=>$d['role'],'name'=>$d['name'],'email'=>$d['email']];
    }
    public static function requireRole(string ...$roles): array { $u=self::user(); if(!in_array($u['role'],$roles,true)) Api::fail('You do not have permission for this action.',403,'forbidden'); return $u; }
    private static function key(): string { $k=Config::get('APP_KEY',''); if(strlen($k)<32) Api::fail('Set a random APP_KEY of at least 32 characters in backend/.env.',500,'configuration_error'); return $k; }
    private static function enc(string $s): string { return rtrim(strtr(base64_encode($s),'+/','-_'),'='); }
    private static function dec(string $s): string|false { return base64_decode(strtr($s,'-_','+/'),true); }
}
