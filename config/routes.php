<?php

use Ilebora\BoraController;

return [

    // Landing pages
    [
        'method' => 'GET',
        'path'   => '/',
        'action' => BoraController::class . '@home',
    ],

    [
        'method' => 'GET',
        'path'   => '/about',
        'action' => BoraController::class . '@about',
    ],

    [
        'method' => 'GET',
        'path'   => '/solutions',
        'action' => BoraController::class . '@solutions',
    ],

    [
        'method' => 'GET',
        'path'   => '/impact',
        'action' => BoraController::class . '@impact',
    ],

    [
        'method' => 'GET',
        'path'   => '/contact',
        'action' => BoraController::class . '@contact',
    ],

    [
        'method' => 'POST',
        'path'   => '/contact',
        'action' => BoraController::class . '@submitContact',
    ],

    // Assets
    [
        'method' => 'GET',
        'path'   => '/assets',
        'action' => BoraController::class . '@assets',
    ],

    [
        'method' => 'GET',
        'path'   => '/assets/libs/{lib:a}/{version:v}/{type:a}/{file:p}',
        'action' => BoraController::class . '@libs',
    ],

    [
        'method' => 'GET',
        'path'   => '/assets/plugins/{lib:a}/{plugin:a}/{type:a}/{version:v}',
        'action' => BoraController::class . '@plugins',
    ],

    // Legal
    [
        'method' => 'GET',
        'path'   => '/privacy',
        'action' => BoraController::class . '@privacy',
    ],

    [
        'method' => 'GET',
        'path'   => '/terms',
        'action' => BoraController::class . '@terms',
    ],

    [
        'method' => 'GET',
        'path'   => '/join',
        'action' => BoraController::class . '@join',
    ],

    // PWA
    [
        'method' => 'GET',
        'path'   => '/manifest.json',
        'action' => BoraController::class . '@manifest',
    ],

    [
        'method' => 'GET',
        'path'   => '/sw.js',
        'action' => BoraController::class . '@serviceWorker',
    ],
];
