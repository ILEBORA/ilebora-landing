<?php
namespace Ilebora;

class BoraApp
{
    protected BoraRouter $router;

    public function __construct(
        protected string $baseDir,
        protected string $appName
    ) {
        $this->bootstrap();
    }

    protected function bootstrap(): void
    {
        EnvLoader::load(
            $this->baseDir,
            $this->appName
        );
        // die(print_r($_ENV));
        $this->router = new BoraRouter(
            [],
            $_ENV['APP_BASE_PATH'] ?? '/',
            [],
            $this->baseDir . '/.logs/routes.log'
        );

        $this->loadRoutes();
    }

    protected function loadRoutes(): void
    {
        $routes = require $this->baseDir . '/config/routes.php';

        foreach ($routes as $route) {
            $this->router->addRoute(
                $route['method'],
                $route['path'],
                $route['action']
            );
        }
    }

    public function run(): void
    {
        $this->router->getMatch();
    }
}