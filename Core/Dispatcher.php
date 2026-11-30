<?php

namespace App\Core;

use App\Core\EventInterface\iHandle;
use App\Core\Middleware\Pipeline;
use ReflectionClass;
use ReflectionMethod;

/**
 * Resolve file-based events, validate HTTP methods and dispatch through middleware.
 *
 * @api
 */
class Dispatcher
{
    // Limit HTTP dispatch to explicitly supported verbs; arbitrary helper names are never routes.
    private const array METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    /** Resolve and execute an HTTP event through middleware, or emit a sanitized failure. */
    public static function handle(mixed $method, mixed $uri): mixed
    {
        // Reset status for each dispatch, including repeated calls in one process.
        http_response_code(200);

        // Validate and decode the URL path before performing filesystem lookup.
        $parts = self::parseRoute($uri);

        // Stop malformed routes before any event lookup or middleware execution.
        if ($parts === null)
        {
            // Emit a bad-request response for an invalid path.

            return self::error(400, 'Invalid route.');
        }

        // Resolve the longest matching event path and its remaining arguments.
        $route = self::findEvent($parts);

        // A valid path without a matching event file is a missing resource.
        if ($route === null)
        {
            // Report the missing resource without exposing the filesystem.

            return self::error(404, 'Not found.');
        }

        // Separate the fully qualified event name from decoded positional route arguments.
        [$fqcn, $parameters] = $route;

        // Check the loaded class exists and is concrete before attempting construction.
        if (!class_exists($fqcn) || !(new ReflectionClass($fqcn))->isInstantiable())
        {
            // Report an invalid event implementation without disclosing its internals.

            return self::error(500, 'Internal server error.');
        }

        // Normalize string HTTP verbs to uppercase; non-string input cannot match the allowlist.
        $method        = is_string($method) ? strtoupper($method) : '';
        // Resolve the approved event method, HEAD fallback or generic handler.
        $handlerMethod = self::findMethod($fqcn, $method);

        // A known event without a supported method must respond with method not allowed.
        if ($handlerMethod === null)
        {
            // Compute permitted verbs using the same resolution rules as actual dispatch.
            $allowed = array_filter(self::METHODS, fn (string $verb): bool => self::findMethod($fqcn, $verb) !== null);

            // Advertise supported methods only while response headers can still be changed.
            if (!headers_sent()) header('Allow: '.implode(', ', $allowed));
            // Reject unsupported methods before middleware or event execution.

            return self::error(405, 'Method not allowed.');
        }

        // Package the normalized request and decoded arguments for middleware.
        $request = [
            // Expose the normalized method to middleware.
            'method'     => $method,
            // Preserve the original validated route path for middleware.
            'uri'        => $uri,
            // Allow middleware to inspect or rewrite positional arguments.
            'parameters' => $parameters,
        ];

        // Create a fresh middleware pipeline for this dispatch.
        $pipeline = new Pipeline();
        // Run the selected event through middleware and return the resulting value to direct callers.

        return $pipeline->process($request, function (array $request) use ($fqcn, $handlerMethod): mixed
        {
            // Read arguments after pre-processing, allowing middleware to replace them.
            $parameters = $request['parameters'] ?? null;

            // Reject malformed or absent middleware-provided parameter collections.
            if (!is_array($parameters))
            {
                // Report invalid middleware-provided arguments as a bad request.

                return self::error(400, 'Invalid route parameters.');
            }

            // Inspect the selected method's parameter contract before invoking it.
            $reflection = new ReflectionMethod($fqcn, $handlerMethod);
            // Count the rewritten arguments to check both lower and upper arity limits.
            $count      = count($parameters);

            // Reject too few required arguments or surplus arguments on a non-variadic handler.
            if ($count < $reflection->getNumberOfRequiredParameters() ||
                (!$reflection->isVariadic() && $count > $reflection->getNumberOfParameters()))
            {
                // Report invalid argument counts without invoking the event.

                return self::error(400, 'Invalid route parameters.');
            }

            // Construct the previously validated event class only when dispatch reaches it.
            $instance = (new ReflectionClass($fqcn))->newInstance();
            // Invoke the validated method with positional arguments, preserving its result.

            return $reflection->invokeArgs($instance, array_values($parameters));
        });
    }

