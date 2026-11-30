<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,DatabaseConnection,InputValidator};
use PDO;
use Throwable;

final class MarketplaceController {
    private PDO $db;
    public function __construct(){ $this->db=DatabaseConnection::getInstance()->getConnection(); }

    public function profile(): never {
        $u=Auth::requireRole('teen','freelancer');
        $q=$this->db->prepare('SELECT p.*,COALESCE((SELECT AVG(r.rating) FROM freelancer_reviews r WHERE r.freelancer_id=p.user_id),0) rating, (SELECT COUNT(*) FROM freelancer_reviews r WHERE r.freelancer_id=p.user_id) review_count FROM freelancer_profiles p WHERE p.user_id=?');
        $q->execute([$u['id']]); $profile=$q->fetch()?:['user_id'=>$u['id'],'expertise'=>'','experience_years'=>0,'bio'=>'','portfolio_url'=>null,'rating'=>0,'review_count'=>0];
        Api::ok(['profile'=>$profile]);
    }

    public function saveProfile(): never {
        $u=Auth::requireRole('teen','freelancer'); $b=Api::body();
        $expertise=InputValidator::text($b['expertise']??'','Expertise',500); $bio=InputValidator::text($b['bio']??'','Bio',2000);
        $years=filter_var($b['experience_years']??null,FILTER_VALIDATE_INT); if($years===false||$years<0||$years>60) Api::fail('Experience must be a whole number from 0 to 60 years.');
        $url=trim((string)($b['portfolio_url']??'')); if($url!==''&&!filter_var($url,FILTER_VALIDATE_URL)) Api::fail('Enter a valid portfolio link or leave it blank.');
        $walletProvider=$walletNumber=$walletName=null;
        if($u['role']==='freelancer') { $wallet=InputValidator::wallet($b); $walletProvider=$wallet['provider']; $walletNumber=$wallet['number']; $walletName=$wallet['account_name']; }
        $q=$this->db->prepare('INSERT INTO freelancer_profiles(user_id,expertise,experience_years,bio,portfolio_url,wallet_provider,wallet_number,wallet_account_name) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE expertise=VALUES(expertise),experience_years=VALUES(experience_years),bio=VALUES(bio),portfolio_url=VALUES(portfolio_url),wallet_provider=VALUES(wallet_provider),wallet_number=VALUES(wallet_number),wallet_account_name=VALUES(wallet_account_name)');
        $q->execute([$u['id'],$expertise,$years,$bio,$url?:null,$walletProvider,$walletNumber,$walletName]); Api::ok(['message'=>'Freelancer profile saved.']);
    }

    public function wallet(): never {
        $u=Auth::requireRole('parent'); $q=$this->db->prepare('SELECT wallet_provider,wallet_number,wallet_account_name FROM users WHERE id=?'); $q->execute([$u['id']]); Api::ok(['wallet'=>$q->fetch()]);
    }
    public function saveWallet(): never {
        $u=Auth::requireRole('parent'); $b=Api::body(); $wallet=InputValidator::wallet($b);
        $this->db->prepare('UPDATE users SET wallet_provider=?,wallet_number=?,wallet_account_name=? WHERE id=?')->execute([$wallet['provider'],$wallet['number'],$wallet['account_name'],$u['id']]);
        $this->db->prepare('UPDATE guardian_links SET wallet_number=? WHERE parent_id=?')->execute([$wallet['number'],$u['id']]);
        Api::ok(['message'=>'Wallet details saved. The number and account name are self-reported, not provider-verified.']);
    }

    public function apply(array $p): never {
        $u=Auth::requireRole('teen','freelancer'); $b=Api::body(); $gigId=(int)$p['id'];
        $q=$this->db->prepare("SELECT status,teen_id,budget FROM gigs WHERE id=?"); $q->execute([$gigId]); $gig=$q->fetch();
        if(!$gig||$gig['status']!=='open'||$gig['teen_id']!==null) Api::fail('This gig is no longer accepting applications.',409,'gig_closed');
        if($u['role']==='teen') { $q=$this->db->prepare("SELECT parent_id FROM guardian_links WHERE teen_id=? AND status='approved'"); $q->execute([$u['id']]); if(!$q->fetchColumn()) Api::fail('Teens need an approved guardian link before applying.'); }
        $q=$this->db->prepare('SELECT user_id FROM freelancer_profiles WHERE user_id=?'); $q->execute([$u['id']]); if(!$q->fetchColumn()) Api::fail('Complete your freelancer profile before applying.',409,'profile_required');
        $proposal=InputValidator::text($b['proposal']??'','Application note',1500); $amount=InputValidator::money($b['proposed_amount']??0);
        try { $this->db->prepare("INSERT INTO gig_applications(gig_id,freelancer_id,proposal,proposed_amount,status) VALUES(?,?,?,?, 'pending')")->execute([$gigId,$u['id'],$proposal,$amount]); }
        catch(\PDOException $e) { if($e->getCode()==='23000')Api::fail('You have already applied to this gig.',409,'already_applied'); throw $e; }
        Api::ok(['message'=>'Application sent to the client.']);
    }

