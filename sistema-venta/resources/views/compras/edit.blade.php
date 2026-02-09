@extends('layouts.app')

@section('title', 'Modificar Orden de Compra')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-11">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-pencil text-warning"></i> Modificar Orden de Compra
                    </h3>
                    <p class="text-muted mb-0">RF5.2: Editar orden de compra existente</p>
                </div>
                <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Por favor corrija los siguientes errores:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- Información de la Orden --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i> Información de la Orden
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Código de Orden</label>
                            <input type="text" class="form-control search-input" value="{{ $orden->id_compra }}" disabled>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Fecha de Creación</label>
                            <input type="text" class="form-control search-input"
                                   value="{{ \Carbon\Carbon::parse($orden->oc_fecha_creacion)->format('d/m/Y H:i') }}"
                                   disabled>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Estado</label>
                            <input type="text" class="form-control search-input"
                                   value="{{ $orden->isActiva() ? 'ACTIVA' : 'ANULADA' }}"
                                   disabled>
                        </div>
                    </div>
                </div>
            </div>

            <form action="{{ route('compras.update', $orden->id_compra) }}" method="POST" id="formEditarOrden">
                @csrf
                @method('PUT')

                {{-- Proveedor --}}
                <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                            <i class="bi bi-truck me-1"></i> Proveedor
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="id_proveedor" class="form-label fw-semibold">
                                    Proveedor <span class="text-danger">*</span>
                                </label>
                                {{-- Proveedor bloqueado - no se puede cambiar --}}
                                <input type="text" class="form-control search-input bg-light" 
                                       value="{{ $proveedores->firstWhere('id_proveedor', $orden->id_proveedor)->prv_nombre ?? '' }} - {{ $proveedores->firstWhere('id_proveedor', $orden->id_proveedor)->prv_ruc ?? '' }}" 
                                       disabled>
                                <input type="hidden" name="id_proveedor" value="{{ $orden->id_proveedor }}">
                                <small class="text-muted"><i class="bi bi-lock me-1"></i>El proveedor no se puede modificar</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Detalle de Productos --}}
                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-warning mb-0">
                                <i class="bi bi-box-seam me-1"></i> Detalle de Productos
                            </h6>
                            <button type="button" class="btn btn-sm btn-outline-warning" onclick="agregarNuevoProducto()">
                                <i class="bi bi-plus-circle"></i> Agregar Producto
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="tablaProductos">
                                <thead class="bg-light">
                                <tr>
                                    <th style="width: 40%;">Producto</th>
                                    <th style="width: 15%;">Cantidad</th>
                                    <th style="width: 20%;">Precio Unitario</th>
                                    <th style="width: 20%;">Subtotal</th>
                                    <th style="width: 5%;"></th>
                                </tr>
                                </thead>
                                <tbody id="productosExistentes">
                                @foreach($orden->detalles as $detalle)
                                    <tr id="detalle-{{ $detalle->id_producto }}" data-producto-id="{{ $detalle->id_producto }}">
                                        <td>
                                            <select name="productos[{{ $detalle->id_producto }}][id_producto]"
                                                    class="form-select form-select-sm producto-select"
                                                    required>
                                                @foreach($productos as $prod)
                                                    <option value="{{ $prod->id_producto }}"
                                                        {{ $detalle->id_producto == $prod->id_producto ? 'selected' : '' }}>
                                                        {{ $prod->pro_descripcion }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number"
                                                   name="productos[{{ $detalle->id_producto }}][cantidad]"
                                                   class="form-control form-control-sm text-center cantidad-input"
                                                   min="1"
                                                   value="{{ $detalle->pxo_cantidad }}"
                                                   onchange="calcularSubtotalExistente('{{ $detalle->id_producto }}')"
                                                   required>
                                        </td>
                                        <td>
                                            {{-- Precio bloqueado - no se puede modificar --}}
                                            <input type="text"
                                                   class="form-control form-control-sm bg-light"
                                                   value="{{ number_format($detalle->pxo_valor, 2) }}"
                                                   disabled>
                                            <input type="hidden"
                                                   name="productos[{{ $detalle->id_producto }}][precio]"
                                                   value="{{ $detalle->pxo_valor }}">
                                        </td>
                                        <td>
                                            <input type="text"
                                                   class="form-control form-control-sm text-end fw-bold subtotal-input"
                                                   id="subtotal-{{ $detalle->id_producto }}"
                                                   value="${{ number_format($detalle->pxo_subtotal, 2) }}"
                                                   disabled>
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="eliminarProductoExistente('{{ $detalle->id_producto }}')"
                                                    title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tbody id="productosNuevos">
                                <!-- Productos nuevos se agregarán aquí -->
                                </tbody>
                                <tfoot class="bg-light">
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">SUBTOTAL:</td>
                                    <td class="fw-bold text-primary" id="subtotalGeneral">$0.00</td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">IVA (15%):</td>
                                    <td class="fw-bold text-info" id="ivaGeneral">$0.00</td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">TOTAL:</td>
                                    <td class="fw-bold text-success" id="totalGeneral">$0.00</td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Campo oculto para productos a eliminar --}}
                <input type="hidden" name="eliminar_productos" id="eliminarProductos" value="">

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                    <button type="submit" class="btn btn-warning fw-semibold">
                        <i class="bi bi-save"></i> Guardar Cambios
                    </button>
                </div>

            </form>

        </div>
    </div>

    @push('scripts')
        <script>
            let contadorNuevos = 0;
            const productosAEliminar = [];
            const productos = @json($productos);

            function calcularSubtotalExistente(idProducto) {
                const tr = document.getElementById(`detalle-${idProducto}`);
                const cantidad = parseFloat(tr.querySelector('.cantidad-input').value) || 0;
                const precio = parseFloat(tr.querySelector('.precio-input').value) || 0;
                const subtotal = cantidad * precio;

                tr.querySelector('.subtotal-input').value = `${subtotal.toFixed(2)}`;
                calcularTotales();
            }

            function eliminarProductoExistente(idProducto) {
                if (!confirm('¿Está seguro de eliminar este producto?')) return;

                productosAEliminar.push(idProducto);
                document.getElementById('eliminarProductos').value = productosAEliminar.join(',');
                document.getElementById(`detalle-${idProducto}`).remove();
                calcularTotales();
            }

            function agregarNuevoProducto() {
                const tbody = document.getElementById('productosNuevos');

                const tr = document.createElement('tr');
                tr.id = `nuevo-${contadorNuevos}`;
                tr.innerHTML = `
                <td>
                    <select name="nuevos_productos[${contadorNuevos}][id_producto]"
                            class="form-select form-select-sm"
                            onchange="autocompletarPrecio(this, ${contadorNuevos})"
                            required>
                        <option value="">Seleccione un producto...</option>
                        ${productos.map(p => `
                            <option value="${p.id_producto}" data-precio="${p.pro_valor_compra}">
                                ${p.pro_descripcion}
                            </option>
                        `).join('')}
                    </select>
                </td>
                <td>
                    <input type="number"
                           name="nuevos_productos[${contadorNuevos}][cantidad]"
                           class="form-control form-control-sm text-center cantidad-input"
                           min="1"
                           value="1"
                           onchange="calcularSubtotalNuevo(${contadorNuevos})"
                           required>
                </td>
                <td>
                    <input type="text"
                           class="form-control form-control-sm bg-light precio-display"
                           id="precio-display-${contadorNuevos}"
                           value=""
                           disabled>
                    <input type="hidden"
                           name="nuevos_productos[${contadorNuevos}][precio]"
                           class="precio-input"
                           id="precio-input-${contadorNuevos}">
                </td>
                <td>
                    <input type="text"
                           class="form-control form-control-sm text-end fw-bold subtotal-input"
                           id="subtotal-nuevo-${contadorNuevos}"
                           value="$0.00"
                           disabled>
                </td>
                <td class="text-center">
                    <button type="button"
                            class="btn btn-sm btn-outline-danger"
                            onclick="eliminarNuevoProducto(${contadorNuevos})"
                            title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;

                tbody.appendChild(tr);
                contadorNuevos++;
            }

            function autocompletarPrecio(select, index) {
                const option = select.options[select.selectedIndex];
                const precio = option.getAttribute('data-precio');
                
                const precioDisplay = document.getElementById(`precio-display-${index}`);
                const precioInput = document.getElementById(`precio-input-${index}`);

                if (precio && precioDisplay && precioInput) {
                    precioDisplay.value = parseFloat(precio).toFixed(2);
                    precioInput.value = parseFloat(precio).toFixed(2);
                    calcularSubtotalNuevo(index);
                }
            }

            function calcularSubtotalNuevo(index) {
                const tr = document.getElementById(`nuevo-${index}`);
                const cantidad = parseFloat(tr.querySelector('.cantidad-input').value) || 0;
                const precio = parseFloat(tr.querySelector('.precio-input').value) || 0;
                const subtotal = cantidad * precio;

                tr.querySelector('.subtotal-input').value = `$${subtotal.toFixed(2)}`;
                calcularTotales();
            }

            function eliminarNuevoProducto(index) {
                document.getElementById(`nuevo-${index}`).remove();
                calcularTotales();
            }

            function calcularTotales() {
                let subtotalGeneral = 0;
                const subtotales = document.querySelectorAll('.subtotal-input');

                subtotales.forEach(input => {
                    const valor = parseFloat(input.value.replace('$', '')) || 0;
                    subtotalGeneral += valor;
                });

                const iva = subtotalGeneral * 0.15;
                const total = subtotalGeneral + iva;

                document.getElementById('subtotalGeneral').textContent = `$${subtotalGeneral.toFixed(2)}`;
                document.getElementById('ivaGeneral').textContent = `$${iva.toFixed(2)}`;
                document.getElementById('totalGeneral').textContent = `$${total.toFixed(2)}`;
            }

            // Calcular totales al cargar la página
            document.addEventListener('DOMContentLoaded', function() {
                calcularTotales();
            });
        </script>
    @endpush
@endsection
