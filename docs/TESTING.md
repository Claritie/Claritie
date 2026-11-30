# Testing and quality

[Documentation home](README.md)

## Commands

| Command | Purpose |
| --- | --- |
| composer install | Install locked application dependencies into Packages |
| composer test | Run all unit and integration cases |
| php Tests/run.php --core-only | Run 20 offline core tests; skip three dependency-enabled cases |
| composer style | Run five style checker self-tests then scan first-party PHP |
| composer phpstan | PHPStan max (level 10 in 2.x), PHP 8.3 target |
| composer psalm | Psalm error level 1, PHP 8.3 target |
| composer analyse | Run both analyzers |

Install PHPStan 2.x and Psalm 6.x on PATH for local analysis. CI provisions the tools and executes both. Static analysis covers production code; tests, development tools and deliberately malformed fixtures are checked for syntax/style and exercised separately. No baseline is used. Formatting requirements not enforced by the token checker require human review.

## Test harness

Tests/run.php defines same (strict comparison), throws (expected exception type), test (record outcome), copyTree and removeTree (isolated setup/cleanup). It copies Core, the public/root entrypoints, fixtures and example assets into a random owner-only temporary directory. The full suite bridges the real Composer dependency loader while redirecting App resolution to the sandbox. Tests never write to the checkout. The runner reports each result and exits nonzero on any failure.

Integration.php defines dispatch, capturing status/body/result/trace, and withHttpServer, launching a loopback PHP server with a bounded readiness poll and HTTP stream client. It terminates the child and removes the sandbox in finally.

## Inventory

| Unit scenario | Purpose |
| --- | --- |
| Autoloader | Valid framework symbols, invalid and foreign names |
| Interfaces | Visibility, void return and variadic contract |
| Recursive scanning | Ordering, working directory independence, hidden/non-PHP entries |
| Missing directory | Preserve accumulator |
| Pipeline rewriting | Request modifications and result propagation |
| No middleware | Direct terminal execution |
| Invalid class | Reject incompatible middleware |
| Config defaults | Fallback and unreadable paths |
| Real TOML | Reload, zero values and failed-parse state preservation |
| Real Twig | Escaping, default cache and strict options |

| Integration scenario | Purpose |
| --- | --- |
| GET | Method normalization, HEAD fallback and trace order |
| POST | Decoding and positional values |
| Nested events | Longest prefix, optional arguments and parent fallback |
| Arity | Too few or many arguments produce 400 |
| Generic handler | Verb-specific precedence and allowed fallback |
| Forbidden methods | Exclude private/static/magic/helper methods |
| Malformed routes | Reject traversal, separators, empty segments and bad escapes |
| Repeated missing routes | Consistent 404 and later successful status reset |
| Invalid classes | Missing/abstract class produces 500 |
| Pre middleware | Short circuit and rewritten arguments |
| Event exceptions | Propagate to controller boundary |
| HTTP startup failure | Missing dependencies and HEAD behavior |
| Real HTTP | Twig, sessions, query strings, method errors, public root and sanitized failures |

Full suite: 23 cases. Offline: 20. The five style self-tests cover valid source, invalid spacing, literal/comment safety, excess blank lines and whitespace. No measured branch/line coverage percentage is claimed.

## CI

GitHub Actions runs on push and pull request. PHP 8.3/8.4/8.5 jobs install dependencies, lint PHP, run style checks and execute all tests. The static-analysis job runs PHPStan and Psalm on PHP 8.3; Psalm also runs when PHPStan fails unless cancelled. Review failed logs and correct the underlying issue rather than weakening gates.
