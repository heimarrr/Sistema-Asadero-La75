<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardApiController extends Controller
{
    private const STOCK_THRESHOLD = 5;

    public function index(Request $request)
    {
        $rol = (int) Auth::user()->id_rol;

        $ventas = Venta::where('status', 1)
            ->orderBy('fecha', 'desc')
            ->orderBy('id_venta', 'desc')
            ->get(['id_venta', 'fecha', 'total', 'status']);

        $productos = Producto::where('status', 1)
            ->where('stock_actual', '<=', self::STOCK_THRESHOLD)
            ->orderBy('stock_actual')
            ->limit(5)
            ->get(['id_producto', 'nombre', 'stock_actual']);

        $hoy = Carbon::now('America/Bogota');
        $serie = [];

        for ($dia = 6; $dia >= 0; $dia--) {
            $fecha = $hoy->copy()->subDays($dia)->toDateString();

            $serie[] = [
                'fecha' => $fecha,
                'total' => (float) $ventas
                    ->where('fecha', $fecha)
                    ->sum('total'),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'usuario' => [
                    'id' => Auth::user()->id_usuario,
                    'rol' => $rol,
                ],
                'usuarios' => $rol === 1
                    ? Usuario::where('estado', 1)->get(['id_usuario', 'nombre', 'id_rol', 'estado'])
                    : [],
                'ventas' => $ventas,
                'productos' => $productos,
                'resumen' => [
                    'total_ingresos' => (float) $ventas->sum('total'),
                    'ventas_activas' => $ventas->count(),
                    'productos_stock_critico' => $productos->count(),
                    'usuarios_activos' => $rol === 1
                        ? Usuario::where('estado', 1)->count()
                        : null,
                ],
                'serie_ingresos' => $serie,
            ],
        ]);
    }
}