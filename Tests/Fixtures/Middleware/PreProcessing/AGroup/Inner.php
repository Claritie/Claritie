<?php

namespace App\Middleware\PreProcessing\AGroup;

use App\Core\Middleware\MiddlewareInterface;

// Nested middleware fixture proving recursive discovery and ordering.
class Inner implements MiddlewareInterface
{
    /** Record the nested pre-processing stage and delegate to the next layer. */
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Append the nested trace marker before invoking the next handler.
        $GLOBALS['claritieTrace'][] = 'pre nested';
        // Preserve the downstream result.

        return $next($request);
    }
}
