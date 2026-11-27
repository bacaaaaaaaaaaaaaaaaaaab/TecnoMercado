<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Comprobar que el usuario tenga alguno de los roles requeridos.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $usuario = $request->user();

        if (! $usuario || empty($roles)) {
            abort(403, 'No tienes autorización para realizar esta acción.');
        }

        $tieneRol = $usuario->roles()
            ->whereIn('roles.nombre', $roles)
            ->exists();

        if (! $tieneRol) {
            abort(403, 'No tienes el rol necesario para acceder a este recurso.');
        }

        return $next($request);
    }
}
