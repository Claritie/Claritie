# Documentation index

Read in order for a first implementation, or jump to the reference you need. These documents describe the implementation in the repository, not a planned feature set.

| If you want to... | Read |
| --- | --- |
| Install and run Claritie | [Getting started](GETTING-STARTED.md) |
| Understand where each component belongs | [Architecture](ARCHITECTURE.md) |
| Implement an HTTP endpoint | [Routing and events](ROUTING.md) |
| Add cross-cutting request processing | [Middleware](MIDDLEWARE.md) |
| Read configuration or render HTML | [Configuration and views](CONFIGURATION-AND-VIEWS.md) |
| Look up a specific method | [API reference](API-REFERENCE.md) |
| Deploy safely | [Deployment and security](DEPLOYMENT.md) |
| Run or extend the test suite | [Testing and quality](TESTING.md) |
| Diagnose an unexpected response | [Troubleshooting](TROUBLESHOOTING.md) |
| Modify source code consistently | [PHP style](PHP-STYLE.md) |
| Understand past design changes | [Framework completion review](REVIEW.md) |

## Suggested learning path

1. Run the bundled example.
2. Create an event with a route parameter.
3. Add a pre middleware and trace its execution.
4. Render a Twig view with TOML-backed configuration.
5. Run style, tests and static analysis.
6. Configure a production document root.

The source is intentionally annotated with explanations of methods, conditions, assignments, return values and exceptions. Code and tests are the authority if a historical review differs from the current guides.
