# Claritie PHP coding conventions

These conventions apply to first-party PHP code, including framework code, application code, entry points, tools, tests and fixtures. They take precedence over PSR-12 where they differ. PSR-4 autoloading remains the namespace convention. Keep changes narrowly scoped; do not reformat unrelated code.

## Mandatory layout

| Area | Convention |
| --- | --- |
| Encoding | UTF-8 without BOM; LF line endings; one final newline |
| Indentation | Four spaces per level, no tabs; continuation indentation is four spaces |
| Whitespace | No trailing whitespace; blank lines contain no spaces |
| PHP tags | Start with `<?php`; omit the closing tag in PHP-only files |
| Namespace | One blank line after the opening tag and after the namespace |
| Imports | One `use` per line, grouped together, blank line before declarations; preserve logical grouping and avoid unused imports |
| Braces | Allman style: opening braces on their own line, closing braces aligned with the controlling statement |
| Exceptions | Inline single-statement guards are permitted for non-return/non-throw statements only; prefer blocks for complex guards or multiple statements |
| Control flow | Space after control keywords, no space immediately inside parentheses; `elseif`, `else`, `catch`, `finally` on their own lines |
| Return and throw | Exactly one empty line immediately before each explicit `return` or `throw`, including first statements in a block; use a separate statement line, never inline guards or throw expressions |
| Concatenation | No spaces before or after the dot operator: `'a'.'b'`; do not change dots inside literal strings |
| Operators | One space around binary operators and assignments, except concatenation; no spaces around member access, scope resolution, unary negation or increment/decrement |
| Punctuation | Space after commas, no space before commas or semicolons; no spaces inside brackets; use `=>` with spaces |
| Alignment | Align consecutive related assignments and related associative array arrows where this improves readability; don't align unrelated groups |
| Blank lines | Separate logical steps; one blank line between methods; no extra blank lines at file end |
| Arrays | Short `[]` syntax; trailing commas in multiline arrays; compact single-line arrays when readable |
| Strings | Prefer single quotes for literal strings; double quotes for interpolation and escape sequences; don't concatenate unnecessarily |
| Line length | Prefer readable lines (roughly 120 characters); break long conditions/arrays/arguments logically without changing semantics |
| Closures | `function ($arg) use ($capture)` with Allman braces; `fn ($arg) => expression` for concise expressions; no explicit return in arrow functions |
| Comments | Document every method, condition, variable initialization or mutation and explicit return/throw; explain why, not just syntax; use `// @TODO` for specific outstanding work |

### Example

```php
<?php

namespace App\Core;

use InvalidArgumentException;

class Example
{
    // Keep the event prefix consistent across generated names.
    private const string PREFIX = 'event';

    /** Build the namespaced event label after validating its name. */
    public function format(string $name): string
    {
        // Reject empty names before constructing a label.
        if ($name === '')
        {
            // Explain the invalid input to the caller.

            throw new InvalidArgumentException('Missing name.');
        }

        // Reuse the configured prefix so all labels follow one convention.
        $prefix = self::PREFIX;
        // Construct the complete label without whitespace around concatenation.
        $result = $prefix.':'.$name;
        // Return the validated, fully qualified label.

        return $result;
    }
}
```

Even a method containing only a return must start its body with an empty line before that statement. A closure passed as an argument uses a separate opening-brace line and closes with the appropriate punctuation, e.g. `});`.

## Source documentation

- Give every named method and function a PHPDoc description of its purpose and contract. Keep existing analyzer type annotations in the same PHPDoc block. Explain closures and arrow functions at their declaration or calling statement.
- Explain every condition and loop, including guard clauses, conditional expressions and compound predicates. A single comment may explain a compound decision when it covers all branches.
- Explain why each variable, property, constant, accumulator and loop binding is introduced or changed. For inline assignments, describe both the condition and the state change in the preceding comment.
- Explain the purpose and meaning of each explicit return and throw, then leave exactly one empty line before the keyword. For example, place the explanatory comment above the required blank line, not between it and the statement.
- Document important implicit outcomes of void methods, short circuits and callbacks. Do not edit string literals containing intentionally malformed example source just to annotate their contents.
- Keep comments accurate as behavior changes. Review comments along with code and tests. Do not include secrets or claim guarantees that the code does not provide.

