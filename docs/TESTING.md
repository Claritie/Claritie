# Testing and quality

## Commands

| Command | Purpose |
| --- | --- |
| composer test | Run the complete 23-case unit/integration suite |
| php Tests/run.php --core-only | Run 20 cases without Composer dependencies |
| composer style | Run five style checker self-tests and scan first-party PHP |
| composer phpstan | PHPStan max (level 10 in 2.x), PHP 8.3 target |
| composer psalm | Psalm error level 1, PHP 8.3 target |
| composer analyse | Run both analyzers sequentially |
| composer audit --locked | Check locked dependencies against known advisories |

Install Composer dependencies before the full suite. PHPStan 2.x and Psalm 6.x are standalone tools on PATH, not Composer runtime dependencies.

## Harness

Tests/run.php enables all PHP diagnostics and converts enabled ones to exceptions. It creates a randomly named temporary sandbox, copies only needed framework and fixture files, redirects App autoloading to the sandbox, loads Unit.php and Integration.php, cleans up in finally and reports each result. A failed assertion produces a nonzero process exit.

| Helper | Responsibility |
| --- | --- |
| copyTree | Recursively populate the sandbox |
| removeTree | Recursively clean the sandbox without following links |
| same | Strict equality assertion |
| throws | Assert expected exception class; rethrow unexpected exceptions |
| test | Execute a named callback, capture success or failure |
| dispatch | Capture dispatcher status, body, result and middleware trace |
| withHttpServer | Start loopback PHP server, provide request callback, terminate process |

The full suite uses actual Twig and TOML, plus a Composer autoload bridge for the HTTP child process. The offline suite explicitly omits dependency-dependent tests; it still checks HTTP startup failure behavior.

## Case inventory

Unit cases:
- Autoload resolution and invalid class names.
- Event interface signatures.
- Recursive, ordered and cwd-independent middleware discovery.
- Missing middleware directory and preserved accumulator.
- Pipeline parameter rewriting, ordering and returned result.
- Empty middleware stages.
- Invalid middleware class.
- Configuration defaults and invalid paths.
- Real TOML parsing, reloads and atomic failure handling (full only).
- Real Twig rendering, escaping and option precedence (full only).

Integration cases:
- GET routing, HEAD fallback and middleware order.
- POST decoding and variadic arguments.
- Nested event matching, defaults and shorter-prefix fallback.
- Argument-count validation.
- Generic fallback and explicit method precedence.
- Rejection of non-HTTP, private, static and magic methods.
- Malformed paths and traversal prevention.
- Repeated missing routes and successful recovery.
- Missing/non-instantiable event declarations.
- Middleware short-circuit and parameter rewriting.
- Event exception propagation.
- Real HTTP missing-dependency sanitization.
- Real HTTP Twig, query path, session, HEAD, error headers and protected-root behavior (full only).

Fixtures deliberately include malformed classes, abstract events and inaccessible methods. These are negative test scenarios, not production bugs. Never put fixtures under the production Events directory.

## Style checker

Tools/style.php defines styleViolations(string $source): array, returning line-numbered diagnostics. It detects BOM, CR line endings, missing/extra final newline, trailing whitespace, indentation tabs, incorrect return/throw spacing and whitespace around concatenation. It tokenizes source to avoid treating strings or comments as operators. It does not enforce every guideline in PHP-STYLE.md.

## CI

GitHub Actions runs on push and pull request. The runtime matrix covers PHP 8.3/8.4/8.5, installing locked dependencies, syntax-linting every first-party PHP file, running style and all tests. The static-analysis job runs PHPStan and Psalm on PHP 8.3. Production source is analyzed; tests, fixtures and tools are checked by lint/style and execution rather than strict analyzer scope.

PHPStan max and Psalm level 1 are configured without a baseline. Psalm's unused-code scanning is disabled because public extension points can be invoked externally. Analyzer informational/autofix suggestions are distinct from blocking errors. No measured line or branch coverage is claimed.

## Adding tests

Use a named callback in Unit.php or Integration.php. Use strict comparisons and isolated fixtures. Test success, invalid input, boundary values and failure paths. Restore modified process state and temporary files in finally. Run full suite and style checks before opening a PR; inspect each CI job before merging.
