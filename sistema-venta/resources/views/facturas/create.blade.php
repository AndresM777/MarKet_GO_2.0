@extends('layouts.app')

@section('title', 'Nueva Factura')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-receipt-cutoff text-success"></i> Nueva Factura
            </h3>
            <p class="text-muted mb-0">Punto de venta - Crear factura</p>
        </div>
        <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
    </div>

    <div class="row">
        {{-- Formulario de factura --}}
        <div class="col-md-8">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-file-earmark-text text-success"></i> Datos de la Factura
                    </h5>

                    <form id="form-factura">
                        @csrf

                        <div class="row g-3">
                            {{-- Búsqueda Cliente por Cédula/RUC --}}
                            <div class="col-12">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="bi bi-person-search"></i> Cliente</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label class="form-label fw-semibold">Cédula/RUC</label>
                                                <input type="text" id="buscar_cedula" class="form-control"
                                                    placeholder="10 o 13 dígitos" maxlength="13">
                                                <small class="text-muted">Dejar vacío para factura sin cliente</small>
                                            </div>
                                            <div class="col-md-4"><label
                                                    class="form-label fw-semibold">&nbsp;</label><button type="button"
                                                    onclick="buscarCliente()" class="btn btn-primary w-100"><i
                                                        class="bi bi-search"></i> Buscar</button></div>
                                        </div>
                                        <div id="cliente-encontrado" style="display:none;" class="mt-3">
                                            <div class="alert alert-success mb-0">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><i class="bi bi-person-check-fill"></i> <span
                                                                id="cliente-nombre"></span></h6><small
                                                            class="text-muted">Cédula: <span
                                                                id="cliente-cedula"></span></small>
                                                    </div>
                                                    <div><span class="badge bg-warning text-dark" id="badge-afiliado"
                                                            style="display:none;"><i class="bi bi-star-fill"></i> <span
                                                                id="texto-afiliado"></span></span></div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-secondary mt-2"
                                                    onclick="limpiarCliente()"><i class="bi bi-x-circle"></i> Buscar
                                                    otro</button>
                                            </div>
                                        </div>
                                        <div id="formulario-registro-rapido" style="display:none;" class="mt-3">
                                            <div class="alert alert-warning">
                                                <i class="bi bi-exclamation-triangle"></i> Cliente no encontrado en el
                                                sistema.
                                            </div>
                                            <div class="d-grid gap-2">
                                                <a href="{{ route('clientes.create') }}" target="_blank"
                                                    class="btn btn-success btn-lg">
                                                    <i class="bi bi-person-plus-fill"></i> Registrar Nuevo Cliente
                                                </a>
                                                <button type="button" class="btn btn-secondary"
                                                    onclick="cancelarRegistro()">
                                                    <i class="bi bi-x-circle"></i> Cancelar
                                                </button>
                                                <small class="text-muted">
                                                    <i class="bi bi-info-circle"></i> Se abrirá el formulario completo en
                                                    una nueva ventana.
                                                    Después de registrar, vuelve aquí y busca nuevamente.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Forma de pago --}}
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Forma de Pago <span
                                        class="text-danger">*</span></label>
                                <select name="forma_pago" id="forma_pago" class="form-select" required>
                                    <option value="EFE" selected>Efectivo</option>
                                    <option value="TRA">Transferencia</option>
                                </select>
                            </div>

                            {{-- Contenedor de Información de Transferencia (QR) --}}
                            {{-- Contenedor de Información de Transferencia (QR) con Tabs --}}
                            <div class="col-12" id="info-transferencia" style="display: none;">
                                <div class="card bg-light border-info">
                                    <div class="card-header bg-white p-0 border-bottom-0">
                                        <ul class="nav nav-tabs nav-fill" id="bancosTab" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link active fw-bold text-primary" id="pichincha-tab"
                                                    data-bs-toggle="tab" data-bs-target="#pichincha" type="button"
                                                    role="tab" aria-controls="pichincha" aria-selected="true">
                                                    <i class="bi bi-bank me-1"></i> Banco Pichincha / DeUna
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold text-secondary" id="guayaquil-tab"
                                                    data-bs-toggle="tab" data-bs-target="#guayaquil" type="button"
                                                    role="tab" aria-controls="guayaquil" aria-selected="false">
                                                    <i class="bi bi-bank2 me-1"></i> Banco Guayaquil
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="card-body text-center">
                                        <div class="tab-content" id="bancosTabContent">
                                            {{-- Tab Pichincha / DeUna --}}
                                            <div class="tab-pane fade show active" id="pichincha" role="tabpanel"
                                                aria-labelledby="pichincha-tab">
                                                <div class="row align-items-center justify-content-center">
                                                    <div class="col-md-4 mb-3 mb-md-0">
                                                        <img src="{{ asset('assets/img/qr-pichincha.png') }}"
                                                            alt="QR Pichincha"
                                                            class="img-fluid border rounded shadow-sm bg-white p-2"
                                                            style="max-height: 400px; object-fit: contain;">
                                                        <div class="small text-muted mt-1 fw-bold">Escanee con DeUna</div>
                                                    </div>
                                                    <div class="col-md-8 text-start">
                                                        <h6 class="fw-bold text-primary mb-2">Banco Pichincha (Ahorros)</h6>
                                                        <ul class="list-unstyled mb-0 small">
                                                            <li class="mb-1"><i
                                                                    class="bi bi-credit-card me-2"></i><strong>Cuenta:</strong>
                                                                2211112807</li>
                                                            <li class="mb-1"><i
                                                                    class="bi bi-person me-2"></i><strong>Titular:</strong>
                                                                Melany Analuisa</li>
                                                            <li class="mb-1"><i
                                                                    class="bi bi-card-heading me-2"></i><strong>C.I.:</strong>
                                                                1750934075</li>
                                                            <li><i class="bi bi-envelope me-2"></i><strong>Email:</strong>
                                                                melanyanaluisa76@gmail.com</li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Tab Guayaquil --}}
                                            <div class="tab-pane fade" id="guayaquil" role="tabpanel"
                                                aria-labelledby="guayaquil-tab">
                                                <div class="row align-items-center justify-content-center">
                                                    <div class="col-md-4 mb-3 mb-md-0">
                                                        <img src="{{ asset('assets/img/qr-guayaquil.png') }}"
                                                            alt="QR Guayaquil"
                                                            class="img-fluid border rounded shadow-sm bg-white p-2"
                                                            style="max-height: 400px; object-fit: contain;">
                                                        <div class="small text-muted mt-1 fw-bold">Escanee para transferir
                                                        </div>
                                                    </div>
                                                    <div class="col-md-8 text-start">
                                                        <h6 class="fw-bold text-secondary mb-2">Banco Guayaquil (ahorros)
                                                        </h6>
                                                        <ul class="list-unstyled mb-0 small">
                                                            <li class="mb-1"><i
                                                                    class="bi bi-credit-card me-2"></i><strong>Cuenta:</strong>
                                                                0025895164</li>
                                                            <li class="mb-1"><i
                                                                    class="bi bi-person me-2"></i><strong>Titular:</strong>
                                                                Rodrigo Lucano</li>
                                                            <li class="mb-1"><i
                                                                    class="bi bi-card-heading me-2"></i><strong>C.I.:</strong>
                                                                1754550158</li>
                                                            <li><i class="bi bi-envelope me-2"></i><strong>Email:</strong>
                                                                rodrigolucano2004@gmail.com</li>
                                                        </ul>
                                                    </div>
                                                </div>

                                                <div class="alert alert-info py-1 px-2 mt-3 mb-0 small text-center">
                                                    <i class="bi bi-info-circle"></i> Solicite comprobante de transferencia
                                                    al
                                                    cliente
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Monto recibido (solo efectivo) --}}
                            <div class="col-md-6" id="campo-monto-recibido">
                                <label class="form-label fw-semibold">Monto Recibido</label>
                                <input type="number" name="monto_recibido" id="monto_recibido" class="form-control"
                                    step="0.01" min="0" placeholder="0.00">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Cajero</label>
                                <input type="text" name="cajero" id="cajero" class="form-control"
                                    value="{{ auth()->user()->nombre_completo ?? auth()->user()->usuario ?? 'SISTEMA' }}"
                                    readonly>
                            </div>



                            {{-- Hidden para descuento total --}}
                            <input type="hidden" id="descuento_total" name="descuento_total" value="0">
                        </div>
                    </form>
                </div>
            </div>

            {{-- Productos --}}
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-cart-plus text-success"></i> Productos
                    </h5>

                    {{-- Buscar producto --}}
                    <div class="input-group mb-3">
                        <input type="text" id="buscar-producto" class="form-control"
                            placeholder="Buscar producto por nombre o código de barras...">
                        <button class="btn btn-success" type="button" onclick="buscarProductos()">
                            <i class="bi bi-search"></i> Buscar
                        </button>
                    </div>

                    {{-- Lista de productos encontrados --}}
                    <div id="productos-encontrados" class="mb-3"></div>

                    {{-- Tabla de productos agregados --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-end">Precio Unit.</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-productos">
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-cart-x display-4 d-block mb-2"></i>
                                        No hay productos agregados
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Resumen --}}
        <div class="col-md-4">
            <div class="card shadow-sm border-0 sticky-top" style="border-radius: 15px; top: 20px;">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-calculator text-success"></i> Resumen
                    </h5>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal:</span>
                            <span class="fw-bold" id="resumen-subtotal">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Descuento:</span>
                            <div class="text-end">
                                <span class="text-danger fw-bold" id="resumen-descuento">$0.00</span>
                                <br>
                                <small class="text-muted" id="detalle-descuento" style="display: none;">
                                    Afiliado: <span id="desc-afiliado">$0.00</span>
                                </small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">IVA (15%):</span>
                            <span id="resumen-iva">$0.00</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold fs-5">TOTAL:</span>
                            <span class="fw-bold fs-4 text-success" id="resumen-total">$0.00</span>
                        </div>

                        <div id="campo-vuelto" style="display: none;">
                            <div class="alert alert-info mb-0">
                                <div class="d-flex justify-content-between">
                                    <span>Vuelto:</span>
                                    <span class="fw-bold" id="resumen-vuelto">$0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-success w-100 fw-bold py-3" onclick="procesarFactura()"
                        id="btn-procesar">
                        <i class="bi bi-check-circle me-2"></i> PROCESAR FACTURA
                    </button>

                    <div class="mt-3 text-center">
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i>
                            Verifique los datos antes de procesar
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let productosAgregados = [];
        let porcentajeDescuentoAfiliado = 0;
        let clienteActual = null;

        document.addEventListener('DOMContentLoaded', function () {
            // Inicializar eventos
            const selectFormaPago = document.getElementById('forma_pago');
            const inputMonto = document.getElementById('monto_recibido');
            const campoMontoRecibido = document.getElementById('campo-monto-recibido');
            const infoTransferencia = document.getElementById('info-transferencia');

            // Evento cambio de forma de pago
            if (selectFormaPago) {
                selectFormaPago.addEventListener('change', function () {
                    const formaPago = this.value;

                    // Lógica para Transferencia
                    if (formaPago === 'TRA') {
                        if (infoTransferencia) infoTransferencia.style.display = 'block';
                    } else {
                        if (infoTransferencia) infoTransferencia.style.display = 'none';
                    }

                    // Lógica para Efectivo (Monto Recibido)
                    if (formaPago === 'EFE') {
                        if (campoMontoRecibido) campoMontoRecibido.style.display = 'block';
                    } else {
                        if (campoMontoRecibido) campoMontoRecibido.style.display = 'none';
                        if (inputMonto) inputMonto.value = '';
                    }

                    // Recalcular para actualizar totales
                    calcularTotales();
                });
            }

            // Calcular totales al ingresar monto o descuento
            if (inputMonto) inputMonto.addEventListener('input', calcularTotales);


            // Enter en búsqueda de cédula
            const inputCedula = document.getElementById('buscar_cedula');
            if (inputCedula) {
                inputCedula.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        buscarCliente();
                    }
                });
            }

            // Enter en búsqueda de producto (para lector de código de barras)
            const inputProducto = document.getElementById('buscar-producto');
            if (inputProducto) {
                inputProducto.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        buscarYAgregarAutomatico();
                    }
                });
            }
        });

        // ========== BÚSQUEDA DE CLIENTE POR CÉDULA ==========
        function buscarCliente() {
            const cedula = document.getElementById('buscar_cedula').value.trim();

            if (!cedula) {
                alert('Ingrese una cédula o RUC');
                return;
            }

            if (cedula.length !== 10 && cedula.length !== 13) {
                alert('La cédula debe tener 10 dígitos o el RUC 13 dígitos');
                return;
            }

            fetch(`/clientes/buscar-por-cedula?cedula=${encodeURIComponent(cedula)}`, {
                headers: { 'Accept': 'application/json' }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        mostrarClienteEncontrado(data.data);
                    } else {
                        mostrarFormularioRegistro(cedula);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al buscar cliente');
                });
        }

        function mostrarClienteEncontrado(cliente) {
            document.getElementById('formulario-registro-rapido').style.display = 'none';
            clienteActual = cliente;

            document.getElementById('cliente-nombre').textContent = cliente.cli_nombre;
            document.getElementById('cliente-cedula').textContent = cliente.cli_ruc_ced;
            document.getElementById('cliente-encontrado').style.display = 'block';

            if (cliente.cli_afiliado && cliente.cli_porcentaje_descuento > 0) {
                porcentajeDescuentoAfiliado = cliente.cli_porcentaje_descuento;
                document.getElementById('texto-afiliado').textContent = `Afiliado ${cliente.cli_porcentaje_descuento}%`;
                document.getElementById('badge-afiliado').style.display = 'inline-block';
            } else {
                porcentajeDescuentoAfiliado = 0;
                document.getElementById('badge-afiliado').style.display = 'none';
            }

            calcularTotales();
        }

        function limpiarCliente() {
            clienteActual = null;
            porcentajeDescuentoAfiliado = 0;
            document.getElementById('buscar_cedula').value = '';
            document.getElementById('cliente-encontrado').style.display = 'none';
            document.getElementById('formulario-registro-rapido').style.display = 'none';
            calcularTotales();
            document.getElementById('buscar_cedula').focus();
        }

        function mostrarFormularioRegistro(cedula) {
            // Abrir directamente el formulario de crear cliente en nueva ventana
            window.open('/clientes/create', '_blank');

            // Limpiar el campo de búsqueda
            document.getElementById('buscar_cedula').value = '';

            // Mostrar mensaje informativo
            alert('Se abrió el formulario de registro en una nueva ventana.\nDespués de registrar el cliente, vuelve aquí y búscalo nuevamente.');
        }



        function cancelarRegistro() {
            document.getElementById('formulario-registro-rapido').style.display = 'none';
            document.getElementById('buscar_cedula').value = '';
            document.getElementById('buscar_cedula').focus();
        }

        function buscarProductos() {
            const buscar = document.getElementById('buscar-producto').value.trim();

            if (!buscar || buscar.length < 2) {
                document.getElementById('productos-encontrados').innerHTML =
                    '<div class="alert alert-info"><i class="bi bi-info-circle"></i> Ingrese al menos 2 caracteres para buscar</div>';
                return;
            }

            // Mostrar loading
            document.getElementById('productos-encontrados').innerHTML =
                '<div class="alert alert-info"><i class="bi bi-hourglass-split"></i> Buscando productos...</div>';

            fetch(`/facturas/productos-disponibles?buscar=${encodeURIComponent(buscar)}`, {
                headers: { 'Accept': 'application/json' }
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Respuesta del servidor:', data);
                    if (data.success && data.data && data.data.length > 0) {
                        mostrarProductosEncontrados(data.data);
                    } else {
                        document.getElementById('productos-encontrados').innerHTML =
                            '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> No se encontraron productos con ese término</div>';
                    }
                })
                .catch(error => {
                    console.error('Error completo:', error);
                    document.getElementById('productos-encontrados').innerHTML =
                        '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> Error al buscar: ' + error.message + '</div>';
                });
        }

        // ========== BÚSQUEDA Y AGREGADO AUTOMÁTICO (Para lector de código de barras) ==========
        function buscarYAgregarAutomatico() {
            const buscar = document.getElementById('buscar-producto').value.trim();

            if (!buscar) {
                alert('Ingrese un código de barras o nombre de producto');
                return;
            }

            // Buscar producto
            fetch(`/facturas/productos-disponibles?buscar=${encodeURIComponent(buscar)}`, {
                headers: { 'Accept': 'application/json' }
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Respuesta búsqueda automática:', data);

                    if (data.success && data.data && data.data.length > 0) {
                        const producto = data.data[0]; // Tomar el primero

                        // Agregar automáticamente
                        agregarProducto(
                            producto.id_producto,
                            producto.descripcion,
                            producto.precio,
                            producto.stock
                        );

                        // Limpiar input
                        document.getElementById('buscar-producto').value = '';

                        // Mostrar notificación
                        const mensaje = `✓ ${producto.descripcion} agregado`;
                        document.getElementById('productos-encontrados').innerHTML =
                            `<div class="alert alert-success alert-dismissible fade show" role="alert">
                                                                                                                        <i class="bi bi-check-circle"></i> ${mensaje}
                                                                                                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                                                                                                    </div>`;

                        // Auto-ocultar mensaje después de 2 segundos
                        setTimeout(() => {
                            document.getElementById('productos-encontrados').innerHTML = '';
                        }, 2000);

                    } else {
                        // No encontrado - mostrar búsqueda manual
                        document.getElementById('productos-encontrados').innerHTML =
                            `<div class="alert alert-warning">
                                                                                                                        <i class="bi bi-exclamation-triangle"></i> No se encontró producto con código: <strong>${buscar}</strong>
                                                                                                                        <button type="button" class="btn btn-sm btn-primary ms-2" onclick="buscarProductos()">
                                                                                                                            Buscar manualmente
                                                                                                                        </button>
                                                                                                                    </div>`;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al buscar producto: ' + error.message);
                });
        }

        function mostrarProductosEncontrados(productos) {
            const div = document.getElementById('productos-encontrados');

            if (productos.length === 0) {
                div.innerHTML = '<div class="alert alert-warning">No se encontraron productos</div>';
                return;
            }

            div.innerHTML = productos.map(p => `
                                                                                                                                                    <div class="card mb-2">
                                                                                                                                                        <div class="card-body p-2">
                                                                                                                                                            <div class="d-flex justify-content-between align-items-center">
                                                                                                                                                                <div>
                                                                                                                                                                    <strong>${p.descripcion}</strong>
                                                                                                                                                                    <br>
                                                                                                                                                                    <small class="text-muted">
                                                                                                                                                                        Código: ${p.codigo_barras || 'N/A'} | Stock: ${p.stock} | PVP: $${parseFloat(p.precio).toFixed(2)}
                                                                                                                                                                    </small>
                                                                                                                                                                </div>
                                                                                                                                                                <button class="btn btn-sm btn-success" onclick="agregarProducto('${p.id_producto}', '${p.descripcion.replace(/'/g, "\\'")}', ${p.precio}, ${p.stock})">
                                                                                                                                                                    <i class="bi bi-plus-circle"></i> Agregar
                                                                                                                                                                </button>
                                                                                                                                                            </div>
                                                                                                                                                        </div>
                                                                                                                                                    </div>
                                                                                                                                                `).join('');
        }

        function agregarProducto(id, nombre, precio, stock) {
            // Verificar si ya existe
            const existe = productosAgregados.find(p => p.id === id);
            if (existe) {
                if (existe.cantidad < stock) {
                    existe.cantidad++;
                } else {
                    alert('No hay más stock disponible');
                    return;
                }
            } else {
                productosAgregados.push({
                    id: id,
                    nombre: nombre,
                    cantidad: 1,
                    precio: precio,
                    stock: stock
                });
            }

            actualizarTablaProductos();
            calcularTotales();
            document.getElementById('buscar-producto').value = '';
            document.getElementById('productos-encontrados').innerHTML = '';
        }

        function actualizarTablaProductos() {
            const tbody = document.getElementById('tabla-productos');

            if (productosAgregados.length === 0) {
                tbody.innerHTML = `
                                                                                                                                                        <tr>
                                                                                                                                                            <td colspan="5" class="text-center text-muted py-4">
                                                                                                                                                                <i class="bi bi-cart-x display-4 d-block mb-2"></i>
                                                                                                                                                                No hay productos agregados
                                                                                                                                                            </td>
                                                                                                                                                        </tr>
                                                                                                                                                    `;
                return;
            }

            tbody.innerHTML = productosAgregados.map((p, index) => `
                                                                                                                                                    <tr>
                                                                                                                                                        <td>${p.nombre}</td>
                                                                                                                                                        <td class="text-center">
                                                                                                                                                            <div class="input-group input-group-sm" style="width: 120px; margin: 0 auto;">
                                                                                                                                                                <button class="btn btn-outline-secondary" onclick="cambiarCantidad(${index}, -1)">-</button>
                                                                                                                                                                <input type="number" class="form-control text-center" value="${p.cantidad}" 
                                                                                                                                                                       onchange="actualizarCantidad(${index}, this.value)" min="1" max="${p.stock}">
                                                                                                                                                                <button class="btn btn-outline-secondary" onclick="cambiarCantidad(${index}, 1)">+</button>
                                                                                                                                                            </div>
                                                                                                                                                        </td>
                                                                                                                                                        <td class="text-end">$${parseFloat(p.precio).toFixed(2)}</td>
                                                                                                                                                        <td class="text-end fw-bold">$${(p.cantidad * p.precio).toFixed(2)}</td>
                                                                                                                                                        <td class="text-center">
                                                                                                                                                            <button class="btn btn-sm btn-outline-danger" onclick="eliminarProducto(${index})">
                                                                                                                                                                <i class="bi bi-trash"></i>
                                                                                                                                                            </button>
                                                                                                                                                        </td>
                                                                                                                                                    </tr>
                                                                                                                                                `).join('');
        }

        function cambiarCantidad(index, delta) {
            const producto = productosAgregados[index];
            const nuevaCantidad = producto.cantidad + delta;

            if (nuevaCantidad < 1) return;
            if (nuevaCantidad > producto.stock) {
                alert('No hay suficiente stock');
                return;
            }

            producto.cantidad = nuevaCantidad;
            actualizarTablaProductos();
            calcularTotales();
        }

        function actualizarCantidad(index, cantidad) {
            cantidad = parseInt(cantidad);
            if (cantidad < 1 || cantidad > productosAgregados[index].stock) return;

            productosAgregados[index].cantidad = cantidad;
            actualizarTablaProductos();
            calcularTotales();
        }

        function eliminarProducto(index) {
            productosAgregados.splice(index, 1);
            actualizarTablaProductos();
            calcularTotales();
        }

        function calcularTotales() {
            const subtotal = productosAgregados.reduce((sum, p) => sum + (p.cantidad * p.precio), 0);

            // Descuento por afiliación (automático)
            const descuentoAfiliado = subtotal * (porcentajeDescuentoAfiliado / 100);

            // Descuento adicional (manual)
            const descuentoAdicional = 0;

            // Descuento total
            const descuentoTotal = descuentoAfiliado + descuentoAdicional;

            // Guardar en hidden para enviar al backend
            document.getElementById('descuento_total').value = descuentoTotal.toFixed(2);

            const iva = (subtotal - descuentoTotal) * 0.15;
            const total = subtotal - descuentoTotal + iva;

            document.getElementById('resumen-subtotal').textContent = '$' + subtotal.toFixed(2);
            document.getElementById('resumen-descuento').textContent = '$' + descuentoTotal.toFixed(2);
            document.getElementById('resumen-iva').textContent = '$' + iva.toFixed(2);
            document.getElementById('resumen-total').textContent = '$' + total.toFixed(2);

            // Mostrar detalle de descuentos si hay descuento de afiliado
            if (descuentoAfiliado > 0) {
                document.getElementById('detalle-descuento').style.display = 'block';
                document.getElementById('desc-afiliado').textContent = '$' + descuentoAfiliado.toFixed(2);

            } else {
                document.getElementById('detalle-descuento').style.display = 'none';
            }

            // Calcular vuelto y validar monto
            const formaPago = document.getElementById('forma_pago').value;
            const montoInput = document.getElementById('monto_recibido');

            if (formaPago === 'EFE' && productosAgregados.length > 0) {
                const montoRecibido = parseFloat(montoInput.value) || 0;

                // Validar monto recibido vs total
                if (montoRecibido > 0 && montoRecibido < total) {
                    // Monto insuficiente - mostrar en rojo
                    montoInput.classList.add('is-invalid');
                    montoInput.style.borderColor = '#dc3545';
                    montoInput.style.backgroundColor = '#fff5f5';
                    document.getElementById('resumen-vuelto').textContent = 'INSUFICIENTE';
                    document.getElementById('resumen-vuelto').style.color = '#dc3545';
                    document.getElementById('campo-vuelto').style.display = 'block';
                } else if (montoRecibido >= total) {
                    // Monto suficiente - mostrar normal
                    montoInput.classList.remove('is-invalid');
                    montoInput.style.borderColor = '#28a745';
                    montoInput.style.backgroundColor = '#f0fff0';
                    const vuelto = montoRecibido - total;
                    document.getElementById('resumen-vuelto').textContent = '$' + vuelto.toFixed(2);
                    document.getElementById('resumen-vuelto').style.color = '#28a745';
                    document.getElementById('campo-vuelto').style.display = 'block';
                } else {
                    // Sin monto ingresado
                    montoInput.classList.remove('is-invalid');
                    montoInput.style.borderColor = '';
                    montoInput.style.backgroundColor = '';
                    document.getElementById('campo-vuelto').style.display = 'none';
                }
            } else {
                montoInput.classList.remove('is-invalid');
                montoInput.style.borderColor = '';
                montoInput.style.backgroundColor = '';
                document.getElementById('campo-vuelto').style.display = 'none';
            }
        }

        function procesarFactura() {
            if (productosAgregados.length === 0) {
                alert('Debe agregar al menos un producto');
                return;
            }

            // Validar monto recibido en efectivo
            const formaPago = document.getElementById('forma_pago').value;
            if (formaPago === 'EFE') {
                const subtotal = productosAgregados.reduce((sum, p) => sum + (p.cantidad * p.precio), 0);
                const descuentoTotal = parseFloat(document.getElementById('descuento_total').value) || 0;
                const iva = (subtotal - descuentoTotal) * 0.15;
                const total = subtotal - descuentoTotal + iva;
                const montoRecibido = parseFloat(document.getElementById('monto_recibido').value) || 0;

                if (montoRecibido < total) {
                    alert('El monto recibido ($' + montoRecibido.toFixed(2) + ') no puede ser menor al total de la factura ($' + total.toFixed(2) + ')');
                    document.getElementById('monto_recibido').focus();
                    return;
                }
            }

            const btn = document.getElementById('btn-procesar');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';

            const data = {
                tipo_factura: clienteActual ? 'CD' : 'CF',
                id_cliente: clienteActual ? clienteActual.id_cliente : null,
                forma_pago: document.getElementById('forma_pago').value,
                monto_recibido: parseFloat(document.getElementById('monto_recibido').value) || null,
                cajero: document.getElementById('cajero').value,
                descuento_total: parseFloat(document.getElementById('descuento_total').value) || 0,
                productos: productosAgregados.map(p => ({
                    id: p.id,
                    cantidad: p.cantidad,
                    precio: p.precio
                }))
            };

            fetch('{{ route("facturas.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Factura creada exitosamente!\n\nFactura: ${data.data.factura_id}\nTotal: $${data.data.total}\nVuelto: $${data.data.vuelto}`);
                        window.location.href = '{{ route("facturas.index") }}';
                    } else {
                        alert('Error: ' + data.message);
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-check-circle me-2"></i> PROCESAR FACTURA';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al procesar factura');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-check-circle me-2"></i> PROCESAR FACTURA';
                });
        }
    </script>
@endpush