<?php

namespace App\Core\EventInterface;

/** Optional event contract for a variadic POST handler. */
interface iPost
{
    /** Handle POST with zero or more positional arguments and no return value. */
    public function post(mixed ...$parameters): void;
}
