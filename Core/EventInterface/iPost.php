<?php

namespace App\Core\EventInterface;

interface iPost
{
    /** Handle POST with zero or more positional arguments and no return value. */
    public function post(mixed ...$parameters): void;
}
