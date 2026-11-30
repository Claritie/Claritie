# Framework API reference

PHP 8.3 is the baseline. This reference includes internal methods for maintainers; private helpers are not supported application entry points.

## Core

### App\Core\Bootstrap

| Member | Contract |
| --- | --- |
| public static $twig: Environment | Shared Twig environment, initialized by init |
| private VIEW_DIRECTORY | Views location relative to Core |
| init(array $options = []): void | Create filesystem loader and Twig environment; caller options override defaults |

### App\Core\Config

| Member | Contract |
| --- | --- |
| private static $config: array | Last successfully loaded table |
| load(mixed $path): array | Validate readable file, parse TOML, validate table, store and return it |
| get(string or int $key, mixed $default = null): mixed | Top-level lookup with null-coalescing fallback |
| private validateConfig(mixed $config): array | Reject non-array parser output |

Load may raise InvalidArgumentException, parser exceptions or RuntimeException. The scoped compatibility handler is restored on all exits.

### App\Core\Dispatcher

| Member | Contract |
| --- | --- |
| private METHODS | Whitelist of seven supported verbs |
| handle(mixed $method, mixed $uri): mixed | Set default status, resolve event and method, run pipeline, propagate result or emit sanitized error |
| private parseRoute(mixed $uri): ?array | Return decoded list of valid path segments or null |
| private findEvent(array $parts): ?array | Return expected class name and remaining positional parameters or null |
| private findMethod(string $class, string $method): ?string | Return explicit/HEAD/generic handler name or null |
| private isEventMethod(string $class, string $method): bool | Require an existing public non-static method |
| private error(int $code, string $message): null | Set status, set plain-text header where possible, echo safe message and return null |

The deferred event callback validates the middleware-provided parameter array and reflected arity before constructing and invoking the event. Exceptions may propagate to the caller; the root controller is the HTTP error boundary.

### Core/Autoloader.php

Registers a closure through spl_autoload_register. It accepts a string class name, ignores non-App namespaces and invalid identifier segments, maps namespace separators to the filesystem, and requires a matching file once. It has no application configuration and does not replace Composer's dependency loading.

## Event contracts

| Interface | Method |
| --- | --- |
| App\Core\EventInterface\iGet | get(): void |
| App\Core\EventInterface\iPost | post(mixed ...$parameters): void |
| App\Core\EventInterface\iHandle | handle(mixed ...$parameters): void |

iHandle explicitly enables generic method fallback. Ordinary verb methods do not require an interface.

## Middleware

### MiddlewareInterface

handle(array $request, callable $next): mixed. The request is array<array-key, mixed>; next receives that same array type and returns mixed. Implementations should preserve downstream results unless intentional transformation or short-circuiting is required.

### AbstractMiddleware trait

| Method | Contract |
| --- | --- |
| private scanDirectory(string $directory, string $namespace, array $middlewareList = []): array | Recursively discover ordered class names using the supplied list as accumulator |
| private static isDotNotationFile(string $filename): bool | Detect leading dot |
| private static isPhpFile(string $filename): bool | Detect lowercase .php suffix |

### PreMiddleware and PostMiddleware traits

preMiddleware(): array and postMiddleware(): array return lists of class names from their corresponding directories. Both reuse AbstractMiddleware.

### Pipeline

| Method | Contract |
| --- | --- |
| process(array $request, callable $handler): mixed | Execute the pre/event/post lifecycle |
| private run(array $middlewareList, array $request, callable $handler): mixed | Wrap the terminal callback in reversed discovery order and invoke the chain |

Middleware implementations are instantiated lazily; invalid classes raise RuntimeException when reached.

## HTTP entry points and example

public/index.php delegates to index.php. The root claritieRequestString(mixed $value): string helper preserves strings and maps other values to an empty string. The controller starts dependencies/session/Twig, dispatches, manages buffers, sanitizes exceptions and handles HEAD output.

App\Events\Example\Index::get(): void renders example.html.twig with a sample name using the shared Twig environment.

## Tooling functions

See [testing](TESTING.md) for test harness and style checker contracts. They are development tools, not framework runtime APIs.
