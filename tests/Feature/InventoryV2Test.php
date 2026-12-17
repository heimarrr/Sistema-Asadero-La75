<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryV2Test extends TestCase
{
    use DatabaseTransactions;

    private function actAsAdmin()
    {
        $usuario = Usuario::create([
            'nombre' => 'Admin V2',
            'correo' => 'admin_v2_' . uniqid() . '@ejemplo.com',
            'usuario' => 'admin_v2_' . uniqid(),
            'contrasena' => Hash::make('password123'),
            'id_rol' => 1,
            'estado' => 1,
        ]);

        return $this->withHeader(
            'Authorization',
            'Bearer ' . $usuario->createToken('auth_token')->plainTextToken
        );
    }

    private function createProducto(
        string $nombre,
        float $stock,
        string $tipo = 'venta',
        ?float $precioVenta = 15000,
        int $status = 1
    ): Producto {
        $categoria = Categoria::create([
            'nombre' => 'Categoria V2 ' . uniqid(),
            'descripcion' => 'Prueba',
            'status' => 1,
        ]);

        return Producto::create([
            'nombre' => $nombre,
            'descripcion' => 'Prueba',
            'stock_actual' => $stock,
            'unidad_medida' => 'unidad',
            'precio_compra' => 8000,
            'precio_venta' => $precioVenta,
            'tipo' => $tipo,
            'status' => $status,
            'id_categoria' => $categoria->id_categoria,
        ]);
    }

    private function createProveedor(): int
    {
        return (int) DB::table('proveedores')->insertGetId([
            'nombre' => 'Proveedor V2 ' . uniqid(),
            'telefono' => '3000000000',
            'direccion' => 'Direccion',
            'correo' => 'proveedor_v2_' . uniqid() . '@ejemplo.com',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function payloadCompra(int $idProducto, float $cantidad): array
    {
        return [
            'id_proveedor' => $this->createProveedor(),
            'fecha' => now()->toDateString(),
            'total_compra' => 10000 * $cantidad,
            'productos' => [
                [
                    'id_producto' => $idProducto,
                    'cantidad' => $cantidad,
                    'precio_unitario' => 10000,
                ],
            ],
        ];
    }

    public function test_d1_regla_pollo_eliminada_no_incrementa_producto_secundario(): void
    {
        $crudo = $this->createProducto('Pollo crudo', 10);
        $asado = $this->createProducto('Pollo asado', 5);

        $response = $this->actAsAdmin()
            ->postJson('/api/compras', $this->payloadCompra($crudo->id_producto, 2));

        $response->assertStatus(201);

        $this->assertDatabaseHas('productos', [
            'id_producto' => $crudo->id_producto,
            'stock_actual' => 12,
        ]);
        $this->assertDatabaseHas('productos', [
            'id_producto' => $asado->id_producto,
            'stock_actual' => 5,
        ]);
    }

    public function test_d2_anulacion_con_consumo_parcial_se_rechaza(): void
    {
        $producto = $this->createProducto('Producto anulacion V2', 10);

        $create = $this->actAsAdmin()
            ->postJson('/api/compras', $this->payloadCompra($producto->id_producto, 5));

        $idCompra = $create->json('data.id_compra');
        Producto::whereKey($producto->id_producto)->decrement('stock_actual', 12);

        $response = $this->actAsAdmin()->deleteJson('/api/compras/' . $idCompra);

        $response->assertStatus(400)
            ->assertJson(['success' => false, 'code' => 'BUSINESS_ERROR']);

        $this->assertDatabaseHas('productos', [
            'id_producto' => $producto->id_producto,
            'stock_actual' => 3,
        ]);
        $this->assertDatabaseHas('compras', [
            'id_compra' => $idCompra,
            'status' => 1,
        ]);
    }

    public function test_d3_venta_de_insumo_con_precio_nulo_se_rechaza(): void
    {
        $insumo = $this->createProducto('Insumo V2', 20, 'insumo', null);

        $response = $this->actAsAdmin()->postJson('/api/ventas', [
            'productos' => [
                ['id_producto' => $insumo->id_producto, 'cantidad' => 1],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['productos.0.id_producto']);
    }

    public function test_d3_producto_inactivo_no_se_puede_vender(): void
    {
        $inactivo = $this->createProducto('Inactivo V2', 20, 'venta', 15000, 0);

        $response = $this->actAsAdmin()->postJson('/api/ventas', [
            'productos' => [
                ['id_producto' => $inactivo->id_producto, 'cantidad' => 1],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['productos.0.id_producto']);
    }

    public function test_d5_fecha_de_negocio_se_calcula_en_servidor(): void
    {
        $producto = $this->createProducto('Producto fecha V2', 10);

        $response = $this->actAsAdmin()->postJson('/api/ventas', [
            'fecha' => '2020-01-01',
            'productos' => [
                ['id_producto' => $producto->id_producto, 'cantidad' => 1],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertSame(
            Carbon::now('America/Bogota')->toDateString(),
            $response->json('data.fecha')
        );
    }

    public function test_h02_dos_ventas_secuenciales_no_dejan_stock_negativo(): void
    {
        $producto = $this->createProducto('Producto concurrente V2', 10);
        $payload = [
            'productos' => [
                ['id_producto' => $producto->id_producto, 'cantidad' => 8],
            ],
        ];

        $primera = $this->actAsAdmin()->postJson('/api/ventas', $payload);
        $segunda = $this->actAsAdmin()->postJson('/api/ventas', $payload);

        $primera->assertStatus(201);
        $segunda->assertStatus(400);

        $this->assertDatabaseHas('productos', [
            'id_producto' => $producto->id_producto,
            'stock_actual' => 2,
        ]);
    }

    public function test_d4_stock_no_se_puede_modificar_via_crud(): void
    {
        $producto = $this->createProducto('Producto stock D4', 10);
        $categoriaId = $producto->id_categoria;

        $respuestaCreacion = $this->actAsAdmin()->postJson('/api/productos', [
            'nombre' => 'Producto creado sin stock ' . uniqid(),
            'descripcion' => 'Prueba',
            'unidad_medida' => 'unidad',
            'precio_compra' => 1000,
            'precio_venta' => 2000,
            'tipo' => 'venta',
            'status' => 1,
            'stock_actual' => 999,
            'id_categoria' => $categoriaId,
        ]);

        $respuestaCreacion->assertStatus(201);

        $this->assertDatabaseHas('productos', [
            'id_producto' => $respuestaCreacion->json('data.id_producto'),
            'stock_actual' => 0,
        ]);

        $respuestaEdicion = $this->actAsAdmin()->putJson(
            '/api/productos/' . $producto->id_producto,
            [
                'nombre' => $producto->nombre,
                'descripcion' => $producto->descripcion,
                'unidad_medida' => $producto->unidad_medida,
                'precio_compra' => $producto->precio_compra,
                'precio_venta' => $producto->precio_venta,
                'tipo' => $producto->tipo,
                'status' => $producto->status,
                'stock_actual' => 999,
                'id_categoria' => $categoriaId,
            ]
        );

        $respuestaEdicion->assertStatus(200);

        $this->assertDatabaseHas('productos', [
            'id_producto' => $producto->id_producto,
            'stock_actual' => 10,
        ]);
    }
}