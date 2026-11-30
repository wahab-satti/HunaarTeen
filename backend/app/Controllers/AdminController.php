<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,DatabaseConnection};
use App\Services\DisputeResolutionService;
final class AdminController {
    private $db;
    public function __construct(){ $this->db=DatabaseConnection::getInstance()->getConnection(); }
    public function resolve(array $p): never {
        Auth::requireRole('admin');$action=(string)(Api::body()['action']??'');
        (new DisputeResolutionService($this->db))->resolve((int)$p['id'],$action);
        Api::ok(['message'=>'Dispute resolved in the internal demo ledger.']);
    }
}
