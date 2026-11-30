# Getting started

[Documentation home](README.md)

## 1. Prerequisites

PHP 8.3+ (CI runs 8.3, 8.4 and 8.5), Composer 2, required PHP extensions including iconv, and a shell. The development server needs an available local TCP port.

```sh
git clone https://github.com/Claritie/Claritie.git
cd Claritie
php -v
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```

Composer installs dependencies into Packages, not vendor. Open http://127.0.0.1:8000/Example/Index or run:

```sh
curl -i http://127.0.0.1:8000/Example/Index
curl -I http://127.0.0.1:8000/Example/Index
```

The first response renders Hello, Claritie!; HEAD returns headers and no body. A request to / returns 400 because no default route exists.

## 2. Add an event

Create Events/Hello/Index.php (a hypothetical application event):

```php
<?php

namespace App\Events\Hello;

use App\Core\EventInterface\iGet;

final class Index implements iGet
{
    /** Render a minimal greeting. */
    #[\Override]
    public function get(): void
    {
        echo 'Hello!';
    }
}
```

Request /Hello/Index. The directory is case-sensitive and the final class segment has its first character uppercased. For a parameterized GET, use a custom method signature instead of iGet, whose method takes no arguments.

## 3. Add a view or config

See [Configuration and views](CONFIGURATION-AND-VIEWS.md). The example event already demonstrates rendering. Configuration is opt-in and not automatically loaded by Bootstrap.

## 4. Check changes

```sh
composer style
composer test
composer analyse
```

See [Testing](TESTING.md) for requirements. Stop the local server with Ctrl+C. Do not use the development server for production.
