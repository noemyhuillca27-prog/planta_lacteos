@extends('layouts.app')
@section('titulo','Producción')
@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 page-title mb-0">Producción de queso</h1>
    <a href="{{ route('producciones.create') }}" class="btn btn-primary">+ Registrar producción</a>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Lote</th><th>Fecha</th><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Leche usada (L)</th><th>Responsable</th><th></th></tr></thead>
    @forelse($producciones as $p)
    <tr><td>{{ $p->lote }}</td><td>{{ $p->fecha->format('d/m/Y') }}</td><td>{{ $p->producto->nombre }}</td>
        <td class="text-end">{{ number_format($p->cantidad_producida,0) }}</td><td class="text-end">{{ number_format($p->litros_usados,2) }}</td><td>{{ $p->usuario->name }}</td>
        <td class="text-end text-nowrap"><a href="{{ route('producciones.edit',$p) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
        <form method="POST" action="{{ route('producciones.destroy',$p) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este lote? La leche volverá al inventario.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
    @empty<tr><td colspan="7" class="text-center text-muted">Sin producciones.</td></tr>@endforelse
</table></div></div>
@endsection
