<?php

namespace App\Core;

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

class Bootstrap
{
    public static Environment $twig;
    private const VIEW_DIRECTORY = '/../Views';

    public static function init(array $options = [])
    {
        $twigLoader = new FilesystemLoader(__DIR__ . self::VIEW_DIRECTORY);
        $twigOptionSet = $options + [
            'cache' => false,
            'autoescape' => 'html',
        ];

        self::$twig = new Environment($twigLoader, $twigOptionSet);
    }
}
