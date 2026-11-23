<?php
declare(strict_types=1);
namespace App\Core;
final class Config {
    private static array $values=[];
    public static function load(string $path): void {
        if(!is_file($path)) return;
        foreach(file($path,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line) {
            $line=trim($line); if($line===''||str_starts_with($line,'#')||!str_contains($line,'=')) continue;
            [$k,$v]=explode('=',$line,2); self::$values[trim($k)]=trim(trim($v)," \t\n\r\0\x0B\"'");
        }
    }
    public static function get(string $key,?string $default=null): ?string { return self::$values[$key]??(getenv($key)!==false?getenv($key):$default); }
}
