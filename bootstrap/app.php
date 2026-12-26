<?php

use App\Http\Middleware\ApiKeyAuthentication;
use App\Http\Middleware\CorsPerClient;
use App\Http\Middleware\EnsureDatabaseExists;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\IaTokenAuthentication;
use App\Http\Middleware\LogApiRequest;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleApiClient;
use App\Http\Middleware\UniversalAuthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectTo(
            guests: '/login',
            users: '/',
        );

        $middleware->validateCsrfTokens(except: [
            'livewire/*',
            'livewire/update',
            'livewire/message',
        ]);

        $middleware->encryptCookies(except: [
            'api_manager_setup_token',
            'locale',
        ]);

        // Trust proxies for correct HTTPS detection
        $middleware->trustProxies(at: '*');

        $middleware->web(prepend: [
            EnsureDatabaseExists::class,
        ]);

        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'api.key' => ApiKeyAuthentication::class,
            'api.universal' => UniversalAuthentication::class,
            'admin' => EnsureUserIsAdmin::class,
            'cors.client' => CorsPerClient::class,
            'throttle.api.client' => ThrottleApiClient::class,
            'log.api' => LogApiRequest::class,
            'ia.token' => IaTokenAuthentication::class,
        ]);

        $middleware->api(prepend: [
            LogApiRequest::class,
            ApiKeyAuthentication::class,
            CorsPerClient::class,
            ThrottleApiClient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
