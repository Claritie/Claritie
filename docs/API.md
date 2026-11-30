# Core API reference

[Documentation home](README.md)

## App\\Core

| Symbol | Signature / visibility | Purpose and behavior |
| --- | --- | --- |
| Autoloader.php | Registered closure (string class): void | Resolve valid App class names relative to root; ignore other namespaces and absent files |
| Bootstrap::$twig | public static Environment | Shared renderer; initialized by init |
| Bootstrap::VIEW_DIRECTORY | private string constant | Views path relative to Core |
| Bootstrap::init | public static (array options = []): void | Build or replace Twig with caller options taking precedence |
| Config::$config | private static array | Last successfully parsed table, initially empty |
| Config::load | public static (mixed path): array | Validate readable file, parse TOML, replace state on success; throws on failure |
| Config::validateConfig | private static (mixed config): array | Reject non-array parser output |
| Config::get | public static (string or int key, mixed default = null): mixed | Top-level lookup; default for absent/null |
| Dispatcher::METHODS | private array constant | Explicit HTTP verb allowlist |
| Dispatcher::handle | public static (mixed method, mixed uri): mixed | Validate, resolve, dispatch through pipeline; errors emit body/status and return null |
| Dispatcher::parseRoute | private static (mixed uri): ?array | Return decoded list of strings or null |
| Dispatcher::findEvent | private static (array parts): ?array | Return tuple of expected class name and trailing arguments or null |
| Dispatcher::findMethod | private static (string class, string method): ?string | Select explicit verb, HEAD fallback or iHandle; null if unsupported |
| Dispatcher::isEventMethod | private static (string class, string method): bool | Require public non-static method |
| Dispatcher::error | private static (int code, string message): null | Set status/content type, echo public message and return null |

Bootstrap, Config, Dispatcher and Pipeline are marked public framework APIs. Private helpers are implementation details, not application extension contracts.

## App\\Core\\EventInterface

| Interface | Method | Notes |
| --- | --- | --- |
| iGet | get(): void | Zero declared parameters |
| iPost | post(mixed ...parameters): void | Variadic positional route values |
| iHandle | handle(mixed ...parameters): void | Generic fallback for allowed HTTP verbs |

## App\\Core\\Middleware

| Symbol | Signature | Purpose |
| --- | --- | --- |
| MiddlewareInterface::handle | public (array request, callable next): mixed | Process or short-circuit a continuation |
| AbstractMiddleware::scanDirectory | private (string directory, string namespace, array middlewareList = []): array | Recursively collect ordered class names, preserving accumulator |
| AbstractMiddleware::isDotNotationFile | private static (string filename): bool | Detect dot prefix |
| AbstractMiddleware::isPhpFile | private static (string filename): bool | Detect lowercase PHP extension |
| PreMiddleware::preMiddleware | public (): array | Discover pre handlers |
| PostMiddleware::postMiddleware | public (): array | Discover post handlers |
| Pipeline::process | public (array request, callable handler): mixed | Execute pre/event/post continuations |
| Pipeline::run | private (array middlewareList, array request, callable handler): mixed | Wrap one stage in reverse order then invoke outermost callback |

Middleware lists are lists of strings, validated as implementing MiddlewareInterface before construction. Requests are array<array-key, mixed>; callback signature is callable(array<array-key, mixed>): mixed.

## Entrypoints and example

| Symbol | Purpose |
| --- | --- |
| public/index.php | Require root controller from public document root |
| claritieRequestString(mixed value): string | Normalize non-string request fields to empty strings |
| index.php | Start session, initialize Twig, extract method/path, dispatch, flush or discard output and handle Throwable |
| App\\Events\\Example\\Index::get(): void | Render bundled Twig greeting |

See [Architecture](ARCHITECTURE.md) and [Routing](ROUTING.md) for execution and error semantics.
