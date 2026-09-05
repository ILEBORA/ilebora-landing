<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/BoraRouter.php';
require_once __DIR__ . '/src/BoraController.php';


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
    'BoraController@home'
);

$router->addRoute(
    'GET',
    '/about',
    'BoraController@about'
);

$router->addRoute(
    'GET',
    '/solutions',
    'BoraController@solutions'
);

$router->addRoute(
    'GET',
    '/impact',
    'BoraController@impact'
);

$router->addRoute(
    'GET',
    '/contact',
    'BoraController@contact'
);


// --------------------------------------------------
// ASSETS
// --------------------------------------------------

$router->addRoute(
    'GET',
    '/assets',
    'BoraController@assets'
);

$router->addRoute(
    'GET',
    '/assets/libs/{lib:a}/{version:v}/{type:a}/{file:p}',
    'BoraController@libs'
);

$router->addRoute(
    'GET',
    '/assets/plugins/{lib:a}/{plugin:a}/{type:a}/{version:v}',
    'BoraController@plugins'
);

//
$router->addRoute(
    'POST',
    '/contact',
    'BoraController@submitContact'
);

$router->addRoute(
    'GET',
    '/privacy',
    'BoraController@privacy'
);

$router->addRoute(
    'GET',
    '/terms',
    'BoraController@terms'
);

$router->addRoute(
    'GET',
    '/join',
    'BoraController@join'
);

//

$router->addRoute(
    'GET',
    '/manifest.json',
    'BoraController@manifest'
);

$router->addRoute(
    'GET',
    '/sw.js',
    'BoraController@serviceWorker'
);

// --------------------------------------------------
// DISPATCH
// --------------------------------------------------

$router->getMatch();