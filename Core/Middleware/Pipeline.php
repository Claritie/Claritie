<?php

namespace App\Core\Middleware;

use RuntimeException;

/**
 * Compose middleware into ordered continuations around the selected event handler.
 *
 * @api
 */
class Pipeline
{
    // Compose the two discovery traits into the pipeline.
    use PreMiddleware, PostMiddleware;

    /**
     * Run pre-processing, the terminal event handler, and post-processing as nested continuations.
     *
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $handler
     */
    public function process(array $request, callable $handler): mixed
    {
        // Discover post-processing handlers before building the dispatch closure.
        $postMiddleware = $this->postMiddleware();

        // Build the terminal pre-processing continuation that runs the event and post stage.
        /** @param array<array-key, mixed> $request */
        $dispatch = function (array $request) use ($handler, $postMiddleware): mixed
        {
            // Capture the event result so post-processing can transform or preserve it.
            /** @var mixed $response */
            $response = $handler($request);
            // Run post-processing with a terminal callback that exposes the event result.

            return $this->run($postMiddleware, $request, fn (array $request): mixed => $response);
        };
        // Start the pre-processing chain with the event/post stage as its terminal continuation.

        return $this->run($this->preMiddleware(), $request, $dispatch);
    }

    /**
     * Build and execute one middleware stage around the supplied terminal handler.
     *
     * @param list<string> $middlewareList
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $handler
     */
    private function run(array $middlewareList, array $request, callable $handler): mixed
    {
        // Begin with the terminal continuation before wrapping it in middleware.
        $next = $handler;

        // Wrap handlers in reverse so invocation follows the original discovery order.
        foreach (array_reverse($middlewareList) as $class)
        {
            // Capture the prior continuation and class for this middleware layer.
            /** @param array<array-key, mixed> $request */
            $next = function (array $request) use ($class, $next): mixed
            {
                // Reject discovered classes that do not implement the middleware contract.
                if (!is_subclass_of($class, MiddlewareInterface::class))
                {
                    // Stop the chain rather than invoking an incompatible class.

                    throw new RuntimeException('Invalid middleware class.');
                }

                // Construct the middleware when its continuation is reached.
                $instance = new $class();
                // Delegate to this layer with the request and remaining chain.

                return $instance->handle($request, $next);
            };
        }
        // Invoke the outermost continuation, or the handler directly if no middleware exists.

        return $next($request);
    }
}
