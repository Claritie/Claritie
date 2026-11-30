<?php

namespace App\Core\Middleware;

trait PostMiddleware
{
    use AbstractMiddleware;

    /**
     * Return the ordered list of discoverable post-processing middleware class names.
     *
     * @return list<string>
     */
    public function postMiddleware(): array
    {
        // Discover the post-processing classes under their corresponding App namespace.

        return $this->scanDirectory('/Middleware/PostProcessing', 'App\Middleware\PostProcessing\\');
    }
}
