# Framework completion review

Baseline: `9a55b324b859fbf651e54737a854165c5beb2297` (main).

## Findings and changes

| Finding | Resolution |
| --- | --- |
| Event namespace built from a slash-separated filesystem path | Convert directory separators to PHP namespace separators. |
| Route arguments incorrectly included in event class resolution | Resolve the longest existing event prefix, then pass remaining arguments. |
| Missing error scripts and debug filesystem output | Use consistent HTTP statuses and sanitized response bodies. |
| Arbitrary methods could be invoked or private methods called | Restrict dispatch to supported HTTP verbs, public instance methods, and explicit `iHandle` fallback. |
| Middleware discovered but not executed | Add pre/event/post pipeline, recursive discovery, class contract checks, short-circuit behavior. |
| Middleware depended on current working directory | Resolve paths relative to framework source. |
| Twig options unused and cache path fictional | Apply supplied options, disable cache by default, enable HTML escaping. |
| Configuration permanently cached first nonempty file | Parse each requested file, preserve previous config on failure, validate file readability. |
| No safe web document root | Add `public/index.php`, keep existing root front controller for compatibility. |
| No working sample or setup docs | Add example event, view, configuration, and usage docs. |
| No tests/CI | Add isolated PHP tests, real dependency tests, HTTP integration tests, CI matrix. |
| Composer lock metadata stale | Synchronize content hash and root PHP constraint without changing locked dependency versions. |

## Original offline verification (historical)

These notes record the initial local environment before GitHub CI became available. See the follow-up below for the subsequent verification.

- PHP 8.4.24 offline: 20 tests passed, zero failures, including real loopback HTTP startup-failure checks.
- PHP syntax lint: all PHP files in the patch and baseline source passed.
- The full suite includes three additional dependency-enabled tests (TOML, Twig and live HTTP routing); these require `composer install` and were not executed here. Composer was absent and outbound DNS was unavailable.
- CI is provided but has not executed in this environment. No claim of full application qualification or measured code coverage is made.
- Run `composer validate --no-check-publish`, `composer install`, `composer test`, and `composer audit --locked` in a dependency-enabled checkout. Review any dependency advisories; the existing locked dependency versions were intentionally not upgraded without a working package manager and verification.
- Production web server routing and permissions must be checked on the actual deployment environment.

## Design decisions

Preserve `App\` namespaces, PascalCase directories, existing interfaces, the `Packages/` Composer vendor directory, and the original source's four-space indentation and brace conventions. Do not introduce a database, authentication system or unrelated architecture where the repository provides only extension points. `iHandle` fallback, deterministic longest-prefix routing, explicit config reload, strict middleware class checks, and the public document root are documented behavior decisions for unfinished areas, not pre-existing requirements.

## CI compatibility follow-up

- PHP 8.3 passed the complete suite on the first GitHub Actions run.
- PHP 8.4/8.5 exposed the locked TOML parser's implicit-nullable deprecation. Configuration loading narrowly handles that specific upstream notice, restores the previous error handler and retains all other errors. Upgrade the TOML dependency when a compatible replacement is verified.
- PHP 8.5 deprecated the legacy HTTP response-header variable. Integration tests now read headers directly from stream metadata on every supported version.

## Subsequent verification and documentation

The completion PR was merged after the full 23-case suite passed on PHP 8.3, 8.4 and 8.5. Later style and static-analysis work added five checker self-tests and enabled PHPStan max and Psalm level 1; both reported zero blocking errors. No measured code coverage or production qualification is implied.

The documentation pass annotates all first-party PHP files, including test fixtures and tooling, and provides a navigable [technical reference](README.md). The PHP changes in that pass are comments and PHPDoc descriptions, not changes to executable statements. The documentation distinguishes current features from application responsibilities and historical review findings.
