@extends('layouts.app')
@section('titulo','Cliente')
@section('contenido')
<h1 class="h3 page-title mb-3">{{ $cliente->exists ? 'Editar' : 'Nuevo' }} cliente</h1>
<form method="POST" action="{{ $cliente->exists ? route('clientes.update',$cliente) : route('clientes.store') }}" class="card card-body">
    @csrf @if($cliente->exists) @method('PUT') @endif
    <div class="row g-3">
        @include('partials.campo',['n'=>'nombre','l'=>'Nombre / Razón social','v'=>$cliente->nombre,'c'=>'col-md-6'])
        @include('partials.campo',['n'=>'documento','l'=>'DNI / RUC','v'=>$cliente->documento,'c'=>'col-md-3'])
        <div class="col-md-3"><label class="form-label">Tipo</label>
            <select name="tipo" class="form-select">@foreach(['minorista','mayorista'] as $t)<option value="{{ $t }}" @selected(old('tipo',$cliente->tipo)==$t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
        @include('partials.campo',['n'=>'telefono','l'=>'Teléfono','v'=>$cliente->telefono,'c'=>'col-md-4'])
        @include('partials.campo',['n'=>'direccion','l'=>'Dirección','v'=>$cliente->direccion,'c'=>'col-md-8'])
    </div>
    <div class="mt-3"><button class="btn btn-primary">Guardar</button> <a href="{{ route('clientes.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@endsection
