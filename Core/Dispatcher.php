<?php

namespace App\Core;

use App\Core\EventInterface\iHandle;
use App\Core\Middleware\Pipeline;
use ReflectionClass;
use ReflectionMethod;

/** @api */
class Dispatcher
{
    private const array METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    public static function handle(mixed $method, mixed $uri): mixed
    {
        http_response_code(200);

        $parts = self::parseRoute($uri);

        if ($parts === null)
        {

            return self::error(400, 'Invalid route.');
        }

        $route = self::findEvent($parts);

        if ($route === null)
        {

            return self::error(404, 'Not found.');
        }

        [$fqcn, $parameters] = $route;

        if (!class_exists($fqcn) || !(new ReflectionClass($fqcn))->isInstantiable())
        {

            return self::error(500, 'Internal server error.');
        }

        $method        = is_string($method) ? strtoupper($method) : '';
        $handlerMethod = self::findMethod($fqcn, $method);

        if ($handlerMethod === null)
        {
            $allowed = array_filter(self::METHODS, fn (string $verb): bool => self::findMethod($fqcn, $verb) !== null);

            if (!headers_sent()) header('Allow: '.implode(', ', $allowed));

            return self::error(405, 'Method not allowed.');
        }

        $request = [
            'method'     => $method,
            'uri'        => $uri,
            'parameters' => $parameters,
        ];

        $pipeline = new Pipeline();

        return $pipeline->process($request, function (array $request) use ($fqcn, $handlerMethod): mixed
        {
            $parameters = $request['parameters'] ?? null;

            if (!is_array($parameters))
            {

                return self::error(400, 'Invalid route parameters.');
            }

            $reflection = new ReflectionMethod($fqcn, $handlerMethod);
            $count      = count($parameters);

            if ($count < $reflection->getNumberOfRequiredParameters() ||
                (!$reflection->isVariadic() && $count > $reflection->getNumberOfParameters()))
            {

                return self::error(400, 'Invalid route parameters.');
            }

            $instance = (new ReflectionClass($fqcn))->newInstance();

            return $reflection->invokeArgs($instance, array_values($parameters));
        });
    }

    /** @return list<string>|null */
    private static function parseRoute(mixed $uri): ?array
    {
        if (!is_string($uri))
        {

            return null;
        }

        if (!str_starts_with($uri, '/') || str_starts_with($uri, '//'))
        {

            return null;
        }

        $parts = explode('/', trim($uri, '/'));

        if (count($parts) < 2)
        {

            return null;
        }

        foreach ($parts as &$part)
        {
            if (preg_match('/%(?![0-9a-fA-F]{2})/', $part))
            {

                return null;
            }

            $part = rawurldecode($part);

            if ($part === '' || $part === '.' || $part === '..' || str_contains($part, '/') ||
                str_contains($part, '\\') || preg_match('/[\x00-\x1f\x7f]/', $part))
            {

                return null;
            }
        }
        unset($part);

        return $parts;
    }

    /**
     * @param list<string> $parts
     * @return array{string, list<string>}|null
     */
    private static function findEvent(array $parts): ?array
    {
        for ($length = count($parts); $length >= 2; $length--)
        {
            $route = array_slice($parts, 0, $length);

            if (array_filter($route, fn (string $part): bool => !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $part))) continue;

            $last = array_pop($route);

            if ($last === null) continue;

            $eventClassName = ucfirst($last);
            $eventPath      = 'Events/'.implode('/', $route);
            $fullPath       = __DIR__."/../$eventPath/$eventClassName.php";

            if (!is_file($fullPath)) continue;

            $fqcn = 'App\\'.str_replace('/', '\\', $eventPath).'\\'.$eventClassName;

            require_once $fullPath;

            return [$fqcn, array_slice($parts, $length)];
        }

        return null;
    }

    /** @param class-string $class */
    private static function findMethod(string $class, string $method): ?string
    {
        if (!in_array($method, self::METHODS, true))
        {

            return null;
        }

        $candidate = strtolower($method);

        if (self::isEventMethod($class, $candidate))
        {

            return $candidate;
        }
        if ($method === 'HEAD' && self::isEventMethod($class, 'get'))
        {

            return 'get';
        }
        if (is_subclass_of($class, iHandle::class) && self::isEventMethod($class, 'handle'))
        {

            return 'handle';
        }

        return null;
    }

    /** @param class-string $class */
    private static function isEventMethod(string $class, string $method): bool
    {
        if (!method_exists($class, $method))
        {

            return false;
        }

        $reflection = new ReflectionMethod($class, $method);

        return $reflection->isPublic() && !$reflection->isStatic();
    }

    private static function error(int $code, string $message): null
    {
        http_response_code($code);

        if (!headers_sent()) header('Content-Type: text/plain; charset=UTF-8');

        echo $message;

        return null;
    }
}
