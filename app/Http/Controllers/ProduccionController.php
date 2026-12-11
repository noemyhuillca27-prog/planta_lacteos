<?php

namespace App\Http\Controllers;

use App\Models\Produccion;
use App\Models\Producto;
use App\Services\InventarioService;
use App\Services\ProduccionService;
use Illuminate\Http\Request;

class ProduccionController extends Controller
{
    public function index()
    {
        return view('producciones.index', [
            'producciones' => Produccion::with('producto', 'usuario')->latest('fecha')->latest('id')->get(),
        ]);
    }

    public function create(InventarioService $inventario)
    {
        return view('producciones.create', [
            'productos'   => Producto::where('activo', true)->orderBy('nombre')->get(),
            'stockLeche'  => $inventario->stockLeche(),
        ]);
    }

    public function store(Request $request, ProduccionService $servicio)
    {
        $d = $request->validate([
            'producto_id'        => ['required', 'exists:productos,id'],
            'cantidad_producida' => ['required', 'numeric', 'gt:0'],
            'fecha'              => ['required', 'date', 'before_or_equal:today'],
            'observaciones'      => ['nullable', 'string', 'max:255'],
        ]);

        $p = $servicio->registrar($d['producto_id'], (float) $d['cantidad_producida'], $d['fecha'], $d['observaciones'] ?? null, $request->user()->id);

        return redirect()->route('producciones.index')->with('ok', "Producción registrada. Lote {$p->lote}.");
    }

    public function edit(Produccion $produccion, InventarioService $inventario)
    {
        // La leche "disponible" para este lote incluye la que ya usó
        return view('producciones.edit', [
            'produccion' => $produccion->load('producto'),
            'stockLeche' => $inventario->stockLeche() + $produccion->litros_usados,
        ]);
    }

    public function update(Request $request, Produccion $produccion, ProduccionService $servicio)
    {
        $d = $request->validate([
            'cantidad_producida' => ['required', 'numeric', 'gt:0'],
            'fecha'              => ['required', 'date', 'before_or_equal:today'],
            'observaciones'      => ['nullable', 'string', 'max:255'],
        ]);

        $servicio->actualizar($produccion, (float) $d['cantidad_producida'], $d['fecha'], $d['observaciones'] ?? null, $request->user()->id);

        return redirect()->route('producciones.index')->with('ok', 'Lote actualizado e inventario recalculado.');
    }

    public function destroy(Produccion $produccion, ProduccionService $servicio)
    {
        $servicio->eliminar($produccion);

        return back()->with('ok', 'Lote eliminado; la leche volvió al inventario.');
    }
}
