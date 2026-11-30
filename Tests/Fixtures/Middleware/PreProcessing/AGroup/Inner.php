<?php

namespace App\Middleware\PreProcessing\AGroup;

use App\Core\Middleware\MiddlewareInterface;

// Provide a nested pre-processing fixture to verify recursive discovery.
class Inner implements MiddlewareInterface
{
    // Record entry into the nested middleware and continue the chain.
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Append a distinct nested-pre marker for deterministic order assertions.
        $GLOBALS['claritieTrace'][] = 'pre nested';
        // Forward the request unchanged and propagate the downstream result.

        return $next($request);
    }
}
