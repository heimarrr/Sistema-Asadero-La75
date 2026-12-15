<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RolMiddleware
{
    /**
     * Manejar una solicitud entrante.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string[]  ...$roles
     * @return mixed
     */
    public function handle($request, Closure $next, ...$roles)
    {
        // 1. Verificar si el usuario está autenticado
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Debe iniciar sesión para acceder a este recurso.',
                'code' => 'UNAUTHENTICATED',
                'data' => null
            ], 401); // 401 Unauthorized
        }

        $user = Auth::user();

        // S4: defensa en profundidad — corta tokens vivos de usuarios desactivados
        // aunque la revocación no se haya ejecutado (p. ej. edición directa en BD).
        if ((int) $user->estado !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario inactivo.',
                'code' => 'USER_INACTIVE',
                'data' => null
            ], 401);
        }

        // 2. Verificar si el rol del usuario está en la lista de permitidos
        if (!in_array($user->id_rol, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes los permisos (rol: ' . $user->id_rol . ') necesarios para esta acción.',
                'code' => 'FORBIDDEN',
                'data' => null
            ], 403); // 403 Forbidden
        }

        return $next($request);
    }
}
