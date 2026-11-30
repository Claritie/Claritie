<?php

namespace App\Events\Spec;

// Provide a parent event for longest-prefix fallback tests.
class Nested
{
    // Expose remaining positional arguments with a parent marker to distinguish it from the nested event.
    public function get(mixed ...$parameters): void
    {
        echo 'parent:'.implode('|', $parameters);
    }
}
