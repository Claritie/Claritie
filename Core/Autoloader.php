<?php

// Register a fallback loader for first-party classes when Composer is not handling them.
spl_autoload_register(function (string $class): void
{
    // Restrict this loader to the application's namespace so third-party loaders can handle their own classes.
    $prefix = 'App\\';
    // Anchor class lookup to the repository rather than the process working directory.
    $baseDir = __DIR__.'/../';

    // Compute the prefix length once for both the namespace check and removal.
    $len = strlen($prefix);
    // Ignore names outside App; another registered autoloader may resolve them.
    if (strncmp($prefix, $class, $len) !== 0)
    {
        // Leave unrelated classes untouched.

        return;
    }

    // Remove App's namespace prefix to obtain the repository-relative class name.
    $relativeClass = substr($class, $len);
    // Require valid PHP identifier segments to prevent traversal and malformed paths.
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*)*$/D', $relativeClass))
    {
        // Do not attempt filesystem lookup for an invalid class name.

        return;
    }

    // Translate namespace separators into path separators and append the PHP extension.
    $file = $baseDir.str_replace('\\', '/', $relativeClass).'.php';

    // Load only an existing regular file; missing classes remain unresolved.
    if (is_file($file))
    {
        // Avoid redeclaration if the class file was already included.
        require_once $file;
    }
});
