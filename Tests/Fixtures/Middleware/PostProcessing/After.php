<?php

namespace App\Middleware\PostProcessing;

use App\Core\Middleware\MiddlewareInterface;

class After implements MiddlewareInterface
{
    public function handle($request, $next)
    {
        $GLOBALS['claritieTrace'][] = 'post';

        return $next($request);
    }
}
