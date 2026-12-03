<?php
require_once __DIR__ . '/vendor/autoload.php';

define('APP_VERSION', '1.0.0');

$app = new Ilebora\BoraApp(__DIR__, 'ilebora-landing');

$app->run();