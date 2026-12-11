@extends('layouts.app')
@section('titulo','Quesos')
@section('contenido')
<h1 class="h3 page-title mb-1">Catálogo de quesos</h1>
<p class="text-muted">La planta elabora dos productos. Aquí puedes ajustar rendimiento y precio unitario.</p>
<div class="row g-4">
@foreach($productos as $p)
<div class="col-md-6"><div class="card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
        <div><h2 class="h5 mb-0">🧀 {{ $p->nombre }}</h2></div>
        <span class="badge bg-{{ $p->activo ? 'success':'secondary' }}">{{ $p->activo ? 'Activo':'Inactivo' }}</span>
    </div>
    <div class="row text-center my-3">
        <div class="col"><div class="text-muted small">Rendimiento</div><div class="fw-bold">{{ number_format($p->litros_por_unidad,1) }} L / kg</div></div>
        <div class="col"><div class="text-muted small">Precio unitario</div><div class="fw-bold">{{ rtrim(rtrim(number_format($p->precio_venta,2,'.',''),'0'),'.') }}</div></div>
        <div class="col"><div class="text-muted small">Stock</div><div class="fw-bold {{ $p->stockBajo() ? 'text-danger':'' }}">{{ rtrim(rtrim(number_format($p->stock_actual,2,'.',''),'0'),'.') }}</div></div>
    </div>
    <a href="{{ route('productos.edit',$p) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i> Editar parámetros</a>
</div></div></div>
@endforeach
</div>
@endsection
