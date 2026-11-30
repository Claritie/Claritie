<?php

namespace App\Core;

use App\Core\EventInterface\iHandle;
use App\Core\Middleware\Pipeline;
use ReflectionClass;
use ReflectionMethod;

// Resolve validated HTTP paths to event classes and execute their handlers.
/** @api */
class Dispatcher
{
    // Whitelist the HTTP verbs that may select event methods; arbitrary helpers are never dispatch targets.
    private const array METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    // Dispatch a request, emit HTTP errors when needed and propagate the middleware or event result.
    public static function handle(mixed $method, mixed $uri): mixed
    {
        // Reset the status so repeated dispatches cannot inherit an earlier error.
        http_response_code(200);

        // Validate and decode route segments before performing any filesystem lookup.
        $parts = self::parseRoute($uri);

        // Stop malformed routes before resolving classes or middleware.
        if ($parts === null)
        {
            // Emit the client error and end dispatch without invoking application code.

            return self::error(400, 'Invalid route.');
        }

        // Find the longest existing event prefix and separate its positional arguments.
        $route = self::findEvent($parts);

        // An otherwise valid path with no matching event is a missing resource.
        if ($route === null)
        {
            // Report the missing route without exposing candidate filesystem paths.

            return self::error(404, 'Not found.');
        }

        // Unpack the resolved class name and the remaining decoded path segments.
        [$fqcn, $parameters] = $route;

        // Reject missing or non-instantiable classes even when the expected file exists.
        if (!class_exists($fqcn) || !(new ReflectionClass($fqcn))->isInstantiable())
        {
            // Treat a broken event declaration as a server error, not a missing route.

            return self::error(500, 'Internal server error.');
        }

        // Normalize only string verbs; non-string input must not select a handler.
        $method        = is_string($method) ? strtoupper($method) : '';
        // Resolve a public instance method using explicit verb, HEAD and generic fallback rules.
        $handlerMethod = self::findMethod($fqcn, $method);

        // Reject unsupported verbs before running middleware.
        if ($handlerMethod === null)
        {
            // Compute the Allow header from the same resolver so advertised methods match dispatch behavior.
            $allowed = array_filter(self::METHODS, fn (string $verb): bool => self::findMethod($fqcn, $verb) !== null);

            // Only send headers while PHP can still modify them.
            if (!headers_sent()) header('Allow: '.implode(', ', $allowed));
            // Emit the method error and terminate before event construction.

            return self::error(405, 'Method not allowed.');
        }

        // Package the normalized method, original URI and decoded parameters for middleware.
        $request = [
            'method'     => $method,
            'uri'        => $uri,
            'parameters' => $parameters,
        ];

        // Create a pipeline for the pre-event and post-event stages of this request.
        $pipeline = new Pipeline();
        // Run the pipeline and return its final value; the callback executes only when pre middleware continues.

        return $pipeline->process($request, function (array $request) use ($fqcn, $handlerMethod): mixed
        {
            // Read parameters after middleware has had a chance to rewrite them.
            $parameters = $request['parameters'] ?? null;

            // Reject middleware output that cannot be passed as a positional argument list.
            if (!is_array($parameters))
            {
                // Stop invalid parameter data before reflection or construction.

                return self::error(400, 'Invalid route parameters.');
            }

            // Inspect the selected method's signature to validate the number of supplied arguments.
            $reflection = new ReflectionMethod($fqcn, $handlerMethod);
            // Count the potentially rewritten arguments once for the arity checks.
            $count      = count($parameters);

            // Reject too few required arguments or too many arguments for a non-variadic handler.
            if ($count < $reflection->getNumberOfRequiredParameters() ||
                (!$reflection->isVariadic() && $count > $reflection->getNumberOfParameters()))
            {
                // Report arity mismatch as a client error rather than invoking an incompatible method.

                return self::error(400, 'Invalid route parameters.');
            }

            // Instantiate the already validated class only after request and arity checks pass.
            $instance = (new ReflectionClass($fqcn))->newInstance();
            // Invoke with reindexed positional arguments and propagate the handler's result.

            return $reflection->invokeArgs($instance, array_values($parameters));
        });
    }

