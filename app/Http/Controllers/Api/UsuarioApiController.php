<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Models\Usuario;
use App\Models\Rol;
use Illuminate\Support\Facades\DB;

class UsuarioApiController extends Controller
{
    public function index()
    {
        $usuarios = Usuario::with('rol')->get();

        return response()->json([
            'success' => true,
            'data' => $usuarios
        ]);
    }

    public function store(UsuarioRequest $request)
    {
        $usuario = Usuario::create([
            'nombre' => $request->nombre,
            'usuario' => $request->usuario,
            'correo' => $request->correo,
            'contrasena' => bcrypt($request->contrasena),
            'id_rol' => $request->id_rol,
            'estado' => $request->estado,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado correctamente',
            'data' => $usuario
        ], 201);
    }

    public function show($id)
    {
        $usuario = Usuario::with('rol')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $usuario
        ]);
    }

    public function update(UsuarioRequest $request, $id)
    {
        $usuario = Usuario::findOrFail($id);

        $actor = $request->user();
        $esMismoUsuario = $actor && (int) $actor->id_usuario === (int) $usuario->id_usuario;

        // S5: la actualización y la revocación de sesiones se aplican juntas para no
        // dejar una contraseña nueva con tokens viejos vivos si algo falla a mitad.
        DB::transaction(function () use ($request, $usuario, $actor, $esMismoUsuario) {
            $rolAnterior = $usuario->id_rol;
            $estadoAnterior = $usuario->estado;

            $usuario->update($request->only([
                'nombre',
                'usuario',
                'correo',
                'id_rol',
                'estado'
            ]));

            $cambioContrasena = $request->filled('contrasena');

            if ($cambioContrasena) {
                $usuario->update([
                    'contrasena' => bcrypt($request->contrasena)
                ]);
            }

            $cambioRol = (int) $usuario->id_rol !== (int) $rolAnterior;
            $desactivado = (int) $estadoAnterior === 1 && (int) $usuario->estado === 0;
            $cambioRelevante = $cambioContrasena || $cambioRol || $desactivado;

            if (!$cambioRelevante) {
                return;
            }

            if (!$esMismoUsuario || $desactivado) {
                // Usuario objetivo distinto al actor, o auto-desactivación: revocar todas las sesiones
                $usuario->tokens()->delete();

                return;
            }

            // Auto-edición con cambio de contraseña/rol: conservar la sesión en curso.
            $tokenActual = $actor?->currentAccessToken();
            $tokenActualId = $tokenActual instanceof \Laravel\Sanctum\PersonalAccessToken
                ? $tokenActual->id
                : null;

            if ($tokenActualId === null) {
                // Sin token identificable (p. ej. TransientToken): revocar todo es fail-secure.
                $usuario->tokens()->delete();

                return;
            }

            $usuario->tokens()
                ->where('id', '!=', $tokenActualId)
                ->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente',
            'data' => $usuario
        ]);
    }

    public function destroy($id)
    {
        try {
            $usuario = Usuario::findOrFail($id);
            $usuario->tokens()->delete();
            $usuario->delete();

            return response()->json([
                'success' => true,
                'message' => 'Usuario eliminado correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'No se puede eliminar el usuario'
            ], 400);
        }
    }

    public function toggleEstado($id)
    {
        $usuario = Usuario::findOrFail($id);

        $usuario->update([
            'estado' => !$usuario->estado
        ]);

        if (!$usuario->estado) {
            $usuario->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado',
            'data' => $usuario
        ]);
    }
}
