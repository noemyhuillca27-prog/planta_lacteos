<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $clientes = Cliente::query()
            ->when($request->q, fn ($q, $b) => $q->where('nombre', 'like', "%$b%")->orWhere('documento', 'like', "%$b%"))
            ->orderBy('nombre')->paginate(10)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('clientes.form', ['cliente' => new Cliente(['tipo' => 'minorista'])]);
    }

    public function store(Request $request)
    {
        Cliente::create($this->validar($request));

        return redirect()->route('clientes.index')->with('ok', 'Cliente registrado.');
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.form', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->validar($request, $cliente));

        return redirect()->route('clientes.index')->with('ok', 'Cliente actualizado.');
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->ventas()->exists()) {
            return back()->with('error', 'No se puede eliminar: el cliente tiene ventas registradas.');
        }
        $cliente->delete();

        return back()->with('ok', 'Cliente eliminado.');
    }

    private function validar(Request $request, ?Cliente $cliente = null): array
    {
        return $request->validate([
            'nombre'    => ['required', 'string', 'max:255'],
            'documento' => ['required', 'string', 'max:20', 'unique:clientes,documento,' . $cliente?->id],
            'tipo'      => ['required', 'in:minorista,mayorista'],
            'telefono'  => ['nullable', 'string', 'max:20'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
