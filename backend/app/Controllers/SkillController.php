<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,DatabaseConnection};
use App\Services\SkillBadgeService;
final class SkillController {
    public function submit(): never {
        $u=Auth::requireRole('teen'); $scoreService=new SkillBadgeService(); $score=$scoreService->score(Api::body()['answers']??[]); $pass=$scoreService->passed($score);
        if($pass) { $db=DatabaseConnection::getInstance()->getConnection(); $db->prepare("INSERT INTO skill_badges(teen_id,badge_name,score) VALUES(?,'Verified Creative Designer',?) ON DUPLICATE KEY UPDATE score=GREATEST(score,VALUES(score))")->execute([$u['id'],$score]); }
        Api::ok(['score'=>$score,'passed'=>$pass,'message'=>$pass?'Badge earned!':'Score above 80% to earn the badge.']);
    }
}
