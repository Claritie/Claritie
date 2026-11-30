# Deployment and security

## Production checklist

- Install a supported PHP runtime with Composer-required extensions.
- Run composer install --no-dev --prefer-dist --no-interaction from the checked-out release.
- Set the document root to the repository's public directory, never the repository root.
- Forward dynamic routes to public/index.php and preserve the original request URI and method.
- Restrict write permissions to application-owned writable areas, session storage and any explicitly configured Twig cache.
- Configure TLS, secure session cookies, error logs, request limits and access controls at your application/web-server boundary.
- Keep secrets out of source, TOML examples, template directories and HTTP responses.
- Run composer audit --locked, style, tests and analysis in the build environment; test the deployed example and application routes.

### Example Nginx routing

Illustrative fragment only; adapt the root, PHP-FPM socket and HTTPS setup to the actual deployment.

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

Do not expose Packages, Core, Configurations, Tests, Tools, Views, Models, UseCases, or the Git repository. The public directory currently contains only the controller. Ensure static-file handling cannot bypass application authorization if you add files.

## Runtime guarantees and limits

The controller buffers output, disables displayed errors, logs exceptions and emits a generic 500. It attempts to remove stale Location and Content-Length headers if headers are still writable. Application code should not prematurely flush buffers or send sensitive information. HEAD bodies are discarded at the controller.

Dispatcher validates URL path shape, encoding and separators, whitelists HTTP methods and restricts invocation to public instance methods. The generic handler requires iHandle. These protections are not authentication or authorization. All publicly eligible verb methods in reachable event classes should be treated as exposed endpoints.

Claritie does not provide CSRF protection, rate limiting, authentication, authorization, CORS policy, request schema validation, database access, dependency injection or session-hardening policy. Implement those according to the application threat model. Middleware only runs after a valid route/method resolution; use server-level controls for requests that must be filtered even before routing.

Use the default Twig HTML autoescaping, validate dynamic data and avoid exposing internal diagnostic details. Review event and middleware source directories as trusted deployment artifacts.

## Operational checks

Confirm the example returns 200, HEAD is bodyless, invalid routes return 400, missing routes 404, disallowed verbs 405 and startup exceptions are sanitized. Check that internal files are not accessible. Inspect server logs for unexpected errors. A green CI matrix does not prove a specific production environment is correctly configured.
