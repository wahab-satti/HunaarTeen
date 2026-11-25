<?php
declare(strict_types=1);
namespace App\Models;
abstract class BaseUser {
    public function __construct(protected int $id,protected string $name,protected string $email,protected string $role) {}
    public function getId(): int { return $this->id; }
    public function getRole(): string { return $this->role; }
    public static function hashPassword(string $p): string { return password_hash($p,PASSWORD_DEFAULT); }
    public static function verifyPassword(string $p,string $h): bool { return password_verify($p,$h); }
}
