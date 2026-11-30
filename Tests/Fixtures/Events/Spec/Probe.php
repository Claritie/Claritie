<?php

namespace App\Events\Spec;

use App\Core\EventInterface\iGet;
use App\Core\EventInterface\iPost;

// Exercise verb contracts, trace order, argument decoding and inaccessible methods.
class Probe implements iGet, iPost
{
    /** Record event execution and emit a deterministic GET response. */
    #[\Override]
    public function get(): void
    {
        // Record event execution in the shared fixture trace.
        $GLOBALS['claritieTrace'][] = 'event';
        // Emit a stable response for GET and HEAD-fallback checks.
        echo 'GET';
    }

    /** Serialize every decoded positional argument as JSON. */
    #[\Override]
    public function post(mixed ...$parameters): void
    {
        // Expose exact decoded values, including literal plus signs and empty argument lists.
        echo json_encode($parameters, JSON_THROW_ON_ERROR);
    }

    /** Private method intentionally rejected by dispatcher visibility checks. */
    private function delete(): void
    {
        echo 'private';
    }

    /** Public non-HTTP helper intentionally rejected by the method allowlist. */
    public function helper(): void
    {
        echo 'helper';
    }

    /** Static method intentionally rejected by the instance-method check. */
    public static function put(): void
    {
        echo 'static';
    }
}
