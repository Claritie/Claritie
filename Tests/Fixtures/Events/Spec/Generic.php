<?php

namespace App\Events\Spec;

use App\Core\EventInterface\iHandle;

// Exercise the iHandle fallback alongside an explicit GET method.
class Generic implements iHandle
{
    // Join all generic positional arguments so the integration test can verify their order.
    #[\Override]
    public function handle(mixed ...$parameters): void
    {
        echo implode('|', $parameters);
    }

    // Provide a distinct explicit response to prove GET takes precedence over the generic handler.
    public function get(): void
    {
        echo 'specific';
    }
}
