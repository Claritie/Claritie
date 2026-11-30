<?php

namespace App\Events\Spec\Nested;

// Provide a more specific nested event with required and optional arguments.
class Show
{
    // Echo both arguments and return an independent value to test optional arity and result propagation.
    public function get($first, $second = 'default')
    {
        echo "$first:$second";
        // Return a distinct value to prove the response body and handler result are separate.

        return 'event result';
    }
}
