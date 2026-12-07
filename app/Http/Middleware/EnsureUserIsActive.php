<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión de un usuario que fue inhabilitado mientras estaba activo.
 *
 * El login ya rechaza usuarios inactivos, pero un administrador puede
 * desactivarlos con la sesión abierta. Esta comprobación evita que sigan
 * operando hasta que cierren sesión manualmente.
 */
class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->es_activo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('home')->withErrors([
                'email' => 'Tu usuario está inactivo. Contacta al administrador.',
            ]);
        }

        return $next($request);
    }
}
