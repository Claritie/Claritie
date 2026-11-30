<?php

namespace App\Events\Spec;

use App\Core\EventInterface\iGet;
use App\Core\EventInterface\iPost;

class Probe implements iGet, iPost
{
    #[\Override]
    public function get(): void
    {
        $GLOBALS['claritieTrace'][] = 'event';
        echo 'GET';
    }

    #[\Override]
    public function post(mixed ...$parameters): void
    {
        echo json_encode($parameters, JSON_THROW_ON_ERROR);
    }

    private function delete(): void
    {
        echo 'private';
    }

    public function helper(): void
    {
        echo 'helper';
    }

    public static function put(): void
    {
        echo 'static';
    }
}
