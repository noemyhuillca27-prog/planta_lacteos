@extends('layouts.app')
@section('titulo','Recepción de leche')
@section('contenido')
@if($faltaMigrar)<div class="alert alert-danger"><b>Falta actualizar la base de datos.</b> Cierra el sistema y ejecuta <code>php artisan sistema:preparar</code> (o abre <code>instalar.bat</code>). No se borra ningún dato.</div>@endif
@php
    $bloqueado = $bloqueado || $faltaMigrar;
    $nombresDia = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
    $f = fn ($n) => number_format($n, 2);
    $num = fn ($v, $d = 2) => $v === null ? '' : rtrim(rtrim(number_format($v, $d, '.', ''), '0'), '.');
    $query = fn (array $extra = []) => array_filter($extra + ['mes' => request('mes'), 'proveedor_id' => request('proveedor_id')]);
    $limites = \App\Services\RecepcionService::class;
@endphp
<style>
    .semana th, .semana td { white-space:nowrap; font-size:.85rem; vertical-align:middle; }
    .semana thead th { text-align:center; }
    .semana .prov { position:sticky; left:0; background:#fff; z-index:1; min-width:180px; box-shadow:2px 0 3px -2px rgba(0,0,0,.15); }
    .semana thead .prov, .semana tfoot .prov { background:#f8fafc; }
    .semana .cero { color:#c3cad5; }
    .semana .elegido { background:#fff7e6; }
    .semana .campo { width:84px; min-width:84px; }
    .semana .total { text-align:right; font-weight:600; background:#f8fafc; }
    .semana td.rech a { color:#dc3545; font-weight:600; }
    .semana td a { text-decoration:none; color:inherit; display:block; text-align:right; }
    .tab-dia { text-align:center; min-width:96px; line-height:1.2; }
    .tab-dia small { display:block; font-weight:400; }
</style>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 page-title mb-0">Recepción de leche</h1>
        <div class="text-muted small">Semana del {{ $lunes->format('d/m/Y') }} al {{ $domingo->format('d/m/Y') }} · se anota cada día: litros, grasa y acidez</div>
    </div>
    <div class="no-print d-flex gap-2">
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
        <a href="{{ route('recepciones.create') }}" class="btn btn-outline-primary">+ Registro individual</a>
    </div>
</div>

<form class="row g-2 mb-3 no-print align-items-end">
    <div class="col-auto"><a class="btn btn-outline-primary" href="{{ route('recepciones.index', $query(['dia' => $lunes->copy()->subWeek()->toDateString()])) }}">&laquo; Semana anterior</a></div>
    <div class="col-auto"><label class="form-label small mb-0">Ir a la fecha</label><input type="date" name="dia" value="{{ $dia->toDateString() }}" class="form-control" onchange="this.form.submit()"></div>
    <div class="col-auto"><a class="btn btn-outline-primary" href="{{ route('recepciones.index', $query(['dia' => $lunes->copy()->addWeek()->toDateString()])) }}">Semana siguiente &raquo;</a></div>
    <div class="col-auto"><label class="form-label small mb-0">Mes de pago</label><input type="month" name="mes" value="{{ $mes }}" class="form-control" onchange="this.form.submit()"></div>
    <div class="col-md-3"><label class="form-label small mb-0">Proveedor</label><select name="proveedor_id" class="form-select" onchange="this.form.submit()"><option value="">Todos los proveedores</option>@foreach($proveedores as $p)<option value="{{ $p->id }}" @selected(request('proveedor_id')==$p->id)>{{ $p->nombre }}</option>@endforeach</select></div>
</form>

{{-- Días de la semana --}}
<ul class="nav nav-pills mb-3 gap-1 no-print">
    @foreach($nombresDia as $i => $nom)
        @php($d = $lunes->copy()->addDays($i))
        @php($futuro = $d->gt($hoy))
        <li class="nav-item"><a class="nav-link tab-dia border {{ $d->isSameDay($dia) ? 'active' : '' }} {{ $futuro ? 'disabled' : '' }}" @unless($futuro) href="{{ route('recepciones.index', $query(['dia' => $d->toDateString()])) }}" @endunless>
            <b>{{ $nom }} {{ $d->format('d/m') }}</b>
            <small>{{ $totalesDia[$i] > 0 ? number_format($totalesDia[$i], 0) . ' L' : 'sin leche' }}@if($rechazosDia[$i] > 0) · <span class="{{ $d->isSameDay($dia) ? 'text-white' : 'text-danger' }}">{{ $rechazosDia[$i] }} rechaz.</span>@endif</small>
        </a></li>
    @endforeach
</ul>

<div class="alert alert-light border small py-2">
    La leche se <b>aprueba</b> si la acidez está entre <b>{{ $limites::ACIDEZ_MIN }} y {{ $limites::ACIDEZ_MAX }} °D</b> y la grasa es de al menos <b>{{ $limites::GRASA_MIN }} %</b>;
    si no, queda <b>rechazada</b>, no entra al inventario y no se paga. Se mide cada día.
    @if($bloqueado)<div class="mt-1 text-danger fw-semibold">Este día todavía no llega: no se puede registrar leche de fechas futuras.</div>@endif
</div>

<form method="POST" action="{{ route('recepciones.dia') }}" id="planilla"
      data-amin="{{ $limites::ACIDEZ_MIN }}" data-amax="{{ $limites::ACIDEZ_MAX }}" data-gmin="{{ $limites::GRASA_MIN }}">
@csrf
<input type="hidden" name="dia" value="{{ $dia->toDateString() }}">
<input type="hidden" name="mes" value="{{ request('mes') }}">
<input type="hidden" name="proveedor_id" value="{{ request('proveedor_id') }}">
<div class="d-flex justify-content-between align-items-center mb-2 no-print">
    <h2 class="h5 mb-0">{{ ucfirst($dia->translatedFormat('l d \d\e F')) }}</h2>
    <button class="btn btn-success" @disabled($bloqueado)><i class="bi bi-save"></i> Guardar este día</button>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm table-bordered mb-0 semana">
    <thead><tr>
        <th>Fecha</th><th class="prov">Proveedor</th><th>Litros</th><th>Precio por litro S/</th><th>Grasa %</th><th>Acidez °D</th><th>Estado</th>
        <th>Pago del día S/</th><th>Pago mensual S/<div class="fw-normal text-muted">{{ ucfirst($inicioMes->translatedFormat('F Y')) }}</div></th>
    </tr></thead>
    <tbody>
    @forelse($filas as $r)
        @php($pid = $r['proveedor']->id)
        @php($fijo = $bloqueado || $r['dia_varias'])
        <tr data-fila @if($r['dia_varias']) data-varias @endif>
            <td class="text-muted">{{ $dia->format('d/m/Y') }}</td>
            <td class="prov fw-semibold">{{ $r['proveedor']->nombre }}@unless($r['proveedor']->activo) <span class="badge bg-secondary">inactivo</span>@endunless</td>
            <td class="p-1"><input type="number" step="0.01" min="0" inputmode="decimal" name="filas[{{ $pid }}][litros]" data-k="litros" value="{{ $num($r['dia_litros']) }}" placeholder="0" class="form-control form-control-sm text-end campo" @disabled($fijo)></td>
            <td class="p-1"><input type="number" step="0.01" min="0" name="filas[{{ $pid }}][precio]" data-k="precio" value="{{ number_format($r['dia_precio'], 2, '.', '') }}" class="form-control form-control-sm text-end campo" @disabled($fijo)></td>
            <td class="p-1"><input type="number" step="0.1" min="0" max="10" inputmode="decimal" name="filas[{{ $pid }}][grasa]" data-k="grasa" value="{{ $num($r['dia_grasa']) }}" class="form-control form-control-sm text-end campo" @disabled($fijo)></td>
            <td class="p-1"><input type="number" step="0.1" min="0" max="40" inputmode="decimal" name="filas[{{ $pid }}][acidez]" data-k="acidez" value="{{ $num($r['dia_acidez']) }}" class="form-control form-control-sm text-end campo" @disabled($fijo)></td>
            <td class="text-center">
                @if($r['dia_varias'])
                    <span class="badge bg-secondary">{{ $r['dia_varias']->count() }} entregas</span>
                    <div>@foreach($r['dia_varias'] as $x)<a href="{{ route('recepciones.edit',$x) }}" class="small me-1" title="Editar la entrega de {{ $x->litros }} L">{{ $x->litros }} L {!! $x->estado=='aceptada' ? '✔' : '<span class="text-danger">✘</span>' !!}</a>@endforeach</div>
                @else
                    <span data-estado class="badge {{ $r['dia_estado']=='aprobada' ? 'bg-success' : ($r['dia_estado']=='rechazada' ? 'bg-danger' : 'bg-light text-muted border') }}">{{ $r['dia_estado']=='aprobada' ? 'Aprobado' : ($r['dia_estado']=='rechazada' ? 'Rechazado' : '—') }}</span>
                    <div data-motivo class="small text-danger">{{ $r['dia_motivo'] }}</div>
                @endif
            </td>
            <td class="total" data-pago>{{ $f($r['dia_pago']) }}</td>
            <td class="total text-success">{{ $f($r['pago_mes']) }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center text-muted py-3">Sin proveedores.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="fw-bold"><th></th><th class="prov">TOTAL</th><th class="text-end" id="t-litros">{{ $f($totalLitrosDia) }}</th><th colspan="4"></th><th class="text-end" id="t-pago">{{ $f($totalPagoDia) }}</th><th class="text-end text-success">{{ $f($totalMes) }}</th></tr></tfoot>
</table></div></div>
<div class="mt-2 no-print"><button class="btn btn-success" @disabled($bloqueado)><i class="bi bi-save"></i> Guardar este día</button>
    <span class="text-muted small ms-2">Deja los litros vacíos si ese proveedor no entregó. Para quitar un registro, borra sus litros y guarda.</span></div>
</form>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('planilla');
    const L = { amin: parseFloat(form.dataset.amin), amax: parseFloat(form.dataset.amax), gmin: parseFloat(form.dataset.gmin) };
    const val = (tr, k) => parseFloat(tr.querySelector(`[data-k="${k}"]`)?.value);
    const fmt = n => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Mientras se escribe: indica Aprobado/Rechazado y calcula el pago del día (el servidor lo confirma al guardar).
    function evaluar(tr) {
        const litros = val(tr, 'litros'), grasa = val(tr, 'grasa'), acidez = val(tr, 'acidez'), precio = val(tr, 'precio');
        const badge = tr.querySelector('[data-estado]'), motivo = tr.querySelector('[data-motivo]'), pago = tr.querySelector('[data-pago]');
        const poner = (clase, texto, razon, monto) => {
            badge.className = 'badge ' + clase; badge.textContent = texto; motivo.textContent = razon; pago.textContent = fmt(monto);
            return monto;
        };
        if (!(litros > 0)) return { litros: 0, pago: poner('bg-light text-muted border', '—', '', 0) };
        if (isNaN(grasa) || isNaN(acidez)) return { litros, pago: poner('bg-warning text-dark', 'Falta medir', 'Anota grasa y acidez', 0) };
        const razones = [];
        if (acidez < L.amin || acidez > L.amax) razones.push('Acidez fuera de rango');
        if (grasa < L.gmin) razones.push('Grasa baja');
        if (razones.length) return { litros, pago: poner('bg-danger', 'Rechazado', razones.join('; '), 0) };
        return { litros, pago: poner('bg-success', 'Aprobado', '', litros * (precio || 0)) };
    }
    function totales() {
        let l = 0, p = 0;
        form.querySelectorAll('tr[data-fila]').forEach(tr => {
            if (tr.hasAttribute('data-varias')) { l += parseFloat(tr.querySelector('[data-k="litros"]')?.value) || 0; p += parseFloat(tr.querySelector('[data-pago]').textContent.replace(/,/g, '')) || 0; return; }
            const r = evaluar(tr); l += r.litros; p += r.pago;
        });
        document.getElementById('t-litros').textContent = fmt(l);
        document.getElementById('t-pago').textContent = fmt(p);
    }
    form.addEventListener('input', e => { if (e.target.matches('[data-k]')) totales(); });
    totales();
})();
</script>
@endpush
@endsection
