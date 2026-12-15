<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\VentaApiController;
use App\Http\Requests\VentaRequest;
use App\Models\Producto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_error_inesperado_no_expone_detalles_internos(): void
    {
        $request = VentaRequest::create('/api/ventas', 'POST', [
            'productos' => [
                ['id_producto' => 99999999, 'cantidad' => 1],
            ],
        ]);

        $response = (new VentaApiController())->store($request);

        $this->assertSame(500, $response->getStatusCode());

        $data = $response->getData(true);

        $this->assertSame('INTERNAL_ERROR', $data['code']);
        $this->assertFalse($data['success']);
        $this->assertNull($data['data']);
        $this->assertArrayHasKey('correlation_id', $data);
        $this->assertNotSame('', $data['correlation_id']);
        $this->assertStringNotContainsString('No query results', $data['message']);
        $this->assertStringNotContainsString('Producto', $data['message']);
        $this->assertArrayNotHasKey('error', $data);
    }

    public function test_error_de_negocio_conserva_mensaje_controlado(): void
    {
        $producto = Producto::create([
            'nombre' => 'Producto error controlado ' . uniqid(),
            'descripcion' => 'Prueba de error de negocio',
            'stock_actual' => 1,
            'unidad_medida' => 'unidad',
            'precio_compra' => 1000,
            'precio_venta' => 2000,
            'tipo' => 'venta',
            'status' => 1,
            'id_categoria' => 1,
        ]);

        $request = VentaRequest::create('/api/ventas', 'POST', [
            'productos' => [
                ['id_producto' => $producto->id_producto, 'cantidad' => 2],
            ],
        ]);

        $response = (new VentaApiController())->store($request);

        $this->assertSame(400, $response->getStatusCode());

        $data = $response->getData(true);

        $this->assertSame('BUSINESS_ERROR', $data['code']);
        $this->assertFalse($data['success']);
        $this->assertNull($data['data']);
        $this->assertStringContainsString('Stock insuficiente', $data['message']);
        $this->assertArrayNotHasKey('correlation_id', $data);
    }
}