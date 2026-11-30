<?php

namespace App\Core\EventInterface;

/** Optional event contract for a GET handler without positional arguments. */
interface iGet
{
    /** Handle a GET request with no required positional arguments and no return value. */
    public function get(): void;
}
