# Source documentation audit

[Documentation home](README.md)

## Scope

The annotation review covers all 29 first-party PHP files in the framework, application example, entry points, test harness, unit and integration cases, fixtures and style tooling. Generated Composer packages are excluded. Empty extension directories have no implementation to annotate. Deliberately malformed PHP examples embedded in strings are test data and remain unchanged.

| Area | PHP files | Reviewed statement/declaration sites |
| --- | ---: | ---: |
| Core (autoload, bootstrap, configuration, dispatcher, interfaces, middleware) | 12 | 147 |
| Example event | 1 | 1 |
| Root and public HTTP entry points | 2 | 20 |
| Test runner, unit tests and integration tests | 3 | 106 |
| PHP test fixtures | 10 | 28 |
| Style checker | 1 | 46 |
| Total | 29 | 348 |

## Review procedure

1. Inspect every first-party PHP file against the original implementation and the repository style guide.
2. Explain each named method, function, callback, condition, loop, variable initialization or mutation and explicit return or throw. Include properties, constants, request array keys, inline decisions and important implicit outcomes. Group subexpressions only where the comment explains the entire decision.
3. Preserve existing PHPDoc type contracts and keep the required blank line immediately before each explicit return or throw.
4. Review the Git diff for non-comment changes. The initial merged annotation change added comments and expanded PHPDoc without replacing executable source lines.
5. Scan the annotated source for named method declarations, statement-level conditions, loops, assignments and explicit return/throw statements lacking a preceding comment or PHPDoc block. The 348 matched sites on the merged documentation revision had no missing preceding explanations. This is a structural check, not a proof of semantic correctness or a runtime coverage metric; expressions, array entries and callback intent also require review.
6. Confirm the linked guides reflect actual source contracts and explicitly describe application responsibilities and unsupported features.
7. Run syntax checks, style and self-tests, the full runtime suite, PHPStan max and Psalm level 1.

## Evidence

Initial documentation change: [PR #5](https://github.com/Claritie/Claritie/pull/5), merged revision [859fb9a](https://github.com/Claritie/Claritie/commit/859fb9a25d93eda55b61b751519ce2a271e87ed6). The main-branch CI checks for PHP 8.3, 8.4, 8.5 and static analysis passed. The follow-up documentation reconciliation preserves those annotations and adds explanatory comments to remaining test setup and checker operations, plus further usage and deployment guidance.

## Maintaining the standard

When changing behavior, update adjacent explanatory comments and the relevant guide, then run the checks described in [Testing](TESTING.md). The style checker enforces whitespace and operator rules, not the semantic completeness of comments. Reviewers must check that every new decision, variable and result has an accurate purpose explanation. Coverage of comments is distinct from measured line or branch test coverage.
