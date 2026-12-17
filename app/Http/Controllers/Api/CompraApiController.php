<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompraRequest;
use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Str;

class CompraApiController extends Controller
{
    public function index()
    {
        $compras = Compra::with([
            'proveedor',
            'usuario'
        ])->orderBy('fecha', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $compras
        ]);
    }

    public function store(CompraRequest $request)
    {
        try {

            DB::beginTransaction();

            $compra = Compra::create([
                'id_proveedor' => $request->id_proveedor,
                'id_usuario' => Auth::id(),
                'fecha' => Carbon::now('America/Bogota')->toDateString(),
                'total' => $request->total_compra,
                'status' => 1,
            ]);

            $items = collect($request->productos)->sortBy('id_producto');

            foreach ($items as $item) {

                $subtotal = round(
                    $item['cantidad'] * $item['precio_unitario'],
                    2
                );

                $compra->detalles()->create([
                    'id_producto' => $item['id_producto'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $subtotal,
                    'status' => 1,
                ]);

                $producto = Producto::whereKey($item['id_producto'])->lockForUpdate()->first();

                if ($producto) {

                    // 🔥 Aumentar stock
                    $producto->stock_actual += $item['cantidad'];

                    $producto->save();

                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Compra registrada correctamente.',
                'data' => $compra
            ], 201);

        } catch (\Throwable $e) {

            DB::rollBack();

            $correlationId = (string) Str::uuid();

            Log::error('Error inesperado al registrar la compra', [
                'correlation_id' => $correlationId,
                'exception' => get_class($e),
                'detail' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error inesperado al registrar la compra.',
                'code' => 'INTERNAL_ERROR',
                'data' => null,
                'correlation_id' => $correlationId
            ], 500);
        }
    }

    public function show($id)
    {
        $compra = Compra::with([
            'proveedor',
            'usuario',
            'detalles.producto'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $compra
        ]);
    }

    public function destroy($id)
    {
        $compra = Compra::with('detalles')->findOrFail($id);

        if ($compra->status != 1) {

            return response()->json([
                'success' => false,
                'message' => 'La compra ya está anulada.',
                'code' => 'BUSINESS_ERROR',
                'data' => null
            ], 400);
        }

        try {

            DB::beginTransaction();

            foreach ($compra->detalles as $detalle) {

                $producto = Producto::find($detalle->id_producto);

                if ($producto) {

                                        // D2: rechazar si el stock ya fue consumido; nunca forzar a cero.
                    if ((float) $producto->stock_actual < (float) $detalle->cantidad) {
                        throw new \DomainException(
                            "No se puede anular la compra: stock insuficiente para '{$producto->nombre}'"
                        );
                    }

                    $producto->decrement('stock_actual', $detalle->cantidad);
                }
            }

            $compra->status = 0;

            $compra->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Compra anulada correctamente.'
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

            Log::error('Error inesperado al anular la compra', [
                'correlation_id' => $correlationId,
                'exception' => get_class($e),
                'detail' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error inesperado al anular la compra.',
                'code' => 'INTERNAL_ERROR',
                'data' => null,
                'correlation_id' => $correlationId
            ], 500);
        }
    }
}
