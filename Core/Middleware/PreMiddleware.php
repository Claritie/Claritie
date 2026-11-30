<?php

namespace App\Core\Middleware;

// Provide the pre-processing discovery entry point for the pipeline.
trait PreMiddleware
{
    // Reuse the shared recursive scanner.
    use AbstractMiddleware;

    // List middleware classes that execute before the event.
    /** @return list<string> */
    public function preMiddleware(): array
    {
        // Discover classes using the pre-processing directory and matching namespace.

        return $this->scanDirectory('/Middleware/PreProcessing', 'App\Middleware\PreProcessing\\');
    }
}
