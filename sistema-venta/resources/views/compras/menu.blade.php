@extends('layouts.app')

@section('content')

    <div class="card">
        <div class="card-header">
            <strong>Módulo de Órdenes de Compra</strong>
        </div>

        <div class="card-body">

            <div class="row text-center justify-content-center">

                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">Nueva Orden</h5>
                            <p class="card-text">
                                Registrar una nueva orden de compra a proveedores activos.
                            </p>
                            <a href="{{ route('compras.create') }}"
                               class="btn btn-warning">
                                Crear Orden
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">Consultar Órdenes</h5>
                            <p class="card-text">
                                Buscar, modificar o anular órdenes registradas.
                            </p>
                            <a href="{{ route('compras.index') }}"
                               class="btn btn-primary">
                                Consultar
                            </a>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>

@endsection
