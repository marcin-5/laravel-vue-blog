<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureVisitorId;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleTranslations;
use App\Http\Middleware\NoIndexMiddleware;
use App\Http\Middleware\RedirectGuestToGroupRegistration;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackPageViews;
use App\Http\Middleware\UpdateVisitorOnLogin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'cookie_consent', 'locale', 'enneagram_theme']);
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleTranslations::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            ContentSecurityPolicy::class,
            EnsureVisitorId::class,
            UpdateVisitorOnLogin::class,
        ]);
        $middleware->insertAfterInGroup('web', StartSession::class, SetLocale::class);

        $middleware->priority([
            EncryptCookies::class,
            StartSession::class,
            SubstituteBindings::class,
            RedirectGuestToGroupRegistration::class,
            Authenticate::class,
        ]);

        $middleware->alias([
            'track-page-views' => TrackPageViews::class,
            'noindex' => NoIndexMiddleware::class,
            'group.registration' => RedirectGuestToGroupRegistration::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->header('X-Inertia')) {
                return redirect()->guest(route('login'));
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return null;
        });
    })->create();
