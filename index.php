<?php

use App\Core\Bootstrap;
use App\Core\Dispatcher;

ini_set('display_errors', '0');

$bufferLevel = ob_get_level();
ob_start();

try
{
    $autoload = __DIR__.'/Packages/autoload.php';

    if (!is_file($autoload))
    {

        throw new RuntimeException('Composer dependencies are missing.');
    }

    require_once $autoload;

    if (session_status() === PHP_SESSION_NONE && !session_start())
    {

        throw new RuntimeException('Unable to start session.');
    }

    Bootstrap::init();

    $rawUri = $_SERVER['REQUEST_URI'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $requestUri = is_string($rawUri) ? explode('?', $rawUri, 2)[0] : '';
    $method = is_string($method) ? $method : '';

    Dispatcher::handle($method, $requestUri);

    if (strtoupper($method) === 'HEAD')
    {
        while (ob_get_level() > $bufferLevel) ob_end_clean();
    }
    else
    {
        while (ob_get_level() > $bufferLevel) ob_end_flush();
    }
}
catch (Throwable $exception)
{
    while (ob_get_level() > $bufferLevel) ob_end_clean();

    error_log((string) $exception);
    http_response_code(500);

    if (!headers_sent())
    {
        header_remove('Location');
        header_remove('Content-Length');
        header('Content-Type: text/plain; charset=UTF-8');
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? '';

    if (!is_string($method) || strtoupper($method) !== 'HEAD') echo 'Internal server error.';
}
