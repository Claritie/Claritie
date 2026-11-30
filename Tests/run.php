<?php

// Expose all diagnostics so tests detect runtime compatibility problems.
error_reporting(E_ALL);
// Convert enabled PHP diagnostics to exceptions so failures are recorded by the harness.
set_error_handler(function ($severity, $message, $file, $line)
{
    // Honor the current error-reporting mask, including deliberately suppressed readiness probes.
    if (!(error_reporting() & $severity))
    {
        // Leave disabled diagnostics to PHP's normal handling.

        return false;
    }
    // Fail the current test with the original diagnostic location.

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Resolve the source checkout independently of the current working directory.
$root = dirname(__DIR__);
// Allow explicitly requested offline testing without third-party dependencies.
$coreOnly = in_array('--core-only', $argv, true);
// Locate the project's configured Composer autoloader.
$vendor = $root.'/Packages/autoload.php';

// Require real dependencies for the full suite rather than silently skipping integration coverage.
if (!$coreOnly && !is_file($vendor))
{
    fwrite(STDERR, "Composer dependencies are missing. Run composer install, or use --core-only for offline core tests.\n");
    exit(1);
}

// Use a random isolated temporary tree so tests never mutate the checkout.
$sandbox = sys_get_temp_dir().'/claritie-tests-'.bin2hex(random_bytes(8));
// Create the sandbox with owner-only permissions.
mkdir($sandbox, 0700);

/** Recursively copy a source tree to a disposable test destination. */
function copyTree(string $source, string $target): void
{
    // Create destination directories only when they are missing.
    if (!is_dir($target)) mkdir($target, 0700, true);

    // Copy every non-dot entry while retaining relative paths.
    foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $entry)
    {
        // Construct the corresponding target path for this entry.
        $path = $target.'/'.$entry->getFilename();

        // Recurse into directories; copy individual files without changing contents.
        if ($entry->isDir()) copyTree($entry->getPathname(), $path);
        // Preserve fixture file contents verbatim.
        else copy($entry->getPathname(), $path);
    }
}

/** Recursively delete a disposable tree without following symbolic links. */
function removeTree(string $path): void
{
    // Remove each child before deleting its parent directory.
    foreach (new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS) as $entry)
    {
        // Recurse only into real directories, never follow symlinks during cleanup.
        if ($entry->isDir() && !$entry->isLink()) removeTree($entry->getPathname());
        // Remove files and symlinks themselves.
        else unlink($entry->getPathname());
    }

    // Remove the now-empty sandbox directory.
    rmdir($path);
}

/** Assert strict equality and report the expected and actual values. */
function same($expected, $actual): void
{
    // Use strict equality so type differences and ordering differences fail tests.
    if ($expected !== $actual)
    {
        // Include both values in the assertion failure for diagnosis.

        throw new RuntimeException('Expected '.var_export($expected, true).', got '.var_export($actual, true));
    }
}

/** Assert that a callable throws an exception matching the requested class. */
function throws(string $class, callable $callback): void
{
    // Invoke the operation expected to fail.
    try
    {
        $callback();
    }
    // Inspect any exception or PHP error from the operation.
    catch (Throwable $exception)
    {
        // Accept only the requested exception type or a subtype.
        if ($exception instanceof $class)
        {
            // Mark the expected exception as a successful assertion.

            return;
        }
        // Preserve unexpected exception details instead of masking the failure.

        throw $exception;
    }
    // Fail when the callback completes without the expected exception.

    throw new RuntimeException('Expected exception: '.$class);
}

// Collect all test outcomes before printing the final summary.
$results = [];

/** Execute and record one named test while allowing subsequent tests to continue. */
function test(string $name, callable $callback): void
{
    // Share the result list with the top-level test runner.
    global $results;

    // Run a single test independently so another failure cannot prevent later cases.
    try
    {
        $callback();
        // Record a successful case and its human-readable name.
        $results[] = [true, $name, ''];
    }
    // Capture unexpected failures without stopping the remaining suite.
    catch (Throwable $exception)
    {
        // Record the diagnostic text for later reporting.
        $results[] = [false, $name, (string) $exception];
    }
}

// Ensure the temporary test tree is cleaned after setup and execution.
try
{
    // Copy the production framework and public entry point into the sandbox.
    foreach (['Core', 'public'] as $directory)
    {
        copyTree($root.'/'.$directory, $sandbox.'/'.$directory);
    }
    // Include the root controller delegated to by the public entry point.
    copy($root.'/index.php', $sandbox.'/index.php');
    // Install test-only events, middleware and templates into the isolated tree.
    copyTree(__DIR__.'/Fixtures', $sandbox);
    // Include the real example event for the dependency-enabled HTTP smoke test.
    copyTree($root.'/Events/Example', $sandbox.'/Events/Example');
    // Create isolated configuration storage for the TOML test inputs.
    mkdir($sandbox.'/Configurations');
    // Seed a known valid TOML file without modifying the checkout.
    copy($root.'/Configurations/example.toml', $sandbox.'/Configurations/example.toml');
    // Copy the real greeting template for the end-to-end rendering test.
    copy($root.'/Views/example.html.twig', $sandbox.'/Views/example.html.twig');

    // Bridge to installed third-party libraries only for the full suite.
    if (!$coreOnly)
    {
        // Obtain the real Composer loader for Twig and TOML.
        $loader = require $vendor;
        // Disable the checkout App namespace so the sandbox loader resolves application classes.
        $loader->setPsr4('App\\', []);
        // Reproduce the configured vendor location for the sandbox HTTP controller.
        mkdir($sandbox.'/Packages');
        // Generate a sandbox Composer bridge for the separate HTTP test process.
        file_put_contents($sandbox.'/Packages/autoload.php', '<?php $loader = require '.var_export($vendor, true).'; $loader->setPsr4("App\\\\", [dirname(__DIR__)]); return $loader;');
    }

    // Register the sandbox fallback loader before running the in-process cases.
    require $sandbox.'/Core/Autoloader.php';
    // Run isolated component tests before composing the full HTTP lifecycle.
    require __DIR__.'/Unit.php';
    // Exercise dispatcher composition and the actual HTTP boundary.
    require __DIR__.'/Integration.php';
}
// Always remove temporary files after the suite, even on setup failure.
finally
{
    removeTree($sandbox);
}

// Start the final failure counter at zero.
$failed = 0;
// Print each case and collect the count of unsuccessful cases.
foreach ($results as [$passed, $name, $message])
{
    echo ($passed ? 'PASS' : 'FAIL')." $name\n";

    // Include diagnostics only for failed cases.
    if (!$passed)
    {
        // Increment the count used to select the process exit status.
        $failed++;
        fwrite(STDERR, "$message\n");
    }
}

echo count($results).' tests, '.$failed." failures.\n";
// Explicitly disclose the dependency-enabled coverage omitted by offline mode.
if ($coreOnly) echo "CORE ONLY: Twig, TOML and dependency-enabled HTTP tests were not run.\n";
// Return a nonzero process status whenever any test failed.
exit($failed === 0 ? 0 : 1);
