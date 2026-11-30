<?php

error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line)
{
    if (!(error_reporting() & $severity)) return false;

    throw new ErrorException($message, 0, $severity, $file, $line);
});

$root = dirname(__DIR__);
$coreOnly = in_array('--core-only', $argv, true);
$vendor = $root . '/Packages/autoload.php';

if (!$coreOnly && !is_file($vendor))
{
    fwrite(STDERR, "Composer dependencies are missing. Run composer install, or use --core-only for offline core tests.\n");
    exit(1);
}

$sandbox = sys_get_temp_dir() . '/claritie-tests-' . bin2hex(random_bytes(8));
mkdir($sandbox, 0700);

function copyTree(string $source, string $target): void
{
    if (!is_dir($target)) mkdir($target, 0700, true);

    foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $entry)
    {
        $path = $target . '/' . $entry->getFilename();

        if ($entry->isDir()) copyTree($entry->getPathname(), $path);
        else copy($entry->getPathname(), $path);
    }
}

function removeTree(string $path): void
{
    foreach (new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS) as $entry)
    {
        if ($entry->isDir() && !$entry->isLink()) removeTree($entry->getPathname());
        else unlink($entry->getPathname());
    }

    rmdir($path);
}

function same($expected, $actual): void
{
    if ($expected !== $actual)
    {
        throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function throws(string $class, callable $callback): void
{
    try
    {
        $callback();
    }
    catch (Throwable $exception)
    {
        if ($exception instanceof $class) return;

        throw $exception;
    }

    throw new RuntimeException('Expected exception: ' . $class);
}

$results = [];

function test(string $name, callable $callback): void
{
    global $results;

    try
    {
        $callback();
        $results[] = [true, $name, ''];
    }
    catch (Throwable $exception)
    {
        $results[] = [false, $name, (string) $exception];
    }
}

try
{
    foreach (['Core', 'public'] as $directory)
    {
        copyTree($root . '/' . $directory, $sandbox . '/' . $directory);
    }
    copy($root . '/index.php', $sandbox . '/index.php');
    copyTree(__DIR__ . '/Fixtures', $sandbox);
    copyTree($root . '/Events/Example', $sandbox . '/Events/Example');
    mkdir($sandbox . '/Configurations');
    copy($root . '/Configurations/example.toml', $sandbox . '/Configurations/example.toml');
    copy($root . '/Views/example.html.twig', $sandbox . '/Views/example.html.twig');

    if (!$coreOnly)
    {
        $loader = require $vendor;
        $loader->setPsr4('App\\', []);
        mkdir($sandbox . '/Packages');
        file_put_contents($sandbox . '/Packages/autoload.php', '<?php $loader = require ' . var_export($vendor, true) . '; $loader->setPsr4("App\\\\", [dirname(__DIR__)]); return $loader;');
    }

    require $sandbox . '/Core/Autoloader.php';
    require __DIR__ . '/Unit.php';
    require __DIR__ . '/Integration.php';
}
finally
{
    removeTree($sandbox);
}

$failed = 0;
foreach ($results as [$passed, $name, $message])
{
    echo ($passed ? 'PASS' : 'FAIL') . " $name\n";

    if (!$passed)
    {
        $failed++;
        fwrite(STDERR, "$message\n");
    }
}

echo count($results) . ' tests, ' . $failed . " failures.\n";
if ($coreOnly) echo "CORE ONLY: Twig, TOML and dependency-enabled HTTP tests were not run.\n";
exit($failed === 0 ? 0 : 1);
