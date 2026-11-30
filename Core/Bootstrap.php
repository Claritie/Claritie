<?php

namespace App\Core;

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

/** @api */
class Bootstrap
{
    public static Environment $twig;
    private const string VIEW_DIRECTORY = '/../Views';

    /** @param array<string, mixed> $options */
    public static function init(array $options = []): void
    {
        $twigLoader = new FilesystemLoader(__DIR__.self::VIEW_DIRECTORY);
        $twigOptionSet = $options + [
            'cache' => false,
            'autoescape' => 'html',
        ];

        self::$twig = new Environment($twigLoader, $twigOptionSet);
    }
}
