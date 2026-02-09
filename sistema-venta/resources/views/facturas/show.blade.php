@extends('layouts.app')

@section('title', 'Detalle de Factura')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-receipt text-success"></i> Detalle de Factura
            </h3>
            <p class="text-muted mb-0">Información completa de la factura</p>
        </div>
        <div>
            <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary me-2">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
            <button class="btn btn-primary" onclick="imprimirFactura()">
                <i class="bi bi-printer me-1"></i> Imprimir
            </button>
        </div>
    </div>

    <div class="row" id="contenido-factura">
        <div class="col-12">
            <div class="text-center py-5">
                <div class="spinner-border text-success" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p class="text-muted mt-2">Cargando factura...</p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const facturaId = '{{ $id ?? '' }}';
            if (!facturaId) {
                const pathParts = window.location.pathname.split('/');
                const id = pathParts[pathParts.length - 1];
                cargarFactura(id);
            } else {
                cargarFactura(facturaId);
            }
        });

        function cargarFactura(id) {
            fetch(`/facturas/${id}`, {
                headers: { 'Accept': 'application/json' }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        mostrarFactura(data.data);
                    } else {
                        mostrarError(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    mostrarError('Error al cargar la factura');
                });
        }

        function mostrarFactura(data) {
            const factura = data.factura;
            const detalle = data.detalle;

            const html = `
                            <div class="col-lg-8 mx-auto">
                                {{-- Cabecera de la factura --}}
                                <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                                    <div class="card-body p-4">
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <h4 class="fw-bold text-success mb-3">FACTURA</h4>
                                                <p class="mb-1"><strong>Número:</strong> ${factura.id_factura}</p>
                                                <p class="mb-1"><strong>Fecha:</strong> ${formatearFecha(factura.fecha)}</p>
                                                <p class="mb-1">
                                                    <strong>Estado:</strong> 
                                                    ${factura.estado === 'EMI'
                    ? '<span class="badge bg-success">Emitida</span>'
                    : '<span class="badge bg-danger">Anulada</span>'}
                                                </p>
                                            </div>
                                            <div class="col-md-6 text-md-end">
                                                <h5 class="fw-bold mb-3">Cliente</h5>
                                                <p class="mb-1">${factura.cliente}</p>
                                                <p class="mb-1">
                                                    <span class="badge ${factura.tipo === 'CF' ? 'bg-info' : 'bg-primary'}">
                                                        ${factura.tipo === 'CF' ? 'Consumidor Final' : 'Con Datos'}
                                                    </span>
                                                </p>
                                                <p class="mb-1">
                                                    <strong>Forma de Pago:</strong> 
                                                    <span class="badge bg-secondary">${obtenerFormaPago(factura.forma_pago)}</span>
                                                </p>
                                            </div>
                                        </div>

                                        {{-- Detalle de productos --}}
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="bg-light">
                                                <tr>
                                                    <th>Producto</th>
                                                    <th class="text-center">Cantidad</th>
                                                    <th class="text-end">Precio Unit.</th>
                                                    <th class="text-end">Descuento</th>
                                                    <th class="text-end">Subtotal</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                ${detalle.map(item => `
                                                    <tr>
                                                        <td>
                                                            <strong>${item.producto}</strong>
                                                            <br>
                                                            <small class="text-muted">Código: ${item.id_producto}</small>
                                                        </td>
                                                        <td class="text-center">${item.cantidad}</td>
                                                        <td class="text-end">$${parseFloat(item.precio_unitario).toFixed(2)}</td>
                                                        <td class="text-end text-danger">$${parseFloat(item.descuento).toFixed(2)}</td>
                                                        <td class="text-end fw-bold">$${parseFloat(item.subtotal).toFixed(2)}</td>
                                                    </tr>
                                                `).join('')}
                                                </tbody>
                                            </table>
                                        </div>

                                        {{-- Totales --}}
                                        <div class="row mt-4">
                                            <div class="col-md-6 offset-md-6">
                                                <div class="card bg-light border-0">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between mb-2">
                                                            <span>Subtotal:</span>
                                                            <span class="fw-bold">$${parseFloat(factura.subtotal).toFixed(2)}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between mb-2">
                                                            <span>Descuento:</span>
                                                            <span class="text-danger">-$${parseFloat(factura.descuento).toFixed(2)}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between mb-2">
                                                            <span>IVA (15%):</span>
                                                            <span>$${parseFloat(factura.iva).toFixed(2)}</span>
                                                        </div>
                                                        <hr>
                                                        <div class="d-flex justify-content-between">
                                                            <span class="fw-bold fs-5">TOTAL:</span>
                                                            <span class="fw-bold fs-4 text-success">$${(parseFloat(factura.total || factura.total_pagar) || (parseFloat(factura.subtotal || 0) - parseFloat(factura.descuento || 0) + parseFloat(factura.iva || 0))).toFixed(2)}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Acciones --}}
                                        ${factura.estado === 'EMI' ? `
                                            <div class="mt-4 text-center">
                                                <button class="btn btn-danger" onclick="anularFactura('${factura.id_factura}')">
                                                    <i class="bi bi-x-circle me-1"></i> Anular Factura
                                                </button>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `;

            document.getElementById('contenido-factura').innerHTML = html;
        }

        function mostrarError(mensaje) {
            document.getElementById('contenido-factura').innerHTML = `
                            <div class="col-12">
                                <div class="alert alert-danger text-center">
                                    <i class="bi bi-exclamation-triangle display-4 d-block mb-2"></i>
                                    ${mensaje}
                                </div>
                            </div>
                        `;
        }

        function formatearFecha(fecha) {
            const date = new Date(fecha);
            return date.toLocaleString('es-EC', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function obtenerFormaPago(codigo) {
            const formas = {
                'EFE': 'Efectivo',
                'TAR': 'Tarjeta',
                'TRA': 'Transferencia',
                'CHE': 'Cheque'
            };
            return formas[codigo] || codigo;
        }

        function anularFactura(id) {
            if (!confirm('¿Está seguro de anular esta factura? Esta acción reversará el stock.')) {
                return;
            }

            fetch(`/facturas/${id}/anular`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        window.location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al anular factura');
                });
        }

        function imprimirFactura() {
            const pathParts = window.location.pathname.split('/');
            const id = pathParts[pathParts.length - 1];

            // Abrir el ticket PDF en una nueva pestaña
            const win = window.open(`/facturas/${id}/ticket`, '_blank');
            win.focus();

            // Opcional: imprimir automáticamente después de cargar
            win.onload = function () {
                win.print();
            };
        }
    </script>

    <style>
        @media print {

            .btn,
            .navbar,
            .sidebar {
                display: none !important;
            }
        }
    </style>
@endpush