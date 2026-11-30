<?php

use App\Core\Bootstrap;
use App\Core\Config;
use App\Core\EventInterface\iGet;
use App\Core\EventInterface\iHandle;
use App\Core\EventInterface\iPost;
use App\Core\Middleware\AbstractMiddleware;
use App\Core\Middleware\MiddlewareInterface;
use App\Core\Middleware\Pipeline;

// Regression scenario: Autoloader resolves framework classes and interfaces.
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

// Regression scenario: Event interfaces retain public void and variadic contracts.
test('Event interfaces retain public void and variadic contracts', function ()
{
    // Check each public event contract with reflection instead of relying on source text.
    foreach ([iGet::class => 'get', iPost::class => 'post', iHandle::class => 'handle'] as $interface => $method)
    {
        // Inspect the declared method signature for the current interface.
        $reflection = new ReflectionMethod($interface, $method);
        same(true, $reflection->isPublic());
        same('void', (string) $reflection->getReturnType());
        same($method !== 'get', $reflection->isVariadic());
    }
});

// Regression scenario: Middleware scanning is recursive, ordered and independent of cwd.
test('Middleware scanning is recursive, ordered and independent of cwd', function () use ($sandbox)
{
    // Save the working directory so the test can restore it after deliberately changing it.
    $cwd = getcwd();
    file_put_contents($sandbox.'/Middleware/PreProcessing/.Hidden.php', '<?php');
    file_put_contents($sandbox.'/Middleware/PreProcessing/ignore.txt', 'ignore');
    mkdir($sandbox.'/Middleware/PreProcessing/Empty.php');
    chdir(sys_get_temp_dir());

    // Run discovery in an unrelated working directory without leaving fixture changes behind.
    try
    {
        // Exercise the actual discovery traits through their production consumer.
        $pipeline = new Pipeline();
        same(['App\\Middleware\\PreProcessing\\ZFirst', 'App\\Middleware\\PreProcessing\\AGroup\\Inner'], $pipeline->preMiddleware());
        same(['App\\Middleware\\PostProcessing\\After'], $pipeline->postMiddleware());
    }
    // Restore the working directory and remove all temporary discovery fixtures.
    finally
    {
        chdir($cwd);
        unlink($sandbox.'/Middleware/PreProcessing/.Hidden.php');
        unlink($sandbox.'/Middleware/PreProcessing/ignore.txt');
        rmdir($sandbox.'/Middleware/PreProcessing/Empty.php');
    }
});

// Regression scenario: Missing middleware directory returns the supplied list.
test('Missing middleware directory returns the supplied list', function ()
{
    // Expose the private discovery helper through an isolated anonymous test class.
    $scanner = new class
    {
        use AbstractMiddleware;

        /** Expose the missing-directory discovery scenario without changing production visibility. */
        public function scan(): array
        {
            // Verify that a missing directory leaves an existing accumulator untouched.

            return $this->scanDirectory('/DoesNotExist', 'App\\', ['existing']);
        }
    };
    same(['existing'], $scanner->scan());
});

// Regression scenario: Pipeline passes request changes and preserves handler result.
test('Pipeline passes request changes and preserves handler result', function ()
{
    // Clear prior middleware execution history.
    $GLOBALS['claritieTrace'] = [];
    // Run the actual pipeline and capture its returned value after middleware rewrites the request.
    $result = (new Pipeline())->process(['parameters' => ['rewrite']], function ($request)
    {
        // Record the terminal handler's position in the middleware trace.
        $GLOBALS['claritieTrace'][] = 'handler';
        // Return the rewritten parameters to verify the pipeline preserves the handler result.

        return $request['parameters'];
    });
    same(['rewritten'], $result);
    same(['pre first', 'pre nested', 'handler', 'post', 'pre first return'], $GLOBALS['claritieTrace']);
});

// Regression scenario: Pipeline works when neither middleware directory exists.
test('Pipeline works when neither middleware directory exists', function () use ($sandbox)
{
    // Locate the pre-processing fixture directory for temporary removal.
    $pre = $sandbox.'/Middleware/PreProcessing';
    // Locate the post-processing fixture directory for temporary removal.
    $post = $sandbox.'/Middleware/PostProcessing';
    rename($pre, $pre.'.disabled');
    rename($post, $post.'.disabled');

    // Exercise the pipeline with both optional directories absent.
    try
    {
        same('response', (new Pipeline())->process(['parameters' => []], fn ($request) => 'response'));
    }
    // Restore both directories so other tests see the original fixtures.
    finally
    {
        rename($pre.'.disabled', $pre);
        rename($post.'.disabled', $post);
    }
});

// Regression scenario: Pipeline rejects an invalid middleware class.
test('Pipeline rejects an invalid middleware class', function () use ($sandbox)
{
    // Choose a PHP filename that will be discovered before the ordinary middleware.
    $file = $sandbox.'/Middleware/PreProcessing/ZZInvalid.php';
    file_put_contents($file, '<?php namespace App\\Middleware\\PreProcessing; class ZZInvalid {}');

    // Assert that discovery of a nonconforming class fails at invocation.
    try
    {
        throws(RuntimeException::class, fn () => (new Pipeline())->process(['parameters' => []], fn ($request) => null));
    }
    // Remove the intentionally invalid middleware fixture.
    finally
    {
        unlink($file);
    }
});

// Regression scenario: Config default is available before load and rejects missing files.
test('Config default is available before load and rejects missing files', function () use ($sandbox)
{
    same('fallback', Config::get('absent', 'fallback'));
    same(null, Config::get('absent'));
    throws(InvalidArgumentException::class, fn () => Config::load($sandbox.'/missing.toml'));
    throws(InvalidArgumentException::class, fn () => Config::load($sandbox));
});

// Run the real TOML and Twig cases only after Composer dependencies have been loaded.
if (!$coreOnly)
{
    // Regression scenario: Config parses real TOML and reloads a changed or different file.
    test('Config parses real TOML and reloads a changed or different file', function () use ($sandbox)
    {
        // Use a temporary TOML file to verify reload behavior and parse-failure atomicity.
        $file = $sandbox.'/Configurations/test.toml';
        same(['name' => 'Claritie', 'application' => ['production' => false]], Config::load($sandbox.'/Configurations/example.toml'));
        same('Claritie', Config::get('name'));
        same(['production' => false], Config::get('application'));
        file_put_contents($file, "value = 0\n");
        same(['value' => 0], Config::load($file));
        same(0, Config::get('value', 99));
        same(null, Config::get('name'));
        file_put_contents($file, "value = 2\n");
        same(['value' => 2], Config::load($file));
        file_put_contents($file, "[broken\n");
        throws(Throwable::class, fn () => Config::load($file));
        same(2, Config::get('value'));
    });

    // Regression scenario: Bootstrap renders and escapes Twig values and honors options.
    test('Bootstrap renders and escapes Twig values and honors options', function ()
    {
        Bootstrap::init();
        same('&lt;b&gt;'."\n", Bootstrap::$twig->render('escape.html.twig', ['value' => '<b>']));
        same(false, Bootstrap::$twig->getCache());
        Bootstrap::init(['strict_variables' => true]);
        throws(Twig\Error\RuntimeError::class, fn () => Bootstrap::$twig->render('escape.html.twig'));
        Bootstrap::init();
    });
}
