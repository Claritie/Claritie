<?php

namespace App\Middleware\PreProcessing;

use App\Core\Middleware\MiddlewareInterface;

// Provide the first pre-processing fixture in descending discovery order.
class ZFirst implements MiddlewareInterface
{
    // Exercise normal continuation, request rewriting and early rejection.
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Record that this middleware is the first stage entered.
        $GLOBALS['claritieTrace'][] = 'pre first';

        // Recognize the test-only stop parameter and short-circuit before the event.
        if ($request['parameters'] === ['stop'])
        {
            http_response_code(403);
            echo 'blocked';
            // Return a distinct result without calling any subsequent middleware.

            return 'blocked';
        }

        // Recognize the rewrite scenario and substitute the route parameter before dispatch.
        if ($request['parameters'] === ['rewrite']) $request['parameters'] = ['rewritten'];

        // Call the downstream chain and capture its returned value.
        $response = $next($request);
        // Record unwinding of the pre middleware after downstream execution completes.
        $GLOBALS['claritieTrace'][] = 'pre first return';
        // Propagate the downstream value unchanged to the original caller.

        return $response;
    }
}
