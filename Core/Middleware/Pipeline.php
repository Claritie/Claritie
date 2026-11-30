<?php

namespace App\Core\Middleware;

use RuntimeException;

/** @api */
class Pipeline
{
    use PreMiddleware, PostMiddleware;

    /**
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $handler
     */
    public function process(array $request, callable $handler): mixed
    {
        $postMiddleware = $this->postMiddleware();

        /** @param array<array-key, mixed> $request */
        $dispatch = function (array $request) use ($handler, $postMiddleware): mixed
        {
            /** @var mixed $response */
            $response = $handler($request);

            return $this->run($postMiddleware, $request, fn (array $request): mixed => $response);
        };

        return $this->run($this->preMiddleware(), $request, $dispatch);
    }

    /**
     * @param list<string> $middlewareList
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $handler
     */
    private function run(array $middlewareList, array $request, callable $handler): mixed
    {
        $next = $handler;

        foreach (array_reverse($middlewareList) as $class)
        {
            /** @param array<array-key, mixed> $request */
            $next = function (array $request) use ($class, $next): mixed
            {
                if (!is_subclass_of($class, MiddlewareInterface::class))
                {

                    throw new RuntimeException('Invalid middleware class.');
                }

                $instance = new $class();

                return $instance->handle($request, $next);
            };
        }

        return $next($request);
    }
}
