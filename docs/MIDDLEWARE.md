# Middleware

Middleware is a class implementing App\Core\Middleware\MiddlewareInterface. The same contract is used for pre- and post-processing.

## Discovery

Place files in Middleware/PreProcessing or Middleware/PostProcessing. Their namespaces mirror the directories. Use a class name matching the filename and a lowercase .php extension. Nested directories are scanned recursively in descending filename order at each level. Dot entries, hidden files, symbolic links and non-PHP files are ignored. Missing directories mean empty stages; failed scans throw an exception.

Every discovered PHP file is treated as a middleware candidate, so do not place unrelated helper classes in those directories. Each candidate must implement MiddlewareInterface and be constructible without arguments when its continuation is reached.

## Request contract

The dispatcher supplies these keys:

| Key | Initial value |
| --- | --- |
| method | Normalized HTTP verb |
| uri | Original path supplied to Dispatcher |
| parameters | Decoded positional route argument list |

The PHPDoc contract is array<array-key, mixed>. Middleware can add metadata and change parameters. Changing method or uri does not re-resolve the already selected event and handler. The event invocation checks that parameters remains an array and that its count matches the reflected method.

## Continuations

Each middleware receives the request and a callable next. The callable takes a request array and returns mixed. Call next once for normal processing; return its value to preserve the downstream result. Returning without calling next short-circuits the remaining chain.

```php
<?php

namespace App\Middleware\PreProcessing;

use App\Core\Middleware\MiddlewareInterface;

final class Example implements MiddlewareInterface
{
    /**
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $next
     */
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Add application metadata without changing route resolution.
        $request['processed'] = true;

        // Preserve the result of the downstream event and middleware.

        return $next($request);
    }
}
```

A pre middleware may set a status such as 403, echo a safe response and return without calling next. Post middleware starts after the event returns, not after the HTTP response is sent. Its terminal continuation returns the captured event result. It can inspect or replace that value; this does not automatically replace the emitted HTTP body.

## Order

For pre classes ZFirst and AGroup/Inner, followed by post class After, the tested order is:

```text
ZFirst enter
  Inner enter
    Event
    After
  Inner exit
ZFirst exit
```

The pipeline discovers post classes, builds the pre chain, and lazily constructs classes during invocation. It reverses the discovered list when wrapping callbacks to preserve its execution order.

Routing errors 400 (malformed path), 404, missing-class 500 and 405 occur before the pipeline. Invalid parameter counts are checked inside the event continuation. Post middleware does not run if pre middleware short-circuits before the event or the event throws. Use try/finally in middleware if cleanup must occur on exceptions.
