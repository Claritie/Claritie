<?php

namespace App\Core\EventInterface;

interface iGet
{
    /** Handle a GET request with no required positional arguments and no return value. */
    public function get(): void;
}
