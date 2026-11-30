<?php

use App\Core\Dispatcher;

/** Invoke the production dispatcher directly and capture its status, body, result and trace. */
function dispatch(string $method, $uri): array
{
    // Reset the trace for each dispatch so execution order is independent of previous tests.
    $GLOBALS['claritieTrace'] = [];
    // Capture event output separately from the returned value.
    ob_start();

    // Ensure the buffer is removed even if dispatch throws.
    try
    {
        // Capture the pipeline's return value independently of emitted output.
        $result = Dispatcher::handle($method, $uri);
        // Read the response body before cleaning the output buffer.
        $output = ob_get_contents();
    }
    // Restore the original buffer state after dispatch.
    finally
    {
        ob_end_clean();
    }
    // Expose status, body, returned value and middleware trace as one assertion tuple.

    return [http_response_code(), $output, $result, $GLOBALS['claritieTrace']];
}

// Regression scenario: GET dispatches through middleware in the intended order.
test('GET dispatches through middleware in the intended order', function ()
{
    same([200, 'GET', null, ['pre first', 'pre nested', 'event', 'post', 'pre first return']], dispatch('GET', '/Spec/Probe'));
    same('GET', dispatch('get', '/Spec/probe/')[1]);
    same('GET', dispatch('HEAD', '/Spec/Probe')[1]);
});

// Regression scenario: POST decodes and passes all route parameters.
test('POST decodes and passes all route parameters', function ()
{
    same('["hello world","a+b","42"]', dispatch('POST', '/Spec/Probe/hello%20world/a+b/42')[1]);
    same('[]', dispatch('POST', '/Spec/Probe')[1]);
});

// Regression scenario: Nested event routes resolve and return optional arguments.
test('Nested event routes resolve and return optional arguments', function ()
{
    same([200, 'first:default', 'event result'], array_slice(dispatch('GET', '/Spec/Nested/Show/first'), 0, 3));
    same('first:second', dispatch('GET', '/Spec/Nested/Show/first/second')[1]);
    same('parent:missing|first', dispatch('GET', '/Spec/Nested/missing/first')[1]);
});

// Regression scenario: Invalid argument counts are reported as 400.
test('Invalid argument counts are reported as 400', function ()
{
    same(400, dispatch('GET', '/Spec/Nested/Show')[0]);
    same(400, dispatch('GET', '/Spec/Nested/Show/a/b/c')[0]);
    same(400, dispatch('GET', '/Spec/Probe/extra')[0]);
});

// Regression scenario: Generic iHandle fallback and method precedence.
test('Generic iHandle fallback and method precedence', function ()
{
    same('specific', dispatch('GET', '/Spec/Generic')[1]);
    same('one|two', dispatch('PATCH', '/Spec/Generic/one/two')[1]);
    same(405, dispatch('TRACE', '/Spec/Generic')[0]);
});

// Regression scenario: Unregistered, private, static and magic methods are not exposed.
test('Unregistered, private, static and magic methods are not exposed', function ()
{
    // Exercise disallowed methods, helper names and magic names against the same event.
    foreach (['PUT', 'DELETE', 'helper', '__construct', 'handle', 'TRACE'] as $method)
    {
        same([405, 'Method not allowed.', null, []], dispatch($method, '/Spec/Probe'));
    }
});

// Regression scenario: Malformed paths are rejected without middleware or filesystem leakage.
test('Malformed paths are rejected without middleware or filesystem leakage', function ()
{
    // Exercise malformed, encoded and traversal-like route inputs.
    foreach (['', '/', '/Spec', '//Spec/Probe', '/Spec//Probe', '/Spec/../Probe', '/Spec/%2e%2e/Probe', '/Spec/Probe/a%2Fb', '/Spec/Probe/a%5Cb', '/Spec/Probe/%00', '/Spec/Probe/%ZZ', '/Spec/Probe/%0a', null] as $path)
    {
        same([400, 'Invalid route.', null, []], dispatch('GET', $path));
    }
});

// Regression scenario: Missing routes consistently return 404 on repeated requests.
test('Missing routes consistently return 404 on repeated requests', function ()
{
    same([404, 'Not found.', null, []], dispatch('GET', '/Spec/Unknown'));
    same([404, 'Not found.', null, []], dispatch('GET', '/Spec/Unknown'));
    same(200, dispatch('GET', '/Spec/Probe')[0]);
});

// Regression scenario: Missing and abstract event classes return sanitized 500.
test('Missing and abstract event classes return sanitized 500', function ()
{
    same([500, 'Internal server error.', null, []], dispatch('GET', '/Spec/Broken'));
    same([500, 'Internal server error.', null, []], dispatch('GET', '/Spec/AbstractEvent'));
});

// Regression scenario: Pre middleware can short-circuit and rewrite route parameters.
test('Pre middleware can short-circuit and rewrite route parameters', function ()
{
    same([403, 'blocked', 'blocked', ['pre first']], dispatch('POST', '/Spec/Probe/stop'));
    same('["rewritten"]', dispatch('POST', '/Spec/Probe/rewrite')[1]);
});

