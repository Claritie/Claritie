<?php

namespace App\Core;

use Yosymfony\Toml\Toml;
use InvalidArgumentException;

/**
 * Hold the last successfully loaded TOML configuration table.
 *
 * @api
 */
class Config
{
    // Start with an empty store so reads before loading can fall back safely.
    /** @var array<array-key, mixed> */
    private static array $config = [];

    /**
     * Load a readable TOML file, preserving the previous configuration if parsing fails.
     *
     * @return array<array-key, mixed>
     */
    public static function load(mixed $path): array
    {
        // Reject non-path values and files that cannot be read before invoking the parser.
        if (!is_string($path) || !is_file($path) || !is_readable($path))
        {
            // Report an invalid input path without attempting to parse it.

            throw new InvalidArgumentException('Configuration file is not readable.');
        }

        // The locked TOML parser predates PHP 8.4's explicit nullable type requirement.
        // Ignore only that upstream compatibility notice, not parsing errors.
        // Capture the caller's error handler; the temporary probe delegates any notice to PHP.
        $previousHandler = set_error_handler(static fn (): bool => false);
        // Undo the temporary handler before registering the compatibility wrapper.
        restore_error_handler();

        // Install a scoped handler that filters only the known legacy parser notice.
        set_error_handler(function (int $severity, string $message, string $file, int $line) use ($previousHandler): bool
        {
            // Match the exact PHP deprecation category, vendor path, class and message fragment.
            if ($severity === E_DEPRECATED &&
                str_ends_with(str_replace('\\', '/', $file), '/yosymfony/toml/src/Parser.php') &&
                str_starts_with($message, 'Yosymfony\\Toml\\Parser::') &&
                str_contains($message, 'Implicitly marking parameter'))
            {
                // Mark this specific upstream compatibility notice as handled.

                return true;
            }
            // Delegate other notices to the original handler, or to PHP if none exists.

            return $previousHandler !== null && $previousHandler($severity, $message, $file, $line) !== false;
        });

        // Ensure parser failures cannot leave the compatibility wrapper installed.
        try
        {
            // Replace the stored data only after parsing and validating the new table succeed.
            self::$config = self::validateConfig(Toml::parseFile($path));
        }
        // Restore caller error handling even when parsing throws.
        finally
        {
            // Remove the scoped compatibility handler.
            restore_error_handler();
        }
        // Expose the newly loaded table to the caller.

        return self::$config;
    }

    /**
     * Check the parser result before assigning it to the typed configuration store.
     *
     * @return array<array-key, mixed>
     */
    private static function validateConfig(mixed $config): array
    {
        // Reject parser results that do not represent a configuration table.
        if (!is_array($config))
        {
            // Prevent invalid parsed data from entering the shared configuration state.

            throw new \RuntimeException('Configuration must contain a TOML table.');
        }
        // Return the validated array without altering its values.

        return $config;
    }

    /** Retrieve a top-level configuration value with a caller-provided fallback. */
    public static function get(string|int $key, mixed $default = null): mixed
    {
        // Use the supplied fallback for absent or null keys; retain false and zero.

        return self::$config[$key] ?? $default;
    }
}
