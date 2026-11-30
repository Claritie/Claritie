<?php

use App\Core\Dispatcher;

// Run the dispatcher in process and collect status, body, returned value and middleware trace.
function dispatch(string $method, $uri): array
{
    // Clear prior middleware and event markers to isolate this request.
    $GLOBALS['claritieTrace'] = [];
    // Capture echoed output without sending it to the test runner's stdout.
    ob_start();

    // Run dispatch while guaranteeing buffer cleanup on exceptions.
    try
    {
        // Capture the value propagated by the event and middleware chain.
        $result = Dispatcher::handle($method, $uri);
        // Read the emitted response body before discarding the capture buffer.
        $output = ob_get_contents();
    }
    // Always close the capture buffer, including on event exceptions.
    finally
    {
        ob_end_clean();
    }
    // Expose status, output, return value and execution order as a single assertion tuple.

    return [http_response_code(), $output, $result, $GLOBALS['claritieTrace']];
}

// Verify normalized GET routing, HEAD fallback and the exact middleware execution order.
test('GET dispatches through middleware in the intended order', function ()
{
    same([200, 'GET', null, ['pre first', 'pre nested', 'event', 'post', 'pre first return']], dispatch('GET', '/Spec/Probe'));
    same('GET', dispatch('get', '/Spec/probe/')[1]);
    same('GET', dispatch('HEAD', '/Spec/Probe')[1]);
});

// Check variadic positional arguments, percent decoding and literal plus preservation.
test('POST decodes and passes all route parameters', function ()
{
    same('["hello world","a+b","42"]', dispatch('POST', '/Spec/Probe/hello%20world/a+b/42')[1]);
    same('[]', dispatch('POST', '/Spec/Probe')[1]);
});

// Exercise longest-prefix resolution, optional arguments and shorter-prefix fallback.
test('Nested event routes resolve and return optional arguments', function ()
{
    same([200, 'first:default', 'event result'], array_slice(dispatch('GET', '/Spec/Nested/Show/first'), 0, 3));
    same('first:second', dispatch('GET', '/Spec/Nested/Show/first/second')[1]);
    same('parent:missing|first', dispatch('GET', '/Spec/Nested/missing/first')[1]);
});

// Reject both missing required arguments and surplus arguments before invoking events.
test('Invalid argument counts are reported as 400', function ()
{
    same(400, dispatch('GET', '/Spec/Nested/Show')[0]);
    same(400, dispatch('GET', '/Spec/Nested/Show/a/b/c')[0]);
    same(400, dispatch('GET', '/Spec/Probe/extra')[0]);
});

// Verify explicit method precedence, generic fallback and unsupported verb rejection.
test('Generic iHandle fallback and method precedence', function ()
{
    same('specific', dispatch('GET', '/Spec/Generic')[1]);
    same('one|two', dispatch('PATCH', '/Spec/Generic/one/two')[1]);
    same(405, dispatch('TRACE', '/Spec/Generic')[0]);
});

// Ensure helpers and private, static, magic or unsupported methods cannot be dispatched.
test('Unregistered, private, static and magic methods are not exposed', function ()
{
    // Exercise every prohibited method category against the same fixture.
    foreach (['PUT', 'DELETE', 'helper', '__construct', 'handle', 'TRACE'] as $method)
    {
        same([405, 'Method not allowed.', null, []], dispatch($method, '/Spec/Probe'));
    }
});

// Ensure invalid paths never reach middleware or expose internal paths.
test('Malformed paths are rejected without middleware or filesystem leakage', function ()
{
    // Cover missing segments, traversal, decoded separators, control characters and invalid encodings.
    foreach (['', '/', '/Spec', '//Spec/Probe', '/Spec//Probe', '/Spec/../Probe', '/Spec/%2e%2e/Probe', '/Spec/Probe/a%2Fb', '/Spec/Probe/a%5Cb', '/Spec/Probe/%00', '/Spec/Probe/%ZZ', '/Spec/Probe/%0a', null] as $path)
    {
        same([400, 'Invalid route.', null, []], dispatch('GET', $path));
    }
});

// Verify repeated 404 responses and successful recovery on a later valid route.
test('Missing routes consistently return 404 on repeated requests', function ()
{
    same([404, 'Not found.', null, []], dispatch('GET', '/Spec/Unknown'));
    same([404, 'Not found.', null, []], dispatch('GET', '/Spec/Unknown'));
    same(200, dispatch('GET', '/Spec/Probe')[0]);
});

// Distinguish a missing/non-instantiable class declaration from a missing file.
test('Missing and abstract event classes return sanitized 500', function ()
{
    same([500, 'Internal server error.', null, []], dispatch('GET', '/Spec/Broken'));
    same([500, 'Internal server error.', null, []], dispatch('GET', '/Spec/AbstractEvent'));
});

// Prove middleware can stop dispatch or replace route arguments before invocation.
test('Pre middleware can short-circuit and rewrite route parameters', function ()
{
    same([403, 'blocked', 'blocked', ['pre first']], dispatch('POST', '/Spec/Probe/stop'));
    same('["rewritten"]', dispatch('POST', '/Spec/Probe/rewrite')[1]);
});

// Ensure in-process dispatch propagates exceptions for the front controller to sanitize.
test('Event exceptions propagate to front controller boundary', function ()
{
    throws(RuntimeException::class, fn () => dispatch('GET', '/Spec/Failure'));
});

