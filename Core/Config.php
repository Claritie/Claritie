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

        self::$config = Toml::parseFile($path);

        return self::$config;
    }

    public static function get($key, $default = null)
    {
        return self::$config[$key] ?? $default;
    }
}
