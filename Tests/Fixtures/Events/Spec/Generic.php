<?php

namespace App\Events\Spec;

use App\Core\EventInterface\iHandle;

class Generic implements iHandle
{
    #[\Override]
    public function handle(mixed ...$parameters): void
    {
        echo implode('|', $parameters);
    }

    public function get(): void
    {
        echo 'specific';
    }
}
