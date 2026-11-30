<?php

namespace App\Events\Example;

use App\Core\Bootstrap;
use App\Core\EventInterface\iGet;

/** Bundled example event demonstrating the Twig rendering workflow. */
final class Index implements iGet
{
    /** Serve the example page through the shared Twig renderer. */
    #[\Override]
    public function get(): void
    {
        // Render the example template with a demonstration value and emit the HTML body.
        echo Bootstrap::$twig->render('example.html.twig', ['name' => 'Claritie']);
    }
}
