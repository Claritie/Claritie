<?php

// Enable every PHP diagnostic so regressions cannot pass unnoticed.
error_reporting(E_ALL);
// Convert enabled PHP diagnostics to exceptions so the test harness can record failures.
set_error_handler(function ($severity, $message, $file, $line)
{
    // Respect intentionally suppressed diagnostics, such as the server readiness probe.
    if (!(error_reporting() & $severity))
    {
        // Leave suppressed diagnostics to PHP's normal handling.

        return false;
    }
    // Fail the current operation with its original diagnostic location.

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Resolve the source repository independently of the shell working directory.
$root = dirname(__DIR__);
// Allow an explicitly requested offline subset without Twig or TOML dependencies.
$coreOnly = in_array('--core-only', $argv, true);
// Locate the actual Composer autoloader in the custom package directory.
$vendor = $root.'/Packages/autoload.php';

// Fail a full run early if its required dependencies are absent.
if (!$coreOnly && !is_file($vendor))
{
    fwrite(STDERR, "Composer dependencies are missing. Run composer install, or use --core-only for offline core tests.\n");
    // Use a nonzero process status so CI cannot mistake missing dependencies for success.
    exit(1);
}

// Choose a unique temporary directory to isolate fixture files across runs.
$sandbox = sys_get_temp_dir().'/claritie-tests-'.bin2hex(random_bytes(8));
// Restrict access to the temporary copy to its owner.
mkdir($sandbox, 0700);

// Recursively copy framework and fixture files into an isolated test directory.
function copyTree(string $source, string $target): void
{
    // Create the target hierarchy only when it does not already exist.
    if (!is_dir($target)) mkdir($target, 0700, true);

    // Visit each real source entry without copying dot navigation entries.
    foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $entry)
    {
        // Preserve the relative filename in the destination tree.
        $path = $target.'/'.$entry->getFilename();

        // Recurse into directories; regular files are copied directly.
        if ($entry->isDir()) copyTree($entry->getPathname(), $path);
        // Copy leaf files into the sandbox rather than changing the originals.
        else copy($entry->getPathname(), $path);
    }
}

// Recursively remove sandbox contents without following symlinks.
function removeTree(string $path): void
{
    // Visit each child before removing its containing directory.
    foreach (new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS) as $entry)
    {
        // Recurse only into real directories, never a linked target.
        if ($entry->isDir() && !$entry->isLink()) removeTree($entry->getPathname());
        // Delete files or symlinks themselves.
        else unlink($entry->getPathname());
    }

    // Remove the now-empty sandbox directory.
    rmdir($path);
}

// Assert strict equality of both type and value and report a useful mismatch.
function same($expected, $actual): void
{
    // Use strict comparison to catch incorrect types as well as values.
    if ($expected !== $actual)
    {
        // Show both values in the failed test's diagnostic.

        throw new RuntimeException('Expected '.var_export($expected, true).', got '.var_export($actual, true));
    }
}

// Assert that a callable raises the expected exception type.
function throws(string $class, callable $callback): void
{
    // Invoke the operation that is expected to fail.
    try
    {
        $callback();
    }
    // Inspect any exception or PHP error thrown by the operation.
    catch (Throwable $exception)
    {
        // Accept the expected exception type, including subclasses.
        if ($exception instanceof $class)
        {
            // Finish successfully once the expected exception is observed.

            return;
        }
        // Preserve an unexpected exception instead of masking its cause.

        throw $exception;
    }
    // Fail if the operation completed without raising an exception.

    throw new RuntimeException('Expected exception: '.$class);
}

// Accumulate individual test outcomes for the final summary and exit code.
$results = [];

// Execute one named case and record its outcome without stopping later tests.
function test(string $name, callable $callback): void
{
    // Share the suite-wide result collection with this helper.
    global $results;

    // Run the test callback under the common failure boundary.
    try
    {
        $callback();
        // Record a successful case without an error message.
        $results[] = [true, $name, ''];
    }
    // Capture errors and assertion failures so remaining tests can continue.
    catch (Throwable $exception)
    {
        // Record the failed case and full diagnostic for reporting.
        $results[] = [false, $name, (string) $exception];
    }
}

// Guarantee removal of the temporary source copy even if suite setup fails.
try
{
    // Copy the production framework and public entry point used by the fixtures.
    foreach (['Core', 'public'] as $directory)
    {
        copyTree($root.'/'.$directory, $sandbox.'/'.$directory);
    }
    // Include the root HTTP controller referenced by the public entry point.
    copy($root.'/index.php', $sandbox.'/index.php');
    // Install only test-owned events, middleware and view fixtures.
    copyTree(__DIR__.'/Fixtures', $sandbox);
    // Include the real example event for the HTTP smoke test.
    copyTree($root.'/Events/Example', $sandbox.'/Events/Example');
    // Create a private configuration directory for parser tests.
    mkdir($sandbox.'/Configurations');
    // Use the bundled example configuration as the known parser input.
    copy($root.'/Configurations/example.toml', $sandbox.'/Configurations/example.toml');
    // Copy the real Twig view for the end-to-end rendering check.
    copy($root.'/Views/example.html.twig', $sandbox.'/Views/example.html.twig');

    // Load third-party libraries only for the full dependency-enabled suite.
    if (!$coreOnly)
    {
        // Retrieve Composer's loader to redirect first-party class resolution.
        $loader = require $vendor;
        // Prevent the original source tree from shadowing the sandbox classes.
        $loader->setPsr4('App\\', []);
        // Reproduce the production vendor-directory location in the sandbox.
        mkdir($sandbox.'/Packages');
        // Write a bridge that uses real dependencies and maps App classes to the sandbox in HTTP subprocesses.
        file_put_contents($sandbox.'/Packages/autoload.php', '<?php $loader = require '.var_export($vendor, true).'; $loader->setPsr4("App\\\\", [dirname(__DIR__)]); return $loader;');
    }

    // Register the sandbox fallback loader for the in-process tests.
    require $sandbox.'/Core/Autoloader.php';
    // Execute isolated contract and component tests first.
    require __DIR__.'/Unit.php';
    // Exercise dispatcher composition and the actual HTTP boundary.
    require __DIR__.'/Integration.php';
}
// Always remove temporary files, regardless of test or setup outcome.
finally
{
    removeTree($sandbox);
}

// Start the aggregate failure counter at zero.
$failed = 0;
// Report every recorded result in execution order.
foreach ($results as [$passed, $name, $message])
{
    // Choose a readable PASS or FAIL label from the recorded boolean outcome.
    echo ($passed ? 'PASS' : 'FAIL')." $name\n";

    // Count only failed cases and emit their detailed diagnostics.
    if (!$passed)
    {
        // Increment the total used by the process exit status.
        $failed++;
        fwrite(STDERR, "$message\n");
    }
}

echo count($results).' tests, '.$failed." failures.\n";
// Explicitly disclose which dependency-enabled cases were skipped.
if ($coreOnly) echo "CORE ONLY: Twig, TOML and dependency-enabled HTTP tests were not run.\n";
// Return shell success only when every executed test passed.
exit($failed === 0 ? 0 : 1);
