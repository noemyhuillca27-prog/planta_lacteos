<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $mes = [now()->startOfMonth(), now()->endOfMonth()];
        $delMes = fn ($q) => $q->where('estado', 'aceptada')->whereBetween('fecha', $mes);

        $proveedores = Proveedor::query()
            // Los dos criterios van agrupados para que no "escapen" de otros filtros.
            ->when($request->q, fn ($q, $b) => $q->where(
                fn ($w) => $w->where('nombre', 'like', "%$b%")->orWhere('documento', 'like', "%$b%")
            ))
            ->withSum(['recepciones as litros_mes' => $delMes], 'litros')
            ->withSum(['recepciones as pago_mes' => $delMes], 'total')
            ->orderBy('nombre')
            ->paginate(25)->withQueryString();   // caben los 20 en una sola página

        return view('proveedores.index', [
            'proveedores' => $proveedores,
            'activos'     => Proveedor::where('activo', true)->count(),
        ]);
    }

    public function create()
    {
        return view('proveedores.form', ['proveedor' => new Proveedor(['activo' => true])]);
    }

    public function store(Request $request)
    {
        Proveedor::create($this->validar($request));

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor registrado.');
    }

    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.form', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $proveedor->update($this->validar($request, $proveedor));

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor actualizado.');
    }

    public function destroy(Proveedor $proveedor)
    {
        if ($proveedor->recepciones()->exists()) {
            return back()->with('error', 'No se puede eliminar: el proveedor tiene recepciones registradas. Desactívalo en su lugar.');
        }
        $proveedor->delete();

        return back()->with('ok', 'Proveedor eliminado.');
    }

    private function validar(Request $request, ?Proveedor $proveedor = null): array
    {
        $datos = $request->validate([
            'nombre'       => ['required', 'string', 'max:255'],
            'documento'    => ['required', 'digits_between:8,11', Rule::unique('proveedores', 'documento')->ignore($proveedor?->id)],
            'telefono'     => ['nullable', 'string', 'max:20'],
            'zona'         => ['nullable', 'string', 'max:255'],
            'direccion'    => ['nullable', 'string', 'max:255'],
            'precio_litro' => ['nullable', 'numeric', 'gt:0', 'max:999'],
        ], [
            'documento.digits_between' => 'El DNI debe tener 8 dígitos o el RUC 11.',
        ]);
        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }
}
