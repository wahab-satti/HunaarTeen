<?php
declare(strict_types=1);
namespace App\Core;
final class AuthMiddleware {
    public static function requireAuthenticated(): array { return Auth::user(); }
    public static function requireRoles(string ...$roles): array { return Auth::requireRole(...$roles); }
}
