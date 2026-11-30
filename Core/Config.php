<?php

namespace App\Core;

use Yosymfony\Toml\Toml;
use InvalidArgumentException;

class Config
{
    private static $config = [];

    public static function load($path)
    {
        if (!is_string($path) || !is_file($path) || !is_readable($path))
        {

            throw new InvalidArgumentException('Configuration file is not readable.');
        }

        // The locked TOML parser predates PHP 8.4's explicit nullable type requirement.
        // Ignore only that upstream compatibility notice, not parsing errors.
        $previousHandler = null;
        $previousHandler = set_error_handler(function ($severity, $message, $file, $line) use (&$previousHandler)
        {
            if ($severity === E_DEPRECATED &&
                str_ends_with(str_replace('\\', '/', $file), '/yosymfony/toml/src/Parser.php') &&
                str_starts_with($message, 'Yosymfony\\Toml\\Parser::') &&
                str_contains($message, 'Implicitly marking parameter'))
            {

                return true;
            }

            return $previousHandler ? $previousHandler($severity, $message, $file, $line) : false;
        });

        try
        {
            self::$config = Toml::parseFile($path);
        }
        finally
        {
            restore_error_handler();
        }

        return self::$config;
    }

    public static function get($key, $default = null)
    {

        return self::$config[$key] ?? $default;
    }
}
