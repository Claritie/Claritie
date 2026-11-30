<?php

namespace App\Middleware\PostProcessing;

use App\Core\Middleware\MiddlewareInterface;

class After implements MiddlewareInterface
{
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        $GLOBALS['claritieTrace'][] = 'post';

        return $next($request);
    }
}
