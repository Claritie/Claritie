<?php

namespace App\Core\Middleware;

interface MiddlewareInterface
{
    /**
     * @param array<string, mixed> $request
     * @param callable(array<string, mixed>): mixed $next
     */
    public function handle(array $request, callable $next): mixed;
}
