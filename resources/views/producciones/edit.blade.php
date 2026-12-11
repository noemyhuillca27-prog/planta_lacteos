@extends('layouts.app')
@section('titulo','Editar lote')
@section('contenido')
<h1 class="h3 page-title mb-3">Editar lote {{ $produccion->lote }}</h1>
<div class="alert alert-info">Queso: <b>{{ $produccion->producto->nombre }}</b> ({{ $produccion->producto->litros_por_unidad }} L por kg) · Leche disponible para este lote: <b>{{ number_format($stockLeche,2) }} L</b>.<br>
<span class="small">El queso del lote no debe haberse vendido para poder modificarlo.</span></div>
<form method="POST" action="{{ route('producciones.update',$produccion) }}" class="card card-body">
    @csrf @method('PUT')
    <div class="row g-3">
        @include('partials.campo',['n'=>'cantidad_producida','l'=>'Cantidad producida (kg)','c'=>'col-md-4','t'=>'number','step'=>'0.01','v'=>$produccion->cantidad_producida])
        @include('partials.campo',['n'=>'fecha','l'=>'Fecha','c'=>'col-md-4','t'=>'date','v'=>$produccion->fecha->toDateString()])
        @include('partials.campo',['n'=>'observaciones','l'=>'Observaciones','c'=>'col-md-4','v'=>$produccion->observaciones])
    </div>
    <div class="mt-3"><button class="btn btn-primary">Guardar cambios</button> <a href="{{ route('producciones.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@endsection
