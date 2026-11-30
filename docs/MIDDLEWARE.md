# Middleware

[Documentation home](README.md)

## Discovery

Create a PHP class in Middleware/PreProcessing or Middleware/PostProcessing. Mirror the path in App\\Middleware\\PreProcessing or App\\Middleware\\PostProcessing. The lowercase .php suffix and class name must match. Nested folders map to nested namespaces. Directory entries are scanned in descending order, recursing when each directory is encountered. Hidden entries, non-PHP files and symlinks are skipped. Missing directories are valid; unreadable scans throw.

## Contract

```php
public function handle(array $request, callable $next): mixed
```

The request is an array containing method, uri and parameters during normal dispatch. Pipeline also accepts generic array-key/mixed requests for direct use. A continuation accepts an array and returns mixed. No response object is imposed. The initial parameter list contains decoded strings. A pre middleware may add arbitrary request metadata or replace parameters, but changing method or uri does not re-resolve the event or selected method. Route selection has already happened. Use the actual request fields for the appropriate application checks, and validate the shape of rewritten values before continuing.

Example hypothetical pre handler in Middleware/PreProcessing/Trace.php:

```php
<?php

namespace App\Middleware\PreProcessing;

use App\Core\Middleware\MiddlewareInterface;

final class Trace implements MiddlewareInterface
{
    /**
     * Record processing without modifying the request.
     *
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $next
     */
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Record entry before handing control to the downstream continuation.
        error_log('Trace middleware');

        // Preserve the downstream result.

        return $next($request);
    }
}
```

Pre handlers may modify the request and call next with that modified array, or emit a response and return without calling next. Post handlers execute after the event returns; call next to retrieve the captured result. They can change the returned value but cannot retroactively replace already-emitted output without deliberate buffering.

## Order

For discovered pre handlers ZFirst and AGroup/Inner and post handler After, the fixture trace is:

```text
pre first
pre nested
event
post
pre first return
```

Pipeline wraps each stage in reverse discovery order so invocation follows discovery order. Post discovery happens before pre invocation; post execution happens after the event. An early pre return or event exception skips post execution. Invalid route/method errors occur before the pipeline. Invalid argument counts are handled within the pipeline and their null result can reach post middleware.

## Constraints

Every PHP file discovered inside a middleware directory is treated as a candidate; keep unrelated helper classes elsewhere. Middleware must implement the interface and be constructible without arguments. Keep authorization checks in application middleware or events, validate input before trusting it, and do not assume all route errors pass through middleware. Existing implementations must declare a compatible mixed return type.
