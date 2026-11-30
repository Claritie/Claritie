<?php

namespace App\Events\Spec\Nested;

// Exercise nested routing, required and optional arguments, and non-void results.
class Show
{
    /** Emit the supplied/default arguments and return a separate result for direct dispatch assertions. */
    public function get($first, $second = 'default')
    {
        // Expose both effective arguments in the body.
        echo "$first:$second";
        // Provide a distinct result for the dispatcher and middleware chain.

        return 'event result';
    }
}