    // Parse a path into decoded safe segments, or return null if it is malformed.
    /** @return list<string>|null */
    private static function parseRoute(mixed $uri): ?array
    {
        // Reject values that cannot be interpreted as URL paths.
        if (!is_string($uri))
        {
            // Indicate that no valid path can be parsed.

            return null;
        }

        // Require a single leading slash to reject relative and authority-like paths.
        if (!str_starts_with($uri, '/') || str_starts_with($uri, '//'))
        {
            // Signal a malformed path before splitting it.

            return null;
        }

        // Trim outer separators and split the path without discarding empty internal segments.
        $parts = explode('/', trim($uri, '/'));

        // Require at least one event directory and an event name.
        if (count($parts) < 2)
        {
            // Reject a root or single-segment path.

            return null;
        }

        // Validate and decode each segment in place so the same list becomes the result.
        foreach ($parts as &$part)
        {
            // Reject incomplete or invalid percent escapes before URL decoding.
            if (preg_match('/%(?![0-9a-fA-F]{2})/', $part))
            {
                // Reject the entire path if a single segment has malformed encoding.

                return null;
            }

            // Decode exactly once; preserve literal plus signs rather than treating them as form spaces.
            $part = rawurldecode($part);

            // Reject empty segments, dot traversal, decoded separators and control characters.
            if ($part === '' || $part === '.' || $part === '..' || str_contains($part, '/') ||
                str_contains($part, '\\') || preg_match('/[\x00-\x1f\x7f]/', $part))
            {
                // Reject unsafe segments before they can become paths or handler arguments.

                return null;
            }
        }
        // Break the foreach reference so later assignments cannot mutate the final segment accidentally.
        unset($part);
        // Return the fully validated, decoded segment list.

        return $parts;
    }

    /**
     * @param list<string> $parts
     * @return array{string, list<string>}|null
     */
    // Search for an event file from longest route prefix to shortest, preserving remaining parameters.
    private static function findEvent(array $parts): ?array
    {
        // Try the most specific possible event first and stop at the two-segment minimum.
        for ($length = count($parts); $length >= 2; $length--)
        {
            // Extract this candidate prefix without changing the original parameter list.
            $route = array_slice($parts, 0, $length);

            // Only permit PHP identifier segments in the candidate class path; arbitrary values remain possible arguments.
            if (array_filter($route, fn (string $part): bool => !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $part))) continue;

            // Separate the event filename from its enclosing namespace directories.
            $last = array_pop($route);

            // Guard against an empty candidate before capitalizing its final segment.
            if ($last === null) continue;

            // Capitalize the event's first letter to match the project's filename convention.
            $eventClassName = ucfirst($last);
            // Build the event directory relative to the application root.
            $eventPath      = 'Events/'.implode('/', $route);
            // Resolve the full candidate file path independently of the working directory.
            $fullPath       = __DIR__."/../$eventPath/$eventClassName.php";

            // Continue with a shorter prefix if the candidate is not an existing file.
            if (!is_file($fullPath)) continue;

            // Convert directory separators into namespace separators to form the expected class name.
            $fqcn = 'App\\'.str_replace('/', '\\', $eventPath).'\\'.$eventClassName;

            // Load the event declaration once; the caller will verify its class and instantiability.
            require_once $fullPath;
            // Return the first matching event and all trailing route segments as arguments.

            return [$fqcn, array_slice($parts, $length)];
        }
        // No candidate file matched; let the caller generate a 404.

        return null;
    }

    // Resolve the handler name for a supported HTTP verb, or null when no handler is available.
    /** @param class-string $class */
    private static function findMethod(string $class, string $method): ?string
    {
        // Reject verbs not explicitly allowed, regardless of available class methods.
        if (!in_array($method, self::METHODS, true))
        {
            // Do not expose an arbitrary method name.

            return null;
        }

        // Map the normalized HTTP verb to its conventional lowercase method name.
        $candidate = strtolower($method);

        // Prefer an explicitly implemented verb-specific public instance method.
        if (self::isEventMethod($class, $candidate))
        {
            // Use the exact method selected by the HTTP verb.

            return $candidate;
        }
        // Use GET for HEAD only when no explicit HEAD handler was selected.
        if ($method === 'HEAD' && self::isEventMethod($class, 'get'))
        {
            // Let the front controller suppress the GET response body for HEAD.

            return 'get';
        }
        // Allow a generic handler only for classes that intentionally implement iHandle.
        if (is_subclass_of($class, iHandle::class) && self::isEventMethod($class, 'handle'))
        {
            // Select the declared generic fallback for this supported verb.

            return 'handle';
        }
        // No permitted handler is available for this method.

        return null;
    }

    // Determine whether a named method is an eligible public instance handler.
    /** @param class-string $class */
    private static function isEventMethod(string $class, string $method): bool
    {
        // Reject missing methods without constructing reflection metadata.
        if (!method_exists($class, $method))
        {
            // A nonexistent method cannot be dispatched.

            return false;
        }

        // Inspect visibility and static status without executing the method.
        $reflection = new ReflectionMethod($class, $method);
        // Only public non-static methods may be called as HTTP handlers.

        return $reflection->isPublic() && !$reflection->isStatic();
    }

    // Emit a sanitized plain-text HTTP error and return null to end dispatch.
    private static function error(int $code, string $message): null
    {
        // Set the HTTP status independently of the error message body.
        http_response_code($code);

        // Declare plain text only when response headers remain writable.
        if (!headers_sent()) header('Content-Type: text/plain; charset=UTF-8');

        // Send the caller-supplied safe message rather than an exception or internal path.
        echo $message;
        // Give middleware and callers a consistent no-result value for dispatch errors.

        return null;
    }
}
