<img width="614" height="614" alt="Claritie Framework logo" src="https://github.com/Claritie/Claritie/blob/main/Claritie%20Framework%20Logo%20(SQ).jpg" />

# Claritie

A lightweight, event-driven PHP web framework. Routes resolve directly to event classes, middleware composes request processing, Twig renders views, and TOML stores configuration.

**PHP 8.3+ · Composer · Twig 3 · TOML · MIT**

## Get running

```sh
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```

Open <http://127.0.0.1:8000/Example/Index>. The bundled event renders a simple greeting.

Use `public/` as the document root. The PHP development server is not a production server.

## How it works

```mermaid
flowchart TD
    A[HTTP request] --> B[Public front controller]
    B --> C[Session and Twig bootstrap]
    C --> D[Route and HTTP method resolution]
    D --> E[Pre-processing middleware]
    E --> F[Event]
    F --> G[Post-processing middleware]
    G --> H[HTTP response]
    D --> I[Sanitized HTTP error]
    E --> H
```

The event writes the response using standard PHP output and header APIs. Its return value is independently propagated through middleware. A pre middleware may short-circuit; failed route resolution does not enter the middleware pipeline.

## Documentation

Start with the [documentation index](docs/README.md).

| Guide | What it explains |
| --- | --- |
| [Getting started](docs/GETTING-STARTED.md) | Requirements, installation and first event |
| [Architecture](docs/ARCHITECTURE.md) | Source layout and request lifecycle |
| [Routing and events](docs/ROUTING.md) | Resolution, method contracts, parameters and errors |
| [Middleware](docs/MIDDLEWARE.md) | Discovery, ordering, continuation and examples |
| [Configuration and views](docs/CONFIGURATION-AND-VIEWS.md) | TOML, Twig and template security |
| [API reference](docs/API-REFERENCE.md) | Every framework class, trait, interface and method |
| [Deployment and security](docs/DEPLOYMENT.md) | Document root, production setup, limitations |
| [Testing and quality](docs/TESTING.md) | Test runner, fixtures, CI and strict analyzers |
| [Troubleshooting](docs/TROUBLESHOOTING.md) | Symptoms, causes and fixes |
| [PHP coding conventions](docs/PHP-STYLE.md) | Authoritative source formatting and comments |
| [Historical review](docs/REVIEW.md) | Original completion findings and verification |

## Quality checks

```sh
composer style
composer test
composer analyse
```

Install PHPStan 2.x and Psalm 6.x on PATH for analysis. PHPStan uses `max` and Psalm level 1. CI exercises PHP 8.3, 8.4 and 8.5. See the testing guide for the offline subset.

Claritie does not include an ORM, authentication system, dependency injection container, or application-specific domain services. The `Models/` and `UseCases/` directories are extension points.

Licensed under the [MIT License](LICENSE).
