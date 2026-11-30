<?php

namespace App\Middleware\PostProcessing;

use App\Core\Middleware\MiddlewareInterface;

// Mark post-processing execution in the fixture trace.
class After implements MiddlewareInterface
{
    /** Record the post stage and forward the request to its continuation. */
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Append the post-processing marker after event execution.
        $GLOBALS['claritieTrace'][] = 'post';
        // Propagate the event result through the post-processing layer.

        return $next($request);
    }
}
