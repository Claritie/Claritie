<?php

use App\Core\Bootstrap;
use App\Core\Config;
use App\Core\EventInterface\iGet;
use App\Core\EventInterface\iHandle;
use App\Core\EventInterface\iPost;
use App\Core\Middleware\AbstractMiddleware;
use App\Core\Middleware\MiddlewareInterface;
use App\Core\Middleware\Pipeline;

// Verify the fallback loader resolves valid classes and leaves invalid or foreign names alone.
test('Autoloader resolves framework classes and interfaces', function ()
{
    same(true, class_exists(Pipeline::class));
    same(true, interface_exists(iGet::class));
    same(true, interface_exists(iPost::class));
    same(true, interface_exists(iHandle::class));
    same(true, interface_exists(MiddlewareInterface::class));
    same(false, class_exists('External\\NoSuchClass'));
    same(false, class_exists('App\\Core\\NoSuchClass'));
    same(false, class_exists('App\\..\\Core\\Dispatcher'));
});

// Guard the original event contracts against accidental signature changes.
test('Event interfaces retain public void and variadic contracts', function ()
{
    // Inspect every event interface using its expected method name.
    foreach ([iGet::class => 'get', iPost::class => 'post', iHandle::class => 'handle'] as $interface => $method)
    {
        // Read method metadata without constructing an event.
        $reflection = new ReflectionMethod($interface, $method);
        same(true, $reflection->isPublic());
        same('void', (string) $reflection->getReturnType());
        // Only POST and generic handlers accept variadic route parameters.
        same($method !== 'get', $reflection->isVariadic());
    }
});

// Exercise recursive discovery, sort order and working-directory independence.
test('Middleware scanning is recursive, ordered and independent of cwd', function () use ($sandbox)
{
    // Save the original working directory for restoration after the test.
    $cwd = getcwd();
    // Create a hidden PHP file that the scanner must ignore.
    file_put_contents($sandbox.'/Middleware/PreProcessing/.Hidden.php', '<?php');
    // Create a non-PHP file that must not become a middleware class.
    file_put_contents($sandbox.'/Middleware/PreProcessing/ignore.txt', 'ignore');
    // Use a directory with a PHP-looking name to test filesystem type checks.
    mkdir($sandbox.'/Middleware/PreProcessing/Empty.php');
    // Move outside the repository to prove discovery uses source-relative paths.
    chdir(sys_get_temp_dir());

    // Ensure all temporary entries and the working directory are restored.
    try
    {
        // Construct the real discovery consumer to inspect both stage lists.
        $pipeline = new Pipeline();
        same(['App\\Middleware\\PreProcessing\\ZFirst', 'App\\Middleware\\PreProcessing\\AGroup\\Inner'], $pipeline->preMiddleware());
        same(['App\\Middleware\\PostProcessing\\After'], $pipeline->postMiddleware());
    }
    // Undo test-only filesystem and process changes even after a failure.
    finally
    {
        chdir($cwd);
        unlink($sandbox.'/Middleware/PreProcessing/.Hidden.php');
        unlink($sandbox.'/Middleware/PreProcessing/ignore.txt');
        rmdir($sandbox.'/Middleware/PreProcessing/Empty.php');
    }
});

// Confirm a nonexistent scan path does not discard an existing accumulator.
test('Missing middleware directory returns the supplied list', function ()
{
    // Expose the private trait scanner through a minimal anonymous test adapter.
    $scanner = new class
    {
        use AbstractMiddleware;

        // Request a known missing directory with a prepopulated class list.
        public function scan(): array
        {
            // Return the scan result for the accumulator assertion.

            return $this->scanDirectory('/DoesNotExist', 'App\\', ['existing']);
        }
    };
    same(['existing'], $scanner->scan());
});

// Verify request mutation, stage order and propagation of the event's return value.
test('Pipeline passes request changes and preserves handler result', function ()
{
    // Reset the trace so this case observes only its own pipeline execution.
    $GLOBALS['claritieTrace'] = [];
    // Capture the pipeline result using a handler that records execution and echoes the rewritten data as a value.
    $result = (new Pipeline())->process(['parameters' => ['rewrite']], function ($request)
    {
        // Mark the point at which the event callback runs.
        $GLOBALS['claritieTrace'][] = 'handler';
        // Return the modified parameters to verify result propagation.

        return $request['parameters'];
    });
    same(['rewritten'], $result);
    same(['pre first', 'pre nested', 'handler', 'post', 'pre first return'], $GLOBALS['claritieTrace']);
});

