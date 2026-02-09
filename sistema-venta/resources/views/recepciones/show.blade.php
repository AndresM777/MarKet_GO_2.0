@extends('layouts.app')

@section('title', 'Detalle de Recepción')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-box-arrow-in-down text-success"></i> Recepción {{ $recepcion->id_recepcion }}
            </h3>
            <p class="text-muted mb-0">Detalle de productos recibidos</p>
        </div>
        <div class="d-flex gap-2">
            @if($recepcion->estado_rec === 'PEN')
                <form action="{{ route('recepciones.confirmar', $recepcion->id_recepcion) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('¿Confirmar recepción? El stock se incrementará.')">
                    @csrf
                    <input type="hidden" name="id_bodega" value="BOD0001">
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="bi bi-check2-all"></i> FIRMAR RECEPCIÓN
                    </button>
                </form>
            @endif
            <a href="{{ route('recepciones.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    {{-- Alertas --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        {{-- Información de la recepción --}}
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-success border-bottom pb-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i> Información
                    </h6>

                    <div class="mb-3">
                        <small class="text-muted">ID Recibo</small>
                        <p class="mb-0 fw-bold text-success">{{ $recepcion->id_recepcion }}</p>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Descripción</small>
                        <p class="mb-0">{{ $recepcion->rec_descripcion }}</p>
                    </div>

                    @if($ordenCompra)
                        <div class="mb-3">
                            <small class="text-muted">Orden de Compra</small>
                            <p class="mb-0 fw-bold text-warning">{{ $ordenCompra->id_compra ?? 'N/A' }}</p>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Proveedor</small>
                            <p class="mb-0 fw-semibold">{{ $ordenCompra->prv_nombre ?? 'N/A' }}</p>
                            <small class="text-muted">{{ $ordenCompra->prv_ruc ?? '' }}</small>
                        </div>
                    @endif

                    <div class="mb-3">
                        <small class="text-muted">Fecha</small>
                        <p class="mb-0">{{ \Carbon\Carbon::parse($recepcion->rec_fecha_hora)->format('d/m/Y H:i') }}</p>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Estado</small>
                        <p class="mb-0">
                            @if($recepcion->estado_rec === 'PEN')
                                <span class="badge bg-warning text-dark fs-6"><i class="bi bi-clock"></i> PENDIENTE</span>
                            @elseif($recepcion->estado_rec === 'CON')
                                <span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> CONFIRMADA</span>
                            @elseif($recepcion->estado_rec === 'APR')
                                <span class="badge bg-primary fs-6"><i class="bi bi-check"></i> APROBADA</span>
                            @else
                                <span class="badge bg-danger fs-6"><i class="bi bi-x-circle"></i> ANULADA</span>
                            @endif
                        </p>
                    </div>

                    @if($recepcion->estado_rec === 'CON')
                        <div class="alert alert-success mb-0">
                            <i class="bi bi-check-circle me-2"></i>
                            <strong>Stock actualizado</strong><br>
                            Los productos fueron agregados al inventario (PROXBOD).
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Detalle de productos --}}
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-success border-bottom pb-2 mb-3">
                        <i class="bi bi-box-seam me-1"></i> Productos Recibidos
                    </h6>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-center">Recibido</th>
                                    <th class="text-center">Stock Actual</th>
                                    <th class="text-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($detalle as $item)
                                    <tr>
                                        <td class="fw-semibold">{{ $item->producto }}</td>
                                        <td class="text-center">{{ $item->cantidad_ordenada }}</td>
                                        <td class="text-center fw-bold text-success">{{ $item->cantidad_recibida }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-info">{{ $item->stock_actual ?? 0 }}</span>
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
                                            No hay productos en esta recepción
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-light p-3 rounded mt-3">
                        <strong>Total productos:</strong> {{ $detalle->count() }}
                        | <strong>Total unidades:</strong> {{ $detalle->sum('cantidad_recibida') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection