<?php

namespace App\Core\EventInterface;

// Define the variadic POST event contract.
interface iPost
{
    // Accept all positional route parameters and emit the response without returning a value.
    public function post(mixed ...$parameters): void;
}
