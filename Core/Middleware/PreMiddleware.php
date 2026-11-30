<?php

namespace App\Core\Middleware;

trait PreMiddleware
{
    use AbstractMiddleware;

    /**
     * Return the ordered list of discoverable pre-processing middleware class names.
     *
     * @return list<string>
     */
    public function preMiddleware(): array
    {
        // Discover the pre-processing classes under their corresponding App namespace.

        return $this->scanDirectory('/Middleware/PreProcessing', 'App\Middleware\PreProcessing\\');
    }
}
