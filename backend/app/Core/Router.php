<?php
declare(strict_types=1);
namespace App\Core;
final class Router {
    private array $routes=[];
    public function add(string $method,string $pattern,callable $handler): void {
        $re=preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',fn($m)=>'(?P<'.$m[1].'>[^/]+)',$pattern);
        $this->routes[]=[$method,'#^'.$re.'$#',$handler];
    }
    public function dispatch(string $method,string $path): void {
        foreach($this->routes as [$v,$re,$handler]) { if($v===$method&&preg_match($re,$path,$m)) { $handler(array_filter($m,'is_string',ARRAY_FILTER_USE_KEY)); return; } }
        Api::fail('Route not found.',404,'not_found');
    }
}
