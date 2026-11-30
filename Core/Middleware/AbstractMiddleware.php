<?php

namespace App\Core\Middleware;

trait AbstractMiddleware
{
    /**
     * @param list<string> $middlewareList
     * @return list<string>
     */
    private function scanDirectory(string $directory, string $namespace, array $middlewareList = []): array
    {
        $directoryToScan = __DIR__.'/../..'.$directory;

        if (!is_dir($directoryToScan))
        {

            return $middlewareList;
        }

        $scanDirectoryList = scandir($directoryToScan, SCANDIR_SORT_DESCENDING);

        if ($scanDirectoryList === false)
        {

            throw new \RuntimeException('Unable to scan middleware directory.');
        }

        foreach ($scanDirectoryList as $file)
        {
            if (self::isDotNotationFile($file)) continue;

            $path = $directoryToScan.'/'.$file;

            if (is_link($path)) continue;

            if (is_dir($path))
            {
                $middlewareList = $this->scanDirectory($directory.'/'.$file, $namespace.$file.'\\', $middlewareList);
            }
            elseif (is_file($path) && self::isPhpFile($file))
            {
                $middlewareList[] = $namespace.substr($file, 0, -4);
            }
        }

        return $middlewareList;
    }

    private static function isDotNotationFile(string $filename): bool
    {

        return (substr($filename, 0, 1) === '.');
    }

    private static function isPhpFile(string $filename): bool
    {

        return (substr($filename, -4) === '.php');
    }
}
