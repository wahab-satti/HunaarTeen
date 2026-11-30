<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,Config,DatabaseConnection,InputValidator};
use App\Models\{CreativeDesignGig,TechTutoringGig};
use App\Services\{EscrowTransactionService,SafepayService,WatermarkPreviewService};
use PDO;
final class GigController {
    private PDO $db;
    public function __construct(){ $this->db=DatabaseConnection::getInstance()->getConnection(); }
    public function index(): never {
        $u=Auth::user(); $sql="SELECT g.*,c.name client_name,t.escrow_status,t.gateway_ref_no,EXISTS(SELECT 1 FROM freelancer_reviews fr WHERE fr.gig_id=g.id) has_review,(SELECT ga.status FROM gig_guardian_approvals ga WHERE ga.gig_id=g.id AND ga.teen_id=? LIMIT 1) guardian_approval_status FROM gigs g JOIN users c ON c.id=g.client_id LEFT JOIN transactions t ON t.gig_id=g.id";
        if($u['role']==='client') { $q=$this->db->prepare($sql.' WHERE g.client_id=? ORDER BY g.created_at DESC'); $q->execute([0,$u['id']]); }
        elseif(in_array($u['role'],['teen','freelancer'],true)) { $q=$this->db->prepare($sql." WHERE g.status IN ('open','awaiting_parent','awarded','in_progress','review','disputed','completed') AND (g.teen_id IS NULL OR g.teen_id=?) ORDER BY g.created_at DESC"); $q->execute([$u['id'],$u['id']]); }
        elseif($u['role']==='parent') { $q=$this->db->prepare($sql.' JOIN guardian_links gl ON gl.teen_id=g.teen_id WHERE gl.parent_id=? ORDER BY g.created_at DESC'); $q->execute([0,$u['id']]); }
        else { $q=$this->db->prepare($sql.' ORDER BY g.created_at DESC'); $q->execute([0]); }
        Api::ok(['gigs'=>$q->fetchAll()]);
    }
    public function create(): never {
        $u=Auth::requireRole('client'); $b=Api::body(); $title=InputValidator::text($b['title']??'','Title',200);
        $desc=InputValidator::text($b['description']??'','Description',3000); $budget=InputValidator::money($b['budget']??0);
        $type=(string)($b['gig_type']??''); if(!in_array($type,['design','tutoring','writing','digital_help'],true)) Api::fail('Choose a supported local gig category.');
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('INSERT INTO gigs(client_id,title,description,budget,gig_type) VALUES(?,?,?,?,?)'); $q->execute([$u['id'],$title,$desc,$budget,$type]); $id=(int)$this->db->lastInsertId();
            $this->db->prepare("INSERT INTO transactions(gig_id,payer_id,amount,escrow_status) VALUES(?,?,?,'pending')")->execute([$id,$u['id'],$budget]);
            $this->db->commit();
        } catch(\Throwable $e) { $this->db->rollBack(); throw $e; }
        Api::ok(['gig'=>['id'=>$id,'title'=>$title,'budget'=>$budget,'status'=>'open']],201);
    }
    public function fund(array $p): never {
        $u=Auth::requireRole('client'); $id=(int)$p['id'];
        $q=$this->db->prepare("SELECT g.client_id,g.budget,g.status,t.id transaction_id,t.escrow_status FROM gigs g JOIN transactions t ON t.gig_id=g.id WHERE g.id=?"); $q->execute([$id]); $r=$q->fetch();
        if(!$r||(int)$r['client_id']!==$u['id']) Api::fail('Gig not found.',404);
        if($r['escrow_status']!=='pending'||$r['status']!=='awarded') Api::fail('Select a freelancer and get any required parent approval before funding this gig.',409);
        $result=(new SafepayService())->checkout((int)$r['transaction_id'],(float)$r['budget']);
        $this->db->prepare('UPDATE transactions SET gateway_ref_no=? WHERE id=?')->execute([$result['tracker'],$r['transaction_id']]);
        Api::ok(['checkout_url'=>$result['checkout_url'],'tracker'=>$result['tracker']]);
    }
    public function accept(array $p): never {
        $u=Auth::requireRole('teen','freelancer'); $id=(int)$p['id'];
        $q=$this->db->prepare("SELECT g.status,g.teen_id,t.escrow_status FROM gigs g JOIN transactions t ON t.gig_id=g.id WHERE g.id=?"); $q->execute([$id]); $g=$q->fetch();
        if(!$g||(int)$g['teen_id']!==$u['id']||$g['status']!=='awarded'||$g['escrow_status']!=='held') Api::fail('Only the selected freelancer can accept an awarded gig after it is funded.',409,'gig_unavailable');
        if($u['role']==='teen') { $q=$this->db->prepare("SELECT status FROM application_guardian_reviews WHERE teen_id=? AND application_id=(SELECT id FROM gig_applications WHERE gig_id=? AND freelancer_id=?)"); $q->execute([$u['id'],$id,$u['id']]); if($q->fetchColumn()!=='approved')Api::fail('Your parent must approve this gig before work starts.',403,'parent_approval_required'); }
        $this->db->beginTransaction();
        try { $this->db->prepare("UPDATE gigs SET status='in_progress' WHERE id=? AND status='awarded' AND teen_id=?")->execute([$id,$u['id']]); if($this->db->query('SELECT ROW_COUNT()')->fetchColumn()!=1) Api::fail('This award is no longer available.',409); $this->db->commit(); }
        catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
        Api::ok(['message'=>'Gig accepted. You can now complete and submit your work.']);
    }

    public function requestGuardianApproval(array $p): never {
        $u=Auth::requireRole('teen','freelancer'); $id=(int)$p['id'];
        $q=$this->db->prepare("SELECT parent_id FROM guardian_links WHERE teen_id=? AND status='approved'"); $q->execute([$u['id']]); $parent=$q->fetchColumn();
        if(!$parent) Api::fail('Link a parent account and get that link approved first.',403,'guardian_required');
        $q=$this->db->prepare("SELECT g.status,g.teen_id,t.escrow_status FROM gigs g JOIN transactions t ON t.gig_id=g.id WHERE g.id=?"); $q->execute([$id]); $gig=$q->fetch();
        if(!$gig||$gig['status']!=='open'||$gig['teen_id']!==null||$gig['escrow_status']!=='held') Api::fail('Only open, funded gigs can be sent to your parent for approval.',409,'gig_unavailable');
        $q=$this->db->prepare('SELECT status FROM gig_guardian_approvals WHERE gig_id=? AND teen_id=?'); $q->execute([$id,$u['id']]); $existing=$q->fetchColumn();
        if($existing==='approved') Api::fail('Your parent already approved this gig. You can accept it now.',409,'already_approved');
        if($existing==='pending') Api::fail('Your approval request is already waiting for your parent.',409,'approval_pending');
        if($existing!==false) $this->db->prepare("UPDATE gig_guardian_approvals SET parent_id=?,status='pending',requested_at=NOW(),responded_at=NULL WHERE gig_id=? AND teen_id=?")->execute([(int)$parent,$id,$u['id']]);
        else $this->db->prepare("INSERT INTO gig_guardian_approvals(gig_id,teen_id,parent_id,status) VALUES(?,?,?,'pending')")->execute([$id,$u['id'],(int)$parent]);
        Api::ok(['message'=>'Approval request sent to your parent.']);
    }
    public function submit(array $p): never {
        $u=Auth::requireRole('teen','freelancer'); $id=(int)$p['id'];
        $q=$this->db->prepare("SELECT status,teen_id FROM gigs WHERE id=?"); $q->execute([$id]); $g=$q->fetch();
        if(!$g||(int)$g['teen_id']!==$u['id']||$g['status']!=='in_progress') Api::fail('Only the assigned teen can submit work for an active gig.',403);
        $dir=dirname(__DIR__,2).DIRECTORY_SEPARATOR.Config::get('UPLOAD_DIR','storage/previews');
        $file=(new WatermarkPreviewService())->store($_FILES['preview']??[],$dir);
        $this->db->prepare("INSERT INTO submissions(gig_id,teen_id,stored_path,original_name,mime_type,watermark_applied,revision_notes) VALUES(?,?,?,?,?,1,?)")
            ->execute([$id,$u['id'],$file['path'],$file['name'],$file['mime'],trim((string)($_POST['revision_notes']??''))]);
        $this->db->prepare("UPDATE gigs SET status='review' WHERE id=?")->execute([$id]); Api::ok(['message'=>'Watermarked preview submitted.']);
    }
    public function preview(array $p): never {
        $u=Auth::user(); $id=(int)$p['id'];
        $q=$this->db->prepare("SELECT s.stored_path,s.mime_type,g.client_id,g.teen_id,gl.parent_id FROM submissions s JOIN gigs g ON g.id=s.gig_id LEFT JOIN guardian_links gl ON gl.teen_id=g.teen_id WHERE g.id=? ORDER BY s.id DESC LIMIT 1"); $q->execute([$id]); $r=$q->fetch();
        if(!$r) Api::fail('Preview not found.',404);
        $ok=$u['role']==='admin'||($u['role']==='client'&&(int)$r['client_id']===$u['id'])||(in_array($u['role'],['teen','freelancer'],true)&&(int)$r['teen_id']===$u['id'])||($u['role']==='parent'&&(int)$r['parent_id']===$u['id']);
        if(!$ok) Api::fail('You cannot view this preview.',403);
        if(!is_file($r['stored_path'])) Api::fail('Preview file is missing.',404);
        header('Content-Type: '.$r['mime_type']); header('Cache-Control: private, no-store'); readfile($r['stored_path']); exit;
    }
    public function approve(array $p): never {
        $u=Auth::requireRole('client'); $id=(int)$p['id']; $q=$this->db->prepare("SELECT client_id FROM gigs WHERE id=?"); $q->execute([$id]); if((int)$q->fetchColumn()!==$u['id']) Api::fail('Gig not found.',404);
        $q=$this->db->prepare('SELECT watermark_applied FROM submissions WHERE gig_id=? ORDER BY id DESC LIMIT 1'); $q->execute([$id]); if(!$q->fetchColumn()) Api::fail('A watermarked preview is required.',409);
        (new EscrowTransactionService($this->db))->release($id);
        $this->db->prepare("UPDATE gig_applications SET status='completed' WHERE gig_id=? AND status='selected'")->execute([$id]);
        $q=$this->db->prepare("SELECT g.teen_id,g.budget,t.payout_amount,u.role,u.name FROM gigs g JOIN transactions t ON t.gig_id=g.id JOIN users u ON u.id=g.teen_id WHERE g.id=?"); $q->execute([$id]); $payee=$q->fetch();
        if($payee) {
            $parentId=null; $walletLabel='freelancer account';
            if($payee['role']==='teen') { $link=$this->db->prepare("SELECT gl.parent_id,p.wallet_provider,p.wallet_number FROM guardian_links gl JOIN users p ON p.id=gl.parent_id WHERE gl.teen_id=? AND gl.status='approved'"); $link->execute([$payee['teen_id']]); $parent=$link->fetch(); if($parent){$parentId=(int)$parent['parent_id'];$walletLabel=($parent['wallet_provider']??'wallet').' '.($parent['wallet_number']??'');} }
            else { $link=$this->db->prepare('SELECT wallet_provider,wallet_number FROM freelancer_profiles WHERE user_id=?'); $link->execute([$payee['teen_id']]); $wallet=$link->fetch(); if($wallet)$walletLabel=($wallet['wallet_provider']??'wallet').' '.($wallet['wallet_number']??''); }
            $amount=number_format((float)$payee['payout_amount'],2);
            $message="PKR {$amount} is marked credited to {$walletLabel} in the HunarTeen demo ledger. No real wallet transfer was made.";
            $this->db->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([(int)$payee['teen_id'],'Sandbox payout credited',$message]);
            if($parentId)$this->db->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$parentId,'Teen payout credited',$message]);
        }
        Api::ok(['message'=>'Work approved. The demo payout has been recorded and notifications were sent. No real wallet transfer was made.']);
    }
    public function dispute(array $p): never {
        $u=Auth::requireRole('client','teen','freelancer'); $id=(int)$p['id']; $q=$this->db->prepare('SELECT client_id,teen_id,status FROM gigs WHERE id=?'); $q->execute([$id]); $g=$q->fetch();
        if(!$g||(($u['role']==='client'&&(int)$g['client_id']!==$u['id'])||(in_array($u['role'],['teen','freelancer'],true)&&(int)$g['teen_id']!==$u['id']))) Api::fail('Gig not found.',404);
        if(!in_array($g['status'],['in_progress','review'],true)) Api::fail('Only active work can be disputed.',409);
        $this->db->prepare("UPDATE gigs SET status='disputed' WHERE id=?")->execute([$id]); Api::ok(['message'=>'Dispute opened; escrow remains held for admin review.']);
    }
}
