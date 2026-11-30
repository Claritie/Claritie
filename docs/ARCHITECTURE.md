# Architecture

[Documentation home](README.md)

## Directory map

| Path | Responsibility |
| --- | --- |
| public/index.php | Public-facing entry point delegating to the root controller |
| index.php | Session, bootstrap, request extraction, dispatch, buffering and error boundary |
| Core/Autoloader.php | App-only fallback loader used by isolated tests |
| Core/Bootstrap.php | Shared Twig environment |
| Core/Config.php | Explicit TOML loader and top-level lookup |
| Core/Dispatcher.php | Path validation, event resolution and HTTP dispatch |
| Core/EventInterface | GET, POST and generic fallback contracts |
| Core/Middleware | Discovery traits, interface and continuation pipeline |
| Events | Application event classes; Example/Index is the bundled example |
| Middleware/PreProcessing | Application pre handlers |
| Middleware/PostProcessing | Application post handlers |
| Configurations | Application TOML files |
| Views | Twig templates |
| Models, UseCases | Empty application-owned extension roots |
| Packages | Generated Composer dependencies; never edit or expose |
| Tests | Test harness, unit/integration suites and fixtures |
| Tools | Token-based style validation |
| docs | Technical documentation |
| phpstan.neon, psalm.xml | Strict semantic analysis configuration |
| .github/workflows/tests.yml | CI test and analysis jobs |

## Request lifecycle

```mermaid
flowchart TD
    A[public/index.php] --> B[index.php]
    B --> C[Composer, session, Twig]
    C --> D[Extract path and method]
    D --> E[Validate and resolve route]
    E --> F[Validate event and method]
    F --> G[Pre middleware]
    G --> H[Validate rewritten arguments]
    H --> I[Construct and invoke event]
    I --> J[Post middleware]
    J --> K[Unwind pre middleware]
    K --> L[Flush body or discard for HEAD]
    E --> M[400 or 404]
    F --> N[405 or 500]
    G --> O[Short circuit]
    B -. Throwable boundary .-> P[Discard partial body, log, 500]
```

The dispatcher resets status to 200 at entry. Errors before pipeline creation do not execute middleware. Invalid argument collections or counts are rejected inside the event continuation. Returning without calling the next pre handler bypasses all downstream work. An exception bypasses post processing and propagates to the front controller. The controller discards its own buffers on failure and emits a generic error body (except HEAD).

## Contracts and state

The framework uses a shared static Twig environment and static configuration table. These are independent: initializing Twig does not load configuration. Configuration replacement is explicit and happens only after successful parsing and array validation.

The event return value is distinct from output. Middleware can preserve or transform that result, but the root controller ignores it and sends emitted output instead. An application must explicitly emit the desired HTTP body.

Production loading is Composer PSR-4 (App maps to the root). The standalone fallback loader validates namespace segments and is used by the isolated test runner. Filesystem paths are anchored to source directories to avoid working-directory dependence.
