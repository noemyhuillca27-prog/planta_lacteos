@extends('layouts.app')
@section('titulo','Proveedores')
@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 page-title mb-0">Proveedores de leche</h1>
        <div class="text-muted small">{{ $proveedores->total() }} registrados · {{ $activos }} activos · cifras de {{ now()->translatedFormat('F Y') }}</div>
    </div>
    <a href="{{ route('proveedores.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo proveedor</a>
</div>
<form class="row g-2 mb-3"><div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre o documento"></div><div class="col-auto"><button class="btn btn-outline-primary">Buscar</button></div>@if(request('q'))<div class="col-auto"><a href="{{ route('proveedores.index') }}" class="btn btn-link">Limpiar</a></div>@endif</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Proveedor</th><th>Documento</th><th>Zona</th><th>Teléfono</th><th class="text-end">Precio S/ por L</th><th class="text-end">Litros del mes</th><th class="text-end">A pagar del mes S/</th><th>Estado</th><th></th></tr></thead>
    @forelse($proveedores as $p)
    <tr><td class="fw-semibold">{{ $p->nombre }}</td><td>{{ $p->documento }}</td><td>{{ $p->zona }}</td><td>{{ $p->telefono }}</td>
        <td class="text-end">{{ $p->precio_litro ? number_format($p->precio_litro,2) : '—' }}</td>
        <td class="text-end">{{ number_format($p->litros_mes ?? 0,2) }}</td>
        <td class="text-end">{{ number_format($p->pago_mes ?? 0,2) }}</td>
        <td><span class="badge bg-{{ $p->activo ? 'success':'secondary' }}">{{ $p->activo ? 'Activo':'Inactivo' }}</span></td>
        <td class="text-end text-nowrap">
            <a href="{{ route('proveedores.edit',$p) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
            <form method="POST" action="{{ route('proveedores.destroy',$p) }}" class="d-inline" onsubmit="return confirm('¿Eliminar proveedor?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar</button></form>
        </td></tr>
    @empty<tr><td colspan="9" class="text-center text-muted py-4">Sin resultados.</td></tr>@endforelse
    @if($proveedores->count())<tfoot><tr class="table-light"><th colspan="5">Total del mes</th><th class="text-end">{{ number_format($proveedores->sum('litros_mes'),2) }}</th><th class="text-end">{{ number_format($proveedores->sum('pago_mes'),2) }}</th><th colspan="2"></th></tr></tfoot>@endif
</table></div></div>
<div class="mt-3">{{ $proveedores->links() }}</div>
@endsection
