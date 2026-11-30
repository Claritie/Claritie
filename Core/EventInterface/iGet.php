<?php

namespace App\Core\EventInterface;

// Define the zero-argument GET event contract.
interface iGet
{
    // Handle GET without returning a value; write the response using normal PHP output APIs.
    public function get(): void;
}
