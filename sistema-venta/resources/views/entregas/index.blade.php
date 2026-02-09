@extends('layouts.app')

@section('title', 'Entregas de Mercadería')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-box-arrow-up text-info"></i> Entregas de Mercadería
            </h3>
            <p class="text-muted mb-0">Órdenes de salida generadas por facturación</p>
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
                style="border-radius: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Entregas</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $entregas->count() }}</h3>
                        </div>
                        <i class="bi bi-box-arrow-up display-4 opacity-50"></i>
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
                            <h6 class="mb-0 opacity-75">Confirmadas</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $entregas->where('estado_ent', 'CON')->count() }}</h3>
                        </div>
                        <i class="bi bi-check-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Pendientes</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $entregas->where('estado_ent', 'PEN')->count() }}</h3>
                        </div>
                        <i class="bi bi-clock display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Nota informativa --}}
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle me-2"></i>
        <strong>Flujo:</strong> Factura creada → Entrega CON (automática) → Stock descontado de PROXBOD
    </div>

    {{-- Lista de entregas --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Entregas</h5>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>ID Entrega</th>
                        <th>Descripción</th>
                        <th>Fecha</th>
                        <th class="text-center">Productos</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entregas as $ent)
                        <tr>
                            <td class="fw-bold text-info">{{ $ent->id_entrega }}</td>
                            <td>{{ $ent->ent_descripcion }}</td>
                            <td>{{ \Carbon\Carbon::parse($ent->ent_fecha_hora)->format('d/m/Y H:i') }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary">{{ $ent->ent_num_productos ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info">{{ $ent->num_items ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                @if($ent->estado_ent === 'PEN')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> Pendiente</span>
                                @elseif($ent->estado_ent === 'CON')
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Confirmada</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Anulada</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('entregas.show', $ent->id_entrega) }}" class="btn btn-sm btn-outline-info"
                                    title="Ver Detalle">
                                    <i class="bi bi-eye"></i> Ver
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No hay entregas.<br>
                                <small>Las entregas se generan automáticamente al crear facturas.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection