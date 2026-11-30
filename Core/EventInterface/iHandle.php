<?php

namespace App\Core\EventInterface;

// Opt an event into the generic fallback for supported HTTP methods.
interface iHandle
{
    // Handle arbitrary positional route parameters when no explicit verb handler is selected.
    public function handle(mixed ...$parameters): void;
}
