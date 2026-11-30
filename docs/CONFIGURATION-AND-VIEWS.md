# Configuration and views

## TOML configuration

The bundled Configurations/example.toml contains:

```toml
name = "Claritie"

[application]
production = false
```

Load explicitly from an absolute path:

```php
use App\Core\Config;

Config::load(__DIR__.'/Configurations/example.toml');

// Supply a fallback only for missing or null values.
$name = Config::get('name', 'Claritie');
$application = Config::get('application', []);
```

This example assumes the caller is located at the project root. Other callers must adjust the path accordingly.

Config stores the last successful table in a static array. Every load reparses the file; a different or changed file replaces the table only on success. A missing, non-string or unreadable path raises InvalidArgumentException. Parser errors propagate and leave the previous table intact. A non-array parser result raises RuntimeException. get supports top-level string or integer keys, not dotted key traversal. False, zero and empty strings are preserved. Missing/null values use the default. Validate the returned mixed value before using it as a particular type.

### Compatibility

The locked TOML parser emits an implicit-nullable parameter deprecation on newer PHP releases. Config temporarily handles only the matching E_DEPRECATED message from its parser file, delegates other diagnostics to the prior handler, and restores the handler in finally. This is a narrow compatibility workaround, not a general error suppression policy.

## Twig

Bootstrap::init initializes a shared Twig environment at Bootstrap::$twig. Templates are loaded from Views, independent of the current working directory. Defaults are cache=false and autoescape=html; supplied options win through PHP array union.

```php
use App\Core\Bootstrap;

Bootstrap::init(['strict_variables' => true]);

echo Bootstrap::$twig->render('example.html.twig', ['name' => 'Claritie']);
```

Normal HTTP requests already call Bootstrap::init before dispatch. Direct calls and standalone scripts must initialize it themselves before rendering. Configure a writable private compiled-template cache explicitly if desired.

In the bundled view, {{ name }} is escaped by default. Keep autoescaping enabled unless there is a specific reviewed reason to change it. Do not mark untrusted values raw. Twig is not a replacement for validation, access controls or correct context-specific escaping.

## Boundaries

Keep TOML outside the public directory and do not commit secrets. Use environment variables or your deployment's secret facility for sensitive values; Claritie does not automatically merge environment variables into TOML. Configuration is not implicitly loaded during bootstrap. Views are application-owned templates, not route handlers.