// Start a temporary loopback PHP server, supply an HTTP request helper, and always stop the server.
function withHttpServer(string $sandbox, callable $callback): void
{
    // Ask the OS for an available ephemeral loopback port to avoid hard-coded port conflicts.
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    // Read the assigned host and port for the PHP server and client.
    $address = stream_socket_get_name($socket, false);
    // Release the temporary port reservation so the PHP process can bind it.
    fclose($socket);
    // Keep subprocess output in the sandbox rather than mixing it with test results.
    $log = $sandbox.'/server.log';
    // Launch PHP with the real public document root and front controller router.
    $process = proc_open([PHP_BINARY, '-S', $address, '-t', $sandbox.'/public', $sandbox.'/public/index.php'], [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $sandbox);
    // Detect process creation failure before accessing its pipes.
    if (!is_resource($process))
    {
        // Fail explicitly if no test server process was started.

        throw new RuntimeException('Unable to start test HTTP server.');
    }
    // Close unused subprocess stdin so the parent does not leak descriptors.
    fclose($pipes[0]);

    // Ensure the server is terminated regardless of readiness or assertion failures.
    try
    {
        // Track whether the child has begun accepting loopback connections.
        $ready = false;
        // Bound readiness polling to avoid waiting indefinitely for a failed server.
        for ($attempt = 0; $attempt < 50; $attempt++)
        {
            // Probe the server with a short connection timeout; initial connection failures are expected.
            $connection = @stream_socket_client('tcp://'.$address, $errno, $error, 0.1);
            // A successful socket means the process is ready to receive HTTP requests.
            if ($connection !== false)
            {
                fclose($connection);
                // Record readiness so the test can assert startup succeeded.
                $ready = true;
                // Stop polling immediately once the server accepts connections.
                break;
            }
            // Avoid busy-spinning while the child starts.
            usleep(50000);
        }
        same(true, $ready);

        // Provide a reusable client callback that returns status, body and raw headers.
        $request = function ($method, $path) use ($address)
        {
            // Allow non-2xx bodies to be read as test data and bound HTTP request duration.
            $context = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 5]]);
            // Open a real HTTP stream so response headers can be read portably from its metadata.
            $stream = fopen('http://'.$address.$path, 'r', false, $context);

            // Read the complete response while ensuring the stream is closed.
            try
            {
                // Capture the response body for exact or substring assertions.
                $body = stream_get_contents($stream);
                // Read wrapper metadata rather than the deprecated HTTP response-header variable.
                $headers = stream_get_meta_data($stream)['wrapper_data'];
            }
            // Release the stream after reading or an exception.
            finally
            {
                fclose($stream);
            }
            // Extract the numeric status from the status line and return it with body and headers.

            return [(int) explode(' ', $headers[0])[1], $body, implode("\n", $headers)];
        };

        // Run the supplied assertions against the live server.
        $callback($request);
    }
    // Terminate and reap the child to avoid leaving a process or bound port behind.
    finally
    {
        proc_terminate($process);
        proc_close($process);
    }
}

// Verify missing Composer dependencies produce a sanitized 500 and a bodyless HEAD response.
test('HTTP front controller sanitizes missing dependency failures', function () use ($sandbox)
{
    // Locate the sandbox autoloader so the startup failure can be reproduced.
    $autoload = $sandbox.'/Packages/autoload.php';
    // Remember whether the full suite installed an autoloader that needs restoration.
    $exists = is_file($autoload);
    // Temporarily hide dependencies only if the bridge file exists.
    if ($exists) rename($autoload, $autoload.'.disabled');

    // Run the failure requests while ensuring the bridge can be restored.
    try
    {
        // Use the real HTTP boundary rather than a direct dispatcher call.
        withHttpServer($sandbox, function ($request)
        {
            same([500, 'Internal server error.'], array_slice($request('GET', '/Spec/Probe'), 0, 2));
            same([500, ''], array_slice($request('HEAD', '/Spec/Probe'), 0, 2));
        });
    }
    // Restore the dependency bridge after the missing-file simulation.
    finally
    {
        // Only restore a file that was previously moved.
        if ($exists) rename($autoload.'.disabled', $autoload);
    }
});

// Require real Twig and Composer dependencies for the complete HTTP smoke test.
if (!$coreOnly)
{
    // Exercise routing, sessions, views, HEAD, HTTP error headers and the public document root.
    test('HTTP front controller serves Twig, query paths, errors and HEAD', function () use ($sandbox)
    {
        // Run all HTTP assertions against one isolated server instance.
        withHttpServer($sandbox, function ($request)
        {
            // Capture all three response components to check rendering, status and session cookies.
            [$status, $body, $headers] = $request('GET', '/Example/Index?test=1');
            same(200, $status);
            same(true, str_contains($body, 'Hello, Claritie!'));
            same(true, str_contains(strtolower($headers), 'set-cookie:'));
            same([200, ''], array_slice($request('HEAD', '/Spec/Probe'), 0, 2));
            same([200, '["a","b"]'], array_slice($request('POST', '/Spec/Probe/a/b'), 0, 2));
            // Capture the unsupported-method response to check both status and Allow header.
            [$status, $body, $headers] = $request('DELETE', '/Spec/Probe');
            same(405, $status);
            same('Method not allowed.', $body);
            same(true, str_contains($headers, 'Allow: GET, HEAD, POST'));
            same([400, 'Invalid route.'], array_slice($request('GET', '/'), 0, 2));
            same([404, 'Not found.'], array_slice($request('GET', '/Spec/Missing'), 0, 2));
            same([404, 'Not found.'], array_slice($request('GET', '/Core/Dispatcher.php'), 0, 2));
            same([404, 'Not found.'], array_slice($request('GET', '/Configurations/example.toml'), 0, 2));
            same([500, 'Internal server error.'], array_slice($request('GET', '/Spec/Failure'), 0, 2));
            same([403, 'blocked'], array_slice($request('POST', '/Spec/Probe/stop'), 0, 2));
        });
    });
}