    public function applications(array $p): never {
        $u=Auth::user(); $gigId=(int)$p['id'];
        $q=$this->db->prepare('SELECT client_id FROM gigs WHERE id=?'); $q->execute([$gigId]); $owner=$q->fetchColumn();
        $params=[$gigId]; $filter='';
        if($u['role']==='client') { if((int)$owner!==$u['id'])Api::fail('Gig not found.',404); }
        elseif(in_array($u['role'],['teen','freelancer'],true)) { $filter=' AND a.freelancer_id=?'; $params[]=$u['id']; }
        elseif($u['role']==='parent') { $filter=" AND EXISTS(SELECT 1 FROM guardian_links gl WHERE gl.teen_id=a.freelancer_id AND gl.parent_id=? AND gl.status='approved')"; $params[]=$u['id']; }
        else Api::fail('Applications are not available to this account.',403);
        $q=$this->db->prepare("SELECT a.*,u.name freelancer_name,u.role freelancer_role,p.expertise,p.experience_years,p.bio,p.portfolio_url,COALESCE((SELECT AVG(r.rating) FROM freelancer_reviews r WHERE r.freelancer_id=a.freelancer_id),0) rating,(SELECT COUNT(*) FROM freelancer_reviews r WHERE r.freelancer_id=a.freelancer_id) review_count FROM gig_applications a JOIN users u ON u.id=a.freelancer_id LEFT JOIN freelancer_profiles p ON p.user_id=a.freelancer_id WHERE a.gig_id=?{$filter} ORDER BY a.created_at ASC");
        $q->execute($params); Api::ok(['applications'=>$q->fetchAll()]);
    }

    private function assertAppAccess(array $u,int $id): array {
        $q=$this->db->prepare('SELECT a.*,g.client_id,g.status gig_status,g.teen_id gig_freelancer_id FROM gig_applications a JOIN gigs g ON g.id=a.gig_id WHERE a.id=?'); $q->execute([$id]); $app=$q->fetch();
        if(!$app) Api::fail('Application not found.',404);
        $ok=($u['role']==='client'&&(int)$app['client_id']===$u['id'])||(in_array($u['role'],['teen','freelancer'],true)&&(int)$app['freelancer_id']===$u['id']);
        if($u['role']==='parent') { $q=$this->db->prepare("SELECT 1 FROM guardian_links WHERE teen_id=? AND parent_id=? AND status='approved'"); $q->execute([$app['freelancer_id'],$u['id']]); $ok=(bool)$q->fetchColumn(); }
        if(!$ok) Api::fail('You cannot access this application.',403);
        return $app;
    }

    public function messages(array $p): never {
        $u=Auth::user(); $app=$this->assertAppAccess($u,(int)$p['id']);
        $q=$this->db->prepare('SELECT m.id,m.sender_id,m.message,m.created_at,u.name sender_name,u.role sender_role FROM application_messages m JOIN users u ON u.id=m.sender_id WHERE m.application_id=? ORDER BY m.created_at ASC,m.id ASC'); $q->execute([$app['id']]); $messages=$q->fetchAll();
        $q=$this->db->prepare('SELECT o.id,o.offered_by,o.amount,o.message,o.status,o.created_at,u.name sender_name,u.role sender_role FROM application_offers o JOIN users u ON u.id=o.offered_by WHERE o.application_id=? ORDER BY o.created_at ASC,o.id ASC'); $q->execute([$app['id']]);
        Api::ok(['application'=>$app,'messages'=>$messages,'offers'=>$q->fetchAll()]);
    }

