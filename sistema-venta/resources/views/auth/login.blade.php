<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | MarketGO</title>
    <link rel="stylesheet" href="{{ asset('librerias/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="d-flex justify-content-center align-items-center min-vh-100 bg-light">

<div class="card shadow-lg p-4" style="max-width: 420px; width: 100%; border-radius: 20px;">

    <div class="text-center mb-4">
        <img src="{{ asset('assets/img/logo/MarketGo.png') }}" alt="MarketGO" style="width: 180px;">
    </div>

    <h4 class="text-center fw-bold mb-4">Acceso Personal</h4>

    @if(session('alerta'))
        <div class="alert alert-danger py-2 small text-center">
            {{ session('alerta') }}
        </div>
    @endif

    <form action="{{ route('login.post') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label class="form-label fw-semibold">Usuario de Red</label>
            <input type="text" name="usuario" class="form-control search-input" required autofocus>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Contraseña</label>
            <input type="password" name="password" class="form-control search-input" required>
        </div>

        <button type="submit" class="btn btn-warning w-100 fw-semibold py-2">
            INICIAR SESIÓN
        </button>
    </form>

    <p class="text-center text-muted small mt-4">
        Sistema operativo MarketGO v1.0
    </p>
</div>

<script src="{{ asset('librerias/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
