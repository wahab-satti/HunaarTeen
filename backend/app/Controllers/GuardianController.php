<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,DatabaseConnection,InputValidator};
use App\Services\GuardianConsentService;
use PDO;
final class GuardianController {
    private PDO $db;
    public function __construct(){ $this->db=DatabaseConnection::getInstance()->getConnection(); }
    public function request(): never {
        $u=Auth::requireRole('teen'); $b=Api::body(); $email=InputValidator::email($b['parent_email']??'');
        $result=(new GuardianConsentService($this->db))->request($u['id'],$email); Api::ok(['link'=>$result],201);
    }
    public function verify(array $p): never {
        $u=Auth::requireRole('parent'); $b=Api::body(); (new GuardianConsentService($this->db))->verify((int)$p['id'],$u['id'],(string)($b['otp']??'')); Api::ok(['message'=>'Guardian link approved.']);
    }
    public function list(): never {
        $u=Auth::user();
        if($u['role']==='teen') { $q=$this->db->prepare("SELECT l.*,p.name parent_name,p.email parent_email FROM guardian_links l JOIN users p ON p.id=l.parent_id WHERE l.teen_id=?"); $q->execute([$u['id']]); }
        elseif($u['role']==='parent') { $q=$this->db->prepare("SELECT l.*,t.name teen_name,t.email teen_email FROM guardian_links l JOIN users t ON t.id=l.teen_id WHERE l.parent_id=?"); $q->execute([$u['id']]); }
        else Api::fail('Guardian links are available to teens and parents.',403);
        Api::ok(['links'=>$q->fetchAll()]);
    }

    public function gigRequests(): never {
        $u=Auth::requireRole('parent');
        $q=$this->db->prepare("SELECT ga.id,ga.gig_id,ga.teen_id,ga.status,ga.requested_at,g.title,g.description,g.budget,g.gig_type,c.name client_name,t.name teen_name FROM gig_guardian_approvals ga JOIN guardian_links gl ON gl.teen_id=ga.teen_id AND gl.parent_id=ga.parent_id AND gl.status='approved' JOIN gigs g ON g.id=ga.gig_id JOIN users t ON t.id=ga.teen_id JOIN users c ON c.id=g.client_id WHERE ga.parent_id=? AND ga.status='pending' ORDER BY ga.requested_at DESC");
        $q->execute([$u['id']]); Api::ok(['requests'=>$q->fetchAll()]);
    }

    public function decideGigRequest(array $p): never {
        $u=Auth::requireRole('parent'); $b=Api::body(); $decision=(string)($b['decision']??'');
        if(!in_array($decision,['approve','decline'],true)) Api::fail('Choose approve or decline.');
        $status=$decision==='approve'?'approved':'declined';
        $q=$this->db->prepare("UPDATE gig_guardian_approvals ga JOIN guardian_links gl ON gl.teen_id=ga.teen_id AND gl.parent_id=ga.parent_id AND gl.status='approved' SET ga.status=?,ga.responded_at=NOW() WHERE ga.id=? AND ga.parent_id=? AND ga.status='pending'");
        $q->execute([$status,(int)$p['id'],$u['id']]);
        if($q->rowCount()!==1) Api::fail('This request is no longer pending or does not belong to your account.',404,'gig_request_not_found');
        Api::ok(['message'=>$decision==='approve'?'Gig approval granted. The teen can now accept this funded gig.':'Gig request declined. The teen will be notified in their workspace.']);
    }
}
