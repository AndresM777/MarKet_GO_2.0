@extends('layouts.app')

@section('title', 'Transferencia entre Bodegas')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-arrow-left-right text-info"></i> Transferencia entre Bodegas
            </h3>
            <p class="text-muted mb-0">Mover productos de una bodega a otra</p>
        </div>
        <a href="{{ route('ajustes.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-info text-white py-3" style="border-radius: 15px 15px 0 0;">
                    <h5 class="mb-0"><i class="bi bi-truck me-2"></i>Nueva Transferencia</h5>
                </div>
                <div class="card-body p-4">
                    <form id="formTransferencia">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Descripción</label>
                                <input type="text" class="form-control" name="descripcion" id="descripcion" maxlength="30"
                                    placeholder="Ej: Traslado a Ecomers" required>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-md-5">
                                <label class="form-label fw-bold">Bodega Origen</label>
                                <select class="form-select" name="bodega_origen" id="bodegaOrigen" required>
                                    <option value="">Seleccione...</option>
                                    @foreach($bodegas as $bod)
                                        <option value="{{ $bod->id_bodega }}">{{ $bod->bod_descripcion }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end justify-content-center">
                                <i class="bi bi-arrow-right display-5 text-info"></i>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold">Bodega Destino</label>
                                <select class="form-select" name="bodega_destino" id="bodegaDestino" required>
                                    <option value="">Seleccione...</option>
                                    @foreach($bodegas as $bod)
                                        <option value="{{ $bod->id_bodega }}">{{ $bod->bod_descripcion }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <hr>

                        {{-- Buscador de productos --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">Agregar Productos</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="buscarProducto"
                                    placeholder="Buscar por código o descripción..." disabled>
                            </div>
                            <div id="resultadosBusqueda" class="list-group position-absolute w-100 shadow"
                                style="z-index: 1000; display: none;"></div>
                        </div>

                        {{-- Tabla de productos --}}
                        <div class="table-responsive">
                            <table class="table table-bordered" id="tablaProductos">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Código</th>
                                        <th>Producto</th>
                                        <th class="text-center">Stock Origen</th>
                                        <th style="width: 100px;">Cantidad</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr id="sinProductos">
                                        <td colspan="5" class="text-center text-muted py-3">
                                            Seleccione bodega origen y busque productos
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-info btn-lg text-white" id="btnGuardar" disabled>
                                <i class="bi bi-check-circle me-2"></i>Ejecutar Transferencia
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm" style="border-radius: 15px;">
                <div class="card-body">
                    <h6 class="fw-bold text-info mb-3"><i class="bi bi-info-circle me-2"></i>Instrucciones</h6>
                    <ol class="small text-muted">
                        <li class="mb-2">Ingrese una descripción breve (máx 30 caracteres)</li>
                        <li class="mb-2">Seleccione la bodega de origen</li>
                        <li class="mb-2">Seleccione la bodega de destino</li>
                        <li class="mb-2">Busque y agregue los productos a transferir</li>
                        <li class="mb-2">Ingrese la cantidad de cada producto</li>
                        <li>Haga clic en "Ejecutar Transferencia"</li>
                    </ol>
                    <hr>
                    <div class="alert alert-info small mb-0">
                        <i class="bi bi-lightbulb me-1"></i>
                        La transferencia descontará el stock de la bodega origen y lo sumará a la bodega destino.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let productosSeleccionados = [];

        document.addEventListener('DOMContentLoaded', function () {
            const bodegaOrigen = document.getElementById('bodegaOrigen');
            const bodegaDestino = document.getElementById('bodegaDestino');
            const buscarProducto = document.getElementById('buscarProducto');
            const resultados = document.getElementById('resultadosBusqueda');

            // Habilitar búsqueda cuando se selecciona bodega origen
            bodegaOrigen.addEventListener('change', function () {
                buscarProducto.disabled = !this.value;
                if (this.value) {
                    buscarProducto.focus();
                }
                // Limpiar productos si cambia la bodega
                productosSeleccionados = [];
                actualizarTabla();
            });

            // Buscar productos
            let timeout;
            buscarProducto.addEventListener('input', function () {
                clearTimeout(timeout);
                const query = this.value;

                if (query.length < 2) {
                    resultados.style.display = 'none';
                    return;
                }

                timeout = setTimeout(() => {
                    fetch(`/api/ajustes/buscar-productos?q=${encodeURIComponent(query)}&bodega=${bodegaOrigen.value}`)
                        .then(r => r.json())
                        .then(data => {
                            if (data.success && data.data.length > 0) {
                                resultados.innerHTML = data.data.map(p => `
                                    <button type="button" class="list-group-item list-group-item-action" 
                                        onclick="agregarProducto('${p.id_producto}', '${p.pro_descripcion}', ${p.stock})">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span><strong>${p.id_producto}</strong> - ${p.pro_descripcion}</span>
                                            <span class="badge bg-secondary">Stock: ${p.stock}</span>
                                        </div>
                                    </button>
                                `).join('');
                                resultados.style.display = 'block';
                            } else {
                                resultados.innerHTML = '<div class="list-group-item text-muted">No se encontraron productos</div>';
                                resultados.style.display = 'block';
                            }
                        });
                }, 300);
            });

            // Ocultar resultados al hacer clic fuera
            document.addEventListener('click', function (e) {
                if (!e.target.closest('#buscarProducto') && !e.target.closest('#resultadosBusqueda')) {
                    resultados.style.display = 'none';
                }
            });

            // Submit
            document.getElementById('formTransferencia').addEventListener('submit', function (e) {
                e.preventDefault();

                if (productosSeleccionados.length === 0) {
                    alert('Debe agregar al menos un producto');
                    return;
                }

                const productos = productosSeleccionados.map(p => ({
                    id: p.id,
                    cantidad: parseInt(document.getElementById(`qty_${p.id}`).value)
                }));

                // Validar cantidades
                for (let prod of productos) {
                    const stock = productosSeleccionados.find(p => p.id === prod.id).stock;
                    if (prod.cantidad <= 0 || prod.cantidad > stock) {
                        alert(`Cantidad inválida para ${prod.id}. Debe ser entre 1 y ${stock}`);
                        return;
                    }
                }

                document.getElementById('btnGuardar').disabled = true;
                document.getElementById('btnGuardar').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';

                fetch('{{ route("ajustes.transferencia.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        descripcion: document.getElementById('descripcion').value,
                        bodega_origen: bodegaOrigen.value,
                        bodega_destino: bodegaDestino.value,
                        productos: productos
                    })
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            window.location.href = '{{ route("ajustes.index") }}';
                        } else {
                            alert('Error: ' + data.message);
                            document.getElementById('btnGuardar').disabled = false;
                            document.getElementById('btnGuardar').innerHTML = '<i class="bi bi-check-circle me-2"></i>Ejecutar Transferencia';
                        }
                    })
                    .catch(err => {
                        alert('Error: ' + err.message);
                        document.getElementById('btnGuardar').disabled = false;
                        document.getElementById('btnGuardar').innerHTML = '<i class="bi bi-check-circle me-2"></i>Ejecutar Transferencia';
                    });
            });
        });

        function agregarProducto(id, descripcion, stock) {
            if (productosSeleccionados.find(p => p.id === id)) {
                alert('Este producto ya está en la lista');
                return;
            }

            productosSeleccionados.push({ id, descripcion, stock });
            actualizarTabla();

            document.getElementById('buscarProducto').value = '';
            document.getElementById('resultadosBusqueda').style.display = 'none';
        }

        function quitarProducto(id) {
            productosSeleccionados = productosSeleccionados.filter(p => p.id !== id);
            actualizarTabla();
        }

        function actualizarTabla() {
            const tbody = document.querySelector('#tablaProductos tbody');

            if (productosSeleccionados.length === 0) {
                tbody.innerHTML = `
                    <tr id="sinProductos">
                        <td colspan="5" class="text-center text-muted py-3">
                            Seleccione bodega origen y busque productos
                        </td>
                    </tr>
                `;
                document.getElementById('btnGuardar').disabled = true;
            } else {
                tbody.innerHTML = productosSeleccionados.map(p => `
                    <tr>
                        <td class="fw-bold">${p.id}</td>
                        <td>${p.descripcion}</td>
                        <td class="text-center"><span class="badge bg-secondary">${p.stock}</span></td>
                        <td>
                            <input type="number" class="form-control form-control-sm" id="qty_${p.id}" 
                                min="1" max="${p.stock}" value="1" required>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="quitarProducto('${p.id}')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `).join('');
                document.getElementById('btnGuardar').disabled = false;
            }
        }
    </script>
@endpush