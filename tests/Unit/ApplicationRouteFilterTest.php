<?php

use App\Http\Controllers\DashboardController;
use App\Support\Wayfinder\ApplicationRouteFilter;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Inertia\DevTools\Http\EntriesController;

test('it retains application controller and closure routes while excluding package controllers', function () {
    $applicationControllerRoute = new Route(['GET'], '/test/application', [DashboardController::class, 'index']);
    $applicationControllerRoute->name('test.application');

    $packageControllerRoute = new Route(['GET'], '/test/package', [EntriesController::class, 'index']);
    $packageControllerRoute->name('test.package');

    $routes = app(Router::class)->getRoutes();
    $routes->add($applicationControllerRoute);
    $routes->add($packageControllerRoute);

    $applicationRoutes = app(ApplicationRouteFilter::class)->filter($routes);

    expect($applicationRoutes->getByName('test.application'))->toBe($applicationControllerRoute)
        ->and($applicationRoutes->getByName('lang.namespace'))->not->toBeNull()
        ->and($applicationRoutes->getByName('test.package'))->toBeNull();
});
