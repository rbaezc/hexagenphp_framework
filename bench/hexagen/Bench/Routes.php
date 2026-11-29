<?php
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Route;
use HexaGen\Slices\Bench\Controller\BenchController;

return function (RouteCollection $routes) {
    foreach (['json' => 'hello', 'db' => 'db', 'list' => 'list'] as $path => $action) {
        $routes->add("bench_{$path}", new Route("/{$path}", [
            '_controller' => [BenchController::class, $action],
        ], [], [], '', [], ['GET']));
    }
};
