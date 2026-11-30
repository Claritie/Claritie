<?php

namespace App\Events\Spec;

class Nested
{
    public function get(mixed ...$parameters): void
    {
        echo 'parent:' . implode('|', $parameters);
    }
}
