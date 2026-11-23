<?php
declare(strict_types=1);
namespace App\Core;
final class Api {
    public static function json(array $data,int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
    public static function body(): array { $d=json_decode(file_get_contents('php://input'),true); return is_array($d)?$d:[]; }
    public static function ok(array $data=[],int $status=200): never { self::json(['success'=>true]+$data,$status); }
    public static function fail(string $message,int $status=400,string $code='request_error'): never { self::json(['success'=>false,'message'=>$message,'error_code'=>$code],$status); }
}
