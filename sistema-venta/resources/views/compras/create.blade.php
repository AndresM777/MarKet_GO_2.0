@extends('layouts.app')

@section('title', 'Nueva Orden de Compra')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('compras.index') }}" class="text-decoration-none">Compras</a></li>
    <li class="breadcrumb-item active" aria-current="page">Nueva Orden</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-11">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-plus-circle text-warning"></i> Nueva Orden de Compra
                    </h3>
                    <p class="text-muted mb-0">RF5.1: Crear orden de compra a proveedor</p>
                </div>
                <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>

            {{-- ... alertas ... --}}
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

            <form action="{{ route('compras.store') }}" method="POST" id="formOrdenCompra">
                @csrf

                <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                            <i class="bi bi-truck me-1"></i> Información del Proveedor
                            <i class="bi bi-question-circle-fill text-muted ms-2" style="font-size: 0.9em;"
                                data-bs-toggle="tooltip"
                                title="Seleccione al proveedor al que se le enviará la orden de compra. Esto cargará sun catálogo de productos disponibles."></i>
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="id_proveedor" class="form-label fw-semibold">
                                    Proveedor <span class="text-danger">*</span>
                                </label>
                                <select name="id_proveedor" id="id_proveedor"
                                    class="form-select search-input @error('id_proveedor') is-invalid @enderror" required
                                    onchange="cargarProductosProveedor()">
                                    <option value="">Seleccione un proveedor...</option>
                                    @foreach($proveedores as $prov)
                                        <option value="{{ $prov->id_proveedor }}" {{ old('id_proveedor') == $prov->id_proveedor ? 'selected' : '' }}>
                                            {{ trim($prov->prv_nombre) }} - {{ $prov->prv_ruc }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_proveedor')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Fecha</label>
                                <input type="text" class="form-control search-input"
                                    value="{{ now()->format('d/m/Y H:i') }}" disabled>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-warning mb-0">
                                <i class="bi bi-box-seam me-1"></i> Detalle de Productos
                            </h6>
                            <button type="button" class="btn btn-sm btn-outline-warning" onclick="agregarProducto()"
                                id="btnAgregarProducto" disabled>
                                <i class="bi bi-plus-circle"></i> Agregar Producto
                            </button>
                        </div>

                        <div id="alerta-proveedor" class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Primero seleccione un proveedor para ver sus productos disponibles.
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="tablaProductos">
                                <thead class="bg-light">
                                    <tr>
                                        <th style="width: 45%;">Producto</th>
                                        <th style="width: 15%;">Cantidad</th>
                                        <th style="width: 18%;">Precio Unitario</th>
                                        <th style="width: 17%;">Subtotal</th>
                                        <th style="width: 5%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="detalleProductos">
                                    <!-- Los productos se agregarán dinámicamente aquí -->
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

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                    <button type="submit" class="btn btn-warning fw-semibold" id="btnGuardar" disabled>
                        <i class="bi bi-save"></i> Crear Orden de Compra
                    </button>
                </div>

            </form>

        </div>
    </div>

    @push('scripts')
        <script>
            let contadorProductos = 0;
            let productosAgregados = new Set();
            let productosProveedor = []; // Productos del proveedor seleccionado

            // Cargar productos cuando se selecciona un proveedor
            function cargarProductosProveedor() {
                const proveedorId = document.getElementById('id_proveedor').value;
                const alertaProveedor = document.getElementById('alerta-proveedor');
                const btnAgregar = document.getElementById('btnAgregarProducto');
                const tbody = document.getElementById('detalleProductos');

                // Limpiar productos anteriores
                tbody.innerHTML = '';
                productosAgregados.clear();
                contadorProductos = 0;
                calcularTotales();

                if (!proveedorId) {
                    alertaProveedor.style.display = 'block';
                    alertaProveedor.innerHTML = '<i class="bi bi-info-circle me-2"></i>Primero seleccione un proveedor para ver sus productos disponibles.';
                    btnAgregar.disabled = true;
                    validarBotonGuardar();
                    return;
                }

                alertaProveedor.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Cargando productos del proveedor...';

                // Cargar productos del proveedor via AJAX
                fetch(`/api/productos/proveedor/${proveedorId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data.length > 0) {
                            productosProveedor = data.data;
                            alertaProveedor.style.display = 'none';
                            btnAgregar.disabled = false;
                            // Agregar primer producto automáticamente
                            agregarProducto();
                        } else {
                            alertaProveedor.style.display = 'block';
                            alertaProveedor.className = 'alert alert-warning';
                            alertaProveedor.innerHTML = '<i class="bi bi-exclamation-triangle me-2"></i>Este proveedor no tiene productos registrados.';
                            btnAgregar.disabled = true;
                            productosProveedor = [];
                        }
                        validarBotonGuardar();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alertaProveedor.style.display = 'block';
                        alertaProveedor.className = 'alert alert-danger';
                        alertaProveedor.innerHTML = '<i class="bi bi-x-circle me-2"></i>Error al cargar productos del proveedor.';
                        btnAgregar.disabled = true;
                        productosProveedor = [];
                    });
            }

            function agregarProducto() {
                if (productosProveedor.length === 0) {
                    alert('No hay productos disponibles para este proveedor.');
                    return;
                }

                const tbody = document.getElementById('detalleProductos');
                const alertaProveedor = document.getElementById('alerta-proveedor');

                if (alertaProveedor) {
                    alertaProveedor.style.display = 'none';
                }

                const tr = document.createElement('tr');
                tr.id = `producto-${contadorProductos}`;
                tr.innerHTML = `
                                                                <td>
                                                                    <select name="productos[${contadorProductos}][id_producto]"
                                                                            class="form-select form-select-sm producto-select"
                                                                            onchange="seleccionarProducto(this, ${contadorProductos})"
                                                                            required>
                                                                        <option value="">Seleccione un producto...</option>
                                                                        ${productosProveedor.map(p => `
                                                                    <option value="${p.id_producto}" 
                                                                            data-precio="${p.pro_valor_compra}"
                                                                            data-max="${p.pro_stock_maximo}"
                                                                            data-max-compra="${p.max_compra_fs}"
                                                                            ${productosAgregados.has(p.id_producto) ? 'disabled' : ''}>
                                                                        ${p.id_producto} - ${p.pro_descripcion} - $${parseFloat(p.pro_valor_compra).toFixed(2)} [Disp. Compra: ${p.max_compra_fs}]
                                                                    </option>
                                                                `).join('')}
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <input type="number"
                                                                           name="productos[${contadorProductos}][cantidad]"
                                                                           class="form-control form-control-sm text-center cantidad-input"
                                                                           min="1"
                                                                           value="1"
                                                                           onchange="calcularSubtotal(${contadorProductos})"
                                                                           required>
                                                                </td>
                                                                <td>
                                                                    <input type="number"
                                                                           name="productos[${contadorProductos}][precio]"
                                                                           class="form-control form-control-sm precio-input"
                                                                           step="0.01"
                                                                           min="0.01"
                                                                           readonly
                                                                           style="background-color: #e9ecef; cursor: not-allowed;"
                                                                           required>
                                                                </td>
                                                                <td>
                                                                    <input type="text"
                                                                           class="form-control form-control-sm text-end fw-bold subtotal-input"
                                                                           id="subtotal-${contadorProductos}"
                                                                           value="$0.00"
                                                                           disabled>
                                                                </td>
                                                                <td class="text-center">
                                                                    <button type="button"
                                                                            class="btn btn-sm btn-outline-danger"
                                                                            onclick="eliminarProducto(${contadorProductos})"
                                                                            title="Eliminar">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </td>
                                                            `;

                tbody.appendChild(tr);
                contadorProductos++;
                validarBotonGuardar();
            }

            function seleccionarProducto(select, index) {
                const productoId = select.value;
                const tr = select.closest('tr');
                const precioInput = tr.querySelector('.precio-input');

                if (!productoId) {
                    precioInput.value = '';
                    calcularSubtotal(index);
                    validarBotonGuardar();
                    return;
                }

                // Verificar duplicados
                if (productosAgregados.has(productoId)) {
                    alert('Este producto ya ha sido agregado a la orden.');
                    select.value = '';
                    precioInput.value = '';
                    validarBotonGuardar();
                    return;
                }

                // Registrar producto seleccionado
                productosAgregados.add(productoId);

                // Obtener precio del producto
                const option = select.options[select.selectedIndex];
                const precio = option.getAttribute('data-precio');

                if (precio) {
                    precioInput.value = parseFloat(precio).toFixed(2);
                    calcularSubtotal(index);
                }

                // Deshabilitar la opción en otros selects
                actualizarOpcionesProductos();

                // Validar botón guardar
                validarBotonGuardar();
            }

            function actualizarOpcionesProductos() {
                document.querySelectorAll('.producto-select').forEach(select => {
                    const currentValue = select.value;
                    select.querySelectorAll('option').forEach(option => {
                        if (option.value && option.value !== currentValue) {
                            option.disabled = productosAgregados.has(option.value);
                        }
                    });
                });
            }

            function calcularSubtotal(index) {
                const tr = document.getElementById(`producto-${index}`);
                if (!tr) return;

                const cantidad = parseFloat(tr.querySelector('.cantidad-input').value) || 0;
                const precio = parseFloat(tr.querySelector('.precio-input').value) || 0;
                const subtotal = cantidad * precio;

                tr.querySelector('.subtotal-input').value = `$${subtotal.toFixed(2)}`;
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

            function eliminarProducto(index) {
                const tr = document.getElementById(`producto-${index}`);
                const select = tr.querySelector('.producto-select');
                const productoId = select.value;

                if (productoId) {
                    productosAgregados.delete(productoId);
                }

                tr.remove();
                calcularTotales();
                validarBotonGuardar();
                actualizarOpcionesProductos();

                // Mostrar alerta si no hay productos
                if (document.querySelectorAll('#detalleProductos tr').length === 0) {
                    const alertaProveedor = document.getElementById('alerta-proveedor');
                    alertaProveedor.style.display = 'block';
                    alertaProveedor.className = 'alert alert-info';
                    alertaProveedor.innerHTML = '<i class="bi bi-info-circle me-2"></i>Haga clic en "Agregar Producto" para comenzar.';
                }
            }

            function validarBotonGuardar() {
                const btnGuardar = document.getElementById('btnGuardar');
                const proveedorSeleccionado = document.getElementById('id_proveedor').value;
                const hayProductos = document.querySelectorAll('#detalleProductos tr').length > 0;

                // Verificar que todos los productos tengan selección válida
                let todosValidos = true;
                document.querySelectorAll('.producto-select').forEach(select => {
                    if (!select.value) todosValidos = false;
                });

                btnGuardar.disabled = !(proveedorSeleccionado && hayProductos && todosValidos);
            }

            // Validación del formulario
            document.getElementById('formOrdenCompra').addEventListener('submit', function (e) {
                if (document.querySelectorAll('#detalleProductos tr').length === 0) {
                    e.preventDefault();
                    alert('Debe agregar al menos un producto a la orden.');
                    return false;
                }

                // Verificar todos los productos seleccionados
                let valido = true;
                document.querySelectorAll('.producto-select').forEach(select => {
                    if (!select.value) {
                        valido = false;
                    }
                });

                if (!valido) {
                    e.preventDefault();
                    alert('Todos los productos deben estar seleccionados.');
                    return false;
                }
            });
        </script>
    @endpush
@endsection