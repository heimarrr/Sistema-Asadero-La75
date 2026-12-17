<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private function actAsRol(int $rol)
    {
        $usuario = Usuario::create([
            'nombre' => 'Dashboard Rol ' . $rol,
            'correo' => 'dash_' . $rol . '_' . uniqid() . '@ejemplo.com',
            'usuario' => 'dash_' . $rol . '_' . uniqid(),
            'contrasena' => Hash::make('password123'),
            'id_rol' => $rol,
            'estado' => 1,
        ]);

        return $this->withHeader(
            'Authorization',
            'Bearer ' . $usuario->createToken('auth_token')->plainTextToken
        );
    }

    private function createProducto(float $stock): Producto
    {
        $categoria = Categoria::create([
            'nombre' => 'Categoria dashboard ' . uniqid(),
            'descripcion' => 'Prueba',
            'status' => 1,
        ]);

        return Producto::create([
            'nombre' => 'Producto dashboard ' . uniqid(),
            'descripcion' => 'Prueba',
            'stock_actual' => $stock,
            'unidad_medida' => 'unidad',
            'precio_compra' => 8000,
            'precio_venta' => 15000,
            'tipo' => 'venta',
            'status' => 1,
            'id_categoria' => $categoria->id_categoria,
        ]);
    }

    public function test_admin_ve_agregados_reales_y_solo_ventas_activas(): void
    {
        $base = $this->actAsRol(1)->getJson('/api/dashboard')->json('data.resumen');
        $producto = $this->createProducto(20);
        $payload = [
            'productos' => [
                ['id_producto' => $producto->id_producto, 'cantidad' => 1],
            ],
        ];

        $primera = $this->actAsRol(1)->postJson('/api/ventas', $payload);
        $segunda = $this->actAsRol(1)->postJson('/api/ventas', $payload);
        $this->actAsRol(1)->deleteJson('/api/ventas/' . $segunda->json('data.id_venta'))
            ->assertStatus(200);

        $response = $this->actAsRol(1)->getJson('/api/dashboard');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $data = $response->json('data');

        $this->assertSame($base['ventas_activas'] + 1, $data['resumen']['ventas_activas']);
        $this->assertEqualsWithDelta($base['total_ingresos'] + 15000, $data['resumen']['total_ingresos'], 0.01);
        $this->assertNotEmpty($data['usuarios']);
        $this->assertNotNull($data['resumen']['usuarios_activos']);
        $this->assertCount(7, $data['serie_ingresos']);
    }

    public function test_cajero_no_recibe_listado_de_usuarios(): void
    {
        $response = $this->actAsRol(2)->getJson('/api/dashboard');

        $response->assertStatus(200);
        $this->assertSame([], $response->json('data.usuarios'));
        $this->assertNull($response->json('data.resumen.usuarios_activos'));
    }

    public function test_stock_critico_usa_stock_actual_y_solo_productos_activos(): void
    {
        $critico = $this->createProducto(3);
        $normal = $this->createProducto(25);
        $inactivo = $this->createProducto(1);
        $inactivo->update(['status' => 0]);

        $response = $this->actAsRol(1)->getJson('/api/dashboard');

        $response->assertStatus(200);

        $ids = collect($response->json('data.productos'))->pluck('id_producto')->all();

        $this->assertContains($critico->id_producto, $ids);
        $this->assertNotContains($normal->id_producto, $ids);
        $this->assertNotContains($inactivo->id_producto, $ids);
    }
}