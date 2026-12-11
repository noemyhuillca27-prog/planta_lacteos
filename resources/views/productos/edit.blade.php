@extends('layouts.app')
@section('titulo','Editar queso')
@section('contenido')
<h1 class="h3 page-title mb-3">Editar {{ $producto->nombre }}</h1>
<form method="POST" action="{{ route('productos.update',$producto) }}" class="card card-body" style="max-width:720px">
    @csrf @method('PUT')
    <div class="row g-3">
        @include('partials.campo',['n'=>'nombre','l'=>'Nombre del queso','v'=>$producto->nombre,'c'=>'col-md-8'])
        @include('partials.campo',['n'=>'unidad','l'=>'Unidad de medida','v'=>$producto->unidad,'c'=>'col-md-4'])
        @include('partials.campo',['n'=>'litros_por_unidad','l'=>'Litros de leche por kg','v'=>$producto->litros_por_unidad,'c'=>'col-md-4','t'=>'number','step'=>'0.01'])
        @include('partials.campo',['n'=>'precio_venta','l'=>'Precio unitario (S/ por kg)','v'=>$producto->precio_venta,'c'=>'col-md-4','t'=>'number','step'=>'0.01'])
        @include('partials.campo',['n'=>'stock_minimo','l'=>'Stock mínimo (kg)','v'=>$producto->stock_minimo,'c'=>'col-md-4','t'=>'number','step'=>'0.01'])
        <div class="col-12 form-check ms-2"><input type="checkbox" name="activo" value="1" class="form-check-input" id="a" @checked(old('activo',$producto->activo))><label for="a" class="form-check-label">Activo (disponible para producir y vender)</label></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Guardar</button> <a href="{{ route('productos.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@endsection
