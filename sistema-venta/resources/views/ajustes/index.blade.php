@extends('layouts.app')

@section('title', 'Ajustes de Inventario')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-arrow-left-right text-warning"></i> Ajustes de Inventario
            </h3>
            <p class="text-muted mb-0">Ajustes y transferencias entre bodegas</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('ajustes.create') }}" class="btn btn-warning">
                <i class="bi bi-plus-circle me-1"></i> Nuevo Ajuste
            </a>
            <a href="{{ route('ajustes.transferencia') }}" class="btn btn-info text-white">
                <i class="bi bi-arrow-left-right me-1"></i> Transferencia
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(isset($error))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $error }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Estadísticas --}}
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #f5af19 0%, #f12711 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Movimientos</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $ajustes->count() }}</h3>
                        </div>
                        <i class="bi bi-arrow-left-right display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Ajustes</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $ajustes->where('aju_tipo', 'AJU')->count() }}</h3>
                        </div>
                        <i class="bi bi-clipboard-minus display-4 opacity-50"></i>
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
                            <h6 class="mb-0 opacity-75">Transferencias</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $ajustes->where('aju_tipo', 'TRA')->count() }}</h3>
                        </div>
                        <i class="bi bi-truck display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card shadow-sm border-0 mb-3" style="border-radius: 15px;">
        <div class="card-body py-2">
            <div class="d-flex gap-2 align-items-center">
                <span class="text-muted">Filtrar:</span>
                <a href="{{ route('ajustes.index') }}"
                    class="btn btn-sm {{ !$tipoFiltro ? 'btn-dark' : 'btn-outline-dark' }}">Todos</a>
                <a href="{{ route('ajustes.index', ['tipo' => 'AJU']) }}"
                    class="btn btn-sm {{ $tipoFiltro === 'AJU' ? 'btn-warning' : 'btn-outline-warning' }}">Ajustes</a>
                <a href="{{ route('ajustes.index', ['tipo' => 'TRA']) }}"
                    class="btn btn-sm {{ $tipoFiltro === 'TRA' ? 'btn-info' : 'btn-outline-info' }}">Transferencias</a>
            </div>
        </div>
    </div>

    {{-- Lista --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Movimientos</h5>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>ID</th>
                        <th>Tipo</th>
                        <th>Descripción</th>
                        <th>Fecha</th>
                        <th class="text-center">Productos</th>
                        <th class="text-center">Unidades</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ajustes as $aju)
                        <tr>
                            <td class="fw-bold text-warning">{{ $aju->id_ajuste }}</td>
                            <td>
                                @if(trim($aju->aju_tipo) === 'TRA')
                                    <span class="badge bg-info"><i class="bi bi-truck"></i> Transferencia</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clipboard-minus"></i> Ajuste</span>
                                @endif
                            </td>
                            <td>{{ $aju->aju_descripcion }}</td>
                            <td>{{ \Carbon\Carbon::parse($aju->aju_fecha_hora)->format('d/m/Y H:i') }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary">{{ $aju->aju_num_produc ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $aju->total_ajustado >= 0 ? 'bg-success' : 'bg-danger' }}">
                                    {{ $aju->total_ajustado >= 0 ? '+' : '' }}{{ $aju->total_ajustado ?? 0 }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if(trim($aju->estado_aju) === 'APR')
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Aprobado</span>
                                @elseif(trim($aju->estado_aju) === 'PEN')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> Pendiente</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Anulado</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('ajustes.show', $aju->id_ajuste) }}" class="btn btn-sm btn-outline-info"
                                    title="Ver Detalle">
                                    <i class="bi bi-eye"></i> Ver
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No hay ajustes registrados.<br>
                                <small>Crea un ajuste o transferencia para comenzar.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection