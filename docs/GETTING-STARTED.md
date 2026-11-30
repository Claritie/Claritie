# Getting started

## Requirements

- PHP 8.3 or later (CI exercises 8.3, 8.4 and 8.5).
- Composer 2.
- Working PHP CLI and web SAPI; enabled sessions and a writable session save location.
- Composer-required PHP extensions, including those checked by Composer. The CI runtime provisions mbstring, ctype and iconv; static analysis also provisions DOM, SimpleXML and tokenizer.
- For tests, allow process creation, loopback HTTP connections and temporary directory writes.

## Install

From a clean checkout:

```sh
git clone https://github.com/Claritie/Claritie.git
cd Claritie
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```

Composer installs Twig and Yosymfony TOML into `Packages/`, not the conventional `vendor/`. Do not edit that generated directory. Commit the lockfile when intentionally upgrading dependencies.

Visit `http://127.0.0.1:8000/Example/Index`. Expect status 200 and a heading reading Hello, Claritie!

```sh
curl -i http://127.0.0.1:8000/Example/Index
curl -I http://127.0.0.1:8000/Example/Index
```

The HEAD request returns headers without a body. The root path is not a bundled home route: it returns 400.

## Create an event

Save this as `Events/Greetings/Show.php`:

```php
<?php

namespace App\Events\Greetings;

final class Show
{
    // Render a greeting using the decoded positional route argument.
    public function get(string $name): void
    {
        // Escape the untrusted name before interpolating it into HTML.
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        echo 'Hello, '.$safeName.'!';
    }
}
```

Request `/Greetings/Show/Ada`. No route registration is required. The directory name must match the namespace and path casing; the event filename is capitalized by the dispatcher.

Do not implement `iGet` for this required-argument handler: that interface declares a zero-argument GET method. See [routing](ROUTING.md) for all contracts.

## Next steps

Use Twig for real HTML views and keep business logic in application-owned UseCases and Models. Read [middleware](MIDDLEWARE.md) for shared processing and [configuration and views](CONFIGURATION-AND-VIEWS.md) for template setup. Run the checks in [testing](TESTING.md) before committing.
