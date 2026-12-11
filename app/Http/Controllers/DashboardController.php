<?php

namespace App\Http\Controllers;

use App\Models\Produccion;
use App\Models\Producto;
use App\Models\RecepcionLeche;
use App\Models\Venta;
use App\Services\InventarioService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(InventarioService $inventario)
    {
        $inicioMes = now()->startOfMonth();
        $dias = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->toDateString());

        // Series de los últimos 14 días (se rellenan con 0 los días sin movimiento)
        $leche = RecepcionLeche::where('estado', 'aceptada')->where('fecha', '>=', $dias->first() . ' 00:00:00')
            ->groupBy(DB::raw('DATE(fecha)'))->select(DB::raw('DATE(fecha) as d'), DB::raw('SUM(litros) as t'))->pluck('t', 'd');
        $ventas = Venta::where('estado', 'completada')->where('fecha', '>=', $dias->first() . ' 00:00:00')
            ->groupBy(DB::raw('DATE(fecha)'))->select(DB::raw('DATE(fecha) as d'), DB::raw('SUM(total) as t'))->pluck('t', 'd');

        $produccion = Produccion::join('productos', 'productos.id', '=', 'producciones.producto_id')
            ->where('fecha', '>=', now()->subDays(30)->toDateString())
            ->groupBy('productos.nombre')->select('productos.nombre', DB::raw('SUM(cantidad_producida) as t'))->pluck('t', 'nombre');

        $topProveedores = RecepcionLeche::join('proveedores', 'proveedores.id', '=', 'recepciones_leche.proveedor_id')
            ->where('estado', 'aceptada')->where('fecha', '>=', $inicioMes)
            ->groupBy('proveedores.nombre')->select('proveedores.nombre', DB::raw('SUM(litros) as t'))
            ->orderByDesc('t')->limit(5)->get();

        return view('dashboard', [
            'stockLeche'     => $inventario->stockLeche(),
            'litrosMes'      => RecepcionLeche::where('estado', 'aceptada')->where('fecha', '>=', $inicioMes)->sum('litros'),
            'ventasMes'      => Venta::where('estado', 'completada')->where('fecha', '>=', $inicioMes)->sum('total'),
            'rechazosMes'    => RecepcionLeche::where('estado', 'rechazada')->where('fecha', '>=', $inicioMes)->count(),
            'productos'      => Producto::where('activo', true)->orderBy('nombre')->get(),
            'ultimasVentas'  => Venta::with('cliente')->latest('fecha')->limit(5)->get(),
            'topProveedores' => $topProveedores,
            'grafico'        => [
                'etiquetas'  => $dias->map(fn ($d) => date('d/m', strtotime($d)))->values(),
                'leche'      => $dias->map(fn ($d) => (float) ($leche[$d] ?? 0))->values(),
                'ventas'     => $dias->map(fn ($d) => (float) ($ventas[$d] ?? 0))->values(),
                'prodNombres' => $produccion->keys()->values(),
                'prodValores' => $produccion->values()->map(fn ($v) => (float) $v),
            ],
        ]);
    }
}
