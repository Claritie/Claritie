<?php

namespace App\Core\Middleware;

// Provide the post-processing discovery entry point for the pipeline.
trait PostMiddleware
{
    // Reuse the shared recursive scanner.
    use AbstractMiddleware;

    // List middleware classes that execute after the event returns.
    /** @return list<string> */
    public function postMiddleware(): array
    {
        // Discover classes using the post-processing directory and matching namespace.

        return $this->scanDirectory('/Middleware/PostProcessing', 'App\Middleware\PostProcessing\\');
    }
}
