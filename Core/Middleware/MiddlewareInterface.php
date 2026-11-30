<?php

namespace App\Core\Middleware;

/** Contract shared by all middleware invoked through the continuation pipeline. */
interface MiddlewareInterface
{
    /**
     * Process the request, optionally invoke the continuation, and return the resulting value.
     *
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $next
     */
    public function handle(array $request, callable $next): mixed;
}
