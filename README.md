<img width="220" height="220" alt="Claritie framework logo" src="Claritie%20Framework%20Logo%20(SQ).jpg" />

# Claritie

A lightweight, event-oriented PHP web framework. PHP classes handle HTTP requests, middleware surrounds their execution, Twig renders views, and TOML supplies optional configuration.

## Start here

```sh
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```

Open [the example page](http://127.0.0.1:8000/Example/Index). Requirements: PHP 8.3 or later within PHP 8.x, Composer 2 and the extensions required by installed packages.

```mermaid
flowchart LR
    A[HTTP request] --> B[Front controller]
    B --> C[Dispatcher]
    C --> D[Pre middleware]
    D --> E[Event]
    E --> F[Post middleware]
    F --> G[HTTP output]
```

## Documentation

| Guide | What it explains |
| --- | --- |
| [Documentation home](docs/README.md) | Reading paths and framework overview |
| [Getting started](docs/GETTING-STARTED.md) | Install, run and build your first event |
| [Architecture](docs/ARCHITECTURE.md) | Components, execution and filesystem layout |
| [Routing and events](docs/ROUTING.md) | Matching, arguments, handlers and HTTP statuses |
| [Middleware](docs/MIDDLEWARE.md) | Discovery, continuations, ordering and examples |
| [Configuration and views](docs/CONFIGURATION-AND-VIEWS.md) | TOML, Twig, escaping and cache |
| [API reference](docs/API.md) | Every core class, method and contract |
| [Testing and quality](docs/TESTING.md) | Test inventory, CI and strict static analysis |
| [Deployment and security](docs/DEPLOYMENT.md) | Document root, routing, operational checks and limits |
| [PHP conventions](docs/PHP-STYLE.md) | Mandatory formatting and development rules |
| [Review history](docs/REVIEW.md) | Original findings and implementation decisions |
| [Maintenance](docs/MAINTENANCE.md) | Boundaries, troubleshooting and remaining work |
| [Application recipes](docs/RECIPES.md) | Step-by-step examples for common development tasks |
| [Source documentation audit](docs/SOURCE-DOCUMENTATION.md) | Scope, review procedure and verification evidence |

## Development checks

```sh
composer style
composer test
composer analyse
```

PHPStan and Psalm run at maximum standard strictness. Install PHPStan 2.x and Psalm 6.x on PATH for local analysis; CI provisions them automatically. Use [the testing guide](docs/TESTING.md) for offline tests and details.

Use only `public/` as the HTTP document root. This is a framework foundation, not a complete CMS, authentication system or ORM.

[MIT license](LICENSE).
