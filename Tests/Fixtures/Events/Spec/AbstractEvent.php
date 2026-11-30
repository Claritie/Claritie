<?php

namespace App\Events\Spec;

// Deliberately abstract event; dispatch must reject it without trying to instantiate it.
abstract class AbstractEvent
{
    /** Provide a nominal GET method while leaving the enclosing class uninstantiable. */
    public function get(): void
    {
    }
}
