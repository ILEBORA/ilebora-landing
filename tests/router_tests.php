<?php

require 'vendor/autoload.php';

require_once __DIR__ . '/src/BoraRouter.php';

$router = new Ilebora\BoraRouter(
    [],
    '/landing',
    [],
    __DIR__ . '/.logs/routes.log'
);

$router->addRoute(
    'GET',
    '/',
    function () {
        echo 'home';
    }
);

$router->getMatch();