// Regression scenario: Event exceptions propagate to front controller boundary.
test('Event exceptions propagate to front controller boundary', function ()
{
    throws(RuntimeException::class, fn () => dispatch('GET', '/Spec/Failure'));
});

/** Start a temporary PHP server, provide an HTTP client to the callback, then stop the server. */
function withHttpServer(string $sandbox, callable $callback): void
{
    // Reserve an ephemeral loopback port instead of hard-coding a potentially occupied port.
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    // Recover the allocated host and port for the child server and HTTP client.
    $address = stream_socket_get_name($socket, false);
    // Release the temporary listening socket before starting PHP's server.
    fclose($socket);
    // Keep child process diagnostics inside the isolated test tree.
    $log = $sandbox.'/server.log';
    // Launch the real PHP front controller with stdout and stderr redirected to the log.
    $process = proc_open([PHP_BINARY, '-S', $address, '-t', $sandbox.'/public', $sandbox.'/public/index.php'], [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $sandbox);
    // Detect a failed process launch before using its pipes.
    if (!is_resource($process))
    {
        // Fail the test rather than attempting requests against a missing server.

        throw new RuntimeException('Unable to start test HTTP server.');
    }
    fclose($pipes[0]);

    // Guarantee child-process cleanup after HTTP assertions.
    try
    {
        // Track readiness explicitly so an unavailable server fails the test.
        $ready = false;
        // Poll for startup with a bounded number of attempts.
        for ($attempt = 0; $attempt < 50; $attempt++)
        {
            // Try a short loopback connection without treating expected startup failures as test exceptions.
            $connection = @stream_socket_client('tcp://'.$address, $errno, $error, 0.1);
            // A successful connection indicates that the child server is listening.
            if ($connection !== false)
            {
                fclose($connection);
                // Record readiness before leaving the polling loop.
                $ready = true;
                break;
            }
            usleep(50000);
        }
        same(true, $ready);

        // Build a reusable HTTP client callback for assertions against this server.
        $request = function ($method, $path) use ($address)
        {
            // Set the verb, retain error responses, and bound the read time.
            $context = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 5]]);
            // Open the real HTTP response as a stream to obtain its metadata on all supported PHP versions.
            $stream = fopen('http://'.$address.$path, 'r', false, $context);

            // Close the HTTP response stream even when reading fails.
            try
            {
                // Read the complete response body for assertions.
                $body = stream_get_contents($stream);
                // Read response headers from stream metadata instead of the deprecated global.
                $headers = stream_get_meta_data($stream)['wrapper_data'];
            }
            // Release the response stream regardless of read outcome.
            finally
            {
                fclose($stream);
            }
            // Return the numeric status, body and joined headers for assertions.

            return [(int) explode(' ', $headers[0])[1], $body, implode("\n", $headers)];
        };

        $callback($request);
    }
    // Stop and reap the child server even if a test assertion fails.
    finally
    {
        proc_terminate($process);
        proc_close($process);
    }
}

// Regression scenario: HTTP front controller sanitizes missing dependency failures.
test('HTTP front controller sanitizes missing dependency failures', function () use ($sandbox)
{
    // Locate the sandbox dependency bridge to simulate an incomplete installation.
    $autoload = $sandbox.'/Packages/autoload.php';
    // Remember whether there is an autoloader to temporarily disable and later restore.
    $exists = is_file($autoload);
    // Disable the bridge only when the full suite created it.
    if ($exists) rename($autoload, $autoload.'.disabled');

    // Verify startup failure while the bridge is absent.
    try
    {
        withHttpServer($sandbox, function ($request)
        {
            same([500, 'Internal server error.'], array_slice($request('GET', '/Spec/Probe'), 0, 2));
            same([500, ''], array_slice($request('HEAD', '/Spec/Probe'), 0, 2));
        });
    }
    // Restore the autoloader so later dependency-enabled tests remain isolated.
    finally
    {
        // Restore only the file that was previously moved.
        if ($exists) rename($autoload.'.disabled', $autoload);
    }
});

// Run real Twig and HTTP integration coverage only when dependencies are available.
if (!$coreOnly)
{
    // Regression scenario: HTTP front controller serves Twig, query paths, errors and HEAD.
    test('HTTP front controller serves Twig, query paths, errors and HEAD', function () use ($sandbox)
    {
        withHttpServer($sandbox, function ($request)
        {
            // Separate the HTTP response fields to verify the successful page and session cookie.
            [$status, $body, $headers] = $request('GET', '/Example/Index?test=1');
            same(200, $status);
            same(true, str_contains($body, 'Hello, Claritie!'));
            same(true, str_contains(strtolower($headers), 'set-cookie:'));
            same([200, ''], array_slice($request('HEAD', '/Spec/Probe'), 0, 2));
            same([200, '["a","b"]'], array_slice($request('POST', '/Spec/Probe/a/b'), 0, 2));
            // Capture the unsupported-method response to check its status, body and Allow header.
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
