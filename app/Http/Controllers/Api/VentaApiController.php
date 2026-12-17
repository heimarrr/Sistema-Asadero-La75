<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VentaRequest;
use App\Models\Venta;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class VentaApiController extends Controller
{
    public function index()
    {
        $ventas = Venta::with('usuario')->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $ventas
        ]);
    }

    public function calcularTotalVenta(array $productos): float
    {
        $total = 0;

        foreach ($productos as $producto) {
            $subtotal = $producto['precio_unitario'] * $producto['cantidad'];
            $total += $subtotal;
        }

        return $total;
    }

    public function validarStock(int $cantidad, int $stockDisponible): bool
    {
        return $cantidad <= $stockDisponible;
    }

    public function store(VentaRequest $request)
    {
        DB::beginTransaction();

        try {
            $totalCalculado = 0;
            $productosVenta = [];
            $productosBloqueados = [];

            foreach (collect($request->productos)->sortBy('id_producto') as $item) {
                $productosBloqueados[$item['id_producto']] =
                    Producto::whereKey($item['id_producto'])->lockForUpdate()->firstOrFail();
            }

            foreach ($request->productos as $item) {

                $producto = $productosBloqueados[$item['id_producto']];
                $cantidad = (int) $item['cantidad'];

                // Verificar stock
                if ($cantidad > $producto->stock_actual) {
                    throw new \DomainException(
                        "Stock insuficiente para '{$producto->nombre}'"
                    );
                }

                // Calcular precio y subtotal
                $precioUnitario = $producto->precio_venta;
                $subtotal = $precioUnitario * $cantidad;

                $totalCalculado += $subtotal;

                $productosVenta[] = [
                    'producto' => $producto,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotal,
                ];
            }

            $venta = Venta::create([
                'id_usuario' => Auth::id(),
                'fecha' => Carbon::now('America/Bogota')->toDateString(),
                'total' => $totalCalculado,
                'status' => 1,
            ]);

            foreach ($productosVenta as $item) {

                $venta->detalleVentas()->create([
                    'id_producto' => $item['producto']->id_producto,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['subtotal'],
                    'status' => 1,
                ]);

                // Descontar stock
                $item['producto']->decrement(
                    'stock_actual',
                    $item['cantidad']
                );

            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Venta registrada correctamente',
                'data' => $venta
            ], 201);
        } catch (\DomainException $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'code' => 'BUSINESS_ERROR',
                'data' => null
            ], 400);
        } catch (\Throwable $e) {

            DB::rollBack();

            $correlationId = (string) Str::uuid();

            Log::error('Error inesperado al registrar la venta', [
                'correlation_id' => $correlationId,
                'exception' => get_class($e),
                'detail' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error inesperado al registrar la venta.',
                'code' => 'INTERNAL_ERROR',
                'data' => null,
                'correlation_id' => $correlationId
            ], 500);
        }
    }

    public function show($id)
    {
        $venta = Venta::with(['usuario', 'detalleVentas.producto'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $venta
        ]);
    }

    public function destroy($id)
    {
        $venta = Venta::with('detalleVentas')->findOrFail($id);

        if ($venta->status == 0) {
            return response()->json([
                    'success' => false,
                    'message' => 'La venta ya está anulada',
                    'code' => 'BUSINESS_ERROR',
                    'data' => null
                ], 400);
        }

        DB::beginTransaction();

        try {
            foreach ($venta->detalleVentas as $detalle) {

                $producto = Producto::find($detalle->id_producto);

                if ($producto) {
                    $producto->increment('stock_actual', $detalle->cantidad);
                }

                $detalle->update(['status' => 0]);
            }

            $venta->update(['status' => 0]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Venta anulada correctamente'
            ]);
        } catch (\DomainException $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'code' => 'BUSINESS_ERROR',
                'data' => null
            ], 400);
        } catch (\Throwable $e) {

            DB::rollBack();

            $correlationId = (string) Str::uuid();

            Log::error('Error inesperado al anular la venta', [
                'correlation_id' => $correlationId,
                'exception' => get_class($e),
                'detail' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error inesperado al anular la venta.',
                'code' => 'INTERNAL_ERROR',
                'data' => null,
                'correlation_id' => $correlationId
            ], 500);
        }
    }
}
