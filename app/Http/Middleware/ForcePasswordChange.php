<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tant que l'utilisateur n'a pas remplacé le mot de passe défini par l'administrateur,
 * il ne peut accéder qu'à la page de changement de mot de passe (et à la déconnexion).
 */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->doitChangerMotDePasse()
            && ! $request->routeIs('password.force', 'password.force.update', 'logout')) {
            return redirect()->route('password.force');
        }

        return $next($request);
    }
}
