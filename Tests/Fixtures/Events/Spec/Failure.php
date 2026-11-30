<?php

namespace App\Events\Spec;

// Exercise the HTTP boundary's handling of an event that emits partial output and then fails.
class Failure
{
    /** Emit sensitive partial output and throw so the front controller must discard the buffer. */
    public function get(): void
    {
        // Simulate an event that has already started writing a body.
        echo 'partial sensitive output';
        // Trigger a server failure whose internal message must never reach the client.

        throw new \RuntimeException('private exception');
    }
}
