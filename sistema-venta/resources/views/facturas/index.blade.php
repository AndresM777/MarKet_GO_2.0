@extends('layouts.app')

@section('title', 'Gestión de Facturas')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Facturas</li>
@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-receipt text-success"></i> Gestión de Facturas
            </h3>
            <p class="text-muted mb-0">RF4: Punto de venta y facturación</p>
        </div>
        <div class="d-flex gap-2">
            {{-- Botón Migración a MongoDB --}}
            <button type="button" class="btn btn-warning fw-bold" onclick="migrarAMongo()" id="btn-migracion">
                <i class="bi bi-cloud-upload me-1"></i> MIGRAR A MONGO
            </button>
            <a href="{{ route('facturas.create') }}" class="btn btn-success fw-bold">
                <i class="bi bi-plus-circle me-1"></i> NUEVA FACTURA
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

    {{-- Filtros de búsqueda --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-body">
            <form method="GET" action="{{ route('facturas.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small text-muted">Desde</label>
                    <input type="date" name="fecha_desde" class="form-control search-input"
                        value="{{ request('fecha_desde') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Hasta</label>
                    <input type="date" name="fecha_hasta" class="form-control search-input"
                        value="{{ request('fecha_hasta') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Cliente</label>
                    <input type="text" name="cliente" class="form-control search-input" placeholder="Buscar por cliente..."
                        value="{{ request('cliente') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Estado</label>
                    <select name="estado" class="form-select search-input">
                        <option value="">Todos</option>
                        <option value="EMI" {{ request('estado') == 'EMI' ? 'selected' : '' }}>Emitidas</option>
                        <option value="ANU" {{ request('estado') == 'ANU' ? 'selected' : '' }}>Anuladas</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success me-2">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Estadísticas rápidas --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Facturas</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="total-facturas">0</h3>
                        </div>
                        <i class="bi bi-receipt-cutoff display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Hoy</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="facturas-hoy">0</h3>
                        </div>
                        <i class="bi bi-calendar-check display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Ventas</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="total-ventas">$0.00</h3>
                        </div>
                        <i class="bi bi-cash-stack display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Promedio</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="promedio-venta">$0.00</h3>
                        </div>
                        <i class="bi bi-graph-up display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla de facturas --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle" id="tabla-facturas">
                <thead class="bg-light">
                    <tr>
                        <th>Factura</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Origen</th>
                        <th>Forma Pago</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">IVA</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="11" class="text-center py-4">
                            <div class="spinner-border text-success" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p class="text-muted mt-2">Cargando facturas...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de facturas:</strong> <span id="contador-facturas">0</span>
    </div>
@endsection

@push('scripts')
    <script>
        function obtenerFormaPago(codigo) {
            const formas = {
                'EFE': 'Efectivo',
                'TAR': 'Tarjeta',
                'TRA': 'Transferencia',
                'CHE': 'Cheque',
                'FPE': 'Pago Electrónico'
            };
            return formas[codigo] || codigo || 'Desconocido';
        }

        document.addEventListener('DOMContentLoaded', function () {
            cargarFacturas();
        });

        function cargarFacturas() {
            const params = new URLSearchParams(window.location.search);
            const url = '{{ route("facturas.index") }}?' + params.toString();

            fetch(url, {
                headers: {
                    'Accept': 'application/json'
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        mostrarFacturas(data.data);
                        calcularEstadisticas(data.data);
                    } else {
                        mostrarError('Error al cargar facturas');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    mostrarError('Error de conexión');
                });
        }

        function mostrarFacturas(facturas) {
            const tbody = document.querySelector('#tabla-facturas tbody');

            if (facturas.length === 0) {
                tbody.innerHTML = `
                                                        <tr>
                                                            <td colspan="11" class="text-center text-muted py-4">
                                                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                                                No se encontraron facturas
                                                            </td>
                                                        </tr>
                                                    `;
                return;
            }

            tbody.innerHTML = facturas.map(factura => `
                                                    <tr>
                                                        <td class="fw-bold text-success">${factura.id_factura}</td>
                                                        <td>${formatearFecha(factura.fecha)}</td>
                                                        <td class="fw-semibold">${factura.cliente}</td>
                                                        <td>
                                                            <span class="badge ${factura.fac_tipo === 'CF' ? 'bg-info' : 'bg-primary'}">
                                                                ${factura.fac_tipo === 'CF' ? 'Consumidor Final' : 'Con Datos'}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge ${(factura.cajero === 'APP MOVIL' || factura.cajero === 'APP_MOVIL' || factura.cajero === 'APP DE VENTA' || factura.cajero === 'ECOMMERCE') ? 'bg-purple' : 'bg-success'}" style="${(factura.cajero === 'APP MOVIL' || factura.cajero === 'APP_MOVIL' || factura.cajero === 'APP DE VENTA' || factura.cajero === 'ECOMMERCE') ? 'background: #6f42c1 !important;' : ''}">
                                                                <i class="bi ${(factura.cajero === 'APP MOVIL' || factura.cajero === 'APP_MOVIL' || factura.cajero === 'APP DE VENTA' || factura.cajero === 'ECOMMERCE') ? 'bi-globe' : 'bi-shop'}"></i>
                                                                ${(factura.cajero === 'APP MOVIL' || factura.cajero === 'APP_MOVIL' || factura.cajero === 'APP DE VENTA' || factura.cajero === 'ECOMMERCE') ? 'Ecommerce' : 'Físico'}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-secondary">
                                                                ${obtenerFormaPago(factura.forma_pago)}
                                                            </span>
                                                        </td>
                                                        <td class="text-end">$${parseFloat(factura.subtotal).toFixed(2)}</td>
                                                        <td class="text-end">$${parseFloat(factura.iva).toFixed(2)}</td>
                                                        <td class="text-end fw-bold">$${parseFloat(factura.total || factura.total_pagar || 0).toFixed(2)}</td>
                                                        <td>
                                                            ${factura.estado === 'EMI'
                    ? '<span class="badge bg-success">Emitida</span>'
                    : '<span class="badge bg-danger">Anulada</span>'}
                                                        </td>
                                                        <td class="text-center">
                                                            <div class="btn-group btn-group-sm" role="group">
                                                                <a href="/facturas/${factura.id_factura}" 
                                                                   class="btn btn-outline-info" 
                                                                   title="Ver detalle">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <a href="/facturas/${factura.id_factura}/pdf" 
                                                                   class="btn btn-outline-danger" 
                                                                   title="Descargar PDF"
                                                                   target="_blank">
                                                                    <i class="bi bi-file-pdf"></i>
                                                                </a>
                                                                ${factura.estado === 'EMI' ? `
                                                                    <button onclick="anularFactura('${factura.id_factura}')" 
                                                                            class="btn btn-outline-warning" 
                                                                            title="Anular">
                                                                        <i class="bi bi-x-circle"></i>
                                                                    </button>
                                                                ` : ''}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                `).join('');

            document.getElementById('contador-facturas').textContent = facturas.length;
        }

        function calcularEstadisticas(facturas) {
            const totalFacturas = facturas.length;
            // Obtener fecha de hoy en formato local
            const hoy = new Date();
            const hoyStr = hoy.getFullYear() + '-' +
                String(hoy.getMonth() + 1).padStart(2, '0') + '-' +
                String(hoy.getDate()).padStart(2, '0');

            // Contar facturas de hoy comparando solo la parte de fecha
            const facturasHoy = facturas.filter(f => {
                const fechaFactura = f.fecha.substring(0, 10); // YYYY-MM-DD
                return fechaFactura === hoyStr;
            }).length;

            const totalVentas = facturas.reduce((sum, f) => sum + parseFloat(f.total || f.total_pagar || 0), 0);
            const promedio = totalFacturas > 0 ? totalVentas / totalFacturas : 0;

            document.getElementById('total-facturas').textContent = totalFacturas;
            document.getElementById('facturas-hoy').textContent = facturasHoy;
            document.getElementById('total-ventas').textContent = '$' + totalVentas.toFixed(2);
            document.getElementById('promedio-venta').textContent = '$' + promedio.toFixed(2);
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
                        cargarFacturas();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al anular factura');
                });
        }

        function mostrarError(mensaje) {
            const tbody = document.querySelector('#tabla-facturas tbody');
            tbody.innerHTML = `
                                                    <tr>
                                                        <td colspan="10" class="text-center text-danger py-4">
                                                            <i class="bi bi-exclamation-triangle display-4 d-block mb-2"></i>
                                                            ${mensaje}
                                                        </td>
                                                    </tr>
                                                `;
        }

        // =====================================================
        // MIGRACIÓN A MONGODB
        // =====================================================
        function migrarAMongo() {
            const btn = document.getElementById('btn-migracion');
            const textoOriginal = btn.innerHTML;

            if (!confirm('¿Desea sincronizar todas las facturas a MongoDB?')) {
                return;
            }

            // Deshabilitar botón y mostrar loading
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Migrando...';

            fetch('{{ route("facturas.migrar-mongo") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`✓ Migración exitosa!\n\nRegistros sincronizados: ${data.sincronizados}\nErrores: ${data.errores}`);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error de conexión al servidor');
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = textoOriginal;
                });
        }
    </script>
@endpush