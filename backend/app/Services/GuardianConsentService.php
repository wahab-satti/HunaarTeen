<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Api;
use App\Core\Config;
use PDO;
final class GuardianConsentService {
    public function __construct(private PDO $db) {}
    public function request(int $teenId,string $parentEmail): array {
        $q=$this->db->prepare("SELECT id,wallet_number,wallet_provider,wallet_account_name FROM users WHERE email=? AND role='parent'"); $q->execute([$parentEmail]); $parent=$q->fetch();
        if(!$parent) Api::fail('Create the guardian account first, then use its email address.',404,'guardian_not_found');
        $wallet=(string)($parent['wallet_number']??''); if($wallet===''||empty($parent['wallet_provider'])||empty($parent['wallet_account_name'])) Api::fail('Ask the parent to save their JazzCash or EasyPaisa number and account name first.',409,'guardian_wallet_missing');
        $otp=(string)random_int(100000,999999);
        $q=$this->db->prepare("INSERT INTO guardian_links(teen_id,parent_id,wallet_number,status,otp_hash,otp_expires_at) VALUES(?,?,?,'pending',?,DATE_ADD(NOW(),INTERVAL 15 MINUTE)) ON DUPLICATE KEY UPDATE parent_id=VALUES(parent_id),wallet_number=VALUES(wallet_number),status='pending',otp_hash=VALUES(otp_hash),otp_expires_at=VALUES(otp_expires_at)");
        $q->execute([$teenId,(int)$parent['id'],$wallet,password_hash($otp,PASSWORD_DEFAULT)]);
        $id=(int)$this->db->lastInsertId(); if(!$id){$s=$this->db->prepare('SELECT id FROM guardian_links WHERE teen_id=?');$s->execute([$teenId]);$id=(int)$s->fetchColumn();}
        return ['id'=>$id,'demo_otp'=>Config::get('DEMO_OTP','true')==='true'?$otp:null];
    }
    public function verify(int $id,int $parentId,string $otp): void {
        $q=$this->db->prepare("SELECT * FROM guardian_links WHERE id=? AND parent_id=?"); $q->execute([$id,$parentId]); $row=$q->fetch();
        if(!$row||$row['status']!=='pending'||strtotime((string)$row['otp_expires_at'])<time()||!password_verify($otp,(string)$row['otp_hash'])) Api::fail('OTP is invalid or expired.',422,'invalid_otp');
        $this->db->prepare("UPDATE guardian_links SET status='approved',otp_hash=NULL,otp_expires_at=NULL WHERE id=?")->execute([$id]);
    }
}
