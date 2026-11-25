<?php
declare(strict_types=1);
namespace App\Models;
final class CreativeDesignGig extends MicroGig {
    public function calculatePayout(float $feePercent): float { return round($this->budget*(1-$feePercent/100),2); }
    public function validateDeliverable(array $submission): bool { return !empty($submission['watermark_applied']); }
}
