@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="row g-4">
        <div class="col-12">
            <h3 class="fw-bold">
                <i class="bi bi-speedometer2 text-warning"></i>
                Panel de Control
            </h3>
            <p class="text-muted">Bienvenido, {{ Auth::user()->nombre_completo }}</p>
        </div>

        <!-- Tarjetas de acceso rápido -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px;">
                <div class="card-body text-center">
                    <i class="bi bi-truck display-4 text-warning"></i>
                    <h5 class="mt-3">Proveedores</h5>
                    <p class="text-muted small">Gestión de proveedores</p>
                    <a href="{{ route('proveedores.index') }}" class="btn btn-warning btn-sm">
                        Ver módulo
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px;">
                <div class="card-body text-center">
                    <i class="bi bi-box-seam display-4 text-warning"></i>
                    <h5 class="mt-3">Productos</h5>
                    <p class="text-muted small">Inventario y catálogo</p>
                    <a href="{{ route('productos.index') }}" class="btn btn-warning btn-sm">
                        Ver módulo
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px;">
                <div class="card-body text-center">
                    <i class="bi bi-people display-4 text-warning"></i>
                    <h5 class="mt-3">Clientes</h5>
                    <p class="text-muted small">Base de clientes</p>
                    <a href="{{ route('clientes.index') }}" class="btn btn-warning btn-sm">
                        Ver módulo
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px;">
                <div class="card-body text-center">
                    <i class="bi bi-receipt display-4 text-success"></i>
                    <h5 class="mt-3">Facturas</h5>
                    <p class="text-muted small">Punto de venta</p>
                    <a href="{{ route('facturas.index') }}" class="btn btn-success btn-sm">
                        Ver módulo
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px;">
                <div class="card-body text-center">
                    <i class="bi bi-cart-check display-4 text-warning"></i>
                    <h5 class="mt-3">Compras</h5>
                    <p class="text-muted small">Órdenes de compra</p>
                    <a href="{{ route('compras.index') }}" class="btn btn-warning btn-sm">
                        Ver módulo
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px; border: 2px solid #28a745;">
                <div class="card-body text-center">
                    <i class="bi bi-boxes display-4 text-success"></i>
                    <h5 class="mt-3">Bodegas</h5>
                    <p class="text-muted small">Ingresos y Egresos</p>
                    <div class="btn-group-vertical w-100" role="group">
                        <a href="{{ route('recepciones.index') }}" class="btn btn-success btn-sm mb-1">
                            <i class="bi bi-box-arrow-in-down"></i> Recepciones
                        </a>
                        <a href="{{ route('entregas.index') }}" class="btn btn-outline-info btn-sm mb-1">
                            <i class="bi bi-box-arrow-up"></i> Entregas
                        </a>
                        <a href="{{ route('ajustes.index') }}" class="btn btn-outline-warning btn-sm">
                            <i class="bi bi-arrow-left-right"></i> Ajustes
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 15px; border: 2px solid #0d6efd;">
                <div class="card-body text-center">
                    <i class="bi bi-journal-bookmark-fill display-4 text-primary"></i>
                    <h5 class="mt-3">Contabilidad</h5>
                    <p class="text-muted small">Asientos y Cuentas</p>
                    <div class="btn-group-vertical w-100" role="group">
                        <a href="{{ route('contabilidad.index') }}" class="btn btn-primary btn-sm mb-1">
                            <i class="bi bi-journal-text"></i> Asientos
                        </a>
                        <a href="{{ route('contabilidad.cuentas') }}" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-list-columns"></i> Cuentas
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection