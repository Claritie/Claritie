<?php

namespace App\Core\EventInterface;

/** Opt-in contract for generic handling of allowed HTTP verbs. */
interface iHandle
{
    /** Handle an allowed HTTP verb through the generic variadic fallback. */
    public function handle(mixed ...$parameters): void;
}
