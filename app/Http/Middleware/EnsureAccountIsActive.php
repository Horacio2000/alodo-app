<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * F-22 : un compte suspendu par l'administrateur ne peut plus rien faire.
 *
 * Un « middleware » est un contrôle qui s'exécute AVANT chaque page. Ici : si la personne
 * connectée est suspendue, on la déconnecte et on la renvoie à la connexion avec un message.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Ce compte est suspendu.'], 403);
            }

            return redirect()->route('login')->withErrors(['phone' => 'Ce compte est suspendu. Contactez le support Alodo.']);
        }

        return $next($request);
    }
}
