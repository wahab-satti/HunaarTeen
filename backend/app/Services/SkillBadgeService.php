<?php
declare(strict_types=1);
namespace App\Services;
final class SkillBadgeService {
    private const ANSWERS=['1'=>'a','2'=>'b','3'=>'c','4'=>'a','5'=>'b'];
    public function score(array $answers): int { $correct=0; foreach(self::ANSWERS as $k=>$v) if(($answers[$k]??null)===$v) $correct++; return (int)round(100*$correct/count(self::ANSWERS)); }
    public function passed(int $score): bool { return $score>80; }
}
