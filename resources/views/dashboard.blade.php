@extends('layouts.app')
@section('titulo','Panel de control')
@section('contenido')
<h1 class="h3 page-title mb-4">Panel de control</h1>
<div class="row g-3 mb-4">
    @foreach([
        ['Leche disponible', number_format($stockLeche,0).' L', 'bi-droplet-fill', 'primary'],
        ['Leche aceptada (mes)', number_format($litrosMes,0).' L', 'bi-truck', 'success'],
        ['Ventas del mes', 'S/ '.number_format($ventasMes,2), 'bi-cash-coin', 'warning'],
        ['Entregas rechazadas (mes)', $rechazosMes, 'bi-x-octagon', 'danger'],
    ] as [$t,$v,$i,$c])
    <div class="col-6 col-xl-3"><div class="card kpi"><div class="card-body d-flex align-items-center gap-3">
        <div class="icono bg-{{ $c }}-subtle text-{{ $c }}-emphasis"><i class="bi {{ $i }}"></i></div>
        <div><div class="text-muted small">{{ $t }}</div><div class="fs-4 fw-bold lh-1 mt-1">{{ $v }}</div></div>
    </div></div></div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Leche recibida y ventas · últimos 14 días</div><div class="card-body"><canvas id="gTiempo" height="110"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Producción de queso · 30 días (kg)</div><div class="card-body d-flex align-items-center justify-content-center"><canvas id="gProd" style="max-height:240px"></canvas></div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Stock de quesos</div>
        <ul class="list-group list-group-flush">
            @foreach($productos as $p)
            @php($pct = $p->stock_minimo > 0 ? min(100, round($p->stock_actual / ($p->stock_minimo * 4) * 100)) : 100)
            <li class="list-group-item">
                <div class="d-flex justify-content-between"><b>{{ $p->nombre }}</b><span>{{ number_format($p->stock_actual,1) }} {{ $p->unidad }}
                    @if($p->stockBajo())<span class="badge bg-warning text-dark ms-1">Stock bajo</span>@endif</span></div>
                <div class="progress mt-2" style="height:6px"><div class="progress-bar {{ $p->stockBajo() ? 'bg-warning':'bg-success' }}" style="width:{{ $pct }}%"></div></div>
            </li>
            @endforeach
        </ul></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Top proveedores del mes</div>
        <ul class="list-group list-group-flush">
            @forelse($topProveedores as $i => $p)
            <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-primary me-2">{{ $i+1 }}</span>{{ $p->nombre }}</span><b>{{ number_format($p->t,0) }} L</b></li>
            @empty<li class="list-group-item text-muted">Sin entregas este mes.</li>@endforelse
        </ul></div></div>
    <div class="col-lg-3"><div class="card h-100"><div class="card-header">Últimas ventas</div>
        <ul class="list-group list-group-flush">
            @forelse($ultimasVentas as $v)
            <li class="list-group-item small d-flex justify-content-between"><span>#{{ $v->id }} {{ \Illuminate\Support\Str::limit($v->cliente->nombre,16) }}</span><b>S/ {{ number_format($v->total,2) }}</b></li>
            @empty<li class="list-group-item text-muted">Sin ventas.</li>@endforelse
        </ul></div></div>
</div>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const g = @json($grafico);
new Chart(document.getElementById('gTiempo'), {
  data: { labels: g.etiquetas, datasets: [
    { type:'bar',  label:'Leche (L)', data:g.leche, backgroundColor:'rgba(42,122,79,.75)', yAxisID:'y', borderRadius:4 },
    { type:'line', label:'Ventas (S/)', data:g.ventas, borderColor:'#d9a21b', backgroundColor:'#d9a21b', tension:.3, yAxisID:'y1' } ] },
  options: { interaction:{mode:'index',intersect:false}, scales:{ y:{beginAtZero:true,title:{display:true,text:'Litros'}}, y1:{beginAtZero:true,position:'right',grid:{drawOnChartArea:false},title:{display:true,text:'Soles'}} } }
});
new Chart(document.getElementById('gProd'), {
  type:'doughnut', data:{ labels:g.prodNombres, datasets:[{ data:g.prodValores, backgroundColor:['#2a7a4f','#d9a21b'] }] },
  options:{ plugins:{ legend:{ position:'bottom' } } }
});
</script>
@endpush
@endsection
