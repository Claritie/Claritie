<?php

namespace App\Core\EventInterface;

interface iHandle
{
    /** Handle an allowed HTTP verb through the generic variadic fallback. */
    public function handle(mixed ...$parameters): void;
}
