@extends('layouts.app')

@section('title', 'Gestión de Productos')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Productos</li>
@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-box-seam text-warning"></i> Gestión de Productos
        </div>
        <div class="d-flex gap-2">
            {{-- Botón Migración a MongoDB --}}
            <button type="button" class="btn btn-info fw-bold text-white" onclick="migrarAMongo()" id="btn-migracion">
                <i class="bi bi-cloud-upload me-1"></i> MIGRAR A MONGO
            </button>
            <a href="{{ route('productos.create') }}" class="btn btn-warning fw-bold">
                <i class="bi bi-plus-circle me-1"></i> NUEVO PRODUCTO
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
            <form method="GET" action="{{ route('productos.index') }}" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="buscar" class="form-control search-input"
                        placeholder="Buscar por código o descripción..." value="{{ request('buscar') }}">
                </div>
                <div class="col-md-2">
                    <select name="estado" class="form-select search-input">
                        <option value="">Todos los estados</option>
                        <option value="ACT" {{ request('estado') == 'ACT' ? 'selected' : '' }}>Activos</option>
                        <option value="INA" {{ request('estado') == 'INA' ? 'selected' : '' }}>Inactivos</option>
                        <option value="SUS" {{ request('estado') == 'SUS' ? 'selected' : '' }}>Suspendidos</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="categoria" class="form-select search-input">
                        <option value="">Todas las categorías</option>
                        @foreach($categorias as $categoria)
                            <option value="{{ $categoria->id_categoria }}" {{ request('categoria') == $categoria->id_categoria ? 'selected' : '' }}>
                                {{ trim($categoria->cat_descripcion) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla de productos CON IMÁGENES Y CATEGORÍAS --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 80px;">Imagen</th>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>U.M. Compra</th>
                        <th>U.M. Venta</th>
                        <th>Valor Compra</th>
                        <th>Precio Venta</th>
                        <th>Stock Total</th>
                        <th>Stock x Bodega</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productos as $producto)
                        <tr>
                            {{-- COLUMNA DE IMAGEN --}}
                            <td>
                                @if($producto->pro_imagen && file_exists(public_path('assets/img/productos/' . $producto->pro_imagen)))
                                    <img src="{{ asset('assets/img/productos/' . $producto->pro_imagen) }}"
                                        alt="{{ $producto->pro_descripcion }}" class="img-thumbnail rounded"
                                        style="width: 60px; height: 60px; object-fit: cover; cursor: pointer;"
                                        onclick="verImagenGrande('{{ asset('assets/img/productos/' . $producto->pro_imagen) }}', '{{ $producto->pro_descripcion }}')">
                                @else
                                    <div class="d-flex align-items-center justify-content-center bg-light rounded"
                                        style="width: 60px; height: 60px;">
                                        <i class="bi bi-image text-muted" style="font-size: 24px;"></i>
                                    </div>
                                @endif
                            </td>

                            <td class="fw-bold text-muted">{{ $producto->id_producto }}</td>
                            <td class="fw-semibold">{{ $producto->pro_descripcion }}</td>

                            {{-- COLUMNA DE CATEGORÍA --}}
                            <td>
                                @if($producto->categoria)
                                    <span class="badge bg-primary" style="font-size: 0.85rem;">
                                        <i class="{{ $producto->categoria->cat_icono }} me-1"></i>
                                        {{ trim($producto->categoria->cat_descripcion) }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary" style="font-size: 0.85rem;">
                                        <i class="bi bi-tag me-1"></i> SIN CATEGORÍA
                                    </span>
                                @endif
                            </td>

                            <td>{{ trim($producto->pro_um_compra ?? 'N/A') }}</td>
                            <td>{{ trim($producto->pro_um_venta) }}</td>
                            <td class="text-primary">${{ number_format($producto->pro_valor_compra, 2) }}</td>
                            <td>
                                @if($producto->pro_en_oferta && $producto->pro_porcentaje_oferta > 0)
                                    {{-- Producto en oferta: mostrar precio original tachado y precio con descuento --}}
                                    @php
                                        $precioOriginal = $producto->pro_precio_venta;
                                        $descuento = $producto->pro_porcentaje_oferta;
                                        $precioConDescuento = $precioOriginal * (1 - ($descuento / 100));
                                    @endphp
                                    <div>
                                        <span
                                            class="text-muted text-decoration-line-through small">${{ number_format($precioOriginal, 2) }}</span>
                                        <span class="badge bg-danger ms-1">-{{ number_format($descuento) }}%</span>
                                    </div>
                                    <span class="text-success fw-bold">${{ number_format($precioConDescuento, 2) }}</span>
                                @else
                                    {{-- Sin oferta: mostrar precio normal --}}
                                    <span class="text-success fw-bold">${{ number_format($producto->pro_precio_venta, 2) }}</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $stockTotal = 0;
                                    if (isset($stockPorBodega[$producto->id_producto])) {
                                        foreach ($stockPorBodega[$producto->id_producto] as $bod) {
                                            $stockTotal += $bod->stock_actual ?? 0;
                                        }
                                    }
                                @endphp
                                <span class="badge {{ $stockTotal <= $producto->pro_stock_minimo ? 'bg-danger' : 'bg-success' }}">
                                    {{ $stockTotal }}
                                </span>
                            </td>
                            <td>
                                @if(isset($stockPorBodega[$producto->id_producto]))
                                    @foreach($stockPorBodega[$producto->id_producto] as $bodega)
                                        @php 
                                            $stockVal = $bodega->stock_actual ?? $bodega->pxb_saldo_final ?? 0;
                                            $inicial = $bodega->saldo_inicial ?? $bodega->pxb_saldo_inicial ?? 0;
                                            $ingresos = $bodega->ingresos ?? $bodega->pxb_qty_ingresos ?? 0;
                                            $egresos = abs($bodega->egresos ?? $bodega->pxb_qty_egresos ?? 0);
                                            $ajustes = $bodega->ajustes ?? $bodega->pxb_qty_ajustes ?? 0;
                                        @endphp
                                        <div class="mb-1" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-html="true"
                                            data-bs-content="
                                                <div class='text-start' style='min-width:150px;'>
                                                    <div class='d-flex justify-content-between'><span>Inicial:</span><b>{{ $inicial }}</b></div>
                                                    <div class='d-flex justify-content-between'><span>Ingresos:</span><b class='text-success'>+{{ $ingresos }}</b></div>
                                                    <div class='d-flex justify-content-between'><span>Egresos:</span><b class='text-danger'>-{{ $egresos }}</b></div>
                                                    <div class='d-flex justify-content-between'><span>Ajustes:</span><b class='text-warning'>{{ $ajustes >= 0 ? '+' : '' }}{{ $ajustes }}</b></div>
                                                    <hr class='my-1'><div class='d-flex justify-content-between'><span>Stock:</span><b>{{ $stockVal }}</b></div>
                                                </div>
                                            ">
                                            <span class="badge bg-info me-1">{{ $bodega->id_bodega }}</span>
                                            <span class="{{ $stockVal <= $producto->pro_stock_minimo ? 'text-danger fw-bold' : 'text-success' }}">{{ $stockVal }}</span>
                                            <i class="bi bi-info-circle text-muted small ms-1"></i>
                                        </div>
                                    @endforeach
                                @else
                                    <small class="text-muted">Sin asignar</small>
                                @endif
                            </td>
                            <td>
                                @if($producto->estado_prod == 'ACT')
                                    <span class="badge bg-success">Activo</span>
                                @elseif($producto->estado_prod == 'INA')
                                    <span class="badge bg-secondary">Inactivo</span>
                                @else
                                    <span class="badge bg-warning">Suspendido</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('productos.edit', $producto->id_producto) }}"
                                        class="btn btn-outline-primary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if($producto->estado_prod == 'ACT')
                                        <form action="{{ route('productos.destroy', $producto->id_producto) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('¿Está seguro de desactivar este producto?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Desactivar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No se encontraron productos
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de productos:</strong> {{ $productos->count() }}
    </div>

    {{-- Modal para ver imagen en grande --}}
    <div class="modal fade" id="modalImagenGrande" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalImagenTitulo"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImagenSrc" src="" alt="" class="img-fluid rounded" style="max-height: 500px;">
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Inicializar popovers de Bootstrap
            document.addEventListener('DOMContentLoaded', function() {
                var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
                popoverTriggerList.map(function (popoverTriggerEl) {
                    return new bootstrap.Popover(popoverTriggerEl, {
                        sanitize: false,
                        placement: 'left'
                    });
                });
            });

            // Función para ver imagen en grande
            function verImagenGrande(src, titulo) {
                document.getElementById('modalImagenSrc').src = src;
                document.getElementById('modalImagenTitulo').textContent = titulo;

                const modal = new bootstrap.Modal(document.getElementById('modalImagenGrande'));
                modal.show();
            }

            // =====================================================
            // MIGRACIÓN A MONGODB
            // =====================================================
            function migrarAMongo() {
                const btn = document.getElementById('btn-migracion');
                const textoOriginal = btn.innerHTML;
                
                if (!confirm('¿Desea sincronizar todos los productos a MongoDB?')) {
                    return;
                }

                // Deshabilitar botón y mostrar loading
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Migrando...';

                fetch('{{ route("productos.migrar-mongo") }}', {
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
@endsection