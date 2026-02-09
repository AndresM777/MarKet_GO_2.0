@extends('layouts.app')

@section('title', 'Detalle de Orden de Compra')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-eye text-warning"></i> Detalle de Orden de Compra
                    </h3>
                    <p class="text-muted mb-0">Información completa de la orden {{ $orden->id_compra }}</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('compras.pdf-orden', $orden->id_compra) }}" target="_blank" class="btn btn-danger">
                        <i class="bi bi-file-pdf me-1"></i> Descargar PDF
                    </a>
                    <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            {{-- Información General --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i> Información General
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted small">Código de Orden</label>
                            <p class="fw-bold mb-0">{{ $orden->id_compra }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted small">Fecha y Hora</label>
                            <p class="mb-0">{{ \Carbon\Carbon::parse($orden->oc_fecha_creacion)->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted small">Estado</label>
                            <p class="mb-0">
                                @if($orden->estado_oc == 'APR')
                                    <span class="badge bg-success">APROBADA</span>
                                @elseif($orden->estado_oc == 'ABI')
                                    <span class="badge bg-warning text-dark">ABIERTA</span>
                                @else
                                    <span class="badge bg-danger">ANULADA</span>
                                @endif
                            </p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted small">Total General</label>
                            <p class="fw-bold text-success mb-0 fs-5">${{ number_format($orden->total, 2) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Información del Proveedor --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                        <i class="bi bi-truck me-1"></i> Información del Proveedor
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-muted small">Nombre / Razón Social</label>
                            <p class="fw-bold mb-0">{{ $orden->proveedor->prv_nombre ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted small">RUC</label>
                            <p class="mb-0">{{ $orden->proveedor->prv_ruc ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted small">Teléfono</label>
                            <p class="mb-0">{{ $orden->proveedor->prv_telefono ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-muted small">Email</label>
                            <p class="mb-0">{{ $orden->proveedor->prv_email ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-muted small">Dirección</label>
                            <p class="mb-0">{{ $orden->proveedor->prv_direccion ?? 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Detalle de Productos --}}
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                        <i class="bi bi-box-seam me-1"></i> Detalle de Productos
                    </h6>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 10%;">#</th>
                                    <th style="width: 15%;">Código</th>
                                    <th style="width: 40%;">Producto</th>
                                    <th style="width: 10%;" class="text-center">Cantidad</th>
                                    <th style="width: 12%;" class="text-end">Precio Unit.</th>
                                    <th style="width: 13%;" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($orden->detalles as $index => $detalle)
                                    <tr>
                                        <td class="text-muted">{{ $index + 1 }}</td>
                                        <td class="fw-bold text-muted">{{ $detalle->id_producto }}</td>
                                        <td class="fw-semibold">{{ $detalle->producto->pro_descripcion ?? 'N/A' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-primary">{{ $detalle->pxo_cantidad }}</span>
                                        </td>
                                        <td class="text-end">${{ number_format($detalle->pxo_valor, 2) }}</td>
                                        <td class="text-end fw-bold text-primary">
                                            ${{ number_format($detalle->pxo_subtotal, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            No hay productos en esta orden
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-light">
                                <tr>
                                    <td colspan="5" class="text-end fw-bold">SUBTOTAL:</td>
                                    <td class="text-end fw-bold text-primary">${{ number_format($orden->oc_subtotal, 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" class="text-end fw-bold">IVA (15%):</td>
                                    <td class="text-end fw-bold text-info">${{ number_format($orden->oc_iva, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="5" class="text-end fw-bold fs-5">TOTAL:</td>
                                    <td class="text-end fw-bold text-success fs-5">${{ number_format($orden->total, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Acciones disponibles --}}
            @if($orden->isActiva())
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('compras.edit', $orden->id_compra) }}" class="btn btn-primary">
                        <i class="bi bi-pencil me-1"></i> Modificar Orden
                    </a>
                    <form action="{{ route('compras.anular', $orden->id_compra) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('¿Está seguro de anular esta orden de compra?')">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i> Anular Orden
                        </button>
                    </form>
                </div>
            @endif

        </div>
    </div>
@endsection