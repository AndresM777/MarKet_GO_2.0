@extends('layouts.app')

@section('title', 'Gestión de Órdenes de Compra')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Compras</li>
@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-cart-check text-warning"></i> Gestión de Órdenes de Compra
            </h3>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-info fw-bold text-white" onclick="migrarAMongo()" id="btn-migracion">
                <i class="bi bi-cloud-upload me-1"></i> MIGRAR A MONGO
            </button>
            <a href="{{ route('compras.create') }}" class="btn btn-warning fw-bold">
                <i class="bi bi-plus-circle me-1"></i> NUEVA ORDEN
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
            <form method="GET" action="{{ route('compras.index') }}" class="row g-3">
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
                    <label class="form-label small text-muted">Proveedor</label>
                    <input type="text" name="proveedor" class="form-control search-input"
                        placeholder="Buscar por proveedor..." value="{{ request('proveedor') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Estado</label>
                    <select name="estado" class="form-select search-input">
                        <option value="">Todos</option>
                        <option value="ABI" {{ request('estado') == 'ABI' ? 'selected' : '' }}>Pendientes</option>
                        <option value="APR" {{ request('estado') == 'APR' ? 'selected' : '' }}>Aprobadas</option>
                        <option value="ANU" {{ request('estado') == 'ANU' ? 'selected' : '' }}>Anuladas</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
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
                style="border-radius: 15px; background: linear-gradient(135deg, #f6d365 0%, #fda085 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Órdenes</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="total-ordenes">0</h3>
                        </div>
                        <i class="bi bi-cart-check display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Hoy</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="ordenes-hoy">0</h3>
                        </div>
                        <i class="bi bi-calendar-check display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Invertido</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="total-invertido">$0.00</h3>
                        </div>
                        <i class="bi bi-cash-stack display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Promedio</h6>
                            <h3 class="mb-0 fw-bold mt-2" id="promedio-orden">$0.00</h3>
                        </div>
                        <i class="bi bi-graph-up display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla de órdenes --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle" id="tabla-ordenes">
                <thead class="bg-light">
                    <tr>
                        <th>Orden</th>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">IVA</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ordenes as $orden)
                        <tr>
                            <td class="fw-bold text-warning">{{ $orden->id_compra }}</td>
                            <td>{{ \Carbon\Carbon::parse($orden->oc_fecha_creacion)->format('d/m/Y H:i') }}</td>
                            <td class="fw-semibold">{{ $orden->proveedor->prv_nombre ?? 'N/A' }}</td>
                            <td class="text-end">${{ number_format($orden->oc_subtotal, 2) }}</td>
                            <td class="text-end">${{ number_format($orden->oc_iva, 2) }}</td>
                            <td class="text-end fw-bold">${{ number_format($orden->total, 2) }}</td>
                            <td>
                                @if($orden->isAprobada())
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Aprobada</span>
                                @elseif($orden->isPendiente())
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> Pendiente</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Anulada</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('compras.show', $orden->id_compra) }}" class="btn btn-outline-info"
                                        title="Ver Detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('compras.pdf-orden', $orden->id_compra) }}" target="_blank"
                                        class="btn btn-outline-danger" title="Descargar PDF">
                                        <i class="bi bi-file-pdf"></i>
                                    </a>
                                    @if($orden->isPendiente())
                                        <form action="{{ route('compras.aprobar', $orden->id_compra) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('¿Aprobar esta orden de compra?')">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success" title="Aprobar Orden">
                                                <i class="bi bi-check2-circle"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('compras.edit', $orden->id_compra) }}" class="btn btn-outline-primary"
                                            title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('compras.anular', $orden->id_compra) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('¿Anular esta orden de compra?')">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-warning" title="Anular">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No se encontraron órdenes de compra
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de órdenes:</strong> <span id="contador-ordenes">{{ $ordenes->count() }}</span>
        @if($ordenes->count() > 0)
            | <strong>Total general:</strong> ${{ number_format($ordenes->sum('total'), 2) }}
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            calcularEstadisticas();
        });

        function calcularEstadisticas() {
            const ordenes = @json($ordenes);
            const totalOrdenes = ordenes.length;

            // Obtener fecha de hoy en formato local
            const hoy = new Date();
            const hoyStr = hoy.getFullYear() + '-' +
                String(hoy.getMonth() + 1).padStart(2, '0') + '-' +
                String(hoy.getDate()).padStart(2, '0');

            // Contar órdenes de hoy
            const ordenesHoy = ordenes.filter(o => {
                const fechaOrden = o.oc_fecha_creacion ? o.oc_fecha_creacion.substring(0, 10) : '';
                return fechaOrden === hoyStr;
            }).length;

            const totalInvertido = ordenes.reduce((sum, o) => {
                return sum + parseFloat(o.oc_subtotal || 0) + parseFloat(o.oc_iva || 0);
            }, 0);
            const promedio = totalOrdenes > 0 ? totalInvertido / totalOrdenes : 0;

            document.getElementById('total-ordenes').textContent = totalOrdenes;
            document.getElementById('ordenes-hoy').textContent = ordenesHoy;
            document.getElementById('total-invertido').textContent = '$' + totalInvertido.toFixed(2);
            document.getElementById('promedio-orden').textContent = '$' + promedio.toFixed(2);
        }

        function migrarAMongo() {
            const btn = document.getElementById('btn-migracion');
            const textoOriginal = btn.innerHTML;

            if (!confirm('¿Desea sincronizar todas las compras a MongoDB?')) {
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Migrando...';

            fetch('{{ route("compras.migrar-mongo") }}', {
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