<?php

namespace App\Core\Middleware;

use RuntimeException;

class Pipeline
{
    use PreMiddleware, PostMiddleware;

    public function process(array $request, callable $handler)
    {
        $postMiddleware = $this->postMiddleware();

        $dispatch = function ($request) use ($handler, $postMiddleware)
        {
            $response = $handler($request);

            return $this->run($postMiddleware, $request, fn ($request) => $response);
        };

        return $this->run($this->preMiddleware(), $request, $dispatch);
    }

    private function run(array $middlewareList, array $request, callable $handler)
    {
        $next = $handler;

        foreach (array_reverse($middlewareList) as $class)
        {
            $next = function ($request) use ($class, $next)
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
