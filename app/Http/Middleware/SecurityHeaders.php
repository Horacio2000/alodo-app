<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité ajoutés à chaque réponse (NF-10, NF-12).
 *
 * Ce sont des consignes que le navigateur applique :
 * - X-Frame-Options : interdit d'afficher Alodo dans un cadre d'un autre site
 *   (sinon un faux site pourrait faire cliquer un trésorier sans qu'il le voie) ;
 * - X-Content-Type-Options : le navigateur ne « devine » pas le type d'un fichier ;
 * - Referrer-Policy : quand on quitte Alodo (lien WhatsApp), l'autre site ne voit pas l'adresse
 *   complète de la page, qui peut contenir un lien personnel de membre (/a/{jeton}) ;
 * - Permissions-Policy : Alodo n'utilise ni la caméra, ni le micro, ni la position ;
 * - Strict-Transport-Security (HSTS), en production seulement : le navigateur n'utilisera plus
 *   jamais HTTP pour ce site, même si quelqu'un tape http:// (protection contre les faux Wi-Fi) ;
 * - Cache-Control « no-store » sur les pages privées (QA-08) : après la déconnexion, le bouton
 *   « retour » ne réaffiche pas les dettes et numéros des membres sur un téléphone partagé.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Utilisateur connecté, ou lien personnel d'un membre (/a/{jeton}) : rien ne reste dans le navigateur.
        if ($request->user() !== null || $request->routeIs('member-space.*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if (app()->isProduction()) {
            // 1 an. On n'ajoute pas "preload" : ce serait un engagement difficile à annuler.
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
