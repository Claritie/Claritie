<?php

namespace App\Middleware\PreProcessing\AGroup;

use App\Core\Middleware\MiddlewareInterface;

class Inner implements MiddlewareInterface
{
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        $GLOBALS['claritieTrace'][] = 'pre nested';

        return $next($request);
    }
}