// Confirm absent middleware directories behave as empty chains.
test('Pipeline works when neither middleware directory exists', function () use ($sandbox)
{
    // Locate the fixture pre-processing directory so it can be temporarily hidden.
    $pre = $sandbox.'/Middleware/PreProcessing';
    // Locate the corresponding post-processing directory.
    $post = $sandbox.'/Middleware/PostProcessing';
    // Temporarily remove pre middleware from discovery without deleting fixtures.
    rename($pre, $pre.'.disabled');
    // Temporarily remove post middleware from discovery as well.
    rename($post, $post.'.disabled');

    // Run the bare handler while ensuring the original directory names are restored.
    try
    {
        // Use a constant terminal response to check empty-chain behavior; neither arrow needs the request.
        same('response', (new Pipeline())->process(['parameters' => []], fn ($request) => 'response'));
    }
    // Restore both fixture stages for subsequent cases.
    finally
    {
        rename($pre.'.disabled', $pre);
        rename($post.'.disabled', $post);
    }
});

// Prove discovery alone is insufficient: middleware must implement the interface.
test('Pipeline rejects an invalid middleware class', function () use ($sandbox)
{
    // Choose a filename that sorts first so the invalid class is reached immediately.
    $file = $sandbox.'/Middleware/PreProcessing/ZZInvalid.php';
    // Write a deliberately invalid middleware class only inside the sandbox.
    file_put_contents($file, '<?php namespace App\\Middleware\\PreProcessing; class ZZInvalid {}');

    // Assert rejection while guaranteeing removal of the temporary class file.
    try
    {
        // Expect the contract check to fail before the no-op terminal callback executes.
        throws(RuntimeException::class, fn () => (new Pipeline())->process(['parameters' => []], fn ($request) => null));
    }
    // Remove the invalid fixture to avoid contaminating later tests.
    finally
    {
        unlink($file);
    }
});

// Verify lookup before loading and validation of unreadable/non-file paths.
test('Config default is available before load and rejects missing files', function () use ($sandbox)
{
    same('fallback', Config::get('absent', 'fallback'));
    same(null, Config::get('absent'));
    throws(InvalidArgumentException::class, fn () => Config::load($sandbox.'/missing.toml'));
    throws(InvalidArgumentException::class, fn () => Config::load($sandbox));
});

// Skip only tests requiring real Composer packages when offline mode was requested.
if (!$coreOnly)
{
    // Verify actual TOML parsing, reloads, falsey values and atomic replacement after parse failure.
    test('Config parses real TOML and reloads a changed or different file', function () use ($sandbox)
    {
        // Allocate a temporary configuration file for reload and invalid-input scenarios.
        $file = $sandbox.'/Configurations/test.toml';
        same(['name' => 'Claritie', 'application' => ['production' => false]], Config::load($sandbox.'/Configurations/example.toml'));
        same('Claritie', Config::get('name'));
        same(['production' => false], Config::get('application'));
        // Use zero to verify the default is not substituted for a legitimate falsey value.
        file_put_contents($file, "value = 0\n");
        same(['value' => 0], Config::load($file));
        same(0, Config::get('value', 99));
        same(null, Config::get('name'));
        // Change the same file to ensure reloads are not stuck on cached data.
        file_put_contents($file, "value = 2\n");
        same(['value' => 2], Config::load($file));
        // Supply malformed TOML to prove a failed load preserves the last good configuration.
        file_put_contents($file, "[broken\n");
        throws(Throwable::class, fn () => Config::load($file));
        same(2, Config::get('value'));
    });

    // Test the real Twig environment, default escaping and caller option precedence.
    test('Bootstrap renders and escapes Twig values and honors options', function ()
    {
        Bootstrap::init();
        same('&lt;b&gt;'."\n", Bootstrap::$twig->render('escape.html.twig', ['value' => '<b>']));
        same(false, Bootstrap::$twig->getCache());
        // Enable strict variables so a missing template value causes an error.
        Bootstrap::init(['strict_variables' => true]);
        throws(Twig\Error\RuntimeError::class, fn () => Bootstrap::$twig->render('escape.html.twig'));
        // Restore default Twig options for subsequent tests.
        Bootstrap::init();
    });
}
