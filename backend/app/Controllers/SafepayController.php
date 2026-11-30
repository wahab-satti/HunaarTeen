<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,DatabaseConnection};
use App\Services\SafepayService;
final class SafepayController {
    private $db;
    public function __construct(){ $this->db=DatabaseConnection::getInstance()->getConnection(); }
    public function webhook(): never {
        $raw=file_get_contents('php://input'); $sig=$_SERVER['HTTP_X_SFPY_SIGNATURE']??'';
        if(!(new SafepayService())->verifyWebhook($raw,$sig)) Api::fail('Invalid Safepay webhook signature.',401,'invalid_signature');
        $event=json_decode($raw,true); $eventId=(string)($event['token']??''); $type=(string)($event['type']??'');
        if($eventId==='') Api::ok(['received'=>true]);
        try { $this->db->prepare('INSERT INTO webhook_events(event_token,event_type) VALUES(?,?)')->execute([$eventId,$type]); }
        catch(\PDOException $e){if($e->getCode()==='23000')Api::ok(['received'=>true,'duplicate'=>true]);throw $e;}
        $value=$event['data']['tracker']??''; $tracker=is_array($value)?(string)($value['token']??''):(string)$value;
        if($type==='payment.succeeded'&&$tracker!=='') $this->db->prepare("UPDATE transactions SET escrow_status='held' WHERE gateway_ref_no=? AND escrow_status='pending'")->execute([$tracker]);
        Api::ok(['received'=>true]);
    }
    public function status(array $p): never {
        $u=Auth::user(); $q=$this->db->prepare("SELECT t.escrow_status,g.client_id FROM transactions t JOIN gigs g ON g.id=t.gig_id WHERE t.gateway_ref_no=?");$q->execute([(string)$p['tracker']]);$r=$q->fetch();
        if(!$r||(int)$r['client_id']!==$u['id']) Api::fail('Payment not found.',404);
        Api::ok(['status'=>$r['escrow_status']]);
    }
}
