@extends('layouts.app')

@section('title', 'Nuevo Ajuste de Inventario')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-clipboard-minus text-warning"></i> Nuevo Ajuste de Inventario
            </h3>
            <p class="text-muted mb-0">Ajustar stock por pérdidas, daños u otros motivos</p>
        </div>
        <a href="{{ route('ajustes.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-warning py-3" style="border-radius: 15px 15px 0 0;">
                    <h5 class="mb-0 text-dark"><i class="bi bi-clipboard-minus me-2"></i>Ajuste de Stock</h5>
                </div>
                <div class="card-body p-4">
                    <form id="formAjuste">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Descripción / Motivo</label>
                                <input type="text" class="form-control" name="descripcion" id="descripcion" maxlength="30"
                                    placeholder="Ej: Pérdida por daño, Robo, Vencimiento..." required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Bodega</label>
                                <select class="form-select" name="id_bodega" id="idBodega" required>
                                    <option value="">Seleccione...</option>
                                    @foreach($bodegas as $bod)
                                        <option value="{{ $bod->id_bodega }}">{{ $bod->bod_descripcion }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <hr>

                        {{-- Buscador --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">Agregar Productos</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="buscarProducto" placeholder="Buscar producto..."
                                    disabled>
                            </div>
                            <div id="resultadosBusqueda" class="list-group position-absolute w-100 shadow"
                                style="z-index: 1000; display: none;"></div>
                        </div>

                        {{-- Tabla --}}
                        <div class="table-responsive">
                            <table class="table table-bordered" id="tablaProductos">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Código</th>
                                        <th>Producto</th>
                                        <th class="text-center">Stock Actual</th>
                                        <th style="width: 120px;">Ajuste (+/-)</th>
                                        <th class="text-center">Stock Final</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr id="sinProductos">
                                        <td colspan="6" class="text-center text-muted py-3">
                                            Seleccione bodega y busque productos
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-warning btn-lg" id="btnGuardar" disabled>
                                <i class="bi bi-check-circle me-2"></i>Guardar Ajuste
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm" style="border-radius: 15px;">
                <div class="card-body">
                    <h6 class="fw-bold text-warning mb-3"><i class="bi bi-info-circle me-2"></i>Instrucciones</h6>
                    <ol class="small text-muted">
                        <li class="mb-2">Describa el motivo del ajuste</li>
                        <li class="mb-2">Seleccione la bodega</li>
                        <li class="mb-2">Busque los productos a ajustar</li>
                        <li class="mb-2">Ingrese la cantidad de ajuste:
                            <ul class="mt-1">
                                <li><strong>Negativo (-)</strong> para reducir stock (pérdidas, daños)</li>
                                <li><strong>Positivo (+)</strong> para aumentar stock (reconteo)</li>
                            </ul>
                        </li>
                        <li>Haga clic en "Guardar Ajuste"</li>
                    </ol>
                    <hr>
                    <div class="alert alert-warning small mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Los ajustes modifican directamente el stock. Verifique las cantidades antes de guardar.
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
            const idBodega = document.getElementById('idBodega');
            const buscarProducto = document.getElementById('buscarProducto');
            const resultados = document.getElementById('resultadosBusqueda');

            idBodega.addEventListener('change', function () {
                buscarProducto.disabled = !this.value;
                productosSeleccionados = [];
                actualizarTabla();
            });

            let timeout;
            buscarProducto.addEventListener('input', function () {
                clearTimeout(timeout);
                const query = this.value;

                if (query.length < 2) {
                    resultados.style.display = 'none';
                    return;
                }

                timeout = setTimeout(() => {
                    fetch(`/api/ajustes/buscar-productos?q=${encodeURIComponent(query)}&bodega=${idBodega.value}`)
                        .then(r => r.json())
                        .then(data => {
                            if (data.success && data.data.length > 0) {
                                resultados.innerHTML = data.data.map(p => `
                                    <button type="button" class="list-group-item list-group-item-action" 
                                        onclick="agregarProducto('${p.id_producto}', '${p.pro_descripcion}', ${p.stock})">
                                        <div class="d-flex justify-content-between">
                                            <span><strong>${p.id_producto}</strong> - ${p.pro_descripcion}</span>
                                            <span class="badge bg-secondary">Stock: ${p.stock}</span>
                                        </div>
                                    </button>
                                `).join('');
                                resultados.style.display = 'block';
                            } else {
                                resultados.innerHTML = '<div class="list-group-item text-muted">No encontrado</div>';
                                resultados.style.display = 'block';
                            }
                        });
                }, 300);
            });

            document.addEventListener('click', function (e) {
                if (!e.target.closest('#buscarProducto') && !e.target.closest('#resultadosBusqueda')) {
                    resultados.style.display = 'none';
                }
            });

            document.getElementById('formAjuste').addEventListener('submit', function (e) {
                e.preventDefault();

                if (productosSeleccionados.length === 0) {
                    alert('Debe agregar al menos un producto');
                    return;
                }

                const productos = productosSeleccionados.map(p => ({
                    id: p.id,
                    cantidad: parseInt(document.getElementById(`qty_${p.id}`).value)
                }));

                // Validar que ningún stock quede negativo
                for (let prod of productos) {
                    const stock = productosSeleccionados.find(p => p.id === prod.id).stock;
                    if (stock + prod.cantidad < 0) {
                        alert(`${prod.id}: El ajuste dejaría stock negativo (${stock + prod.cantidad})`);
                        return;
                    }
                }

                document.getElementById('btnGuardar').disabled = true;
                document.getElementById('btnGuardar').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

                fetch('{{ route("ajustes.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        descripcion: document.getElementById('descripcion').value,
                        id_bodega: idBodega.value,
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
                            document.getElementById('btnGuardar').innerHTML = '<i class="bi bi-check-circle me-2"></i>Guardar Ajuste';
                        }
                    });
            });
        });

        function agregarProducto(id, descripcion, stock) {
            if (productosSeleccionados.find(p => p.id === id)) {
                alert('Producto ya agregado');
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

        function actualizarStockFinal(id) {
            const prod = productosSeleccionados.find(p => p.id === id);
            const ajuste = parseInt(document.getElementById(`qty_${id}`).value) || 0;
            const final = prod.stock + ajuste;
            const el = document.getElementById(`final_${id}`);
            el.textContent = final;
            el.className = `badge ${final < 0 ? 'bg-danger' : 'bg-success'}`;
        }

        function actualizarTabla() {
            const tbody = document.querySelector('#tablaProductos tbody');

            if (productosSeleccionados.length === 0) {
                tbody.innerHTML = `<tr id="sinProductos"><td colspan="6" class="text-center text-muted py-3">Seleccione bodega y busque productos</td></tr>`;
                document.getElementById('btnGuardar').disabled = true;
            } else {
                tbody.innerHTML = productosSeleccionados.map(p => `
                    <tr>
                        <td class="fw-bold">${p.id}</td>
                        <td>${p.descripcion}</td>
                        <td class="text-center"><span class="badge bg-secondary">${p.stock}</span></td>
                        <td>
                            <input type="number" class="form-control form-control-sm" id="qty_${p.id}" 
                                value="0" onchange="actualizarStockFinal('${p.id}')" required>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-success" id="final_${p.id}">${p.stock}</span>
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