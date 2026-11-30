<?php

namespace App\Events\Spec;

// Provide an intentionally non-instantiable event to verify the dispatcher's 500 path.
abstract class AbstractEvent
{
    // Declare an otherwise valid GET method so only abstractness prevents dispatch.
    public function get(): void
    {
    }
}
