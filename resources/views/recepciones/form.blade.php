@extends('layouts.app')
@section('titulo','Recepción de leche')
@section('contenido')
@php($edit = $recepcion->exists)
<h1 class="h3 page-title mb-3">{{ $edit ? 'Editar' : 'Registrar' }} recepción de leche</h1>
<div class="alert alert-info small">Criterios de calidad: acidez {{ \App\Services\RecepcionService::ACIDEZ_MIN }}–{{ \App\Services\RecepcionService::ACIDEZ_MAX }} °D, grasa ≥ {{ \App\Services\RecepcionService::GRASA_MIN }} % y, si la mides, temperatura ≤ {{ \App\Services\RecepcionService::TEMP_MAX }} °C. Si no se cumplen, la leche queda como <b>rechazada</b> y no ingresa al inventario.</div>
<form method="POST" action="{{ $edit ? route('recepciones.update',$recepcion) : route('recepciones.store') }}" class="card card-body">
    @csrf @if($edit) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Proveedor</label>
            <select name="proveedor_id" id="proveedor" class="form-select @error('proveedor_id') is-invalid @enderror"><option value="">— Seleccione —</option>
                @foreach($proveedores as $p)<option value="{{ $p->id }}" data-precio="{{ $p->precio_litro }}" @selected(old('proveedor_id',$recepcion->proveedor_id)==$p->id)>{{ $p->nombre }}</option>@endforeach</select>
            @error('proveedor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @include('partials.campo',['n'=>'fecha','l'=>'Fecha de entrega','c'=>'col-md-3','t'=>'date','v'=>($recepcion->fecha ?? now())->format('Y-m-d')])
        @include('partials.campo',['n'=>'litros','l'=>'Litros','c'=>'col-md-3','t'=>'number','step'=>'0.01','v'=>$recepcion->litros])
        @include('partials.campo',['n'=>'precio_litro','l'=>'Precio por litro (S/)','c'=>'col-md-3','t'=>'number','step'=>'0.01','v'=>$recepcion->precio_litro ?? 1.30])
        <div class="col-md-3"><label class="form-label">Pago estimado (S/)</label><input id="pago" class="form-control bg-light" readonly value="—"><div class="form-text">Litros × precio, si la leche es aceptada.</div></div>
        @include('partials.campo',['n'=>'grasa','l'=>'Grasa (%)','c'=>'col-md-4','t'=>'number','step'=>'0.01','v'=>$recepcion->grasa])
        @include('partials.campo',['n'=>'acidez','l'=>'Acidez (°Dornic)','c'=>'col-md-4','t'=>'number','step'=>'0.1','v'=>$recepcion->acidez])
        @include('partials.campo',['n'=>'temperatura','l'=>'Temperatura (°C) · opcional','c'=>'col-md-4','t'=>'number','step'=>'0.1','v'=>$recepcion->temperatura])
    </div>
    <div class="mt-3"><button class="btn btn-primary">{{ $edit ? 'Guardar cambios' : 'Registrar' }}</button> <a href="{{ route('recepciones.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@push('scripts')
<script>
    const prov = document.getElementById('proveedor'), precio = document.querySelector('[name=precio_litro]'),
          litros = document.querySelector('[name=litros]'), pago = document.getElementById('pago');
    function calcular() {
        const t = parseFloat(litros.value) * parseFloat(precio.value);
        pago.value = isNaN(t) ? '—' : t.toFixed(2);
    }
    // Al elegir proveedor se sugiere su precio pactado (se puede cambiar a mano).
    prov.addEventListener('change', () => {
        const p = prov.selectedOptions[0]?.dataset.precio;
        if (p) precio.value = parseFloat(p).toFixed(2);
        calcular();
    });
    litros.addEventListener('input', calcular);
    precio.addEventListener('input', calcular);
    calcular();
</script>
@endpush
@endsection
