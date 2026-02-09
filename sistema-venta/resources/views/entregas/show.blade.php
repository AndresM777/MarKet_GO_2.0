@extends('layouts.app')

@section('title', 'Detalle de Entrega')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-box-arrow-up text-info"></i> Entrega {{ $entrega->id_entrega }}
            </h3>
            <p class="text-muted mb-0">Detalle de productos entregados</p>
        </div>
        <a href="{{ route('entregas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="row">
        {{-- Información de la entrega --}}
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-info border-bottom pb-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i> Información
                    </h6>

                    <div class="mb-3">
                        <small class="text-muted">ID Entrega</small>
                        <p class="mb-0 fw-bold text-info">{{ $entrega->id_entrega }}</p>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Descripción</small>
                        <p class="mb-0">{{ $entrega->ent_descripcion }}</p>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Fecha</small>
                        <p class="mb-0">{{ \Carbon\Carbon::parse($entrega->ent_fecha_hora)->format('d/m/Y H:i') }}</p>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Estado</small>
                        <p class="mb-0">
                            @if($entrega->estado_ent === 'PEN')
                                <span class="badge bg-warning text-dark fs-6"><i class="bi bi-clock"></i> PENDIENTE</span>
                            @elseif($entrega->estado_ent === 'CON')
                                <span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> CONFIRMADA</span>
                            @else
                                <span class="badge bg-danger fs-6"><i class="bi bi-x-circle"></i> ANULADA</span>
                            @endif
                        </p>
                    </div>

                    <div class="alert alert-info mb-0">
                        <i class="bi bi-box-arrow-up me-2"></i>
                        <strong>Stock actualizado</strong><br>
                        Los productos fueron descontados del inventario (PROXBOD).
                    </div>
                </div>
            </div>
        </div>

        {{-- Detalle de productos --}}
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-info border-bottom pb-2 mb-3">
                        <i class="bi bi-box-seam me-1"></i> Productos Entregados
                    </h6>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-center">Entregado</th>
                                    <th class="text-center">Bodega</th>
                                    <th class="text-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($detalle as $item)
                                    <tr>
                                        <td class="fw-semibold">{{ $item->producto }}</td>
                                        <td class="text-center">{{ $item->cantidad }}</td>
                                        <td class="text-center fw-bold text-info">{{ $item->cantidad_entregada }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $item->bodega ?? $item->id_bodega }}</span>
                                        </td>
                                        <td class="text-center">
                                            @if($item->estado === 'CON')
                                                <span class="badge bg-success">Confirmado</span>
                                            @elseif($item->estado === 'PEN')
                                                <span class="badge bg-warning text-dark">Pendiente</span>
                                            @else
                                                <span class="badge bg-secondary">{{ $item->estado }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No hay productos en esta entrega
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-light p-3 rounded mt-3">
                        <strong>Total productos:</strong> {{ $detalle->count() }}
                        | <strong>Total unidades:</strong> {{ $detalle->sum('cantidad_entregada') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection