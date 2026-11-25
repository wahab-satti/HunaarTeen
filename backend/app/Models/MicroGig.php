<?php
declare(strict_types=1);
namespace App\Models;
abstract class MicroGig {
    public function __construct(protected float $budget,protected string $status='open') {}
    abstract public function calculatePayout(float $feePercent): float;
    abstract public function validateDeliverable(array $submission): bool;
}
