@extends('layouts.app')
@section('titulo','Nueva venta')
@section('contenido')
<h1 class="h3 page-title mb-3">Nueva venta</h1>
<form method="POST" action="{{ route('ventas.store') }}" class="card card-body">
    @csrf
    <div class="mb-3 col-md-6"><label class="form-label">Cliente</label>
        <select name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror"><option value="">— Seleccione —</option>
            @foreach($clientes as $c)<option value="{{ $c->id }}" @selected(old('cliente_id')==$c->id)>{{ $c->nombre }}</option>@endforeach</select>
        @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <h2 class="h6">Productos</h2>
    <div id="items"></div>
    <button type="button" class="btn btn-outline-secondary btn-sm mb-3" id="add">+ Agregar producto</button>
    <div class="fs-5">Total: <b>S/ <span id="total">0.00</span></b></div>
    <div class="mt-3"><button class="btn btn-primary">Registrar venta</button> <a href="{{ route('ventas.index') }}" class="btn btn-link">Cancelar</a></div>
</form>
@push('scripts')
<script>
const productos = @json($catalogo);
const cont=document.getElementById('items'); let n=0;
function fila(){
  const i=n++, d=document.createElement('div'); d.className='row g-2 mb-2 align-items-end';
  d.innerHTML=`<div class="col-md-6"><select name="items[${i}][producto_id]" class="form-select p">
      <option value="">— Producto —</option>${productos.map(p=>`<option value="${p.id}">${p.nombre} · S/ ${p.precio.toFixed(2)} · stock ${p.stock} ${p.unidad}</option>`).join('')}</select></div>
    <div class="col-md-3"><input type="number" step="0.01" min="0.01" name="items[${i}][cantidad]" class="form-control q" placeholder="Cantidad"></div>
    <div class="col-md-2 sub text-end">S/ 0.00</div>
    <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger x">✕</button></div>`;
  d.querySelector('.x').onclick=()=>{d.remove();tot()}; d.querySelector('.p').onchange=tot; d.querySelector('.q').oninput=tot;
  cont.appendChild(d);
}
function tot(){let t=0;cont.querySelectorAll('.row').forEach(r=>{const p=productos.find(x=>x.id==r.querySelector('.p').value),q=parseFloat(r.querySelector('.q').value)||0,s=p?p.precio*q:0;r.querySelector('.sub').textContent='S/ '+s.toFixed(2);t+=s});document.getElementById('total').textContent=t.toFixed(2)}
document.getElementById('add').onclick=fila; fila();
</script>
@endpush
@endsection
