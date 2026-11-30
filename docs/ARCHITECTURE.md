# Architecture

## Design

Claritie is a filesystem-convention framework, not an MVC controller registry. An event class handles an HTTP method; the core dispatcher resolves it at runtime. There is no built-in database, service container or explicit route table.

## Directory map

| Path | Responsibility |
| --- | --- |
| `public/index.php` | Public entry point delegating to the root controller |
| `index.php` | Error boundary, session setup, Twig bootstrap, request extraction and output buffering |
| `Core/Autoloader.php` | Fallback App namespace autoloader, used by isolated tests |
| `Core/Bootstrap.php` | Shared Twig environment |
| `Core/Config.php` | Explicit TOML configuration loading and lookup |
| `Core/Dispatcher.php` | Path validation, class and method resolution, event invocation |
| `Core/EventInterface/` | Optional GET, POST and generic event contracts |
| `Core/Middleware/` | Discovery traits, interface and continuation pipeline |
| `Events/` | Application HTTP handlers; includes Example/Index |
| `Middleware/PreProcessing/` | Middleware before the event |
| `Middleware/PostProcessing/` | Middleware after the event returns |
| `Models/` | Application-owned domain or persistence code |
| `UseCases/` | Application-owned orchestration and business operations |
| `Configurations/` | TOML files loaded explicitly by the application |
| `Views/` | Twig templates |
| `Tests/` | Isolated test runner, component and integration cases, fixtures |
| `Tools/style.php` | Token-based style validator and self-tests |
| `Packages/` | Generated Composer dependencies (not application source) |
| `docs/` | Technical guides and coding conventions |
| `.github/workflows/tests.yml` | CI matrix and static-analysis job |
| `composer.json`, `composer.lock` | Requirements, autoloading, scripts and locked versions |
| `phpstan.neon`, `psalm.xml` | Strict production analysis configuration |

## Request lifecycle

1. The public entry point loads the root controller. The controller disables displayed errors and records the existing output-buffer depth.
2. Composer dependencies are loaded, a session is started if needed and Twig is initialized.
3. The method is normalized to a string and the query string is removed from the request URI.
4. Dispatcher resets status to 200, validates and decodes the path, finds the longest matching event file and validates its class.
5. It selects a permitted public instance handler. A failed route or method ends dispatch before middleware.
6. It creates a request array and runs pre middleware. The final pre continuation validates rewritten parameters and method arity, constructs the event, and invokes it through reflection.
7. On normal event return, post middleware receives the resulting request and a continuation yielding the event result. Outer pre middleware can then resume.
8. The controller flushes output for ordinary methods and discards buffered output for HEAD. Exceptions reaching the controller are logged, buffered output is discarded and a generic 500 is emitted (no HEAD body).

## Output vs result

PHP output and response headers are the HTTP response mechanism. The dispatcher and pipeline additionally return a PHP value for composition. Returning a string from an event does not automatically echo that string. A post middleware cannot automatically replace already-echoed output merely by returning a different result.

## Autoloading and dependency boundaries

Composer maps `App\\` to the project root and loads third-party packages. The standalone fallback loader validates PHP identifier segments and resolves matching first-party files. It does not load vendor namespaces. The regular entry point uses Composer, while tests can use the fallback without dependencies.

The project has no default configuration loading, dependency injection, global request object, response abstraction or persistent worker reset lifecycle. Application services should be kept separate from transport events. See [deployment](DEPLOYMENT.md) for operational boundaries.
