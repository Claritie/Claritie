<img width="614" height="614" alt="image" src="https://github.com/Claritie/Claritie/blob/main/Claritie%20Framework%20Logo%20(SQ).jpg" />

# Claritie

Claritie is a lightweight PHP 8.3+ event-driven web framework using Twig for views and TOML for configuration.

## Getting started

```sh
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```

Open <http://127.0.0.1:8000/Example/Index> to see the example event render a Twig template.

Use `public/` as the web document root and configure your production server to forward application routes to `public/index.php`. Do not expose the repository root, `Configurations/`, `Packages/`, or other framework/application directories as public files. The built-in PHP server is for local development only.

## Events and routing

Events are PHP classes under `Events/`, in the `App\Events` namespace. A route must include at least a directory and an event name. Directory names are case-sensitive; the first character of the event name is capitalized to match its PHP filename. The longest existing event route wins, and remaining URL segments are decoded and passed as positional parameters.

| Request | Event | Method / parameters |
| --- | --- | --- |
| `GET /Example/Index` | `App\Events\Example\Index` | `get()` |
| `POST /Orders/Save/42` | `App\Events\Orders\Save` | `post('42')` |
| `GET /Admin/Orders/Show/42` | `App\Events\Admin\Orders\Show` | `get('42')` |

The latter two routes are examples of conventions, not bundled events. Add your own event class with a public instance method named after the HTTP verb (`get`, `post`, `put`, `patch`, `delete`, `head`, `options`). `HEAD` falls back to `get` and the front controller suppresses the response body. An event implementing `iHandle` can supply a generic `handle(mixed ...$parameters): void` fallback for supported HTTP methods. Explicit methods take priority. The existing `iGet` and `iPost` contracts are unchanged; use a custom method signature for a GET handler that requires parameters.

Events write their HTTP response using `echo` or the normal PHP header/status APIs. Their return value is available to middleware but is not automatically sent to the client. Query strings are excluded from route matching and remain accessible through `$_GET`; bodies are available using the usual PHP request APIs. Route segments are decoded once; traversal, embedded separators, empty internal segments, malformed encodings and control characters are rejected. Missing routes return 404, malformed routes or parameter counts 400, unsupported methods 405, and unexpected server errors 500. A 405 advertises supported methods in the `Allow` header.

## Middleware

Place middleware classes in `Middleware/PreProcessing/` or `Middleware/PostProcessing/` with corresponding `App\Middleware\PreProcessing` or `App\Middleware\PostProcessing` namespaces. Nested folders map to nested namespaces. Middleware implements `App\Core\Middleware\MiddlewareInterface` and uses lowercase `.php` filenames. Hidden entries, non-PHP files and symbolic links are ignored. Discovery is recursive in descending filename order, consistent with the original scanner's ordering.

Middleware receives an array containing `method`, `uri` and `parameters`, and a `$next` callable. A pre middleware can update the request and call `$next($request)`, or return without calling it to short-circuit dispatch. Post middleware executes after the event returns, receives the same request, and can call `$next($request)` to retrieve the event result. Middleware runs only after a route and its method are resolved. It does not run for missing routes or unsupported methods. A short-circuited pre middleware or thrown event exception skips post middleware. An invalid parameter count is handled inside the pipeline.

```php
public function handle($request, $next)
{
    // Perform pre-processing or inspect the result in post-processing.
    return $next($request);
}
```

## Configuration and views

```php
use App\Core\Bootstrap;
use App\Core\Config;

Config::load(__DIR__ . '/Configurations/example.toml');
$name = Config::get('name', 'Claritie');

Bootstrap::init();
echo Bootstrap::$twig->render('example.html.twig', ['name' => $name]);
```

`Config::load()` parses the requested file each time and replaces the active configuration only after successful parsing. `Config::get()` retrieves a top-level key with an optional default. Pass an absolute path for working-directory independence. Configuration loading is explicit; the framework does not automatically load a particular application TOML file.

Twig resolves templates from `Views/`, defaults to HTML autoescaping and has no cache by default. Supply Twig options to `Bootstrap::init(['cache' => '/absolute/writable/path'])` to enable caching explicitly.

`Models/` and `UseCases/` are application extension points, not a built-in ORM or service layer. Claritie does not impose an application database schema, authentication system, or domain model.

## Tests

```sh
composer test
```

The suite uses a dependency-free PHP test runner with temporary isolated fixtures, plus actual Twig/TOML and loopback HTTP integration checks when Composer dependencies are present. It exits nonzero on any failure. A limited offline run is available with `php Tests/run.php --core-only`; that mode explicitly skips dependency-enabled tests. GitHub Actions runs lint and the full suite on PHP 8.3, 8.4 and 8.5.

## PHP coding conventions and static analysis

See [PHP style conventions](docs/PHP-STYLE.md). Run `composer style` and `composer test` before submitting changes; run `composer analyse` with PHPStan 2.x and Psalm 6.x on PATH. CI runs all checks.