    public function sendMessage(array $p): never {
        $u=Auth::user(); $id=(int)$p['id']; $app=$this->assertAppAccess($u,$id); $b=Api::body();
        if(in_array($app['status'],['rejected','withdrawn','completed'],true)) Api::fail('This conversation is closed.',409);
        $message=InputValidator::text($b['message']??'','Message',1000); $amount=isset($b['offer_amount'])&&$b['offer_amount']!==''?InputValidator::money($b['offer_amount']):null;
        if($amount!==null&&($u['role']==='parent'||$u['role']==='admin')) Api::fail('Only the client and freelancer can make price offers.',403);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO application_messages(application_id,sender_id,message) VALUES(?,?,?)')->execute([$id,$u['id'],$message]);
            if($amount!==null) {
                $this->db->prepare("UPDATE application_offers SET status='superseded' WHERE application_id=? AND status='pending'")->execute([$id]);
                $this->db->prepare("INSERT INTO application_offers(application_id,offered_by,amount,message,status) VALUES(?,?,?,?, 'pending')")->execute([$id,$u['id'],$amount,$message]);
                $this->db->prepare("UPDATE gig_applications SET status='negotiating' WHERE id=? AND status IN ('pending','negotiating','agreed')")->execute([$id]);
            }
            $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
        Api::ok(['message'=>$amount===null?'Message sent.':'Message and price offer sent.']);
    }

