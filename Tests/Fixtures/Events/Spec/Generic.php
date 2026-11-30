<?php

namespace App\Events\Spec;

use App\Core\EventInterface\iHandle;

// Exercise explicit verb precedence and the iHandle generic fallback.
class Generic implements iHandle
{
    /** Join variadic route arguments to make their ordering observable. */
    #[\Override]
    public function handle(mixed ...$parameters): void
    {
        // Expose the argument sequence in a deterministic fixture response.
        echo implode('|', $parameters);
    }

    /** Emit a distinct body so tests can prove GET takes precedence over the generic handler. */
    public function get(): void
    {
        // Distinguish the explicit GET path from generic fallback.
        echo 'specific';
    }
}
