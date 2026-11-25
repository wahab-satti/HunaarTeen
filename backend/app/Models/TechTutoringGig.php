<?php
declare(strict_types=1);
namespace App\Models;
final class TechTutoringGig extends MicroGig {
    public function __construct(float $ratePerMinute,private int $verifiedMinutes) { parent::__construct($ratePerMinute*$verifiedMinutes); }
    public function calculatePayout(float $feePercent): float { return round($this->budget*(1-$feePercent/100),2); }
    public function validateDeliverable(array $submission): bool { return $this->verifiedMinutes>0; }
}
