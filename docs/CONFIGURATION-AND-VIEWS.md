# Configuration and views

[Documentation home](README.md)

## TOML

The bundled Configurations/example.toml contains:

```toml
name = "Claritie"

[application]
production = false
```

```php
use App\Core\Config;

// Resolve the file from the project root (example assumes a root-level script).
Config::load(__DIR__.'/Configurations/example.toml');

// Supply a fallback for a missing or null key.
$name = Config::get('name', 'Claritie');
```

Config::load accepts mixed input and rejects non-string, missing or unreadable files. It parses every call, validates the result is an array, and replaces the previous table only on success. A parse failure propagates and leaves the previous table intact. Config::get accepts string or integer keys and returns mixed; false and zero remain valid values. Nested tables are retrieved as arrays; dotted-key traversal and automatic environment overlays are not implemented. The example production key has no built-in runtime effect.

The locked TOML parser emits a known nullable-parameter deprecation on newer PHP. Config temporarily filters that specific vendor notice and restores the original error handler in finally. Other errors are delegated, not blanket-suppressed.

## Twig

Bootstrap::init accepts an associative option array and creates an Environment with a FilesystemLoader rooted at Views. Defaults are cache false and HTML autoescape; caller options override defaults.

```php
use App\Core\Bootstrap;

Bootstrap::init(['strict_variables' => true]);
echo Bootstrap::$twig->render('example.html.twig', ['name' => 'Claritie']);
```

The HTTP controller initializes Twig automatically. Outside it, initialize before accessing the static property. In production, set cache to an absolute writable directory outside public if desired. Keep autoescape enabled for HTML; validate template inputs and avoid raw rendering of untrusted data. Do not pass user-controlled template paths without an application allowlist.

The framework does not automatically load configuration or map it into Twig options. Implement that wiring in application startup if required.
