<?php

namespace App\Core\Middleware;

trait PostMiddleware
{
    use AbstractMiddleware;

    /** @return list<string> */
    public function postMiddleware(): array
    {

        return $this->scanDirectory('/Middleware/PostProcessing', 'App\Middleware\PostProcessing\\');
    }
}
