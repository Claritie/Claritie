<?php

namespace App\Core;

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

/**
 * Own the shared view renderer and its initialization options.
 *
 * @api
 */
class Bootstrap
{
    // Store the initialized Twig environment for event handlers to share.
    public static Environment $twig;
    // Resolve templates relative to Core rather than the process working directory.
    private const string VIEW_DIRECTORY = '/../Views';

    /**
     * Initialize or replace the shared Twig environment with caller-supplied options.
     *
     * @param array<string, mixed> $options
     */
    public static function init(array $options = []): void
    {
        // Use the project Views directory as the filesystem template root.
        $twigLoader = new FilesystemLoader(__DIR__.self::VIEW_DIRECTORY);
        // Combine caller options with defaults; caller keys take precedence.
        $twigOptionSet = $options + [
            // Disable compiled-template caching by default for a portable setup.
            'cache' => false,
            // Escape HTML by default to protect rendered untrusted values.
            'autoescape' => 'html',
        ];

        // Publish the configured environment only after construction succeeds.
        self::$twig = new Environment($twigLoader, $twigOptionSet);
    }
}
