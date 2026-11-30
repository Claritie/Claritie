<?php

use App\Core\Dispatcher;

function dispatch(string $method, $uri): array
{
    $GLOBALS['claritieTrace'] = [];
    ob_start();

    try
    {
        $result = Dispatcher::handle($method, $uri);
        $output = ob_get_contents();
    }
    finally
    {
        ob_end_clean();
    }

    return [http_response_code(), $output, $result, $GLOBALS['claritieTrace']];
}

test('GET dispatches through middleware in the intended order', function ()
{
    same([200, 'GET', null, ['pre first', 'pre nested', 'event', 'post', 'pre first return']], dispatch('GET', '/Spec/Probe'));
    same('GET', dispatch('get', '/Spec/probe/')[1]);
    same('GET', dispatch('HEAD', '/Spec/Probe')[1]);
});

test('POST decodes and passes all route parameters', function ()
{
    same('["hello world","a+b","42"]', dispatch('POST', '/Spec/Probe/hello%20world/a+b/42')[1]);
    same('[]', dispatch('POST', '/Spec/Probe')[1]);
});

test('Nested event routes resolve and return optional arguments', function ()
{
    same([200, 'first:default', 'event result'], array_slice(dispatch('GET', '/Spec/Nested/Show/first'), 0, 3));
    same('first:second', dispatch('GET', '/Spec/Nested/Show/first/second')[1]);
    same('parent:missing|first', dispatch('GET', '/Spec/Nested/missing/first')[1]);
});

test('Invalid argument counts are reported as 400', function ()
{
    same(400, dispatch('GET', '/Spec/Nested/Show')[0]);
    same(400, dispatch('GET', '/Spec/Nested/Show/a/b/c')[0]);
    same(400, dispatch('GET', '/Spec/Probe/extra')[0]);
});

test('Generic iHandle fallback and method precedence', function ()
{
    same('specific', dispatch('GET', '/Spec/Generic')[1]);
    same('one|two', dispatch('PATCH', '/Spec/Generic/one/two')[1]);
    same(405, dispatch('TRACE', '/Spec/Generic')[0]);
});

test('Unregistered, private, static and magic methods are not exposed', function ()
{
    foreach (['PUT', 'DELETE', 'helper', '__construct', 'handle', 'TRACE'] as $method)
    {
        same([405, 'Method not allowed.', null, []], dispatch($method, '/Spec/Probe'));
    }
});

test('Malformed paths are rejected without middleware or filesystem leakage', function ()
{
    foreach (['', '/', '/Spec', '//Spec/Probe', '/Spec//Probe', '/Spec/../Probe', '/Spec/%2e%2e/Probe', '/Spec/Probe/a%2Fb', '/Spec/Probe/a%5Cb', '/Spec/Probe/%00', '/Spec/Probe/%ZZ', '/Spec/Probe/%0a', null] as $path)
    {
        same([400, 'Invalid route.', null, []], dispatch('GET', $path));
    }
});

test('Missing routes consistently return 404 on repeated requests', function ()
{
    same([404, 'Not found.', null, []], dispatch('GET', '/Spec/Unknown'));
    same([404, 'Not found.', null, []], dispatch('GET', '/Spec/Unknown'));
    same(200, dispatch('GET', '/Spec/Probe')[0]);
});

test('Missing and abstract event classes return sanitized 500', function ()
{
    same([500, 'Internal server error.', null, []], dispatch('GET', '/Spec/Broken'));
    same([500, 'Internal server error.', null, []], dispatch('GET', '/Spec/AbstractEvent'));
});

test('Pre middleware can short-circuit and rewrite route parameters', function ()
{
    same([403, 'blocked', 'blocked', ['pre first']], dispatch('POST', '/Spec/Probe/stop'));
    same('["rewritten"]', dispatch('POST', '/Spec/Probe/rewrite')[1]);
});

test('Event exceptions propagate to front controller boundary', function ()
{
    throws(RuntimeException::class, fn () => dispatch('GET', '/Spec/Failure'));
});

function withHttpServer(string $sandbox, callable $callback): void
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $log = $sandbox.'/server.log';
    $process = proc_open([PHP_BINARY, '-S', $address, '-t', $sandbox.'/public', $sandbox.'/public/index.php'], [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $sandbox);
    if (!is_resource($process))
    {

        throw new RuntimeException('Unable to start test HTTP server.');
    }
    fclose($pipes[0]);

    try
    {
        $ready = false;
        for ($attempt = 0; $attempt < 50; $attempt++)
        {
            $connection = @stream_socket_client('tcp://'.$address, $errno, $error, 0.1);
            if ($connection !== false)
            {
                fclose($connection);
                $ready = true;
                break;
            }
            usleep(50000);
        }
        same(true, $ready);

        $request = function ($method, $path) use ($address)
        {
            $context = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 5]]);
            $stream = fopen('http://'.$address.$path, 'r', false, $context);

            try
            {
                $body = stream_get_contents($stream);
                $headers = stream_get_meta_data($stream)['wrapper_data'];
            }
            finally
            {
                fclose($stream);
            }

            return [(int) explode(' ', $headers[0])[1], $body, implode("\n", $headers)];
        };

        $callback($request);
    }
    finally
    {
        proc_terminate($process);
        proc_close($process);
    }
}

test('HTTP front controller sanitizes missing dependency failures', function () use ($sandbox)
{
    $autoload = $sandbox.'/Packages/autoload.php';
    $exists = is_file($autoload);
    if ($exists) rename($autoload, $autoload.'.disabled');

    try
    {
        withHttpServer($sandbox, function ($request)
        {
            same([500, 'Internal server error.'], array_slice($request('GET', '/Spec/Probe'), 0, 2));
            same([500, ''], array_slice($request('HEAD', '/Spec/Probe'), 0, 2));
        });
    }
    finally
    {
        if ($exists) rename($autoload.'.disabled', $autoload);
    }
});

if (!$coreOnly)
{
    test('HTTP front controller serves Twig, query paths, errors and HEAD', function () use ($sandbox)
    {
        withHttpServer($sandbox, function ($request)
        {
            [$status, $body, $headers] = $request('GET', '/Example/Index?test=1');
            same(200, $status);
            same(true, str_contains($body, 'Hello, Claritie!'));
            same(true, str_contains(strtolower($headers), 'set-cookie:'));
            same([200, ''], array_slice($request('HEAD', '/Spec/Probe'), 0, 2));
            same([200, '["a","b"]'], array_slice($request('POST', '/Spec/Probe/a/b'), 0, 2));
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
