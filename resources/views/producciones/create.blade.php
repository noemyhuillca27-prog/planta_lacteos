@extends('layouts.app')
@section('titulo','Registrar producción')
@section('contenido')
<h1 class="h3 page-title mb-3">Registrar producción</h1>
<div class="alert alert-info">Leche disponible en planta: <b>{{ number_format($stockLeche,2) }} L</b>. La leche usada se calcula según el rendimiento del producto.</div>
<form method="POST" action="{{ route('producciones.store') }}" class="card card-body">
    @csrf
    <div class="row g-3">
        <div class="col-md-5"><label class="form-label">Producto</label>
            <select name="producto_id" id="producto" class="form-select @error('producto_id') is-invalid @enderror"><option value="">— Seleccione —</option>
                @foreach($productos as $p)<option value="{{ $p->id }}" data-rend="{{ $p->litros_por_unidad }}" data-u="{{ $p->unidad }}" @selected(old('producto_id')==$p->id)>{{ $p->nombre }} ({{ $p->litros_por_unidad }} L/{{ $p->unidad }})</option>@endforeach</select>
            @error('producto_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @include('partials.campo',['n'=>'cantidad_producida','l'=>'Cantidad a producir','c'=>'col-md-3','t'=>'number','step'=>'0.01'])
        @include('partials.campo',['n'=>'fecha','l'=>'Fecha','c'=>'col-md-4','t'=>'date','v'=>now()->toDateString()])
        @include('partials.campo',['n'=>'observaciones','l'=>'Observaciones','c'=>'col-12'])
        <div class="col-12 text-muted" id="calc"></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Registrar</button> <a href="{{ route('producciones.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@push('scripts')
<script>
const sel=document.getElementById('producto'), cant=document.querySelector('[name=cantidad_producida]'), out=document.getElementById('calc');
function calc(){const o=sel.selectedOptions[0]; if(o&&o.dataset.rend&&cant.value){out.textContent='Leche necesaria: '+(o.dataset.rend*cant.value).toFixed(2)+' L';}else{out.textContent='';}}
sel.addEventListener('change',calc);cant.addEventListener('input',calc);calc();
</script>
@endpush
@endsection
