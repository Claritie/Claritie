<?php

use App\Core\Bootstrap;
use App\Core\Dispatcher;

// Normalize potentially untrusted server values into strings before request parsing.
function claritieRequestString(mixed $value): string
{
    // Preserve strings and replace unexpected types with an empty value for safe downstream rejection.

    return is_string($value) ? $value : '';
}

// Prevent raw PHP errors from leaking internal details to HTTP clients.
ini_set('display_errors', '0');

// Remember the caller's original output-buffer depth so cleanup affects only this request's buffers.
$bufferLevel = ob_get_level();
// Buffer event output so exceptions and HEAD requests can discard it.
ob_start();

// Catch startup, middleware, rendering and handler failures at the HTTP boundary.
try
{
    // Resolve the Composer autoloader in the configured Packages directory.
    $autoload = __DIR__.'/Packages/autoload.php';

    // Detect missing dependencies before attempting an include.
    if (!is_file($autoload))
    {
        // Raise a startup error that will be logged and sanitized by the catch block.

        throw new RuntimeException('Composer dependencies are missing.');
    }

    // Load first-party and third-party dependencies once.
    require_once $autoload;

    // Start a session only when one is not already active; report startup failure.
    if (session_status() === PHP_SESSION_NONE && !session_start())
    {
        // Stop dispatch when session initialization fails.

        throw new RuntimeException('Unable to start session.');
    }

    // Initialize Twig before event handlers can render templates.
    Bootstrap::init();

    // Remove the query string before route matching; PHP still exposes query data via $_GET.
    $requestUri = explode('?', claritieRequestString($_SERVER['REQUEST_URI'] ?? ''), 2)[0];
    // Read the normalized request method from the server environment.
    $method     = claritieRequestString($_SERVER['REQUEST_METHOD'] ?? '');

    // Pass the method and path to the dispatcher; emitted output remains buffered.
    Dispatcher::handle($method, $requestUri);

    // HEAD responses must carry headers and status without a response body.
    if (strtoupper($method) === 'HEAD')
    {
        // Discard all request-created buffers without touching pre-existing buffers.
        while (ob_get_level() > $bufferLevel) ob_end_clean();
    }
    // For other verbs, send buffered output to the client.
    else
    {
        // Flush request-created buffers from innermost to outermost.
        while (ob_get_level() > $bufferLevel) ob_end_flush();
    }
}
// Convert unexpected failures into a sanitized HTTP response.
catch (Throwable $exception)
{
    // Discard partial output, including potentially sensitive data written before the exception.
    while (ob_get_level() > $bufferLevel) ob_end_clean();

    // Keep diagnostic details in server logs rather than exposing them to the client.
    error_log((string) $exception);
    // Mark the failure as an internal server error.
    http_response_code(500);

    // Replace incompatible response headers only if PHP has not sent them.
    if (!headers_sent())
    {
        // Prevent an earlier redirect from overriding the error response.
        header_remove('Location');
        // Remove a stale body length from the failed response.
        header_remove('Content-Length');
        // Declare the sanitized error as UTF-8 plain text.
        header('Content-Type: text/plain; charset=UTF-8');
    }

    // Recover the method safely even if startup failed before initial request parsing.
    $method = claritieRequestString($_SERVER['REQUEST_METHOD'] ?? '');

    // Emit the generic error body except for HEAD requests.
    if (strtoupper($method) !== 'HEAD') echo 'Internal server error.';
}
