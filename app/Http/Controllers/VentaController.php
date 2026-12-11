<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Http\Request;

class VentaController extends Controller
{
    public function index(Request $request)
    {
        $ventas = Venta::with('cliente', 'usuario')
            ->when($request->cliente_id, fn ($q, $id) => $q->where('cliente_id', $id))
            ->latest('fecha')->paginate(10)->withQueryString();

        return view('ventas.index', ['ventas' => $ventas, 'clientes' => Cliente::orderBy('nombre')->get()]);
    }

    public function create()
    {
        $catalogo = Producto::where('activo', true)->where('stock_actual', '>', 0)->orderBy('nombre')->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'nombre' => $p->nombre, 'precio' => (float) $p->precio_venta,
                'stock' => (float) $p->stock_actual, 'unidad' => $p->unidad,
            ])->values();

        return view('ventas.create', [
            'clientes' => Cliente::orderBy('nombre')->get(),
            'catalogo' => $catalogo,
        ]);
    }

    public function store(Request $request, VentaService $servicio)
    {
        $d = $request->validate([
            'cliente_id'          => ['required', 'exists:clientes,id'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'exists:productos,id', 'distinct'],
            'items.*.cantidad'    => ['required', 'numeric', 'gt:0'],
        ]);

        $venta = $servicio->registrar($d['cliente_id'], array_values($d['items']), $request->user()->id);

        return redirect()->route('ventas.show', $venta)->with('ok', 'Venta registrada correctamente.');
    }

    public function show(Venta $venta)
    {
        $venta->load('cliente', 'usuario', 'detalles.producto');

        return view('ventas.show', compact('venta'));
    }

    public function edit(Venta $venta)
    {
        if ($venta->estado !== 'completada') {
            return redirect()->route('ventas.show', $venta)->with('error', 'Una venta anulada no se puede editar.');
        }

        $venta->load('detalles');
        $enVenta  = $venta->detalles->keyBy('producto_id');

        // El stock "disponible" de cada producto incluye lo que esta misma venta ya reservó
        $catalogo = Producto::where('activo', true)->orWhereIn('id', $enVenta->keys())->orderBy('nombre')->get()
            ->map(fn ($p) => [
                'id'     => $p->id,
                'nombre' => $p->nombre,
                'precio' => (float) ($enVenta[$p->id]->precio_unitario ?? $p->precio_venta),
                'stock'  => (float) $p->stock_actual + (float) ($enVenta[$p->id]->cantidad ?? 0),
                'unidad' => $p->unidad,
            ])->filter(fn ($p) => $p['stock'] > 0)->values();

        return view('ventas.edit', [
            'venta'    => $venta,
            'clientes' => Cliente::orderBy('nombre')->get(),
            'catalogo' => $catalogo,
            'items'    => $venta->detalles->map(fn ($d) => ['producto_id' => $d->producto_id, 'cantidad' => (float) $d->cantidad])->values(),
        ]);
    }

    public function update(Request $request, Venta $venta, VentaService $servicio)
    {
        $d = $request->validate([
            'cliente_id'          => ['required', 'exists:clientes,id'],
            'fecha'               => ['required', 'date', 'before_or_equal:now'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'exists:productos,id', 'distinct'],
            'items.*.cantidad'    => ['required', 'numeric', 'gt:0'],
        ]);

        $servicio->actualizar($venta, $d['cliente_id'], $d['fecha'], array_values($d['items']), $request->user()->id);

        return redirect()->route('ventas.show', $venta)->with('ok', 'Venta actualizada e inventario recalculado.');
    }

    public function anular(Request $request, Venta $venta, VentaService $servicio)
    {
        $servicio->anular($venta, $request->user()->id);

        return back()->with('ok', 'Venta anulada y stock restituido.');
    }
}
