<?php

namespace App\Core;

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

// Expose the shared Twig setup as an application-facing service.
/** @api */
class Bootstrap
{
    // Store the initialized Twig environment for event handlers to render views.
    public static Environment $twig;
    // Keep the view root relative to Core so deployment location is irrelevant.
    private const string VIEW_DIRECTORY = '/../Views';

    // Initialize Twig with caller-supplied options while retaining safe defaults.
    /** @param array<string, mixed> $options */
    public static function init(array $options = []): void
    {
        // Resolve templates exclusively through the configured Views directory.
        $twigLoader = new FilesystemLoader(__DIR__.self::VIEW_DIRECTORY);
        // Use array union so explicit caller options take precedence over defaults.
        $twigOptionSet = $options + [
            // Disable compiled-template caching until the application supplies a writable cache location.
            'cache' => false,
            // Escape HTML substitutions by default to reduce accidental markup injection.
            'autoescape' => 'html',
        ];

        // Publish the environment only after its loader and options are ready.
        self::$twig = new Environment($twigLoader, $twigOptionSet);
    }
}
