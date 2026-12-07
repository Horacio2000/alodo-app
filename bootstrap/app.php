<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // F-22 : un compte suspendu est déconnecté dès sa prochaine page.
        $middleware->web(append: [EnsureAccountIsActive::class]);
        // NF-10, NF-12 : en-têtes de sécurité sur toutes les réponses.
        $middleware->append(SecurityHeaders::class);
        // Derrière Nginx sur le même serveur : on fait confiance au proxy local pour savoir si la requête était en HTTPS.
        $middleware->trustProxies(at: '127.0.0.1');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
