<?php

namespace App\Support\Wayfinder;

use Closure;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\RouteCollectionInterface;
use ReflectionFunction;

class ApplicationRouteFilter
{
    public function filter(RouteCollectionInterface $routes): RouteCollection
    {
        $applicationRoutes = new RouteCollection;

        foreach ($routes as $route) {
            if ($this->isApplicationRoute($route)) {
                $applicationRoutes->add($route);
            }
        }

        return $applicationRoutes;
    }

    private function isApplicationRoute(Route $route): bool
    {
        $controller = $route->getControllerClass();

        if ($controller !== null) {
            return str_starts_with($controller, 'App\\');
        }

        $action = $route->getAction('uses');

        if (!$action instanceof Closure) {
            return false;
        }

        $file = (new ReflectionFunction($action))->getFileName();

        if ($file === false) {
            return false;
        }

        $projectPath = rtrim(str_replace('\\', '/', base_path()), '/') . '/';
        $filePath = str_replace('\\', '/', realpath($file) ?: $file);

        return str_starts_with($filePath, $projectPath . 'app/')
            || str_starts_with($filePath, $projectPath . 'routes/');
    }
}
