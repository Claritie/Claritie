<?php

namespace App\Core\Middleware;

interface MiddlewareInterface
{
    /**
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $next
     */
    public function handle(array $request, callable $next): mixed;
}
