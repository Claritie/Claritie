<?php

namespace App\Events\Spec;

use App\Core\EventInterface\iGet;
use App\Core\EventInterface\iPost;

// Exercise valid GET/POST handlers alongside methods that must never be exposed.
class Probe implements iGet, iPost
{
    // Implement a GET event that records its position in middleware execution order.
    #[\Override]
    public function get(): void
    {
        // Append the event marker so the test can assert the exact pre/event/post sequence.
        $GLOBALS['claritieTrace'][] = 'event';
        echo 'GET';
    }

    // Implement variadic POST and serialize the arguments so their decoding and order are observable.
    #[\Override]
    public function post(mixed ...$parameters): void
    {
        echo json_encode($parameters, JSON_THROW_ON_ERROR);
    }

    // Provide a private method that must not be callable through DELETE.
    private function delete(): void
    {
        echo 'private';
    }

    // Provide a public helper that must not become a route because it is not an allowed HTTP verb.
    public function helper(): void
    {
        echo 'helper';
    }

    // Provide a static method that must not be callable through PUT.
    public static function put(): void
    {
        echo 'static';
    }
}
