# Troubleshooting

| Symptom | Likely cause | What to check |
| --- | --- | --- |
| 500 on every request | Missing dependencies or session/Twig startup failure | Run composer install; inspect PHP error log; verify Packages/autoload.php and session path |
| 400 at / | A route needs a directory and an event segment | Open /Example/Index or implement a suitable route |
| 400 on a parameterized route | Malformed path or reflected arity mismatch | Check encoded separators, dot segments, required and optional arguments |
| 404 for an event | File absent or wrong casing | Compare Events directory, event filename and request segments |
| 500 for an existing event file | Incorrect namespace/class or non-instantiable class | Match App namespace and filename; check constructor and error logs |
| 405 | Verb unsupported or no public instance handler | Inspect Allow; implement an appropriate verb or iHandle fallback |
| HEAD has no body | Intentional HTTP behavior | Check status and headers instead |
| Middleware not running | Route failed, file misplaced, hidden or symlinked | Verify routing and discovery stage/class name |
| Middleware throws invalid class | Candidate lacks interface | Implement MiddlewareInterface; keep unrelated files outside scanned directories |
| Later middleware not reached | Earlier middleware short-circuited | Check whether next was called and inspect execution trace |
| Returning a string produces no HTTP body | Return value is not output | Echo the intended body or render Twig explicitly |
| Config returns default | Key absent/null or no file loaded | Call Config::load, inspect top-level keys, verify path |
| Twig variable is escaped | HTML autoescaping is enabled | Keep escaping for untrusted data; avoid raw output |
| Twig missing variable error | strict_variables enabled | Supply the required template context |
| Full suite fails before tests | Dependencies missing or PHP process/socket disabled | Install dependencies and enable local test subprocess/loopback access |
| Style check fails | Formatting rule violation | Use the reported line; preserve a blank line before return/throw and compact concatenation |
| PHPStan/Psalm command missing | Standalone analyzer not installed/on PATH | Install the documented major versions; run composer analyse again |

## Diagnostic order

1. Reproduce the problem with the exact method and path, using curl -i where appropriate.
2. Check the HTTP status, Allow header and body; for HEAD check headers only.
3. Confirm dependencies and the public document root.
4. Inspect server error logs for exceptions. Never enable public error display in production.
5. Check filesystem casing and class namespace.
6. Run composer style, composer test and composer analyse.
7. Reduce application-specific middleware or event code to an isolated reproducible fixture.

See [deployment](DEPLOYMENT.md) for production checks and [routing](ROUTING.md) for the exact resolution rules.
