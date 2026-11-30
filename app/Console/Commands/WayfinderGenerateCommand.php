<?php

namespace App\Console\Commands;

use App\Support\Wayfinder\ApplicationRouteFilter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Routing\Router;

#[Signature('wayfinder:generate-app {--with-form : Generate form helper variants}')]
#[Description('Generate Wayfinder definitions for application routes and actions')]
class WayfinderGenerateCommand extends Command
{
    public function handle(ApplicationRouteFilter $routeFilter, Router $router): int
    {
        $router->setRoutes($routeFilter->filter($router->getRoutes()));

        $options = $this->option('with-form') ? ['--with-form' => true] : [];

        return $this->call('wayfinder:generate', $options);
    }
}
