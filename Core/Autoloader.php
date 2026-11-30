<?php

spl_autoload_register(function (string $class): void
{
    $prefix = 'App\\';
    $baseDir = __DIR__.'/../';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0)
    {

        return;
    }

    $relativeClass = substr($class, $len);
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*)*$/D', $relativeClass))
    {

        return;
    }

    $file = $baseDir.str_replace('\\', '/', $relativeClass).'.php';

    if (is_file($file))
    {
        require_once $file;
    }
});
