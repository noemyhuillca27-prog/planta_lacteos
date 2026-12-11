@extends('layouts.app')
@section('titulo','Proveedor')
@section('contenido')
<h1 class="h3 page-title mb-3">{{ $proveedor->exists ? 'Editar' : 'Nuevo' }} proveedor</h1>
<form method="POST" action="{{ $proveedor->exists ? route('proveedores.update',$proveedor) : route('proveedores.store') }}" class="card card-body">
    @csrf @if($proveedor->exists) @method('PUT') @endif
    <div class="row g-3">
        @include('partials.campo',['n'=>'nombre','l'=>'Nombre completo','v'=>$proveedor->nombre,'c'=>'col-md-6'])
        @include('partials.campo',['n'=>'documento','l'=>'DNI / RUC','v'=>$proveedor->documento,'c'=>'col-md-3'])
        @include('partials.campo',['n'=>'telefono','l'=>'Teléfono','v'=>$proveedor->telefono,'c'=>'col-md-3'])
        @include('partials.campo',['n'=>'zona','l'=>'Zona','v'=>$proveedor->zona,'c'=>'col-md-4'])
        @include('partials.campo',['n'=>'direccion','l'=>'Dirección','v'=>$proveedor->direccion,'c'=>'col-md-5'])
        @include('partials.campo',['n'=>'precio_litro','l'=>'Precio pactado por litro (S/)','v'=>$proveedor->precio_litro,'c'=>'col-md-3','t'=>'number','step'=>'0.01'])
        <div class="col-12 form-check ms-2"><input type="checkbox" name="activo" value="1" class="form-check-input" id="a" @checked(old('activo',$proveedor->activo))><label for="a" class="form-check-label">Activo</label></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Guardar</button> <a href="{{ route('proveedores.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@endsection
