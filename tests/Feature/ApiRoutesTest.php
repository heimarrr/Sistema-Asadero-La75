<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiRoutesTest extends TestCase
{
    public function test_compras_y_ventas_no_exponen_rutas_de_actualizacion(): void
    {
        $this->assertFalse(Route::has('compras.update'));
        $this->assertFalse(Route::has('ventas.update'));

        $rutasDeActualizacion = collect(Route::getRoutes())
            ->filter(function ($route) {
                $metodos = array_map('strtoupper', $route->methods());

                return in_array('PUT', $metodos, true) || in_array('PATCH', $metodos, true);
            })
            ->filter(function ($route) {
                return str_starts_with($route->uri(), 'api/compras')
                    || str_starts_with($route->uri(), 'api/ventas');
            });

        $this->assertCount(0, $rutasDeActualizacion);
    }

    public function test_ruta_api_sin_cabecera_accept_devuelve_401_json(): void
    {
        $response = $this->get('/api/productos');

        $response->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json');
    }
}