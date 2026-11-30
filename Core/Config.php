<?php

namespace App\Core;

use Yosymfony\Toml\Toml;
use InvalidArgumentException;

/** @api */
class Config
{
    /** @var array<array-key, mixed> */
    private static array $config = [];

    /** @return array<array-key, mixed> */
    public static function load(mixed $path): array
    {
        if (!is_string($path) || !is_file($path) || !is_readable($path))
        {

            throw new InvalidArgumentException('Configuration file is not readable.');
        }

        // The locked TOML parser predates PHP 8.4's explicit nullable type requirement.
        // Ignore only that upstream compatibility notice, not parsing errors.
        $previousHandler = set_error_handler(static fn (): bool => false);
        restore_error_handler();

        set_error_handler(function (int $severity, string $message, string $file, int $line) use ($previousHandler): bool
        {
            if ($severity === E_DEPRECATED &&
                str_ends_with(str_replace('\\', '/', $file), '/yosymfony/toml/src/Parser.php') &&
                str_starts_with($message, 'Yosymfony\\Toml\\Parser::') &&
                str_contains($message, 'Implicitly marking parameter'))
            {

                return true;
            }

            return $previousHandler !== null && $previousHandler($severity, $message, $file, $line) !== false;
        });

        try
        {
            self::$config = self::validateConfig(Toml::parseFile($path));
        }
        finally
        {
            restore_error_handler();
        }

        return self::$config;
    }

    /** @return array<array-key, mixed> */
    private static function validateConfig(mixed $config): array
    {
        if (!is_array($config))
        {

            throw new \RuntimeException('Configuration must contain a TOML table.');
        }

        return $config;
    }

    public static function get(string|int $key, mixed $default = null): mixed
    {

        return self::$config[$key] ?? $default;
    }
}
