<?php

namespace App\Core\Middleware;

// Share filesystem discovery between the pre- and post-processing stages.
trait AbstractMiddleware
{
    // Scan a middleware directory recursively, preserving deterministic descending filename order.
    /**
     * @param list<string> $middlewareList
     * @return list<string>
     */
    private function scanDirectory(string $directory, string $namespace, array $middlewareList = []): array
    {
        // Anchor discovery to the project root rather than the working directory.
        $directoryToScan = __DIR__.'/../..'.$directory;

        // Missing middleware directories are valid empty stages.
        if (!is_dir($directoryToScan))
        {
            // Keep the supplied accumulator unchanged when the directory does not exist.

            return $middlewareList;
        }

        // Read entries in descending order so middleware execution order is deterministic.
        $scanDirectoryList = scandir($directoryToScan, SCANDIR_SORT_DESCENDING);

        // Distinguish a failed scan from an empty directory.
        if ($scanDirectoryList === false)
        {
            // Fail explicitly rather than silently skipping potentially important middleware.

            throw new \RuntimeException('Unable to scan middleware directory.');
        }

        // Process every discovered entry, carrying the accumulated class list forward.
        foreach ($scanDirectoryList as $file)
        {
            // Skip dot entries and hidden files, including the parent directory.
            if (self::isDotNotationFile($file)) continue;

            // Resolve this entry's full path for filesystem type checks.
            $path = $directoryToScan.'/'.$file;

            // Avoid recursive symlink traversal outside the expected tree.
            if (is_link($path)) continue;

            // Descend into real subdirectories and extend the corresponding namespace.
            if (is_dir($path))
            {
                // Merge recursive discovery into the same ordered accumulator.
                $middlewareList = $this->scanDirectory($directory.'/'.$file, $namespace.$file.'\\', $middlewareList);
            }
            // Only register regular files with the lowercase PHP suffix.
            elseif (is_file($path) && self::isPhpFile($file))
            {
                // Build the middleware class name from the namespace and filename without its extension.
                $middlewareList[] = $namespace.substr($file, 0, -4);
            }
        }
        // Return the complete ordered list for the pipeline to resolve.

        return $middlewareList;
    }

    // Detect hidden entries and dot-directory navigation.
    private static function isDotNotationFile(string $filename): bool
    {
        // Treat a leading dot as an exclusion regardless of the rest of the filename.

        return (substr($filename, 0, 1) === '.');
    }

    // Recognize the expected lowercase PHP file extension.
    private static function isPhpFile(string $filename): bool
    {
        // Accept exactly the suffix used by the application's autoload convention.

        return (substr($filename, -4) === '.php');
    }
}
