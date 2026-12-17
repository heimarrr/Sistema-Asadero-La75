<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->increments('id_rol');
                $table->string('nombre', 50);
                $table->string('descripcion', 100)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table) {
                $table->increments('id_usuario');
                $table->string('nombre', 100);
                $table->string('usuario', 50)->unique();
                $table->string('correo', 100)->unique();
                $table->string('contrasena', 255);
                $table->unsignedInteger('id_rol');
                $table->tinyInteger('estado')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('categorias')) {
            Schema::create('categorias', function (Blueprint $table) {
                $table->increments('id_categoria');
                $table->string('nombre', 100)->unique();
                $table->string('descripcion', 200)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('proveedores')) {
            Schema::create('proveedores', function (Blueprint $table) {
                $table->increments('id_proveedor');
                $table->string('nombre', 100);
                $table->string('telefono', 20)->nullable();
                $table->string('direccion', 200)->nullable();
                $table->string('correo', 100)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('productos')) {
            Schema::create('productos', function (Blueprint $table) {
                $table->increments('id_producto');
                $table->unsignedInteger('id_categoria');
                $table->string('nombre', 100);
                $table->string('descripcion', 200)->nullable();
                $table->decimal('stock_actual', 10, 2)->default(0);
                $table->enum('tipo', ['insumo', 'venta'])->default('insumo');
                $table->string('unidad_medida', 50);
                $table->decimal('precio_compra', 10, 2)->nullable();
                $table->decimal('precio_venta', 10, 2)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('compras')) {
            Schema::create('compras', function (Blueprint $table) {
                $table->increments('id_compra');
                $table->unsignedInteger('id_proveedor');
                $table->unsignedInteger('id_usuario');
                $table->date('fecha');
                $table->decimal('total', 10, 2);
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('detalle_compras')) {
            Schema::create('detalle_compras', function (Blueprint $table) {
                $table->increments('id_detalle_compra');
                $table->unsignedInteger('id_compra');
                $table->unsignedInteger('id_producto');
                $table->decimal('cantidad', 10, 2);
                $table->decimal('precio_unitario', 10, 2);
                $table->decimal('subtotal', 10, 2);
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ventas')) {
            Schema::create('ventas', function (Blueprint $table) {
                $table->increments('id_venta');
                $table->unsignedInteger('id_usuario');
                $table->date('fecha');
                $table->decimal('total', 10, 2);
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('detalle_ventas')) {
            Schema::create('detalle_ventas', function (Blueprint $table) {
                $table->increments('id_detalle_venta');
                $table->unsignedInteger('id_venta');
                $table->unsignedInteger('id_producto');
                $table->unsignedInteger('cantidad');
                $table->decimal('precio_unitario', 10, 2);
                $table->decimal('subtotal', 10, 2);
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['detalle_ventas', 'ventas', 'detalle_compras', 'compras', 'productos', 'proveedores', 'categorias', 'usuarios', 'roles'] as $tabla) {
            if (Schema::hasTable($tabla)) {
                Schema::drop($tabla);
            }
        }
    }
};