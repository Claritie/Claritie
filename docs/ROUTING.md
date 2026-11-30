# Routing and events

## Path-to-class resolution

Routes are case-sensitive at the filesystem level. The final event segment has its first character capitalized. At least two segments are required. The dispatcher tries the longest path prefix first; any remaining decoded segments become positional method arguments.

| Request path | Candidate event | Arguments |
| --- | --- | --- |
| /Example/Index | Events/Example/Index.php | none |
| /Orders/Show/42 | Events/Orders/Show.php (if present) | 42 |
| /Admin/Orders/Show/42 | Events/Admin/Orders/Show.php (if present) | 42 |
| /Spec/Nested/missing/first | Events/Spec/Nested.php (fixture fallback) | missing, first |

The dispatcher builds an App namespace from directory names. A matching file is loaded once. If it declares the wrong class or an abstract class, the result is 500 rather than fallback to a shorter prefix.

## Validation

The URI must be a string with one leading slash. Outer slashes are trimmed; empty internal segments, dot traversal, malformed percent escapes, decoded slash/backslash and ASCII control characters are rejected. Segments are decoded exactly once with raw URL decoding (a literal plus remains a plus). Candidate class path segments must be PHP identifiers. Argument segments need not be identifiers.

The front controller strips the query string. Read query fields through PHP's `$_GET` and validate them separately. Use normal PHP request APIs for bodies and uploads. The dispatcher does not validate application data, convert JSON, or enforce authorization.

## Handler selection

Supported HTTP methods: GET, HEAD, POST, PUT, PATCH, DELETE, OPTIONS. Verbs are case-normalized. The selected method must be public and non-static.

Priority:
1. Explicit lowercase verb method.
2. HEAD falls back to GET.
3. A class implementing iHandle can fall back to handle for a supported verb.
4. Otherwise return 405 and advertise available methods in Allow (when headers are writable).

| Interface | Contract |
| --- | --- |
| iGet | get(): void |
| iPost | post(mixed ...$parameters): void |
| iHandle | handle(mixed ...$parameters): void |

Interfaces are optional for ordinary verb-specific methods; iHandle is required for generic fallback. A GET event with required positional parameters should not implement iGet. PHP checks types at invocation; the dispatcher checks argument counts, not application-specific parameter values.

Example POST event, saved as Events/Orders/Save.php:

```php
<?php

namespace App\Events\Orders;

use App\Core\EventInterface\iPost;

final class Save implements iPost
{
    // Demonstrate variadic argument delivery, not actual persistence.
    #[\Override]
    public function post(mixed ...$parameters): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($parameters, JSON_THROW_ON_ERROR);
    }
}
```

A request to POST /Orders/Save/42 returns a JSON array containing the string 42.

## Status behavior

| Status | Framework cause |
| --- | --- |
| 200 | Default at start of dispatch; application may override |
| 400 | Invalid route or invalid argument array/count |
| 404 | No matching event file |
| 405 | No permitted method, with Allow header where possible |
| 500 | Missing/non-instantiable class or exception at HTTP boundary |

An application can set other statuses through standard PHP APIs. A constructor or method throwing an exception is handled by the HTTP controller; direct calls to Dispatcher may propagate it. HEAD body suppression occurs only at the HTTP entry point, not in direct dispatcher calls.
