<?php
declare(strict_types=1);
namespace App\Models;
final class GuardianApprover extends BaseUser {
    public function __construct(int $id,string $name,string $email,public string $walletNumber) { parent::__construct($id,$name,$email,'parent'); }
}
