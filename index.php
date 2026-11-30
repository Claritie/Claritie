<?php

use App\Core\Bootstrap;
use App\Core\Dispatcher;

/** Normalize an untrusted request field before passing it to string operations. */
function claritieRequestString(mixed $value): string
{
    // Accept only string-valued request fields; all other values become an empty string.

    return is_string($value) ? $value : '';
}

// Keep exception details out of HTTP response bodies.
ini_set('display_errors', '0');

// Record caller-owned buffers so cleanup affects only this request's buffers.
$bufferLevel = ob_get_level();
// Buffer event output until dispatch succeeds or the error boundary discards it.
ob_start();

// Protect startup, sessions, routing and response flushing with one error boundary.
try
{
    // Resolve Composer's configured Packages autoloader from the project root.
    $autoload = __DIR__.'/Packages/autoload.php';

    // Detect a missing dependency installation before requiring its loader.
    if (!is_file($autoload))
    {
        // Route startup failure through the sanitized error boundary.

        throw new RuntimeException('Composer dependencies are missing.');
    }

    // Register installed dependency and application autoloading once.
    require_once $autoload;

    // Start a session only when none is active; a failed start is a request failure.
    if (session_status() === PHP_SESSION_NONE && !session_start())
    {
        // Prevent dispatch from proceeding with an unusable session.

        throw new RuntimeException('Unable to start session.');
    }

    // Initialize the shared Twig renderer before any event can use it.
    Bootstrap::init();

    // Strip the query string so only the URL path participates in dispatch.
    $requestUri = explode('?', claritieRequestString($_SERVER['REQUEST_URI'] ?? ''), 2)[0];
    // Read the HTTP method as a validated string, or empty when unavailable.
    $method     = claritieRequestString($_SERVER['REQUEST_METHOD'] ?? '');

    // Dispatch the request; events emit their body through the active output buffer.
    Dispatcher::handle($method, $requestUri);

    // HEAD responses must carry status and headers without the response body.
    if (strtoupper($method) === 'HEAD')
    {
        // Discard only buffers opened above the saved level for HEAD.
        while (ob_get_level() > $bufferLevel) ob_end_clean();
    }
    // For other verbs, send buffered output after successful dispatch.
    else
    {
        // Flush request-owned buffers while preserving caller-owned buffers.
        while (ob_get_level() > $bufferLevel) ob_end_flush();
    }
}
// Handle both exceptions and PHP errors at the HTTP boundary.
catch (Throwable $exception)
{
    // Discard partial response content before generating the public error response.
    while (ob_get_level() > $bufferLevel) ob_end_clean();

    // Record internal diagnostic details server-side only.
    error_log((string) $exception);
    // Report a server failure rather than exposing the original exception.
    http_response_code(500);

    // Remove stale response metadata only if the headers remain writable.
    if (!headers_sent())
    {
        // Clear any redirect prepared by a failed event.
        header_remove('Location');
        // Clear a stale body length after discarding partial output.
        header_remove('Content-Length');
        // Send the sanitized error as plain text.
        header('Content-Type: text/plain; charset=UTF-8');
    }

    // Recover the request method even when initialization failed before dispatch.
    $method = claritieRequestString($_SERVER['REQUEST_METHOD'] ?? '');

    // Suppress the generic error body for HEAD while retaining the 500 status.
    if (strtoupper($method) !== 'HEAD') echo 'Internal server error.';
}
