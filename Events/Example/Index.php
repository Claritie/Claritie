<?php

namespace App\Events\Example;

use App\Core\Bootstrap;
use App\Core\EventInterface\iGet;

// Provide a minimal runnable GET event demonstrating Twig rendering.
final class Index implements iGet
{
    // Implement the iGet contract; render the example page through the initialized Twig environment.
    #[\Override]
    public function get(): void
    {
        // Emit the rendered HTML directly with a sample template variable.
        echo Bootstrap::$twig->render('example.html.twig', ['name' => 'Claritie']);
    }
}
