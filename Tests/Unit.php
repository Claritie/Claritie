<?php

use App\Core\Bootstrap;
use App\Core\Config;
use App\Core\EventInterface\iGet;
use App\Core\EventInterface\iHandle;
use App\Core\EventInterface\iPost;
use App\Core\Middleware\AbstractMiddleware;
use App\Core\Middleware\MiddlewareInterface;
use App\Core\Middleware\Pipeline;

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

test('Event interfaces retain public void and variadic contracts', function ()
{
    foreach ([iGet::class => 'get', iPost::class => 'post', iHandle::class => 'handle'] as $interface => $method)
    {
        $reflection = new ReflectionMethod($interface, $method);
        same(true, $reflection->isPublic());
        same('void', (string) $reflection->getReturnType());
        same($method !== 'get', $reflection->isVariadic());
    }
});

test('Middleware scanning is recursive, ordered and independent of cwd', function () use ($sandbox)
{
    $cwd = getcwd();
    file_put_contents($sandbox . '/Middleware/PreProcessing/.Hidden.php', '<?php');
    file_put_contents($sandbox . '/Middleware/PreProcessing/ignore.txt', 'ignore');
    mkdir($sandbox . '/Middleware/PreProcessing/Empty.php');
    chdir(sys_get_temp_dir());

    try
    {
        $pipeline = new Pipeline();
        same(['App\\Middleware\\PreProcessing\\ZFirst', 'App\\Middleware\\PreProcessing\\AGroup\\Inner'], $pipeline->preMiddleware());
        same(['App\\Middleware\\PostProcessing\\After'], $pipeline->postMiddleware());
    }
    finally
    {
        chdir($cwd);
        unlink($sandbox . '/Middleware/PreProcessing/.Hidden.php');
        unlink($sandbox . '/Middleware/PreProcessing/ignore.txt');
        rmdir($sandbox . '/Middleware/PreProcessing/Empty.php');
    }
});

test('Missing middleware directory returns the supplied list', function ()
{
    $scanner = new class
    {
        use AbstractMiddleware;

        public function scan(): array
        {
            return $this->scanDirectory('/DoesNotExist', 'App\\', ['existing']);
        }
    };
    same(['existing'], $scanner->scan());
});

test('Pipeline passes request changes and preserves handler result', function ()
{
    $GLOBALS['claritieTrace'] = [];
    $result = (new Pipeline())->process(['parameters' => ['rewrite']], function ($request)
    {
        $GLOBALS['claritieTrace'][] = 'handler';

        return $request['parameters'];
    });
    same(['rewritten'], $result);
    same(['pre first', 'pre nested', 'handler', 'post', 'pre first return'], $GLOBALS['claritieTrace']);
});

test('Pipeline works when neither middleware directory exists', function () use ($sandbox)
{
    $pre = $sandbox . '/Middleware/PreProcessing';
    $post = $sandbox . '/Middleware/PostProcessing';
    rename($pre, $pre . '.disabled');
    rename($post, $post . '.disabled');

    try
    {
        same('response', (new Pipeline())->process(['parameters' => []], fn ($request) => 'response'));
    }
    finally
    {
        rename($pre . '.disabled', $pre);
        rename($post . '.disabled', $post);
    }
});

test('Pipeline rejects an invalid middleware class', function () use ($sandbox)
{
    $file = $sandbox . '/Middleware/PreProcessing/ZZInvalid.php';
    file_put_contents($file, '<?php namespace App\\Middleware\\PreProcessing; class ZZInvalid {}');

    try
    {
        throws(RuntimeException::class, fn () => (new Pipeline())->process(['parameters' => []], fn ($request) => null));
    }
    finally
    {
        unlink($file);
    }
});

test('Config default is available before load and rejects missing files', function () use ($sandbox)
{
    same('fallback', Config::get('absent', 'fallback'));
    same(null, Config::get('absent'));
    throws(InvalidArgumentException::class, fn () => Config::load($sandbox . '/missing.toml'));
    throws(InvalidArgumentException::class, fn () => Config::load($sandbox));
});

if (!$coreOnly)
{
    test('Config parses real TOML and reloads a changed or different file', function () use ($sandbox)
    {
        $file = $sandbox . '/Configurations/test.toml';
        same(['name' => 'Claritie', 'application' => ['production' => false]], Config::load($sandbox . '/Configurations/example.toml'));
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

    test('Bootstrap renders and escapes Twig values and honors options', function ()
    {
        Bootstrap::init();
        same('&lt;b&gt;' . "\n", Bootstrap::$twig->render('escape.html.twig', ['value' => '<b>']));
        same(false, Bootstrap::$twig->getCache());
        Bootstrap::init(['strict_variables' => true]);
        throws(Twig\Error\RuntimeError::class, fn () => Bootstrap::$twig->render('escape.html.twig'));
        Bootstrap::init();
    });
}
