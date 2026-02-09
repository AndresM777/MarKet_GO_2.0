@extends('layouts.app')

@section('title', 'Cliente')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="m-0">Cliente</h2>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('clientes.index') }}">Volver</a>
            <a class="btn btn-outline-primary" href="{{ route('clientes.edit', $cliente) }}">Editar</a>
        </div>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><strong>ID:</strong> {{ $cliente->id_cliente }}</div>
                <div class="col-md-8"><strong>Nombre:</strong> {{ $cliente->cli_nombre }}</div>
                <div class="col-md-4"><strong>RUC/Cédula:</strong> {{ $cliente->cli_ruc_ced }}</div>
                <div class="col-md-4"><strong>Teléfono:</strong> {{ $cliente->cli_telefono }}</div>
                <div class="col-md-4"><strong>Email:</strong> {{ $cliente->cli_mail }}</div>
                <div class="col-md-6"><strong>Ciudad:</strong> {{ optional($cliente->ciudad)->ciu_nombre }}</div>
                <div class="col-md-6"><strong>Dirección:</strong> {{ $cliente->cli_direccion }}</div>
            </div>
        </div>
    </div>
@endsection
