# Routing and events

[Documentation home](README.md)

## File-based routing

| Request | Expected file | Handler |
| --- | --- | --- |
| GET /Example/Index | Events/Example/Index.php | get() |
| POST /Orders/Save/42 | Events/Orders/Save.php | post('42') |
| GET /Admin/Orders/Show/42 | Events/Admin/Orders/Show.php | get('42') |

Only the first is bundled. The dispatcher tries the longest path first, then progressively shorter candidates. For /Admin/Orders/Show/42 it first rejects the numeric class segment, then checks Show.php. If a parent file matches, remaining decoded segments become arguments. A matching file with an invalid class produces 500 rather than falling back.

Directories retain their case; the final class segment uses ucfirst. The matching namespace is App\\Events followed by directory names. Candidate class/directory segments must be PHP identifiers. Query strings are stripped by the front controller, not parsed by Dispatcher::handle.

## Method selection

1. Allow only GET, HEAD, POST, PUT, PATCH, DELETE and OPTIONS.
2. Prefer the corresponding lowercase public instance method.
3. For HEAD, try get if head is absent.
4. For a class implementing iHandle, use public instance handle as fallback.
5. Otherwise emit 405 with the computed Allow header when headers are writable.

Private, static, magic and unrelated helper methods are not exposed. The dispatcher does not automatically implement OPTIONS, CORS or REST semantics.

| Interface | Contract |
| --- | --- |
| iGet | get(): void |
| iPost | post(mixed ...$parameters): void |
| iHandle | handle(mixed ...$parameters): void |

Events can instead define custom handler signatures; optional arguments and variadics are supported. Construction uses a zero-argument constructor, and invocation uses positional arguments. Use application validation for domain-specific types and values.

## Example: a parameterized event

Create Events/Orders/Show.php for a hypothetical order lookup. This handler does not implement iGet because it requires a positional argument.

```php
<?php

namespace App\Events\Orders;

final class Show
{
    /** Demonstrate a required route argument and a JSON response. */
    public function get(string $id): void
    {
        // Use the example identifier to show how route values reach event methods.
        $order = ['id' => $id];

        // Set the response type explicitly because dispatch does not serialize results.
        header('Content-Type: application/json');
        echo json_encode($order, JSON_THROW_ON_ERROR);
    }
}
```

A GET to /Orders/Show/42 emits a JSON object with the string identifier 42. A missing argument yields 400 before the handler executes. This example does not retrieve a database record or authorize access; real application code must do both where appropriate.

## Path validation and arguments

The path must be a string starting with one slash, with at least two segments. Leading/trailing slashes are trimmed; internal empty segments are rejected. Percent escapes must be well formed; segments are decoded once with rawurldecode, which preserves literal plus signs. Empty segments, dot/dot-dot segments, decoded slash/backslash and ASCII control characters are rejected. Middleware can rewrite the parameter array; reflection checks required argument count and the maximum for non-variadic handlers.

## Responses

| Status | Meaning |
| --- | --- |
| 200 | Default at dispatcher entry; handlers may change it |
| 400 | Malformed path or invalid parameter collection/count |
| 404 | No matching event file |
| 405 | No permitted method |
| 500 | Invalid event class or unhandled startup/event error |

Use echo, header and http_response_code for responses. Event return values are not automatically serialized or emitted. Query parameters and request bodies use PHP's normal request APIs. HEAD output is discarded by the HTTP controller; direct calls to Dispatcher::handle do not remove it. Route errors use plain text and avoid internal paths.
