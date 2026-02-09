@extends('layouts.app')

@section('title', 'Asientos Contables')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-journal-bookmark text-primary"></i> Asientos Contables
            </h3>
            <p class="text-muted mb-0">Registro de movimientos contables del sistema</p>
        </div>
        <div>
            <a href="{{ route('contabilidad.cuentas') }}" class="btn btn-outline-primary">
                <i class="bi bi-list-columns me-1"></i> Plan de Cuentas
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-body">
            <form method="GET" action="{{ route('contabilidad.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small text-muted">Desde</label>
                    <input type="date" name="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Hasta</label>
                    <input type="date" name="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        <option value="APR" {{ request('estado') == 'APR' ? 'selected' : '' }}>Aprobados</option>
                        <option value="ABI" {{ request('estado') == 'ABI' ? 'selected' : '' }}>Abiertos</option>
                        <option value="ANU" {{ request('estado') == 'ANU' ? 'selected' : '' }}>Anulados</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('contabilidad.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Estadísticas --}}
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Asientos</h6>
                            <h3 class="mb-0 fw-bold">{{ $asientos->count() }}</h3>
                        </div>
                        <i class="bi bi-journal-bookmark display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Debe</h6>
                            <h3 class="mb-0 fw-bold">${{ number_format($asientos->sum('total_debe'), 2) }}</h3>
                        </div>
                        <i class="bi bi-arrow-up-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Haber</h6>
                            <h3 class="mb-0 fw-bold">${{ number_format($asientos->sum('total_haber'), 2) }}</h3>
                        </div>
                        <i class="bi bi-arrow-down-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla de asientos --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>ID Asiento</th>
                        <th>Fecha</th>
                        <th>Descripción</th>
                        <th class="text-end">Debe</th>
                        <th class="text-end">Haber</th>
                        <th class="text-center">Movimientos</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($asientos as $asiento)
                        <tr>
                            <td class="fw-bold text-primary">{{ $asiento->id_asiento }}</td>
                            <td>{{ \Carbon\Carbon::parse($asiento->fecha)->format('d/m/Y') }}</td>
                            <td>{{ $asiento->descripcion }}</td>
                            <td class="text-end text-success fw-bold">${{ number_format($asiento->total_debe, 2) }}</td>
                            <td class="text-end text-danger fw-bold">${{ number_format($asiento->total_haber, 2) }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary">{{ $asiento->num_movimientos }}</span>
                            </td>
                            <td>
                                @if($asiento->estado == 'APR')
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i>
                                        {{ $asiento->estado_texto }}</span>
                                @elseif($asiento->estado == 'ABI')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i>
                                        {{ $asiento->estado_texto }}</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> {{ $asiento->estado_texto }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('contabilidad.show', $asiento->id_asiento) }}"
                                    class="btn btn-sm btn-outline-primary" title="Ver Detalle">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-journal-x display-4 d-block mb-2"></i>
                                No hay asientos contables registrados
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de asientos:</strong> {{ $asientos->count() }}
        @if($asientos->count() > 0)
            | <strong>Suma Debe:</strong> ${{ number_format($asientos->sum('total_debe'), 2) }}
            | <strong>Suma Haber:</strong> ${{ number_format($asientos->sum('total_haber'), 2) }}
        @endif
    </div>
@endsection