<?php

namespace App\Middleware\PreProcessing;

use App\Core\Middleware\MiddlewareInterface;

// First pre-processing fixture demonstrating ordering, short-circuiting and argument rewriting.
class ZFirst implements MiddlewareInterface
{
    /** Mark entry, optionally stop or rewrite dispatch, then record the unwind of the continuation. */
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Record that the outer pre-processing layer ran first.
        $GLOBALS['claritieTrace'][] = 'pre first';

        // Use a known fixture argument to simulate middleware denying a request.
        if ($request['parameters'] === ['stop'])
        {
            // Return a forbidden status to distinguish the short circuit from normal dispatch.
            http_response_code(403);
            // Emit a deterministic blocked response body.
            echo 'blocked';
            // Stop before the nested middleware, event and post-processing stages.

            return 'blocked';
        }

        // Replace positional arguments to prove the dispatcher consumes the modified request.
        if ($request['parameters'] === ['rewrite']) $request['parameters'] = ['rewritten'];

        // Capture the continuation's result before recording the unwind marker.
        $response = $next($request);
        // Record the outer middleware's completion after downstream execution.
        $GLOBALS['claritieTrace'][] = 'pre first return';
        // Preserve the downstream result.

        return $response;
    }
}
