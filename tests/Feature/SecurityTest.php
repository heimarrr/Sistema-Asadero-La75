<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Crea un usuario activo con contraseña de 8+ caracteres.
     */
    private function crearUsuario(int $rol): Usuario
    {
        $id = uniqid();

        return Usuario::create([
            'nombre' => 'Usuario Seguridad',
            'correo' => "seguridad_{$id}@ejemplo.com",
            'usuario' => "seguridad_{$id}",
            'contrasena' => Hash::make('password123'),
            'id_rol' => $rol,
            'estado' => 1,
        ]);
    }

    /**
     * Devuelve el token plano de un usuario.
     */
    private function tokenDe(Usuario $usuario): string
    {
        return $usuario->createToken('auth_token')->plainTextToken;
    }

    /**
     * Fija la cabecera Authorization para la(s) siguiente(s) peticiones.
     */
    private function conToken(string $token): static
    {
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    /**
     * Limpia la caché de guards del AuthManager entre peticiones del mismo test,
     * para forzar re-autenticación contra la base de datos.
     */
    private function olvidarGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function crearCategoria(): Categoria
    {
        return Categoria::create([
            'nombre' => 'Categoria ' . uniqid(),
            'descripcion' => 'Categoria de prueba de seguridad',
            'status' => 1,
        ]);
    }

    private function productoPayload(int $idCategoria): array
    {
        return [
            'nombre' => 'Producto Seguridad ' . uniqid(),
            'descripcion' => 'Producto creado por SecurityTest',
            'stock_actual' => 10,
            'unidad_medida' => 'Unidades',
            'precio_compra' => 1000,
            'precio_venta' => 2000,
            'tipo' => 'venta',
            'status' => 1,
            'id_categoria' => $idCategoria,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN POR ROL EN PRODUCTOS
    |--------------------------------------------------------------------------
    */

    //rol 2 (cajero) puede LEER productos
    public function test_sec_01_cajero_puede_consultar_listado_de_productos()
    {
        $cajero = $this->crearUsuario(2);

        $this->conToken($this->tokenDe($cajero))
            ->getJson('/api/productos')
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    //rol 2 (cajero) NO puede ESCRIBIR productos
    public function test_sec_02_cajero_no_puede_escribir_productos()
    {
        $cajero = $this->crearUsuario(2);
        $token = $this->tokenDe($cajero);

        $categoria = $this->crearCategoria();
        $producto = Producto::create(array_merge(
            $this->productoPayload($categoria->id_categoria),
            ['nombre' => 'Producto Existente']
        ));

        $this->conToken($token)
            ->postJson('/api/productos', $this->productoPayload($categoria->id_categoria))
            ->assertStatus(403);

        $this->conToken($token)
            ->putJson('/api/productos/' . $producto->getKey(), $this->productoPayload($categoria->id_categoria))
            ->assertStatus(403);

        $this->conToken($token)
            ->deleteJson('/api/productos/' . $producto->getKey())
            ->assertStatus(403);

        $this->conToken($token)
            ->postJson('/api/productos/' . $producto->getKey() . '/toggle-estado')
            ->assertStatus(403);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN POR ROL EN CATEGORÍAS (rol 2 totalmente excluido)
    |--------------------------------------------------------------------------
    */

    public function test_sec_03_cajero_no_puede_operar_categorias_en_ningun_metodo()
    {
        $cajero = $this->crearUsuario(2);
        $token = $this->tokenDe($cajero);

        $categoria = $this->crearCategoria();

        $payload = [
            'nombre' => 'Categoria Nueva ' . uniqid(),
            'descripcion' => 'Intento de creacion no permitido',
            'status' => 1,
        ];

        // GET index
        $this->conToken($token)->getJson('/api/categorias')->assertStatus(403);

        // GET show
        $this->conToken($token)->getJson('/api/categorias/' . $categoria->id_categoria)->assertStatus(403);

        // POST store
        $this->conToken($token)->postJson('/api/categorias', $payload)->assertStatus(403);

        // PUT/PATCH update
        $this->conToken($token)->putJson('/api/categorias/' . $categoria->id_categoria, $payload)->assertStatus(403);
        $this->conToken($token)->patchJson('/api/categorias/' . $categoria->id_categoria, $payload)->assertStatus(403);

        // DELETE
        $this->conToken($token)->deleteJson('/api/categorias/' . $categoria->id_categoria)->assertStatus(403);

        // POST toggle-estado
        $this->conToken($token)->postJson('/api/categorias/' . $categoria->id_categoria . '/toggle-estado')->assertStatus(403);
    }

    //Escritura permitida para rol 1 (admin) y rol 3 (compras)
    public function test_sec_04_admin_y_compras_pueden_crear_productos()
    {
        $categoria = $this->crearCategoria();

        $admin = $this->crearUsuario(1);
        $this->conToken($this->tokenDe($admin))
            ->postJson('/api/productos', $this->productoPayload($categoria->id_categoria))
            ->assertStatus(201)
            ->assertJson(['success' => true, 'message' => 'Producto creado correctamente']);

        $compras = $this->crearUsuario(3);
        $this->conToken($this->tokenDe($compras))
            ->postJson('/api/productos', $this->productoPayload($categoria->id_categoria))
            ->assertStatus(201)
            ->assertJson(['success' => true, 'message' => 'Producto creado correctamente']);
    }

    //El rol 2 (cajero) NO puede listar usuarios (regresión del control existente)
    public function test_sec_05_cajero_no_puede_consultar_usuarios()
    {
        $cajero = $this->crearUsuario(2);

        $this->conToken($this->tokenDe($cajero))
            ->getJson('/api/usuarios')
            ->assertStatus(403);
    }

    /*
    |--------------------------------------------------------------------------
    | ENDPOINT /api/me
    |--------------------------------------------------------------------------
    */

    public function test_sec_06_me_sin_token_responde_401()
    {
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_sec_07_me_con_token_responde_200_incluyendo_rol()
    {
        $usuario = $this->crearUsuario(2);

        $this->conToken($this->tokenDe($usuario))
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonStructure(['id', 'nombre', 'correo', 'rol', 'estado'])
            ->assertJson(['rol' => 2, 'correo' => $usuario->correo]);
    }

    /*
    |--------------------------------------------------------------------------
    | THROTTLE DE LOGIN (5 intentos / min)
    |--------------------------------------------------------------------------
    */

    public function test_sec_08_sexto_intento_de_login_fallido_responde_429()
    {
        // La clave del rate limiter es lower(login)|ip: se usa un login único
        // para que este test no pueda contaminar ni ser contaminado por otros.
        $login = 'throttle_' . uniqid() . '@ejemplo.com';

        Usuario::create([
            'nombre' => 'Usuario Throttle',
            'correo' => $login,
            'usuario' => 'throttle_' . uniqid(),
            'contrasena' => Hash::make('password123'),
            'id_rol' => 1,
            'estado' => 1,
        ]);

        $intento = [
            'login' => $login,
            'password' => 'clave_incorrecta_9', // 18 caracteres (evita 422 por min:8)
        ];

        // 5 intentos fallidos permitidos -> 401
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/login', $intento)->assertStatus(401);
        }

        // 6to intento -> 429 con mensaje diferenciado
        $this->postJson('/api/login', $intento)
            ->assertStatus(429)
            ->assertJson([
                'message' => 'Demasiados intentos de inicio de sesión. Intenta de nuevo en un minuto.',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE CONTRASEÑA AL CREAR USUARIO
    |--------------------------------------------------------------------------
    */

    public function test_sec_09_contrasena_de_7_caracteres_responde_422()
    {
        $admin = $this->crearUsuario(1);

        $this->conToken($this->tokenDe($admin))
            ->postJson('/api/usuarios', [
                'nombre' => 'Usuario Nuevo',
                'usuario' => 'nuevo_' . uniqid(),
                'correo' => 'nuevo_' . uniqid() . '@ejemplo.com',
                'contrasena' => 'abc1234', // 7 caracteres < min:8
                'id_rol' => 1,
                'estado' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['contrasena']);

        // La validación debe abortar la creación: ningún usuario queda con esa contraseña en claro.
        $this->assertSame(0, Usuario::where('contrasena', 'abc1234')->count());
    }

    /*
    |--------------------------------------------------------------------------
    | EXPIRACIÓN DEL TOKEN DE SESIÓN
    |--------------------------------------------------------------------------
    */

    public function test_sec_10_el_token_de_login_nace_con_expiracion_cercana_a_720_min()
    {
        $usuario = $this->crearUsuario(1);

        $response = $this->postJson('/api/login', [
            'login' => $usuario->correo,
            'password' => 'password123',
        ]);

        $response->assertStatus(200);

        $plainTextToken = $response->json('access_token');
        $this->assertNotEmpty($plainTextToken);

        // El token plano tiene formato "{id}|{secreto}"
        $tokenId = explode('|', $plainTextToken)[0];
        $registro = PersonalAccessToken::find($tokenId);

        $this->assertNotNull($registro, 'El token generado no existe en personal_access_tokens');
        $this->assertNotNull($registro->expires_at, 'expires_at no debe ser nulo');

        $esperado = now()->addMinutes(720);

        $this->assertTrue(
            $registro->expires_at->between($esperado->copy()->subMinutes(5), $esperado->copy()->addMinutes(5)),
            'expires_at (' . $registro->expires_at->toDateTimeString() . ') debe ser cercano a now+720min ('
                . $esperado->toDateTimeString() . ')'
        );
    }

    public function test_sec_11_la_config_sanctum_expiration_es_720()
    {
        $this->assertEquals(
            720,
            config('sanctum.expiration'),
            'config(sanctum.expiration) debe ser 720 minutos (12 horas)'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REVOCACIÓN DE TOKENES
    |--------------------------------------------------------------------------
    */

    public function test_sec_12_desactivar_usuario_por_toggle_revoca_sus_tokens()
    {
        $objetivo = $this->crearUsuario(2);
        $tokenObjetivo = $this->tokenDe($objetivo);

        $admin = $this->crearUsuario(1);
        $tokenAdmin = $this->tokenDe($admin);

        // El token del objetivo funciona antes de desactivarlo
        $this->conToken($tokenObjetivo)->getJson('/api/me')->assertStatus(200);
        $this->olvidarGuards();

        $this->conToken($tokenAdmin)
            ->postJson('/api/usuarios/' . $objetivo->id_usuario . '/toggle-estado')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('usuarios', [
            'id_usuario' => $objetivo->id_usuario,
            'estado' => 0,
        ]);

        // El token previo deja de servir
        $this->olvidarGuards();
        $this->conToken($tokenObjetivo)->getJson('/api/me')->assertStatus(401);

        // La sesión del admin que ejecutó la acción sigue activa
        $this->olvidarGuards();
        $this->conToken($tokenAdmin)->getJson('/api/me')->assertStatus(200);
    }

    public function test_sec_13_cambiar_contrasena_de_otro_usuario_revoca_sus_tokens()
    {
        $admin = $this->crearUsuario(1);
        $tokenAdmin = $this->tokenDe($admin);

        $objetivo = $this->crearUsuario(2);
        $tokenObjetivo = $this->tokenDe($objetivo);

        // Sanity check: ambos tokens válidos al inicio
        $this->conToken($tokenObjetivo)->getJson('/api/me')->assertStatus(200);
        $this->olvidarGuards();
        $this->conToken($tokenAdmin)->getJson('/api/me')->assertStatus(200);
        $this->olvidarGuards();

        $this->conToken($tokenAdmin)
            ->putJson('/api/usuarios/' . $objetivo->id_usuario, [
                'nombre' => 'Usuario Seguridad',
                'usuario' => $objetivo->usuario,
                'correo' => $objetivo->correo,
                'contrasena' => 'NuevaClave123',
                'id_rol' => 2,
                'estado' => 1,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Los tokens del usuario objetivo quedan revocados
        $this->olvidarGuards();
        $this->conToken($tokenObjetivo)->getJson('/api/me')->assertStatus(401);

        // El token del admin actor sigue siendo válido
        $this->olvidarGuards();
        $this->conToken($tokenAdmin)->getJson('/api/me')->assertStatus(200);
    }

    public function test_sec_14_cambiar_rol_de_otro_usuario_revoca_sus_tokens()
    {
        $admin = $this->crearUsuario(1);
        $tokenAdmin = $this->tokenDe($admin);

        $objetivo = $this->crearUsuario(3);
        $tokenObjetivo = $this->tokenDe($objetivo);

        $this->conToken($tokenObjetivo)->getJson('/api/me')->assertStatus(200);
        $this->olvidarGuards();

        $this->conToken($tokenAdmin)
            ->putJson('/api/usuarios/' . $objetivo->id_usuario, [
                'nombre' => 'Usuario Seguridad',
                'usuario' => $objetivo->usuario,
                'correo' => $objetivo->correo,
                'id_rol' => 2, // era 3 (compras) -> ahora 2 (cajero)
                'estado' => 1,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->olvidarGuards();
        $this->conToken($tokenObjetivo)->getJson('/api/me')->assertStatus(401);

        $this->olvidarGuards();
        $this->conToken($tokenAdmin)->getJson('/api/me')->assertStatus(200);
    }

    public function test_sec_15_logout_deja_el_token_invalido()
    {
        $usuario = $this->crearUsuario(1);
        $token = $this->tokenDe($usuario);

        $this->conToken($token)->getJson('/api/me')->assertStatus(200);
        $this->olvidarGuards();

        $this->conToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJson(['message' => 'Sesión cerrada correctamente']);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $usuario->id_usuario,
            'name' => 'auth_token',
        ]);

        $this->olvidarGuards();
        $this->conToken($token)->getJson('/api/me')->assertStatus(401);
    }

    /*
    |--------------------------------------------------------------------------
    | EL THROTTLE NO CUENTA ERRORES DE VALIDACIÓN Y EXPONE RETRY-AFTER (S1/S2)
    |--------------------------------------------------------------------------
    */

    public function test_sec_16_las_respuestas_422_no_consumen_la_cuota_de_login()
    {
        $login = 'throttle_422_' . uniqid() . '@ejemplo.com';

        Usuario::create([
            'nombre' => 'Usuario Throttle 422',
            'correo' => $login,
            'usuario' => 'throttle_422_' . uniqid(),
            'contrasena' => Hash::make('password123'),
            'id_rol' => 1,
            'estado' => 1,
        ]);

        // 5 envíos con contraseña de 7 caracteres: el FormRequest responde 422 ANTES
        // de llegar al controlador, así que no deben consumir la cuota de intentos.
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/login', [
                'login' => $login,
                'password' => 'abc1234',
            ])->assertStatus(422);
        }

        // La cuota sigue intacta: el primer fallo real responde 401, no 429.
        $this->postJson('/api/login', [
            'login' => $login,
            'password' => 'clave_incorrecta_9',
        ])->assertStatus(401);
    }

    public function test_sec_17_el_429_de_login_incluye_retry_after()
    {
        $login = 'throttle_retry_' . uniqid() . '@ejemplo.com';

        Usuario::create([
            'nombre' => 'Usuario Throttle Retry',
            'correo' => $login,
            'usuario' => 'throttle_retry_' . uniqid(),
            'contrasena' => Hash::make('password123'),
            'id_rol' => 1,
            'estado' => 1,
        ]);

        $intento = [
            'login' => $login,
            'password' => 'clave_incorrecta_9',
        ];

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/login', $intento)->assertStatus(401);
        }

        $respuesta = $this->postJson('/api/login', $intento);

        $respuesta->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJson([
                'message' => 'Demasiados intentos de inicio de sesión. Intenta de nuevo en un minuto.',
            ]);

        $this->assertGreaterThan(
            0,
            (int) $respuesta->headers->get('Retry-After'),
            'Retry-After debe indicar los segundos restantes'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | USUARIO INACTIVO: DEFENSA EN PROFUNDIDAD (S4)
    |--------------------------------------------------------------------------
    */

    public function test_sec_18_me_de_usuario_inactivo_responde_401()
    {
        $usuario = $this->crearUsuario(1);
        $token = $this->tokenDe($usuario);

        $this->conToken($token)->getJson('/api/me')->assertStatus(200);
        $this->olvidarGuards();

        // Desactivación sin revocación (p. ej. edición directa en BD): el token sigue vivo
        // en personal_access_tokens, pero /me debe cortarlo.
        $usuario->update(['estado' => 0]);

        $this->conToken($token)->getJson('/api/me')
            ->assertStatus(401)
            ->assertJson(['message' => 'Usuario inactivo.']);
    }

    public function test_sec_19_ruta_protegida_de_usuario_inactivo_responde_401()
    {
        $cajero = $this->crearUsuario(2);
        $token = $this->tokenDe($cajero);

        $this->conToken($token)->getJson('/api/productos')->assertStatus(200);
        $this->olvidarGuards();

        $cajero->update(['estado' => 0]);

        // RolMiddleware corta antes de comprobar el rol: 401 por inactividad, no 403.
        $this->conToken($token)->getJson('/api/productos')
            ->assertStatus(401)
            ->assertJson(['message' => 'Usuario inactivo.']);
    }
}
