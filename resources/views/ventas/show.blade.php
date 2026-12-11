@extends('layouts.app')
@section('titulo','Venta #'.$venta->id)
@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h1 class="h3 page-title mb-0">Comprobante de venta</h1>
    <div>@if($venta->estado==='completada')<a href="{{ route('ventas.edit',$venta) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a> @endif<button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Imprimir</button> <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary">Volver</a></div>
</div>
<div class="card mx-auto" style="max-width:820px"><div class="card-body p-4">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
        <div><h2 class="h5 mb-0" style="color:var(--verde)">{{ config('planta.nombre') }}</h2><div class="text-muted small">{{ config('planta.rubro') }} · {{ config('planta.lugar') }}</div></div>
        <div class="text-end"><div class="fw-bold fs-5">N° {{ str_pad($venta->id, 6, '0', STR_PAD_LEFT) }}</div>
            <span class="badge bg-{{ $venta->estado=='completada'?'success':'secondary' }}">{{ strtoupper($venta->estado) }}</span></div>
    </div>
    <div class="row mb-3">
        <div class="col-sm-7"><div class="text-muted small">CLIENTE</div><div class="fw-semibold">{{ $venta->cliente->nombre }}</div><div class="small">Doc: {{ $venta->cliente->documento }} · {{ ucfirst($venta->cliente->tipo) }}</div></div>
        <div class="col-sm-5 text-sm-end"><div class="text-muted small">FECHA</div><div>{{ $venta->fecha->format('d/m/Y H:i') }}</div><div class="small text-muted">Atendió: {{ $venta->usuario->name }}</div></div>
    </div>
    <table class="table">
        <thead><tr><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">P. unitario</th><th class="text-end">Subtotal</th></tr></thead>
        @foreach($venta->detalles as $d)
        <tr><td>{{ $d->producto->nombre }}</td><td class="text-end">{{ number_format($d->cantidad,2) }} {{ $d->producto->unidad }}</td><td class="text-end">S/ {{ number_format($d->precio_unitario,2) }}</td><td class="text-end">S/ {{ number_format($d->subtotal,2) }}</td></tr>
        @endforeach
        <tfoot><tr><th colspan="3" class="text-end fs-5">TOTAL</th><th class="text-end fs-5">S/ {{ number_format($venta->total,2) }}</th></tr></tfoot>
    </table>
</div></div>
@if(auth()->user()->tieneRol('admin') && $venta->estado==='completada')
<form method="POST" action="{{ route('ventas.anular',$venta) }}" class="mt-3 text-center no-print" onsubmit="return confirm('¿Anular esta venta? Se devolverá el stock.')">@csrf<button class="btn btn-danger"><i class="bi bi-x-circle"></i> Anular venta</button></form>
@endif
@endsection