    public function respondOffer(array $p): never {
        $u=Auth::user(); $offerId=(int)$p['id']; $b=Api::body(); $decision=(string)($b['decision']??'');
        if(!in_array($decision,['accept','decline'],true))Api::fail('Choose accept or decline.');
        $q=$this->db->prepare('SELECT o.*,a.freelancer_id,g.client_id FROM application_offers o JOIN gig_applications a ON a.id=o.application_id JOIN gigs g ON g.id=a.gig_id WHERE o.id=?'); $q->execute([$offerId]); $offer=$q->fetch();
        if(!$offer)Api::fail('Offer not found.',404); $this->assertAppAccess($u,(int)$offer['application_id']);
        if($u['role']==='parent'||$u['role']==='admin'||(int)$offer['offered_by']===$u['id'])Api::fail('Only the other party can respond to an offer.',403);
        if($offer['status']!=='pending')Api::fail('This price offer is no longer pending.',409);
        $this->db->beginTransaction();
        try {
            $status=$decision==='accept'?'accepted':'declined';
            $this->db->prepare('UPDATE application_offers SET status=? WHERE id=? AND status=\'pending\'')->execute([$status,$offerId]);
            if($decision==='accept') { $this->db->prepare("UPDATE application_offers SET status='superseded' WHERE application_id=? AND id<>? AND status='pending'")->execute([$offer['application_id'],$offerId]); $this->db->prepare("UPDATE gig_applications SET status='agreed',agreed_amount=? WHERE id=?")->execute([$offer['amount'],$offer['application_id']]); }
            else $this->db->prepare("UPDATE gig_applications SET status='negotiating' WHERE id=?")->execute([$offer['application_id']]);
            $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
        Api::ok(['message'=>$decision==='accept'?'Price agreed. The client can now select this freelancer.':'Offer declined. You can continue negotiating.']);
    }

    public function selectApplicant(array $p): never {
        $u=Auth::requireRole('client'); $gigId=(int)$p['id']; $appId=(int)$p['application_id'];
        $q=$this->db->prepare("SELECT a.*,g.status gig_status,g.client_id,g.budget,u.role freelancer_role FROM gig_applications a JOIN gigs g ON g.id=a.gig_id JOIN users u ON u.id=a.freelancer_id WHERE a.id=? AND a.gig_id=?"); $q->execute([$appId,$gigId]); $app=$q->fetch();
        if(!$app||(int)$app['client_id']!==$u['id'])Api::fail('Application not found.',404);
        if($app['gig_status']!=='open'||$app['status']!=='agreed'||!$app['agreed_amount'])Api::fail('The gig must be open and the price agreed before selecting a freelancer.',409);
        $parentId=null; $teen=$app['freelancer_role']==='teen';
        if($teen) { $q=$this->db->prepare("SELECT parent_id FROM guardian_links WHERE teen_id=? AND status='approved'"); $q->execute([$app['freelancer_id']]); $parentId=$q->fetchColumn(); if(!$parentId)Api::fail('This teen has no approved guardian link.',409); }
        else { $q=$this->db->prepare("SELECT wallet_number FROM freelancer_profiles WHERE user_id=? AND wallet_provider IS NOT NULL AND wallet_number IS NOT NULL AND wallet_account_name IS NOT NULL"); $q->execute([$app['freelancer_id']]); if(!$q->fetchColumn())Api::fail('The adult freelancer must add their EasyPaisa or JazzCash details before selection.',409); }
        $this->db->beginTransaction();
        try {
            $gigStatus=$teen?'awaiting_parent':'awarded';
            $q=$this->db->prepare('UPDATE gigs SET teen_id=?,budget=?,status=? WHERE id=? AND status=\'open\' AND teen_id IS NULL'); $q->execute([$app['freelancer_id'],$app['agreed_amount'],$gigStatus,$gigId]);
            if($q->rowCount()!==1)Api::fail('Another freelancer was selected first.',409);
            $this->db->prepare("UPDATE gig_applications SET status='selected' WHERE id=?")->execute([$appId]);
            $this->db->prepare('UPDATE transactions SET amount=?,payee_id=? WHERE gig_id=?')->execute([$app['agreed_amount'],$teen?null:$app['freelancer_id'],$gigId]);
            if($teen) {
                $q=$this->db->prepare('SELECT id,status FROM application_guardian_reviews WHERE application_id=?'); $q->execute([$appId]); $prior=$q->fetch();
                if($prior) $this->db->prepare("UPDATE application_guardian_reviews SET teen_id=?,parent_id=?,status='pending',requested_at=NOW(),responded_at=NULL WHERE id=?")->execute([$app['freelancer_id'],$parentId,$prior['id']]);
                else $this->db->prepare("INSERT INTO application_guardian_reviews(application_id,teen_id,parent_id,status) VALUES(?,?,?,'pending')")->execute([$appId,$app['freelancer_id'],$parentId]);
                $this->notify((int)$parentId,'Teen work needs your review','Review the selected gig, chat, and agreed price before your teen starts.');
            }
            else { $this->db->prepare("UPDATE gig_applications SET status='rejected' WHERE gig_id=? AND id<>? AND status<>'withdrawn'")->execute([$gigId,$appId]); }
            $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
        Api::ok(['message'=>$teen?'Freelancer selected. The parent must approve before payment and work begin.':'Freelancer selected. Fund the agreed amount to start the job.']);
    }

    public function guardianReviews(): never {
        $u=Auth::requireRole('parent');
        $q=$this->db->prepare("SELECT r.id review_id,r.application_id,r.teen_id,g.id gig_id,g.title,g.description,g.gig_type,g.budget,a.agreed_amount,a.proposal,a.status application_status,t.name teen_name,t.role freelancer_role,c.name client_name,p.expertise,p.experience_years,p.bio,p.portfolio_url,COALESCE((SELECT AVG(fr.rating) FROM freelancer_reviews fr WHERE fr.freelancer_id=t.id),0) rating FROM application_guardian_reviews r JOIN guardian_links gl ON gl.teen_id=r.teen_id AND gl.parent_id=r.parent_id AND gl.status='approved' JOIN gig_applications a ON a.id=r.application_id JOIN gigs g ON g.id=a.gig_id JOIN users t ON t.id=r.teen_id JOIN users c ON c.id=g.client_id LEFT JOIN freelancer_profiles p ON p.user_id=t.id WHERE r.parent_id=? AND r.status='pending' ORDER BY r.requested_at DESC");
        $q->execute([$u['id']]); Api::ok(['reviews'=>$q->fetchAll()]);
    }

    public function decideGuardianReview(array $p): never {
        $u=Auth::requireRole('parent'); $b=Api::body(); $decision=(string)($b['decision']??''); if(!in_array($decision,['approve','decline'],true))Api::fail('Choose approve or decline.');
        $q=$this->db->prepare("SELECT r.*,a.gig_id,a.agreed_amount FROM application_guardian_reviews r JOIN gig_applications a ON a.id=r.application_id JOIN guardian_links gl ON gl.teen_id=r.teen_id AND gl.parent_id=r.parent_id AND gl.status='approved' WHERE r.id=? AND r.parent_id=? AND r.status='pending'"); $q->execute([(int)$p['id'],$u['id']]); $r=$q->fetch(); if(!$r)Api::fail('Review request not found or already decided.',404);
        $this->db->beginTransaction();
        try {
            if($decision==='approve') {
                $this->db->prepare("UPDATE application_guardian_reviews SET status='approved',responded_at=NOW() WHERE id=?")->execute([$r['id']]);
                $this->db->prepare("UPDATE gigs SET status='awarded' WHERE id=? AND status='awaiting_parent' AND teen_id=?")->execute([$r['gig_id'],$r['teen_id']]);
                $this->db->prepare('UPDATE transactions SET payee_id=?,amount=? WHERE gig_id=?')->execute([$u['id'],$r['agreed_amount'],$r['gig_id']]);
                $this->db->prepare("UPDATE gig_applications SET status='rejected' WHERE gig_id=? AND id<>? AND status<>'withdrawn'")->execute([$r['gig_id'],$r['application_id']]);
                $this->notify((int)$r['teen_id'],'Parent approved your gig','You can now accept the selected gig after the client funds the agreed price.');
                $message='Gig approved. The client can now fund it.';
            } else {
                $this->db->prepare("UPDATE application_guardian_reviews SET status='declined',responded_at=NOW() WHERE id=?")->execute([$r['id']]);
                $this->db->prepare("UPDATE gigs SET status='open',teen_id=NULL WHERE id=? AND status='awaiting_parent' AND teen_id=?")->execute([$r['gig_id'],$r['teen_id']]);
                $this->db->prepare("UPDATE gig_applications SET status='agreed' WHERE id=?")->execute([$r['application_id']]);
                $this->notify((int)$r['teen_id'],'Parent declined this gig','Discuss the request with your parent. Your application can be reconsidered by the client.');
                $message='Gig declined. The client can consider another applicant.';
            }
            $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
        Api::ok(['message'=>$message]);
    }

    public function monitoredChats(): never {
        $u=Auth::requireRole('parent');
        $q=$this->db->prepare("SELECT m.id,m.application_id,m.sender_id,m.message,m.created_at,us.name sender_name,us.role sender_role,g.title,a.freelancer_id,t.name freelancer_name,c.name client_name FROM application_messages m JOIN gig_applications a ON a.id=m.application_id JOIN gigs g ON g.id=a.gig_id JOIN users us ON us.id=m.sender_id JOIN users t ON t.id=a.freelancer_id JOIN users c ON c.id=g.client_id JOIN guardian_links gl ON gl.teen_id=a.freelancer_id AND gl.parent_id=? AND gl.status='approved' ORDER BY m.created_at DESC LIMIT 100");
        $q->execute([$u['id']]); $messages=$q->fetchAll();
        $q=$this->db->prepare("SELECT o.id,o.application_id,o.offered_by sender_id,o.amount,o.message,o.status,o.created_at,us.name sender_name,us.role sender_role,g.title,a.freelancer_id,t.name freelancer_name,c.name client_name FROM application_offers o JOIN gig_applications a ON a.id=o.application_id JOIN gigs g ON g.id=a.gig_id JOIN users us ON us.id=o.offered_by JOIN users t ON t.id=a.freelancer_id JOIN users c ON c.id=g.client_id JOIN guardian_links gl ON gl.teen_id=a.freelancer_id AND gl.parent_id=? AND gl.status='approved' ORDER BY o.created_at DESC LIMIT 100");
        $q->execute([$u['id']]); Api::ok(['messages'=>$messages,'offers'=>$q->fetchAll()]);
    }

    public function notifications(): never { $u=Auth::user(); $q=$this->db->prepare('SELECT id,title,message,created_at FROM notifications WHERE user_id=? AND read_at IS NULL ORDER BY created_at DESC LIMIT 10'); $q->execute([$u['id']]); Api::ok(['notifications'=>$q->fetchAll()]); }
    public function markNotificationRead(array $p): never { $u=Auth::user(); $q=$this->db->prepare('UPDATE notifications SET read_at=NOW() WHERE id=? AND user_id=?'); $q->execute([(int)$p['id'],$u['id']]); Api::ok(); }

    public function rateGig(array $p): never {
        $u=Auth::requireRole('client'); $b=Api::body(); $rating=filter_var($b['rating']??null,FILTER_VALIDATE_INT); if($rating===false||$rating<1||$rating>5)Api::fail('Rating must be from 1 to 5.');
        $review=trim((string)($b['review']??'')); if(mb_strlen($review)>1000)Api::fail('Review is too long (maximum 1000 characters).');
        $q=$this->db->prepare("SELECT teen_id FROM gigs WHERE id=? AND client_id=? AND status='completed'"); $q->execute([(int)$p['id'],$u['id']]); $freelancer=$q->fetchColumn(); if(!$freelancer)Api::fail('Only completed work can be rated.',409);
        try { $this->db->prepare('INSERT INTO freelancer_reviews(gig_id,freelancer_id,client_id,rating,review) VALUES(?,?,?,?,?)')->execute([(int)$p['id'],$freelancer,$u['id'],$rating,$review]); }
        catch(\PDOException $e) { if($e->getCode()==='23000')Api::fail('You have already rated this gig.',409); throw $e; }
        Api::ok(['message'=>'Rating saved.']);
    }

    private function notify(int $userId,string $title,string $message): void { $this->db->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$userId,$title,$message]); }
}
