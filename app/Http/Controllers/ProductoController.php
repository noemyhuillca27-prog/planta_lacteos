<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function index()
    {
        return view('productos.index', ['productos' => Producto::orderBy('nombre')->paginate(10)]);
    }

    public function edit(Producto $producto)
    {
        return view('productos.edit', compact('producto'));
    }

    public function update(Request $request, Producto $producto)
    {
        $producto->update($this->validar($request, $producto));

        return redirect()->route('productos.index')->with('ok', 'Producto actualizado.');
    }

    private function validar(Request $request, Producto $producto): array
    {
        $datos = $request->validate([
            'nombre'            => ['sometimes', 'required', 'string', 'max:100', 'unique:productos,nombre,' . $producto->id],
            'unidad'            => ['sometimes', 'required', 'string', 'max:10'],
            'litros_por_unidad' => ['required', 'numeric', 'gt:0'],
            'precio_venta'      => ['required', 'numeric', 'gt:0'],
            'stock_minimo'      => ['required', 'numeric', 'min:0'],
        ]);
        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }
}
