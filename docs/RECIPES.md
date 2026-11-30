# Application recipes

[Documentation home](README.md)

The examples below are hypothetical application code, not bundled features. Use them as starting points and add validation, access controls and tests suitable for your application.

## 1. Return a JSON response with a required route argument

Create Events/Products/Show.php:

```php
<?php

namespace App\Events\Products;

final class Show
{
    /** Render a validated demonstration identifier as JSON. */
    public function get(string $id): void
    {
        // Accept decimal identifiers only, without assuming the route is trusted.
        if (!ctype_digit($id))
        {
            // Report invalid application input before generating a successful response.
            http_response_code(400);
            echo 'Invalid identifier.';

            // Stop the handler without emitting the JSON payload.

            return;
        }

        // Keep the example payload explicit; no database lookup is implied.
        $payload = ['id' => $id];

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
```

Request GET /Products/Show/42 for a successful response. GET /Products/Show/abc fails application validation with 400; GET /Products/Show has an invalid argument count and is rejected by dispatch. This handler does not implement iGet because it requires an argument.

## 2. Read TOML configuration safely

Call Config::load with a trusted, absolute path. In an event under Events/Example, the project root is dirname(__DIR__, 2).

```php
use App\Core\Config;

// Resolve the file from the event's directory instead of the current working directory.
$root = dirname(__DIR__, 2);
Config::load($root.'/Configurations/example.toml');

// Supply a fallback for an absent setting; Config returns mixed.
$value = Config::get('name', 'Claritie');

// Narrow the configured value before passing it to a typed application service.
$name = is_string($value) ? $value : 'Claritie';
```

Config does not load files automatically or expand environment variables. Do not select configuration paths directly from request parameters.

## 3. Render a Twig template

Create Views/products/show.html.twig:

```twig
<h1>Product {{ id }}</h1>
```

Inside a handler, after validation:

```php
use App\Core\Bootstrap;

echo Bootstrap::$twig->render('products/show.html.twig', ['id' => $id]);
```

The front controller has already initialized Twig. For direct CLI use, call Bootstrap::init first. HTML autoescaping protects the interpolated identifier in this text context; do not disable it for untrusted values.

## 4. Add a pre middleware that passes metadata downstream

Create Middleware/PreProcessing/Context.php:

```php
<?php

namespace App\Middleware\PreProcessing;

use App\Core\Middleware\MiddlewareInterface;

final class Context implements MiddlewareInterface
{
    /**
     * Add internal request metadata for later middleware.
     *
     * @param array<array-key, mixed> $request
     * @param callable(array<array-key, mixed>): mixed $next
     */
    #[\Override]
    public function handle(array $request, callable $next): mixed
    {
        // Create a correlation identifier to associate downstream diagnostic messages.
        $request['correlationId'] = bin2hex(random_bytes(8));

        // Pass the enriched request and preserve the downstream return value.

        return $next($request);
    }
}
```

The metadata is available to downstream middleware, not automatically injected as an event method argument. Only the parameters array controls event arguments. Do not expose secrets in correlation metadata or logs.

## 5. Verify the feature

With the development server running:

```sh
curl -i http://127.0.0.1:8000/Products/Show/42
curl -i http://127.0.0.1:8000/Products/Show/abc
curl -i http://127.0.0.1:8000/Products/Show
curl -I http://127.0.0.1:8000/Products/Show/42
composer style
composer test
composer analyse
```

Add a fixture and regression assertions for the intended application behavior. The bundled framework tests do not automatically test newly created application events. See [Testing](TESTING.md) for the harness and [Deployment](DEPLOYMENT.md) for production responsibilities.
