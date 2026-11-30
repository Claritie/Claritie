<?php

namespace App\Core;

use Yosymfony\Toml\Toml;
use InvalidArgumentException;

// Expose explicit TOML configuration loading and lookup to application code.
/** @api */
class Config
{
    // Keep the most recently parsed configuration; start empty so lookups work before loading.
    /** @var array<array-key, mixed> */
    private static array $config = [];

    // Load a readable TOML file and replace the active configuration only after successful parsing.
    /** @return array<array-key, mixed> */
    public static function load(mixed $path): array
    {
        // Reject non-path values, missing files and unreadable files before invoking the parser.
        if (!is_string($path) || !is_file($path) || !is_readable($path))
        {
            // Report an invalid configuration source to the caller without disclosing its path.

            throw new InvalidArgumentException('Configuration file is not readable.');
        }

        // The locked TOML parser predates PHP 8.4's explicit nullable type requirement.
        // Ignore only that upstream compatibility notice, not parsing errors.
        // Capture the existing error handler without leaving the temporary probe installed.
        $previousHandler = set_error_handler(static fn (): bool => false);
        // Undo the temporary handler used solely to retrieve the previous handler.
        restore_error_handler();

        // Install a scoped compatibility handler while the legacy TOML parser is loaded.
        set_error_handler(function (int $severity, string $message, string $file, int $line) use ($previousHandler): bool
        {
            // Suppress only the known implicit-nullable notice from the locked parser; all four checks must match.
            if ($severity === E_DEPRECATED &&
                str_ends_with(str_replace('\\', '/', $file), '/yosymfony/toml/src/Parser.php') &&
                str_starts_with($message, 'Yosymfony\\Toml\\Parser::') &&
                str_contains($message, 'Implicitly marking parameter'))
            {
                // Mark this exact upstream deprecation as handled.

                return true;
            }
            // Delegate every other diagnostic to the existing handler, or allow PHP's default handling.

            return $previousHandler !== null && $previousHandler($severity, $message, $file, $line) !== false;
        });

        // Ensure parser failures still restore the prior error-handling state.
        try
        {
            // Validate the parser result before assigning it; failed parsing leaves the old configuration intact.
            self::$config = self::validateConfig(Toml::parseFile($path));
        }
        // Restore the original error handler on success or exception.
        finally
        {
            // Remove the scoped TOML compatibility handler.
            restore_error_handler();
        }
        // Expose the successfully loaded table to the caller.

        return self::$config;
    }

    // Validate the parser's dynamic result before treating it as a configuration table.
    /** @return array<array-key, mixed> */
    private static function validateConfig(mixed $config): array
    {
        // Reject a parser result that cannot support key-based lookup.
        if (!is_array($config))
        {
            // Signal a broken parser contract rather than storing an unusable value.

            throw new \RuntimeException('Configuration must contain a TOML table.');
        }
        // Return the narrowed array after the runtime check.

        return $config;
    }

    // Retrieve a top-level key, falling back when it is missing or null.
    public static function get(string|int $key, mixed $default = null): mixed
    {
        // Use null coalescing so legitimate false, zero and empty-string values survive.

        return self::$config[$key] ?? $default;
    }
}
