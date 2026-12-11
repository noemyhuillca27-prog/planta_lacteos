<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · {{ config('planta.corto') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.tema')
    <style>
        .lado { background:linear-gradient(160deg,var(--verde),var(--verde-osc)); color:#fff; }
        .btn-login { background:var(--verde2); border-color:var(--verde2); color:#fff; }
        .btn-login:hover { background:var(--verde); color:#fff; }
        body { background:var(--fondo); }
    </style>
</head>
<body>
<div class="container-fluid"><div class="row min-vh-100">
    <div class="col-lg-6 lado d-none d-lg-flex flex-column justify-content-center px-5">
        <div style="max-width:440px;margin:auto">
            <div class="fs-1 mb-1">@if(file_exists(public_path('img/logo.jpeg')))<img src="{{ asset('img/logo.jpeg') }}" alt="Logo" style="height:80px;border-radius:.5rem;background:#fff;padding:4px">@else<i class="bi bi-droplet-half" style="color:var(--oro)"></i>@endif</div>
            <h1 class="fw-bold display-5 mb-1">{{ config('planta.corto') }}</h1>
            <p class="fs-5 mb-1" style="color:var(--oro)">{{ config('planta.nombre') }}</p>
            <p class="text-white-50">Sistema de gestión de acopio, producción de {{ mb_strtolower(config('planta.rubro')) }}, inventario y ventas.</p>
        </div>
    </div>
    <div class="col-lg-6 d-flex align-items-center justify-content-center bg-light">
        <div class="card border-0 shadow-sm w-100" style="max-width:400px"><div class="card-body p-4 p-md-5">
            <div class="d-lg-none text-center mb-3"><div class="fw-bold fs-4" style="color:var(--verde)">{{ config('planta.corto') }}</div><div class="small text-muted">{{ config('planta.nombre') }}</div></div>
            <h2 class="h4 fw-bold mb-1">Iniciar sesión</h2>
            <p class="text-muted mb-4">Ingresa con tu cuenta del sistema</p>
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Correo electrónico</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" required></div>
                </div>
                <div class="form-check mb-4"><input type="checkbox" name="remember" class="form-check-input" id="r"><label for="r" class="form-check-label">Recordarme</label></div>
                <button class="btn btn-login w-100 py-2">Ingresar</button>
            </form>
        </div></div>
    </div>
</div></div>
</body>
</html>
