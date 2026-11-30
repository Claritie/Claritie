<?php

namespace App\Events\Spec\Nested;

class Show
{
    public function get($first, $second = 'default')
    {
        echo "$first:$second";

        return 'event result';
    }
}
