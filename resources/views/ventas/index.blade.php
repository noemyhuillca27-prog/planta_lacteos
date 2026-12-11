@extends('layouts.app')
@section('titulo','Ventas')
@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 page-title mb-0">Ventas</h1>
    <a href="{{ route('ventas.create') }}" class="btn btn-primary">+ Nueva venta</a>
</div>
<form class="row g-2 mb-3"><div class="col-md-5"><select name="cliente_id" class="form-select"><option value="">Todos los clientes</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(request('cliente_id')==$c->id)>{{ $c->nombre }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>N°</th><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th class="text-end">Total</th><th>Estado</th><th></th></tr></thead>
    @forelse($ventas as $v)
    <tr><td>{{ $v->id }}</td><td>{{ $v->fecha->format('d/m/Y H:i') }}</td><td>{{ $v->cliente->nombre }}</td><td>{{ $v->usuario->name }}</td>
        <td class="text-end">S/ {{ number_format($v->total,2) }}</td><td><span class="badge bg-{{ $v->estado=='completada'?'success':'secondary' }}">{{ $v->estado }}</span></td>
        <td class="text-end text-nowrap"><a href="{{ route('ventas.show',$v) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
            @if($v->estado==='completada')<a href="{{ route('ventas.edit',$v) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>@endif</td></tr>
    @empty<tr><td colspan="7" class="text-center text-muted">Sin ventas.</td></tr>@endforelse
</table></div></div>
<div class="mt-3">{{ $ventas->links() }}</div>
@endsection
