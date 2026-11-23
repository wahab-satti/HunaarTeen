<?php
declare(strict_types=1);
namespace App\Core;
use PDO;
final class DatabaseConnection {
    private static ?self $instance=null; private PDO $pdo;
    private function __construct() {
        $h=Config::get('DB_HOST','127.0.0.1'); $p=Config::get('DB_PORT','3306'); $d=Config::get('DB_NAME','hunaarteen');
        $this->pdo=new PDO("mysql:host={$h};port={$p};dbname={$d};charset=utf8mb4",Config::get('DB_USER','root'),Config::get('DB_PASSWORD',''),
            [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
    public static function getInstance(): self { return self::$instance??=new self(); }
    public function getConnection(): PDO { return $this->pdo; }
}
