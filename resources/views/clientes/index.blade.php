@extends('layouts.app')
@section('titulo','Clientes')
@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 page-title mb-0">Clientes</h1>
    <a href="{{ route('clientes.create') }}" class="btn btn-primary">+ Nuevo cliente</a>
</div>
<form class="row g-2 mb-3"><div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre o documento"></div><div class="col-auto"><button class="btn btn-outline-primary">Buscar</button></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Nombre</th><th>Documento</th><th>Tipo</th><th>Teléfono</th><th></th></tr></thead>
    @forelse($clientes as $c)
    <tr><td>{{ $c->nombre }}</td><td>{{ $c->documento }}</td><td><span class="badge bg-{{ $c->tipo=='mayorista'?'dark':'secondary' }}">{{ $c->tipo }}</span></td><td>{{ $c->telefono }}</td>
        <td class="text-end text-nowrap"><a href="{{ route('clientes.edit',$c) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
        <form method="POST" action="{{ route('clientes.destroy',$c) }}" class="d-inline" onsubmit="return confirm('¿Eliminar cliente?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar</button></form></td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted">Sin resultados.</td></tr>@endforelse
</table></div></div>
<div class="mt-3">{{ $clientes->links() }}</div>
@endsection
