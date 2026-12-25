<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrBarbero
{
    /**
     * Restricts access strictly to authenticated users with rol 'admin' or 'barbero'.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Sesión expirada o no autenticada. Inicia sesión nuevamente.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        $user = $request->user();

        if (! $user || ! $user->esAdminOBarbero()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No tienes permisos para acceder al panel de administración.',
                ], 403);
            }

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Tu cuenta no tiene permisos de administrador o barbero.']);
        }

        return $next($request);
    }
}
