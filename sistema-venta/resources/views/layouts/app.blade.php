<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MarketGO - @yield('title', 'Sistema')</title>
    <link rel="stylesheet" href="{{ asset('librerias/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>

<body class="d-flex flex-column min-vh-100">

    <header class="site-header">
        <nav class="navbar navbar-expand-lg navbar-dark bg-brand-dark py-2">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center" href="{{ route('dashboard') }}">
                    <img src="{{ asset('assets/img/logo/MarketGo1.png') }}" alt="MarketGO" class="brand-logo">
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 fw-semibold">

                        <!-- Usuario logueado -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-white" href="#" role="button"
                                data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1 text-warning"></i>
                                {{ Auth::user()->nombre_completo }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <span class="dropdown-item-text small">
                                        Rol: <strong>{{ Auth::user()->rol }}</strong>
                                    </span>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container my-5">
        {{-- Heurística #6: Breadcrumbs (Ubicación) --}}
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb bg-transparent p-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none fw-bold"><i
                            class="bi bi-house-door-fill"></i> Inicio</a></li>
                @yield('breadcrumbs')
            </ol>
        </nav>

        @yield('content')
    </main>

    <footer class="mt-auto bg-light py-3 border-top">
        <div class="container text-center">
            <small>© 2025 MarketGO - Sistema Operativo v1.0 | Desarrollado con Laravel</small>
        </div>
    </footer>

    <script src="{{ asset('librerias/bootstrap.bundle.min.js') }}"></script>
    <script>
        // Heurística #10: Inicializar Tooltips Globalmente
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    </script>
    @stack('scripts')
</body>

</html>