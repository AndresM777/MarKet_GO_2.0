@extends('layouts.app')

@section('title', 'Detalle Asiento - ' . $asiento->id_asiento)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-journal-text text-primary"></i> Detalle de Asiento
            </h3>
            <p class="text-muted mb-0">Movimientos contables del asiento {{ $asiento->id_asiento }}</p>
        </div>
        <div>
            <a href="{{ route('contabilidad.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Imprimir
            </button>
        </div>
    </div>

    {{-- Información del asiento --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Número de Asiento</p>
                    <h5 class="fw-bold text-primary">{{ $asiento->id_asiento }}</h5>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Fecha</p>
                    <h5 class="fw-bold">{{ \Carbon\Carbon::parse($asiento->fecha)->format('d/m/Y') }}</h5>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Usuario</p>
                    <h5 class="fw-bold">{{ $asiento->usuario }}</h5>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Estado</p>
                    @if($asiento->estado == 'APR')
                        <span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i>
                            {{ $asiento->estado_texto }}</span>
                    @elseif($asiento->estado == 'ABI')
                        <span class="badge bg-warning text-dark fs-6"><i class="bi bi-clock"></i>
                            {{ $asiento->estado_texto }}</span>
                    @else
                        <span class="badge bg-danger fs-6"><i class="bi bi-x-circle"></i> {{ $asiento->estado_texto }}</span>
                    @endif
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-12">
                    <p class="text-muted small mb-1">Descripción</p>
                    <p class="fw-semibold fs-5 mb-0">{{ $asiento->descripcion }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla de movimientos --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-header bg-light">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-list-ul me-2"></i>Movimientos Contables
            </h5>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 15%;">Cuenta</th>
                        <th style="width: 40%;">Nombre de Cuenta</th>
                        <th style="width: 10%;">Tipo</th>
                        <th style="width: 15%;" class="text-end">Debe</th>
                        <th style="width: 15%;" class="text-end">Haber</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detalle as $mov)
                        <tr>
                            <td class="fw-bold text-primary">{{ $mov->id_cuenta }}</td>
                            <td>{{ $mov->cuenta_nombre }}</td>
                            <td><span class="badge bg-secondary">{{ $mov->tipo_cuenta }}</span></td>
                            <td class="text-end">
                                @if($mov->debe > 0)
                                    <span class="text-success fw-bold">${{ number_format($mov->debe, 2) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($mov->haber > 0)
                                    <span class="text-danger fw-bold">${{ number_format($mov->haber, 2) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold fs-5">
                        <td colspan="3" class="text-end">TOTALES:</td>
                        <td class="text-end text-success">${{ number_format($detalle->sum('debe'), 2) }}</td>
                        <td class="text-end text-danger">${{ number_format($detalle->sum('haber'), 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Verificación de cuadre --}}
    @php
        $totalDebe = $detalle->sum('debe');
        $totalHaber = $detalle->sum('haber');
        $diferencia = abs($totalDebe - $totalHaber);
        $cuadrado = $diferencia < 0.01;
    @endphp

    <div class="card shadow-sm border-0 {{ $cuadrado ? 'border-success' : 'border-danger' }}"
        style="border-radius: 15px; border-width: 2px !important;">
        <div class="card-body text-center">
            @if($cuadrado)
                <i class="bi bi-check-circle-fill text-success display-4"></i>
                <h4 class="fw-bold text-success mt-2">¡Asiento Cuadrado!</h4>
                <p class="text-muted mb-0">Los totales de Debe y Haber son iguales.</p>
            @else
                <i class="bi bi-exclamation-triangle-fill text-danger display-4"></i>
                <h4 class="fw-bold text-danger mt-2">¡Asiento Descuadrado!</h4>
                <p class="text-muted mb-0">Diferencia: ${{ number_format($diferencia, 2) }}</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <style>
        @media print {

            .btn,
            .navbar,
            footer {
                display: none !important;
            }
        }
    </style>
@endpush