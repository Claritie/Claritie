# Maintenance and troubleshooting

[Documentation home](README.md)

| Symptom | Check |
| --- | --- |
| Startup returns 500 | Packages/autoload.php exists, session storage works, PHP error log |
| Root returns 400 | Root has no default event; use /Example/Index or create an event route |
| Route returns 404 | Directory case, class filename, longest matching path |
| Route returns 500 | Expected namespaced class exists, concrete class, zero-argument constructor |
| Route returns 405 | Public non-static verb method or iHandle fallback; inspect Allow |
| Arguments return 400 | Decoded segment count, required/optional/variadic signature, rewritten parameters |
| Middleware not running | Correct directory, namespace, lowercase extension, interface, and route resolved first |
| Twig view missing | Bootstrap initialized, template exists under Views |
| Config missing | Explicit Config::load called, path readable and valid TOML |
| Offline tests omit cases | Install Composer dependencies and run full composer test |
| Style failure | Consult PHP-STYLE.md, especially blank lines before returns/throws and concatenation spacing |
| Analyzer failure | Correct native/PHPDoc contracts and narrow untrusted values |

## Maintenance boundaries

The framework deliberately leaves Models and UseCases empty for application code. There is no service container, ORM, migration framework, authentication, routing annotation system or response abstraction. Do not document these as existing features.

Known work beyond current scope: measured coverage, dependency audit and lockfile validation, replacement of legacy TOML parser when compatibility is verified, production web-server qualification, and analysis of tests/tools if desired. Psalm's maximum-level run reported no errors but two autofixable advisory suggestions; advisory investigation is separate from the merged strictness implementation.

## Contribution checklist

Read PHP-STYLE.md before editing. Explain the purpose of each method and each decision, assignment and explicit return/throw in source comments. Keep explanations accurate when behavior changes. Preserve exact formatting including blank lines before return/throw and no whitespace around concatenation. Update the relevant guide, add regression tests for behavior changes, and run style, test and analysis commands. Do not edit generated Packages or invent features not supported by source.
