<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AsaderoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Rol::firstOrCreate(['nombre' => 'Administrador'], ['descripcion' => 'Control total del sistema', 'status' => 1]);
        $cajero = Rol::firstOrCreate(['nombre' => 'Cajero'], ['descripcion' => 'Encargado de las ventas', 'status' => 1]);
        $compras = Rol::firstOrCreate(['nombre' => 'Compras'], ['descripcion' => 'Encargado del inventario', 'status' => 1]);

        $password = Hash::make('password123');

        $usuarios = [
            ['Ana María Rodríguez', 'ana.rodriguez', 'ana.rodriguez@example.test', $admin->id_rol, $password],
            ['Luis Fernando Pérez', 'luis.perez', 'luis.perez@example.test', $cajero->id_rol, $password],
            ['Carlos Alberto Gómez', 'carlos.gomez', 'carlos.gomez@example.test', $compras->id_rol, $password],
            ['María Fernanda López', 'maria.lopez', 'maria.lopez@example.test', $cajero->id_rol, $password],
            ['QA V2', 'qa_v2', 'qa_v2@example.test', $admin->id_rol, Hash::make('QaV2pass123')],
        ];

        foreach ($usuarios as [$nombre, $usuario, $correo, $idRol, $hash]) {
            Usuario::firstOrCreate(
                ['usuario' => $usuario],
                ['nombre' => $nombre, 'correo' => $correo, 'contrasena' => $hash, 'id_rol' => $idRol, 'estado' => 1]
            );
        }

        $categorias = [
            'Bebidas Frías' => 'Gaseosas, aguas y jugos',
            'Alimentos' => 'Acompañamientos y alimentos',
            'Combos' => 'Combos promocionales',
            'Pollo Asado' => 'Pollo asado entero y piezas',
            'Insumos' => 'Materias primas y consumo interno',
        ];

        $idsCategoria = [];
        foreach ($categorias as $nombre => $descripcion) {
            $idsCategoria[$nombre] = Categoria::firstOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion, 'status' => 1]
            )->id_categoria;
        }

        $productos = [
            ['Coca Cola 1.5L', 'Bebidas Frías', 39, 'venta', 'botella', 3500, 6000],
            ['Coca Cola 400ml', 'Bebidas Frías', 83, 'venta', 'botella', 1200, 2500],
            ['Postobón Manzana 1.5L', 'Bebidas Frías', 30, 'venta', 'botella', 3200, 5500],
            ['Agua Botella', 'Bebidas Frías', 53, 'venta', 'botella', 800, 2000],
            ['Papa Francesa', 'Alimentos', 101, 'venta', 'porción', 1500, 4000],
            ['Arepa', 'Alimentos', 91, 'venta', 'unidad', 400, 1500],
            ['Yuca Frita', 'Alimentos', 54, 'venta', 'porción', 1200, 3500],
            ['Pollo Asado Entero', 'Pollo Asado', 29, 'venta', 'unidad', 12000, 28000],
            ['Medio Pollo', 'Pollo Asado', 37, 'venta', 'unidad', 6000, 15000],
            ['Cuarto de Pollo', 'Pollo Asado', 62, 'venta', 'unidad', 3500, 9000],
            ['Combo 1/4 + Papa + Gaseosa', 'Combos', 20, 'venta', 'combo', 14000, 32000],
            ['Pollo Crudo', 'Insumos', 100, 'insumo', 'unidad', 9000, null],
            ['Carbón', 'Insumos', 50, 'insumo', 'kg', 2000, null],
            ['Aceite', 'Insumos', 40, 'insumo', 'litro', 7000, null],
            ['Sal', 'Insumos', 30, 'insumo', 'kg', 800, null],
            ['Salsa BBQ', 'Insumos', 21, 'insumo', 'litro', 5000, null],
            ['Papas Crudas', 'Insumos', 100, 'insumo', 'kg', 1800, null],
            ['Yuca Cruda', 'Insumos', 80, 'insumo', 'kg', 1500, null],
        ];

        foreach ($productos as [$nombre, $categoria, $stock, $tipo, $unidad, $precioCompra, $precioVenta]) {
            Producto::firstOrCreate(
                ['nombre' => $nombre],
                [
                    'id_categoria' => $idsCategoria[$categoria],
                    'descripcion' => 'Producto del catálogo del asadero',
                    'stock_actual' => $stock,
                    'tipo' => $tipo,
                    'unidad_medida' => $unidad,
                    'precio_compra' => $precioCompra,
                    'precio_venta' => $precioVenta,
                    'status' => 1,
                ]
            );
        }

        $proveedores = [
            ['Distribuidora El Ávila S.A.S.', '3104567890', 'Calle 12 #15-20', 'ventas@avicola.example.test'],
            ['Comercial La Montaña', '3201234567', 'Carrera 8 #20-15', 'pedidos@montana.example.test'],
            ['Insumos El Sabor', '3159876543', 'Avenida 5 #10-30', 'contacto@elsabor.example.test'],
        ];

        foreach ($proveedores as [$nombre, $telefono, $direccion, $correo]) {
            Proveedor::firstOrCreate(
                ['nombre' => $nombre],
                ['telefono' => $telefono, 'direccion' => $direccion, 'correo' => $correo, 'status' => 1]
            );
        }

        if (Compra::count() > 0 || Venta::count() > 0) {
            return;
        }

        $adminId = Usuario::where('usuario', 'qa_v2')->value('id_usuario');
        $cajeroId = Usuario::where('usuario', 'luis.perez')->value('id_usuario');
        $proveedorId = Proveedor::first()->id_proveedor;
        $polloCrudo = Producto::where('nombre', 'Pollo Crudo')->first();
        $carbon = Producto::where('nombre', 'Carbón')->first();
        $ventaIds = Producto::where('tipo', 'venta')->pluck('id_producto', 'nombre');

        foreach ([9, 6, 3] as $dias) {
            $fecha = Carbon::now('America/Bogota')->subDays($dias)->toDateString();
            $compra = Compra::create([
                'id_proveedor' => $proveedorId,
                'id_usuario' => $adminId,
                'fecha' => $fecha,
                'total' => 90000,
                'status' => 1,
            ]);

            foreach ([[$polloCrudo->id_producto, 5, 9000], [$carbon->id_producto, 3, 2000]] as [$productoId, $cantidad, $precio]) {
                DetalleCompra::create([
                    'id_compra' => $compra->id_compra,
                    'id_producto' => $productoId,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $cantidad * $precio,
                    'status' => 1,
                ]);
                Producto::whereKey($productoId)->increment('stock_actual', $cantidad);
            }
        }

        $compraAnulada = Compra::create([
            'id_proveedor' => $proveedorId,
            'id_usuario' => $adminId,
            'fecha' => Carbon::now('America/Bogota')->subDays(12)->toDateString(),
            'total' => 45000,
            'status' => 0,
        ]);

        DetalleCompra::create([
            'id_compra' => $compraAnulada->id_compra,
            'id_producto' => $polloCrudo->id_producto,
            'cantidad' => 5,
            'precio_unitario' => 9000,
            'subtotal' => 45000,
            'status' => 0,
        ]);

        $combinaciones = [
            ['Pollo Asado Entero', 2],
            ['Medio Pollo', 3],
            ['Combo 1/4 + Papa + Gaseosa', 4],
            ['Papa Francesa', 6],
            ['Coca Cola 1.5L', 5],
            ['Cuarto de Pollo', 2],
        ];

        for ($i = 0; $i < 14; $i++) {
            [$nombreProducto, $cantidad] = $combinaciones[$i % count($combinaciones)];
            $productoId = $ventaIds[$nombreProducto];
            $producto = Producto::findOrFail($productoId);
            $anulada = $i % 5 === 4;
            $fecha = Carbon::now('America/Bogota')->subDays($i % 7)->toDateString();

            $venta = Venta::create([
                'id_usuario' => $cajeroId,
                'fecha' => $fecha,
                'total' => $producto->precio_venta * $cantidad,
                'status' => $anulada ? 0 : 1,
            ]);

            DetalleVenta::create([
                'id_venta' => $venta->id_venta,
                'id_producto' => $productoId,
                'cantidad' => $cantidad,
                'precio_unitario' => $producto->precio_venta,
                'subtotal' => $producto->precio_venta * $cantidad,
                'status' => $anulada ? 0 : 1,
            ]);

            if (! $anulada) {
                Producto::whereKey($productoId)->decrement('stock_actual', $cantidad);
            }
        }
    }
}