## Naming, declarations and typing

- PascalCase directories, class names, traits and corresponding filenames; namespaces follow their case-sensitive directory paths under `App\\`. Existing event interfaces intentionally use `iGet`, `iPost` and `iHandle`; preserve their names and signatures. Other interfaces use the `Interface` suffix.
- camelCase methods, functions, parameters, properties and local variables; uppercase underscore-separated constants. Prefer descriptive names; established short names such as `$uri`, `$fqcn` and `$cwd` are acceptable.
- One named class/interface/trait per matching file. Entry points, tools and test scripts can contain top-level functions; deliberately malformed test fixtures are exceptions.
- Use `#[\\Override]` on implementations of interface methods and overrides of inherited methods (PHP 8.3+); do not add it to unrelated methods.
- Explicit visibility for class members; prefer private implementation details. Use static methods only for class-level services or stateless helpers where consistent with the existing architecture.
- Use `@api` for intentionally extensible public framework classes; make non-extension implementations final. PHP 8.3 class constants use native types.
- Middleware accepts `array<array-key, mixed>` and a callable continuation, and may return any value. Validate dynamic route input before invoking reflected event methods.
- Use native parameter and return types when the contract is known; use nullable types, `void`, variadics and `mixed` explicitly when appropriate. Keep legacy public contracts compatible, validate untrusted mixed input before use, and describe array shapes, lists, class strings and callable signatures in PHPDoc where useful.
- Preserve the existing coercive typing policy; do not add `declare(strict_types=1)` to existing files without reviewing behavior across call sites.
- Call private static helpers through `self::`, not `static::`; use late static binding only for intentional extension contracts.
- Prefer strict comparisons, strict membership checks, explicit null handling and early exits. Do not silently swallow exceptions or expose private error details.
- Use constructor/property types where suitable; constants, properties, trait use and methods should remain easy to find. Do not add a framework-wide member ordering rewrite merely for aesthetics.

## Architecture and behavior

- Keep Core, Events, Middleware, Configurations, Models, UseCases and Views responsibilities separate. Use the existing event contracts, middleware interface and pipeline, and Twig rendering through Bootstrap.
- Use paths relative to `__DIR__` rather than the current working directory. Load Composer through `Packages/autoload.php`. Do not modify generated dependencies.
- Keep HTTP method whitelisting, route validation, sanitized errors and exception handling intact. Never dispatch arbitrary methods from user input.
- Keep test fixtures isolated; test successful paths, boundary cases, failures, middleware order and real HTTP behavior. Do not weaken assertions to make CI pass.
- Avoid broad static analysis suppressions, blanket error baselines and unchecked dynamic invocation. Narrowly document any unavoidable compatibility exception.

## Enforcement

```sh
composer style
composer test
composer analyse
```

The token-based style checker enforces the two explicit return/throw and concatenation rules, plus basic source whitespace. It checks PHP tokens, not text inside strings or comments. The remaining formatting/naming/architecture conventions require review; PHPStan and Psalm are semantic analyzers, not formatters.

PHPStan uses its maximum level (`max`, level 10 in PHPStan 2.x) and Psalm uses its strictest error level (`1`). Both analyze first-party production PHP without a baseline. Tests and deliberately malformed fixtures are syntax-checked, style-checked and executed separately. Static analysis failures block CI; fix the underlying contracts rather than suppressing findings.

Install PHPStan 2.x and Psalm 6.x as standalone tools available on PATH (CI provisions both through setup-php). Run Composer install for project dependencies before analysis. This avoids changing the existing application lockfile merely to add development tools.
