<?php

namespace App\Events\Example;

use App\Core\Bootstrap;
use App\Core\EventInterface\iGet;

final class Index implements iGet
{
    #[\Override]
    public function get(): void
    {
        echo Bootstrap::$twig->render('example.html.twig', ['name' => 'Claritie']);
    }
}
