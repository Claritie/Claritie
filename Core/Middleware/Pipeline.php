<?php

namespace App\Core\Middleware;

use RuntimeException;

// Compose discovered middleware around the application event.
/** @api */
class Pipeline
{
    // Reuse both discovery traits so stage paths and namespaces remain centralized.
    use PreMiddleware, PostMiddleware;

    // Execute pre middleware, the event, then post middleware and return the final result.
    /**
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $handler
     */
    public function process(array $request, callable $handler): mixed
    {
        // Resolve the post stage once before composing the dispatch callback.
        $postMiddleware = $this->postMiddleware();

        // Describe the request passed into the deferred event callback after pre middleware.
        /** @param array<array-key, mixed> $request */
        // Defer event execution until the pre stage calls its continuation.
        $dispatch = function (array $request) use ($handler, $postMiddleware): mixed
        {
            // The event may return any value, including null for a void handler.
            /** @var mixed $response */
            // Capture the event's result for use as the terminal continuation of the post stage.
            $response = $handler($request);
            // Run post middleware only after the handler returns; its terminal callback yields the captured result.

            return $this->run($postMiddleware, $request, fn (array $request): mixed => $response);
        };
        // Start the pre stage with the deferred event callback as its continuation.

        return $this->run($this->preMiddleware(), $request, $dispatch);
    }

    // Build one stage's continuation chain in reverse, then invoke its outermost middleware.
    /**
     * @param list<string> $middlewareList
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $handler
     */
    private function run(array $middlewareList, array $request, callable $handler): mixed
    {
        // Begin with the stage's terminal callback, used when no middleware remains.
        $next = $handler;

        // Wrap callbacks from last to first so execution follows discovery order.
        foreach (array_reverse($middlewareList) as $class)
        {
            // Describe the request accepted by each wrapper callback.
            /** @param array<array-key, mixed> $request */
            // Capture the previous continuation and class for this specific wrapper.
            $next = function (array $request) use ($class, $next): mixed
            {
                // Validate the discovered class against the required middleware contract before constructing it.
                if (!is_subclass_of($class, MiddlewareInterface::class))
                {
                    // Stop the chain explicitly if a discovered class does not implement the interface.

                    throw new RuntimeException('Invalid middleware class.');
                }

                // Create the middleware instance lazily when its continuation is reached.
                $instance = new $class();
                // Let the middleware call the next stage or short-circuit and propagate its result.

                return $instance->handle($request, $next);
            };
        }
        // Invoke the completed chain with the original stage request.

        return $next($request);
    }
}
