<?php

namespace App\Events\Spec;

class Failure
{
    public function get(): void
    {
        echo 'partial sensitive output';

        throw new \RuntimeException('private exception');
    }
}
