<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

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
        // QA-17 : la session a expiré PENDANT une saisie (le formulaire est envoyé, mais plus personne n'est connecté).
        // Avant : retour muet à la connexion. Maintenant : on explique, et après la connexion on revient
        // au formulaire (la page d'avant), pas à l'adresse d'envoi, qui n'accepte pas un simple affichage.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || $request->isMethodSafe()) {
                return null; // comportement normal de Laravel
            }
            $request->session()->put('url.intended', url()->previous());

            return redirect()->route('login')->with('session_expired', true);
        });
    })->create();
