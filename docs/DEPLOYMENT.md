# Deployment and security

[Documentation home](README.md)

## Deployment checklist

1. Provision PHP 8.3+ and Composer 2, install required extensions.
2. Install locked dependencies and run tests in a build environment.
3. Set the web server document root to public, never the repository root.
4. Route application requests to public/index.php, preserving REQUEST_URI and REQUEST_METHOD.
5. Ensure session storage is writable; configure appropriate secure cookie options, TLS and application secrets outside public.
6. If enabling Twig cache, use a writable directory outside public.
7. Verify logs are captured privately and display_errors remains disabled.
8. Smoke-test GET, HEAD, malformed paths, unknown events, unsupported methods and application authorization.

Example local smoke checks:

```sh
curl -i http://127.0.0.1:8000/Example/Index
curl -I http://127.0.0.1:8000/Example/Index
curl -i http://127.0.0.1:8000/NoSuch/Event
curl -i -X POST http://127.0.0.1:8000/Example/Index
```

The development server is not a production server. Configure Apache/Nginx/FastCGI to suit the actual environment; no tested server-specific deployment config is bundled.

## Illustrative Nginx routing

Adapt this fragment to your actual PHP-FPM socket, document root, TLS and host configuration. It is an example, not a tested deployment artifact.

```nginx
root /srv/claritie/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
}

location ~ \.php$ {
    return 404;
}
```

The exact-match PHP location executes only the front controller. The general PHP location rejects direct execution of other PHP files. Review static-file rules carefully if the application adds public assets; a server-served file does not run through event middleware.

## Existing protections

- Path validation and identifier-only event lookup before constructing candidate file paths.
- Restricted HTTP method names and public instance method checks.
- No middleware symlink traversal.
- HTML autoescaping by default.
- Sanitized HTTP error bodies and private server-side logging.
- Partial buffered output discarded on exceptions; HEAD bodies suppressed.

## Application responsibilities and limitations

Claritie does not implement authentication, authorization, CSRF, CORS, rate limiting, database access, input schema validation, request-size limits, or secure session policy automatically. Add these before exposing sensitive application operations. Keep trusted code trees read-only to the web process; filesystem-based event discovery is not a sandbox for untrusted PHP or writable application code. Middleware is not invoked for invalid/unmatched routes or unsupported methods. Avoid exposing public PHP methods for unintended HTTP verbs.

Headers already sent cannot always be replaced; avoid forcing early output flushes. Existing errors are intentionally generic; use logs for diagnostics. Audit locked dependencies with composer audit --locked and review composer validate warnings. An actual production deployment and a dependency security qualification are not verified by the test suite.
