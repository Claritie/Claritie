# Claritie documentation

[Repository home](../README.md)

Claritie routes an HTTP method and URL path to an event class. The framework intentionally stays small: it handles bootstrapping, routing, middleware, configuration and view rendering without imposing persistence or application architecture.

## Choose a reading path

| I want to… | Read in this order |
| --- | --- |
| Run a local application | [Getting started](GETTING-STARTED.md), [Routing](ROUTING.md) |
| Write new functionality | [Architecture](ARCHITECTURE.md), [Routing](ROUTING.md), [Middleware](MIDDLEWARE.md), [Configuration and views](CONFIGURATION-AND-VIEWS.md) |
| Build a concrete application feature | [Application recipes](RECIPES.md) |
| Understand implementation internals | [Architecture](ARCHITECTURE.md), [API reference](API.md) |
| Review source annotation coverage | [Source documentation audit](SOURCE-DOCUMENTATION.md) |
| Contribute safely | [PHP style](PHP-STYLE.md), [Testing](TESTING.md), [Maintenance](MAINTENANCE.md) |
| Deploy an application | [Deployment and security](DEPLOYMENT.md), [Maintenance](MAINTENANCE.md) |

## Terminology

- **Event:** a PHP class under Events with a public instance method for an HTTP verb.
- **Dispatcher:** validates the route, resolves the event and invokes its handler.
- **Middleware:** a continuation-based handler around the event or its result.
- **Front controller:** the single HTTP entry point, responsible for startup, output and exception handling.
- **View:** a Twig template under Views.
- **Configuration:** a TOML table explicitly loaded through Config.
- **Use case / model:** application-owned extension folders; no implementation is supplied.

## Reading conventions

Examples marked hypothetical must be created by the application; only Example/Index is bundled. Commands assume the repository root unless stated otherwise. The reference describes the current implementation rather than promising features that are not present.
