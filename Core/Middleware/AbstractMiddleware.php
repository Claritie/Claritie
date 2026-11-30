<?php

namespace App\Core\Middleware;

/** Shared filesystem discovery helpers for both middleware stages. */
trait AbstractMiddleware
{
    /**
     * Recursively discover middleware class names in descending directory-entry order.
     *
     * @param list<string> $middlewareList
     * @return list<string>
     */
    private function scanDirectory(string $directory, string $namespace, array $middlewareList = []): array
    {
        // Anchor the requested middleware directory to the project root.
        $directoryToScan = __DIR__.'/../..'.$directory;

        // Missing optional middleware directories mean there are no additional handlers.
        if (!is_dir($directoryToScan))
        {
            // Preserve any classes already accumulated by recursive discovery.

            return $middlewareList;
        }

        // Enumerate directory entries in descending order for deterministic execution.
        $scanDirectoryList = scandir($directoryToScan, SCANDIR_SORT_DESCENDING);

        // Distinguish a failed directory read from a legitimately empty directory.
        if ($scanDirectoryList === false)
        {
            // Surface a discovery failure instead of silently omitting middleware.

            throw new \RuntimeException('Unable to scan middleware directory.');
        }

        // Process every candidate entry in the chosen discovery order.
        foreach ($scanDirectoryList as $file)
        {
            // Skip dot entries and hidden files or directories.
            if (self::isDotNotationFile($file)) continue;

            // Construct the absolute path for filesystem type checks.
            $path = $directoryToScan.'/'.$file;

            // Avoid following symlinks outside the intended tree or into recursive cycles.
            if (is_link($path)) continue;

            // Recurse into real subdirectories before continuing the current scan.
            if (is_dir($path))
            {
                // Carry accumulated classes into the nested namespace and directory.
                $middlewareList = $this->scanDirectory($directory.'/'.$file, $namespace.$file.'\\', $middlewareList);
            }
            // Accept only regular PHP files as potential middleware classes.
            elseif (is_file($path) && self::isPhpFile($file))
            {
                // Strip the extension and append the expected namespaced class name.
                $middlewareList[] = $namespace.substr($file, 0, -4);
            }
        }
        // Return the accumulated class names in deterministic discovery order.

        return $middlewareList;
    }

    /** Identify hidden or special dot-prefixed directory entries. */
    private static function isDotNotationFile(string $filename): bool
    {
        // Recognize dot-prefixed entries, including the special directory entries.

        return (substr($filename, 0, 1) === '.');
    }

    /** Check whether a filename has the expected lowercase PHP extension. */
    private static function isPhpFile(string $filename): bool
    {
        // Accept the case-sensitive PHP suffix required by the loader convention.

        return (substr($filename, -4) === '.php');
    }
}
