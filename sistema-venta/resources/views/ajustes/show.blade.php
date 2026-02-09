@extends('layouts.app')

@section('title', 'Detalle de Ajuste')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                @if(trim($ajuste->aju_tipo ?? 'AJU') === 'TRA')
                    <i class="bi bi-truck text-info"></i> Transferencia
                @else
                    <i class="bi bi-clipboard-minus text-warning"></i> Ajuste
                @endif
                {{ $ajuste->id_ajuste }}
            </h3>
            <p class="text-muted mb-0">{{ $ajuste->aju_descripcion }}</p>
        </div>
        <a href="{{ route('ajustes.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Información</h6>
                    <table class="table table-sm">
                        <tr>
                            <td class="text-muted">ID:</td>
                            <td class="fw-bold">{{ $ajuste->id_ajuste }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tipo:</td>
                            <td>
                                @if(trim($ajuste->aju_tipo ?? 'AJU') === 'TRA')
                                    <span class="badge bg-info">Transferencia</span>
                                @else
                                    <span class="badge bg-warning text-dark">Ajuste</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Fecha:</td>
                            <td>{{ \Carbon\Carbon::parse($ajuste->aju_fecha_hora)->format('d/m/Y H:i') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Productos:</td>
                            <td><span class="badge bg-secondary">{{ $ajuste->aju_num_produc }}</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Total Ajustado:</td>
                            <td>
                                <span class="badge {{ $ajuste->total_ajustado >= 0 ? 'bg-success' : 'bg-danger' }}">
                                    {{ $ajuste->total_ajustado >= 0 ? '+' : '' }}{{ $ajuste->total_ajustado }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Estado:</td>
                            <td>
                                @if(trim($ajuste->estado_aju) === 'APR')
                                    <span class="badge bg-success">Aprobado</span>
                                @elseif(trim($ajuste->estado_aju) === 'PEN')
                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                @else
                                    <span class="badge bg-danger">Anulado</span>
                                @endif
                            </td>
                        </tr>
                        @if($ajuste->id_bodega_destino)
                            <tr>
                                <td class="text-muted">Bodega Destino:</td>
                                <td class="fw-bold">{{ $ajuste->id_bodega_destino }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Detalle de Productos</h5>
                </div>
                <div class="table-responsive p-3">
                    <table class="table table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Bodega</th>
                                <th class="text-center">Stock Anterior</th>
                                <th class="text-center">Ajuste</th>
                                <th class="text-center">Stock Nuevo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($detalle as $item)
                                <tr>
                                    <td class="fw-bold">{{ $item->id_producto }}</td>
                                    <td>{{ $item->producto }}</td>
                                    <td><span class="badge bg-secondary">{{ $item->bodega }}</span></td>
                                    <td class="text-center">{{ $item->stock_anterior }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $item->cantidad_ajustada >= 0 ? 'bg-success' : 'bg-danger' }}">
                                            {{ $item->cantidad_ajustada >= 0 ? '+' : '' }}{{ $item->cantidad_ajustada }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold">{{ $item->stock_nuevo }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">
                                        No hay productos en este ajuste
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection