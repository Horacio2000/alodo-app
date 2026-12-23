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
 * - Content-Security-Policy (F-5) : le navigateur n'exécute QUE les scripts servis par Alodo lui-même.
 *   Si un jour un texte malveillant passait l'échappement de Blade, son <script> serait ignoré ;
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
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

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

    /**
     * F-5. Chaque ligne dit d'où le navigateur peut charger quelque chose :
     * - default-src 'self' : par défaut, seulement depuis Alodo ;
     * - script-src 'self' : aucun script en ligne, aucun script d'un autre site ;
     * - style-src 'unsafe-inline' : quelques largeurs de barres sont écrites dans style="" ; un style ne peut pas voler de données ;
     * - img-src data: : les petites icônes dessinées directement dans le CSS ;
     * - object-src 'none', base-uri 'self', frame-ancestors 'none' : pas de plugin, pas de <base> piégée, pas d'Alodo dans un cadre.
     * En développement, `npm run dev` sert les scripts depuis son propre serveur (fichier public/hot) : on l'autorise.
     */
    private function contentSecurityPolicy(): string
    {
        $dev = '';
        $hot = public_path('hot');
        if (! app()->isProduction() && is_file($hot)) {
            $origin = rtrim(trim((string) file_get_contents($hot)), '/');
            $dev = ' '.$origin.' '.preg_replace('#^http#', 'ws', $origin);
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'".$dev,
            "style-src 'self' 'unsafe-inline'".$dev,
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'".$dev,
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
