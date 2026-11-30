<?php

namespace App\Core\Middleware;

// Define the continuation-based contract shared by all discovered middleware.
interface MiddlewareInterface
{
    // Receive the request and a continuation; call it to continue or return a value to short-circuit.
    /**
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $next
     */
    public function handle(array $request, callable $next): mixed;
}
