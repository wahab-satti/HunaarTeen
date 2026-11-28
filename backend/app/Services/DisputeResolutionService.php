<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Api,Config};
use App\Models\{CreativeDesignGig,TechTutoringGig};
use PDO;
final class DisputeResolutionService {
    public function __construct(private PDO $db) {}
    public function resolve(int $gigId,string $action): void {
        if(!in_array($action,['release','refund'],true)) Api::fail('Choose release or refund.');
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT g.status,g.gig_type,g.budget,t.escrow_status FROM gigs g JOIN transactions t ON t.gig_id=g.id WHERE g.id=? FOR UPDATE');$q->execute([$gigId]);$r=$q->fetch();
            if(!$r||$r['status']!=='disputed'||$r['escrow_status']!=='held')Api::fail('This dispute is not ready for resolution.',409);
            if($action==='release'){
                $amount=(float)$r['budget'];$feePercent=(float)Config::get('PLATFORM_FEE_PERCENT','5');
                $gig=$r['gig_type']==='tutoring'?new TechTutoringGig($amount,1):new CreativeDesignGig($amount);
                $payout=$gig->calculatePayout($feePercent);
                $this->db->prepare("UPDATE transactions SET escrow_status='released',platform_fee=?,payout_amount=? WHERE gig_id=?")->execute([round($amount-$payout,2),$payout,$gigId]);
                $this->db->prepare("UPDATE gigs SET status='completed' WHERE id=?")->execute([$gigId]);
            } else {
                $this->db->prepare("UPDATE transactions SET escrow_status='refunded' WHERE gig_id=?")->execute([$gigId]);
                $this->db->prepare("UPDATE gigs SET status='cancelled' WHERE id=?")->execute([$gigId]);
            }
            $this->db->commit();
        } catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
