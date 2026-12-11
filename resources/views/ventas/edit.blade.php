@extends('layouts.app')
@section('titulo','Editar venta #'.$venta->id)
@section('contenido')
<h1 class="h3 page-title mb-1">Editar venta N° {{ str_pad($venta->id, 6, '0', STR_PAD_LEFT) }}</h1>
<p class="text-muted">Al guardar, el stock de los quesos se recalcula con los nuevos datos. Los productos que ya estaban conservan su precio original.</p>
<form method="POST" action="{{ route('ventas.update',$venta) }}" class="card card-body">
    @csrf @method('PUT')
    <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Cliente</label>
            <select name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror">
                @foreach($clientes as $c)<option value="{{ $c->id }}" @selected(old('cliente_id',$venta->cliente_id)==$c->id)>{{ $c->nombre }}</option>@endforeach
            </select>
            @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-4"><label class="form-label">Fecha y hora</label>
            <input type="datetime-local" name="fecha" value="{{ old('fecha',$venta->fecha->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="form-control @error('fecha') is-invalid @enderror">
            @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div>
    <h2 class="h6">Productos</h2>
    <div id="items"></div>
    <button type="button" class="btn btn-outline-secondary btn-sm mb-3" id="add">+ Agregar producto</button>
    <div class="fs-5">Total: <b>S/ <span id="total">0.00</span></b></div>
    <div class="mt-3"><button class="btn btn-primary">Guardar cambios</button> <a href="{{ route('ventas.show',$venta) }}" class="btn btn-link">Cancelar</a></div>
</form>
@push('scripts')
<script>
const productos = @json($catalogo);
const previos = @json(old('items') ? array_values(old('items')) : $items);
const cont=document.getElementById('items'); let n=0;
function fila(pre){
  const i=n++, d=document.createElement('div'); d.className='row g-2 mb-2 align-items-end';
  d.innerHTML=`<div class="col-md-6"><select name="items[${i}][producto_id]" class="form-select p">
      <option value="">— Producto —</option>${productos.map(p=>`<option value="${p.id}">${p.nombre} · S/ ${p.precio.toFixed(2)} · disponible ${p.stock} ${p.unidad}</option>`).join('')}</select></div>
    <div class="col-md-3"><input type="number" step="0.01" min="0.01" name="items[${i}][cantidad]" class="form-control q" placeholder="Cantidad"></div>
    <div class="col-md-2 sub text-end">S/ 0.00</div>
    <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger x">✕</button></div>`;
  d.querySelector('.x').onclick=()=>{d.remove();tot()}; d.querySelector('.p').onchange=tot; d.querySelector('.q').oninput=tot;
  if(pre){ d.querySelector('.p').value=pre.producto_id; d.querySelector('.q').value=pre.cantidad; }
  cont.appendChild(d);
}
function tot(){let t=0;cont.querySelectorAll('.row').forEach(r=>{const p=productos.find(x=>x.id==r.querySelector('.p').value),q=parseFloat(r.querySelector('.q').value)||0,s=p?p.precio*q:0;r.querySelector('.sub').textContent='S/ '+s.toFixed(2);t+=s});document.getElementById('total').textContent=t.toFixed(2)}
document.getElementById('add').onclick=()=>fila();
(previos.length?previos:[null]).forEach(fila); tot();
</script>
@endpush
@endsection
