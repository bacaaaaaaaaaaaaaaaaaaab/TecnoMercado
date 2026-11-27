<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarCuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::user();
        $cuentaActualizada = $usuario?->fresh();

        if (
            ! $cuentaActualizada
            || ! $cuentaActualizada->activo
            || $cuentaActualizada->eliminado_en !== null
        ) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'correo' => 'Tu cuenta no está disponible para iniciar sesión.',
                ]);
        }

        return $next($request);
    }
}
