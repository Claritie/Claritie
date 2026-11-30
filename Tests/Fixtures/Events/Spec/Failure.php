<?php

namespace App\Events\Spec;

// Simulate an event that fails after producing partial output.
class Failure
{
    // Exercise the exception boundary and output-buffer cleanup.
    public function get(): void
    {
        // Write a recognizable body fragment that must never appear in the sanitized response.
        echo 'partial sensitive output';
        // Raise a private diagnostic that should be logged but not returned to the client.

        throw new \RuntimeException('private exception');
    }
}
