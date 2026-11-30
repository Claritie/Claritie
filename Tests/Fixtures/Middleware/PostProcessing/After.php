<?php

namespace App\Middleware\PostProcessing;

use App\Core\Middleware\MiddlewareInterface;

// Provide a post-processing fixture that records its position after the event.
class After implements MiddlewareInterface
{
    // Record the post stage and forward the existing request to its terminal continuation.
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Record the post marker for ordering assertions.
        $GLOBALS['claritieTrace'][] = 'post';
        // Propagate the event result without changing it.

        return $next($request);
    }
}
