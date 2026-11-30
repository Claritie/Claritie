<?php

namespace App\Events\Spec;

// Exercise longest-prefix routing by providing a fallback parent event.
class Nested
{
    /** Expose trailing route arguments when no deeper event file is found. */
    public function get(mixed ...$parameters): void
    {
        // Prefix output so the parent event can be distinguished from its nested child.
        echo 'parent:'.implode('|', $parameters);
    }
}