    /**
     * Validate and decode an incoming path without allowing filesystem traversal.
     *
     * @return list<string>|null
     */
    private static function parseRoute(mixed $uri): ?array
    {
        // Reject invalid input types before calling string functions.
        if (!is_string($uri))
        {
            // Signal a malformed route to the caller.

            return null;
        }

        // Require one leading slash and reject network-path-style input.
        if (!str_starts_with($uri, '/') || str_starts_with($uri, '//'))
        {
            // Signal an invalid route prefix.

            return null;
        }

        // Split the trimmed path into segments while preserving internal empty segments for validation.
        $parts = explode('/', trim($uri, '/'));

        // Require at least an event directory and class segment.
        if (count($parts) < 2)
        {
            // Signal that the route is too short to identify an event.

            return null;
        }

        // Decode and validate each segment in place so argument values remain in order.
        foreach ($parts as &$part)
        {
            // Reject malformed percent escapes before URL decoding.
            if (preg_match('/%(?![0-9a-fA-F]{2})/', $part))
            {
                // Signal invalid URL encoding.

                return null;
            }

            // Decode exactly once; a literal plus sign stays a plus sign.
            $part = rawurldecode($part);

            // Reject empty segments, traversal, separators and ASCII control characters after decoding.
            if ($part === '' || $part === '.' || $part === '..' || str_contains($part, '/') ||
                str_contains($part, '\\') || preg_match('/[\x00-\x1f\x7f]/', $part))
            {
                // Signal an unsafe decoded route segment.

                return null;
            }
        }
        // Release the foreach reference to avoid accidentally overwriting the final segment later.
        unset($part);
        // Return the ordered, validated and decoded segments.

        return $parts;
    }

    /**
     * Resolve the longest existing event file and treat the remaining segments as arguments.
     *
     * @param list<string> $parts
     * @return array{string, list<string>}|null
     */
    private static function findEvent(array $parts): ?array
    {
        // Try longest candidate paths first, shortening until a directory/class pair remains.
        for ($length = count($parts); $length >= 2; $length--)
        {
            // Extract the current candidate event path, excluding potential trailing arguments.
            $route = array_slice($parts, 0, $length);

            // Skip a candidate if any segment fails the PHP-identifier predicate; try a shorter route.
            if (array_filter($route, fn (string $part): bool => !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $part))) continue;

            // Remove the last candidate segment because it represents the event class.
            $last = array_pop($route);

            // Skip an empty candidate defensively before converting the class name.
            if ($last === null) continue;

            // Uppercase the first character to match the event filename convention.
            $eventClassName = ucfirst($last);
            // Join directory segments below the Events extension root.
            $eventPath      = 'Events/'.implode('/', $route);
            // Anchor the event filename to the project rather than the current directory.
            $fullPath       = __DIR__."/../$eventPath/$eventClassName.php";

            // Try a shorter candidate if the current file does not exist.
            if (!is_file($fullPath)) continue;

            // Convert the event path into its expected App namespace.
            $fqcn = 'App\\'.str_replace('/', '\\', $eventPath).'\\'.$eventClassName;

            // Load the matched event file before checking its declared class.
            require_once $fullPath;
            // Return the resolved class name together with the trailing route arguments.

            return [$fqcn, array_slice($parts, $length)];
        }
        // Signal that no candidate event file matched.

        return null;
    }

    /**
     * Choose a permitted verb-specific method, HEAD fallback, or generic event handler.
     *
     * @param class-string $class
     */
    private static function findMethod(string $class, string $method): ?string
    {
        // Reject methods outside the HTTP verb allowlist even when a similarly named method exists.
        if (!in_array($method, self::METHODS, true))
        {
            // Signal an unsupported HTTP verb.

            return null;
        }

        // Map the normalized HTTP verb to the lowercase PHP handler name.
        $candidate = strtolower($method);

        // Prefer an explicit public instance method for the requested verb.
        if (self::isEventMethod($class, $candidate))
        {
            // Select the verb-specific handler.

            return $candidate;
        }
        // Allow HEAD to reuse GET when no explicit HEAD handler exists.
        if ($method === 'HEAD' && self::isEventMethod($class, 'get'))
        {
            // Select GET as the HEAD fallback; the front controller removes the body.

            return 'get';
        }
        // Allow generic fallback only for events declaring the iHandle contract.
        if (is_subclass_of($class, iHandle::class) && self::isEventMethod($class, 'handle'))
        {
            // Select the generic variadic event handler.

            return 'handle';
        }
        // Signal that the event has no permitted handler for this verb.

        return null;
    }

    /**
     * Check that a named handler is a public, non-static instance method.
     *
     * @param class-string $class
     */
    private static function isEventMethod(string $class, string $method): bool
    {
        // Avoid reflection on a method that does not exist.
        if (!method_exists($class, $method))
        {
            // Reject the absent method.

            return false;
        }

        // Inspect visibility and staticness rather than trusting a method name.
        $reflection = new ReflectionMethod($class, $method);
        // Accept only public instance methods; private and static helpers are excluded.

        return $reflection->isPublic() && !$reflection->isStatic();
    }

    /** Emit a sanitized plain-text HTTP error and return no event result. */
    private static function error(int $code, string $message): null
    {
        // Set the supplied HTTP failure status before emitting the public message.
        http_response_code($code);

        // Set a safe plain-text response type when headers remain writable.
        if (!headers_sent()) header('Content-Type: text/plain; charset=UTF-8');

        // Emit the sanitized public error message, not internal exception data.
        echo $message;
        // Return no application result for a failed dispatch.

        return null;
    }
}
