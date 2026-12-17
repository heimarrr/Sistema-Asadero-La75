<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\UsuarioApiController;
use App\Http\Controllers\Api\RolesApiController;
use App\Http\Controllers\Api\ProveedorApiController;
use App\Http\Controllers\Api\CategoriaApiController;
use App\Http\Controllers\Api\ProductoApiController;
use App\Http\Controllers\Api\VentaApiController;
use App\Http\Controllers\Api\CompraApiController;


// login
Route::post('/login', [AuthApiController::class, 'login']);


Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::get('/dashboard', [\App\Http\Controllers\Api\DashboardApiController::class, 'index']);

    /*
    |--------------------------------------------------------------------------
    | ADMINISTRADOR
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:1')->group(function () {

        // Usuarios
        Route::apiResource('usuarios', UsuarioApiController::class);
        Route::post(
            'usuarios/{id}/toggle-estado',
            [UsuarioApiController::class, 'toggleEstado']
        );

        // Roles
        Route::apiResource('roles', RolesApiController::class);
        Route::post(
            'roles/{id}/toggle-estado',
            [RolesApiController::class, 'toggleEstado']
        );
    });

    /*
    |--------------------------------------------------------------------------
    | INVENTARIO
    | ADMIN + COMPRAS
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:1,3')->group(function () {

        // Proveedores
        Route::apiResource('proveedores', ProveedorApiController::class);
        Route::post(
            'proveedores/{id}/toggle-estado',
            [ProveedorApiController::class, 'toggleEstado']
        );

        // Categorías
        Route::apiResource('categorias', CategoriaApiController::class);
        Route::post(
            'categorias/{id}/toggle-estado',
            [CategoriaApiController::class, 'toggleEstado']
        );


        // Compras
        Route::apiResource('compras', CompraApiController::class)->except(['update']);
    });

    /*
    |--------------------------------------------------------------------------
    | VENTAS
    | ADMIN + CAJERO
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:1,2')->group(function () {

        Route::apiResource('ventas', VentaApiController::class)->except(['update']);
    });

    /*
    |--------------------------------------------------------------------------
    | PRODUCTOS
    | LECTURA: ADMIN + CAJERO + COMPRAS
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:1,2,3')->group(function () {

        Route::get('productos', [ProductoApiController::class, 'index'])->name('productos.index');
        Route::get('productos/{producto}', [ProductoApiController::class, 'show'])->name('productos.show');
    });

    /*
    |--------------------------------------------------------------------------
    | PRODUCTOS
    | ESCRITURA: ADMIN + COMPRAS
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:1,3')->group(function () {

        Route::post('productos', [ProductoApiController::class, 'store'])->name('productos.store');
        Route::match(['put', 'patch'], 'productos/{producto}', [ProductoApiController::class, 'update'])->name('productos.update');
        Route::delete('productos/{producto}', [ProductoApiController::class, 'destroy'])->name('productos.destroy');
        Route::post(
            'productos/{id}/toggle-estado',
            [ProductoApiController::class, 'toggleEstado']
        );
    });
});
