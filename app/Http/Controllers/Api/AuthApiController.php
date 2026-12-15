<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Models\Usuario;

class AuthApiController extends Controller
{
    // LOGIN
    public function login(LoginRequest $request)
    {
        $login = is_string($request->login) ? $request->login : '';
        $claveCuenta = 'login:' . Str::lower($login);
        $claveIp = 'login:ip:' . ($request->ip() ?? '');

        // S1/S2: el control va DESPUÉS de la validación del FormRequest (un 422 no consume
        // cuota) y ANTES de verificar credenciales. Dos límites: por cuenta (5/min) y
        // agregado por IP real (30/min, ver trustProxies en bootstrap/app.php), para que
        // rotar usuarios no escale sin freno y no se pueda bloquear el login de otra cuenta.
        if (RateLimiter::tooManyAttempts($claveCuenta, 5)) {
            return $this->limiteAlcanzado(
                $claveCuenta,
                'Demasiados intentos de inicio de sesión. Intenta de nuevo en un minuto.'
            );
        }

        if (RateLimiter::tooManyAttempts($claveIp, 30)) {
            return $this->limiteAlcanzado(
                $claveIp,
                'Demasiados intentos de inicio de sesión desde esta IP. Intenta de nuevo en un minuto.'
            );
        }

        // Detectar si es correo o usuario
        $campo = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'correo' : 'usuario';
        $usuario = Usuario::where($campo, $request->login)
            ->where('estado', 1)
            ->first();

        // Validar credenciales
        if (!$usuario || !Hash::check($request->password, $usuario->contrasena)) {
            RateLimiter::hit($claveCuenta, 60);
            RateLimiter::hit($claveIp, 60);

            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas o usuario inactivo.',
                'code' => 'INVALID_CREDENTIALS',
                'data' => null
            ], 401);
        }

        // Cuenta limpia tras un inicio de sesión válido. La clave por IP NO se limpia a
        // propósito: decae sola en 60 s y limpiarla permitiría resetear el límite global
        // alternando logins válidos.
        RateLimiter::clear($claveCuenta);

        // Crear token con expiración explícita si está configurada
        $expiracion = (int) config('sanctum.expiration');

        $token = $expiracion > 0
            ? $usuario->createToken('auth_token', ['*'], now()->addMinutes($expiracion))->plainTextToken
            : $usuario->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'      => 'Inicio de sesión exitoso',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => [
                'id'     => $usuario->id_usuario,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'rol'    => $usuario->id_rol,
                'estado' => $usuario->estado,
            ]
        ], 200);
    }

    /**
     * Respuesta 429 con Retry-After para los límites de intentos de login.
     */
    private function limiteAlcanzado(string $clave, string $mensaje)
    {
        return response()->json([
            'success' => false,
            'message' => $mensaje,
            'code' => 'RATE_LIMITED',
            'data' => null
        ], 429, ['Retry-After' => (string) RateLimiter::availableIn($clave)]);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Sesión cerrada correctamente'
        ], 200);
    }

    // USUARIO AUTENTICADO
    public function me(Request $request)
    {
        $usuario = $request->user();

        // S4: defensa en profundidad — un token vivo de un usuario desactivado
        // (desactivación previa a este deploy o edición directa en BD) no debe servir.
        if ((int) $usuario->estado !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario inactivo.',
                'code' => 'USER_INACTIVE',
                'data' => null
            ], 401);
        }

        return response()->json([
            'id'     => $usuario->id_usuario,
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'rol'    => $usuario->id_rol,
            'estado' => $usuario->estado,
        ]);
    }
}
