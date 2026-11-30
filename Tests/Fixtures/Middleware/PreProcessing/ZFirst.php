<?php

namespace App\Middleware\PreProcessing;

use App\Core\Middleware\MiddlewareInterface;

class ZFirst implements MiddlewareInterface
{
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        $GLOBALS['claritieTrace'][] = 'pre first';

        if ($request['parameters'] === ['stop'])
        {
            http_response_code(403);
            echo 'blocked';

            return 'blocked';
        }

        if ($request['parameters'] === ['rewrite']) $request['parameters'] = ['rewritten'];

        $response = $next($request);
        $GLOBALS['claritieTrace'][] = 'pre first return';

        return $response;
    }
}
