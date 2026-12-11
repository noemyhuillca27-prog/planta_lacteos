<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') · {{ config('planta.corto') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.tema')
    <style>
        body { background:var(--fondo); font-family:'Segoe UI',system-ui,sans-serif; }
        .sidebar { width:250px; background:linear-gradient(180deg,var(--verde),var(--verde-osc)); min-height:100vh; position:fixed; top:0; left:0; z-index:1030; }
        .sidebar .brand { padding:1.3rem 1.2rem; color:#fff; font-weight:700; font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,.1); }
        .sidebar .brand small { display:block; font-weight:400; font-size:.72rem; color:var(--sb-muted); }
        .sidebar .seccion { color:var(--sb-seccion); font-size:.68rem; letter-spacing:.08em; text-transform:uppercase; padding:1rem 1.2rem .3rem; }
        .sidebar a.nav-link { color:var(--sb-texto); padding:.55rem 1.2rem; border-left:3px solid transparent; font-size:.92rem; }
        .sidebar a.nav-link i { width:1.4rem; display:inline-block; }
        .sidebar a.nav-link:hover { background:rgba(255,255,255,.07); color:#fff; }
        .sidebar a.nav-link.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:var(--oro); }
        .contenido { margin-left:250px; }
        .topbar { background:#fff; border-bottom:1px solid #e3e8f0; padding:.8rem 1.5rem; }
        .card { border:0; box-shadow:0 1px 4px rgba(16,51,31,.08); border-radius:.75rem; }
        .card-header { background:#fff; border-bottom:1px solid #eef1f6; font-weight:600; border-radius:.75rem .75rem 0 0 !important; }
        .kpi .icono { width:48px; height:48px; border-radius:.75rem; display:flex; align-items:center; justify-content:center; font-size:1.4rem; }
        .table thead th { font-size:.75rem; text-transform:uppercase; letter-spacing:.04em; color:#6b7a90; background:#f8fafc; border-bottom:1px solid #e3e8f0; }
        .page-title { font-weight:700; color:var(--verde); }
        @media (max-width:991px){ .sidebar{ transform:translateX(-100%); transition:.2s; } .sidebar.abierto{ transform:none; } .contenido{ margin-left:0; } }
        @media print { .sidebar,.topbar,.no-print,.alert { display:none !important; } .contenido{ margin:0; } body{ background:#fff; } .card{ box-shadow:none; border:1px solid #ccc; } }
    </style>
</head>
<body>
@php($u = auth()->user())
@php($act = fn ($p) => request()->routeIs($p) ? 'active' : '')
<aside class="sidebar" id="sidebar">
    <div class="brand d-flex align-items-center gap-2">
        @if(file_exists(public_path('img/logo.png')))<img src="{{ asset('img/logo.png') }}" class="logo-marca" alt="Logo">@else<i class="bi bi-droplet-half" style="color:var(--oro)"></i>@endif
        <div style="line-height:1.15">{{ config('planta.corto') }}<small>{{ config('planta.nombre') }}</small></div>
    </div>
    <nav class="nav flex-column mt-2">
        <a class="nav-link {{ $act('dashboard') }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i>Panel de control</a>

        @if($u->tieneRol('admin','recepcion'))
            <div class="seccion">Acopio</div>
            <a class="nav-link {{ $act('proveedores.*') }}" href="{{ route('proveedores.index') }}"><i class="bi bi-people"></i>Proveedores</a>
            <a class="nav-link {{ $act('recepciones.*') }}" href="{{ route('recepciones.index') }}"><i class="bi bi-truck"></i>Recepción de leche</a>
        @endif
        @if($u->tieneRol('admin','produccion'))
            <div class="seccion">Producción</div>
            <a class="nav-link {{ $act('producciones.*') }}" href="{{ route('producciones.index') }}"><i class="bi bi-boxes"></i>Lotes de producción</a>
            <a class="nav-link {{ $act('productos.*') }}" href="{{ route('productos.index') }}"><i class="bi bi-box-seam"></i>Quesos</a>
        @endif
        @if($u->tieneRol('admin','ventas'))
            <div class="seccion">Comercial</div>
            <a class="nav-link {{ $act('clientes.*') }}" href="{{ route('clientes.index') }}"><i class="bi bi-person-badge"></i>Clientes</a>
            <a class="nav-link {{ $act('ventas.*') }}" href="{{ route('ventas.index') }}"><i class="bi bi-receipt"></i>Ventas</a>
        @endif
    </nav>
</aside>

<div class="contenido">
    <header class="topbar d-flex justify-content-between align-items-center no-print">
        <button class="btn btn-light d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('abierto')"><i class="bi bi-list fs-5"></i></button>
        <span class="text-muted small d-none d-lg-block"><i class="bi bi-calendar3"></i> {{ now()->translatedFormat('l d \d\e F \d\e Y') }}</span>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end lh-sm"><div class="fw-semibold">{{ $u->name }}</div><span class="badge bg-primary-subtle text-primary-emphasis">{{ ucfirst($u->role?->nombre) }}</span></div>
            <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right"></i> Salir</button></form>
        </div>
    </header>
    <main class="p-4">
        @if(session('ok'))<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> {{ session('ok') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @if(session('error'))<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle"></i> {{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @if($errors->any() && !$errors->has('email') || ($errors->has('email') && request()->routeIs('usuarios.*')))
            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @yield('contenido')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
