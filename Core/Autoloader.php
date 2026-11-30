<?php

// Register an App-only fallback loader for isolated use without Composer.
spl_autoload_register(function (string $class): void
{
    // Restrict lookup to the application's PSR-4 namespace.
    $prefix = 'App\\';
    // Anchor class paths to the project root, independent of the working directory.
    $baseDir = __DIR__.'/../';

    // Compute the prefix length once for both comparison and stripping.
    $len = strlen($prefix);
    // Ignore third-party class names so other registered loaders can resolve them.
    if (strncmp($prefix, $class, $len) !== 0)
    {
        // Leave this class to another autoloader.

        return;
    }

    // Remove App's namespace prefix to obtain the relative file name.
    $relativeClass = substr($class, $len);
    // Reject invalid namespace segments before constructing a filesystem path.
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*)*$/D', $relativeClass))
    {
        // Do not load a path derived from an invalid class name.

        return;
    }

    // Translate namespace separators into a PHP path under the project root.
    $file = $baseDir.str_replace('\\', '/', $relativeClass).'.php';

    // Load only an existing regular file; missing classes remain unresolved.
    if (is_file($file))
    {
        // Avoid evaluating a class file twice.
        require_once $file;
    }
});
