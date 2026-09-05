<?php

require_once __DIR__ . '/vendor/autoload.php';
// require_once __DIR__ . '/src/EnvLoader.php';
// require_once __DIR__ . '/src/BoraRouter.php';
// require_once __DIR__ . '/src/BoraController.php';

use Ilebora\EnvLoader;
use Ilebora\BoraRouter;
use Ilebora\BoraController;

EnvLoader::load(__DIR__, 'ilebora-landing');


$basePath = $_ENV['APP_BASE_PATH'] ?? '/';

$router = new BoraRouter(
    [],
    '/landing',
    [],
    __DIR__ . '/.logs/routes.log'
);

define('APP_VERSION', '1.0.0');

// --------------------------------------------------
// LANDING PAGES
// --------------------------------------------------

$router->addRoute(
    'GET',
    '/',
    'Ilebora\\BoraController@home'
);

$router->addRoute(
    'GET',
    '/about',
    'Ilebora\\BoraController@about'
);

$router->addRoute(
    'GET',
    '/solutions',
    'Ilebora\\BoraController@solutions'
);

$router->addRoute(
    'GET',
    '/impact',
    'Ilebora\\BoraController@impact'
);

$router->addRoute(
    'GET',
    '/contact',
    'Ilebora\\BoraController@contact'
);


// --------------------------------------------------
// ASSETS
// --------------------------------------------------

$router->addRoute(
    'GET',
    '/assets',
    'Ilebora\\BoraController@assets'
);

$router->addRoute(
    'GET',
    '/assets/libs/{lib:a}/{version:v}/{type:a}/{file:p}',
    'Ilebora\\BoraController@libs'
);

$router->addRoute(
    'GET',
    '/assets/plugins/{lib:a}/{plugin:a}/{type:a}/{version:v}',
    'Ilebora\\BoraController@plugins'
);

//
$router->addRoute(
    'POST',
    '/contact',
    'Ilebora\\BoraController@submitContact'
);

$router->addRoute(
    'GET',
    '/privacy',
    'Ilebora\\BoraController@privacy'
);

$router->addRoute(
    'GET',
    '/terms',
    'Ilebora\\BoraController@terms'
);

$router->addRoute(
    'GET',
    '/join',
    'Ilebora\\BoraController@join'
);

//

$router->addRoute(
    'GET',
    '/manifest.json',
    'Ilebora\\BoraController@manifest'
);

$router->addRoute(
    'GET',
    '/sw.js',
    'Ilebora\\BoraController@serviceWorker'
);

// --------------------------------------------------
// DISPATCH
// --------------------------------------------------

$router->getMatch();