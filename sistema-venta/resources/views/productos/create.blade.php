@extends('layouts.app')

@section('title', 'Nuevo Producto')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-plus-circle text-warning"></i> Nuevo Producto
                    </h3>
                </div>
                <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">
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

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">

                    <form action="{{ route('productos.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        {{-- Sección: Identificación --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-upc-scan me-1"></i> Identificación del Producto
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-12">
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>Código automático:</strong> El sistema generará automáticamente un código único para este producto (ej: P001, P002...)
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <label for="pro_descripcion" class="form-label fw-semibold">
                                        Nombre del Producto <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="pro_descripcion"
                                           id="pro_descripcion"
                                           class="form-control search-input @error('pro_descripcion') is-invalid @enderror"
                                           value="{{ old('pro_descripcion') }}"
                                           maxlength="40"
                                           placeholder="Ej: Aceite Girasol 1L"
                                           required>
                                    @error('pro_descripcion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Máximo 40 caracteres</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="id_categoria" class="form-label fw-semibold">
                                        Categoría <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_categoria"
                                            id="id_categoria"
                                            class="form-select search-input @error('id_categoria') is-invalid @enderror"
                                            required>
                                        <option value="">Sin categoría</option>
                                        @foreach($categorias as $categoria)
                                            <option value="{{ $categoria->id_categoria }}"
                                                {{ old('id_categoria') == $categoria->id_categoria ? 'selected' : '' }}>
                                                <i class="{{ $categoria->cat_icono }}"></i>
                                                {{ trim($categoria->cat_descripcion) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_categoria')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="pro_codigo_barras" class="form-label fw-semibold">
                                        Código de Barras (EAN-13) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="pro_codigo_barras"
                                           id="pro_codigo_barras"
                                           class="form-control search-input @error('pro_codigo_barras') is-invalid @enderror"
                                           value="{{ old('pro_codigo_barras') }}"
                                           maxlength="13"
                                           pattern="[0-9]{13}"
                                           title="Debe contener exactamente 13 dígitos numéricos"
                                           placeholder="7501234567890"
                                           required>
                                    @error('pro_codigo_barras')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">13 dígitos numéricos</small>
                                </div>

                                <div class="col-md-12">
                                    <label for="id_proveedor" class="form-label fw-semibold">
                                        Proveedor Principal <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_proveedor"
                                            id="id_proveedor"
                                            class="form-select search-input @error('id_proveedor') is-invalid @enderror"
                                            required>
                                        <option value="">Sin proveedor asignado</option>
                                        @if(isset($proveedores))
                                            @foreach($proveedores as $proveedor)
                                                <option value="{{ $proveedor->id_proveedor }}"
                                                    {{ old('id_proveedor') == $proveedor->id_proveedor ? 'selected' : '' }}>
                                                    {{ trim($proveedor->proveedor ?? $proveedor->prv_nombre ?? '') }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('id_proveedor')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Imagen --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-image me-1"></i> Imagen del Producto
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label for="pro_imagen" class="form-label fw-semibold">
                                        Cargar Imagen <span class="text-danger">*</span>
                                    </label>
                                    <input type="file"
                                           name="pro_imagen"
                                           id="pro_imagen"
                                           class="form-control search-input @error('pro_imagen') is-invalid @enderror"
                                           accept="image/jpeg,image/png,image/jpg,image/gif"
                                           onchange="previewImage(this)"
                                           required>
                                    @error('pro_imagen')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Formatos: JPG, PNG, GIF. Máximo 2MB</small>
                                </div>

                                <div class="col-md-12 text-center">
                                    <div id="imagePreview" class="d-none">
                                        <img id="previewImg" src="" alt="Vista previa" class="img-thumbnail" style="max-height: 200px;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Unidades de Medida --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-rulers me-1"></i> Unidades de Medida
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="pro_um_compra" class="form-label fw-semibold">
                                        Unidad de Compra <span class="text-danger">*</span>
                                    </label>
                                    <select name="pro_um_compra"
                                            id="pro_um_compra"
                                            class="form-select search-input @error('pro_um_compra') is-invalid @enderror"
                                            required>
                                        <option value="">Seleccione...</option>
                                        @foreach($unidadesMedida as $unidad)
                                            <option value="{{ $unidad->id_unidad_medida }}"
                                                {{ old('pro_um_compra') == $unidad->id_unidad_medida ? 'selected' : '' }}>
                                                {{ trim($unidad->id_unidad_medida) }} - {{ trim($unidad->um_descripcion) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('pro_um_compra')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="pro_um_venta" class="form-label fw-semibold">
                                        Unidad de Venta <span class="text-danger">*</span>
                                    </label>
                                    <select name="pro_um_venta"
                                            id="pro_um_venta"
                                            class="form-select search-input @error('pro_um_venta') is-invalid @enderror"
                                            required>
                                        <option value="">Seleccione...</option>
                                        @foreach($unidadesMedida as $unidad)
                                            <option value="{{ $unidad->id_unidad_medida }}"
                                                {{ old('pro_um_venta') == $unidad->id_unidad_medida ? 'selected' : '' }}>
                                                {{ trim($unidad->id_unidad_medida) }} - {{ trim($unidad->um_descripcion) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('pro_um_venta')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Precios --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-currency-dollar me-1"></i> Información de Precios
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label for="pro_valor_compra" class="form-label fw-semibold">
                                        Valor de Compra <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number"
                                               name="pro_valor_compra"
                                               id="pro_valor_compra"
                                               class="form-control search-input @error('pro_valor_compra') is-invalid @enderror"
                                               value="{{ old('pro_valor_compra') }}"
                                               step="0.01"
                                               min="0"
                                               max="99999.99"
                                               placeholder="0.00"
                                               required>
                                        @error('pro_valor_compra')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <label for="pro_precio_venta" class="form-label fw-semibold">
                                        Precio de Venta <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number"
                                               name="pro_precio_venta"
                                               id="pro_precio_venta"
                                               class="form-control search-input @error('pro_precio_venta') is-invalid @enderror"
                                               value="{{ old('pro_precio_venta') }}"
                                               step="0.01"
                                               min="0"
                                               max="99999.99"
                                               placeholder="0.00"
                                               required>
                                        @error('pro_precio_venta')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <label for="pro_saldo_inicial" class="form-label fw-semibold">
                                        Stock Inicial <span class="text-danger">*</span>
                                    </label>
                                    <input type="number"
                                           name="pro_saldo_inicial"
                                           id="pro_saldo_inicial"
                                           class="form-control search-input @error('pro_saldo_inicial') is-invalid @enderror"
                                           value="{{ old('pro_saldo_inicial', 0) }}"
                                           min="0"
                                           placeholder="0"
                                           required>
                                    @error('pro_saldo_inicial')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label for="id_bodega" class="form-label fw-semibold">
                                        Bodega para Stock <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_bodega"
                                            id="id_bodega"
                                            class="form-select search-input @error('id_bodega') is-invalid @enderror"
                                            required>
                                        @if(isset($bodegas))
                                            @foreach($bodegas as $bodega)
                                                <option value="{{ $bodega->id_bodega }}"
                                                    {{ old('id_bodega', 'BOD0001') == $bodega->id_bodega ? 'selected' : '' }}>
                                                    {{ trim($bodega->bod_descripcion) }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('id_bodega')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Donde se guardará el stock</small>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3 d-none" id="alertMargen">
                                <strong>Margen de ganancia:</strong> <span id="margenGanancia">0%</span>
                            </div>
                        </div>

                        {{-- Sección: Control de Inventario --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-boxes me-1"></i> Control de Inventario
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="pro_stock_minimo" class="form-label fw-semibold">
                                        Stock Mínimo <span class="text-danger">*</span>
                                    </label>
                                    <input type="number"
                                           name="pro_stock_minimo"
                                           id="pro_stock_minimo"
                                           class="form-control search-input @error('pro_stock_minimo') is-invalid @enderror"
                                           value="{{ old('pro_stock_minimo', 0) }}"
                                           min="0"
                                           placeholder="0"
                                           required>
                                    @error('pro_stock_minimo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Alerta de reorden</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="pro_stock_maximo" class="form-label fw-semibold">
                                        Stock Máximo <span class="text-danger">*</span>
                                    </label>
                                    <input type="number"
                                           name="pro_stock_maximo"
                                           id="pro_stock_maximo"
                                           class="form-control search-input @error('pro_stock_maximo') is-invalid @enderror"
                                           value="{{ old('pro_stock_maximo', 0) }}"
                                           min="0"
                                           placeholder="0"
                                           required>
                                    @error('pro_stock_maximo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Límite máximo</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="pro_fecha_vencimiento" class="form-label fw-semibold">
                                        Fecha de Vencimiento <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="pro_fecha_vencimiento"
                                           id="pro_fecha_vencimiento"
                                           class="form-control search-input @error('pro_fecha_vencimiento') is-invalid @enderror"
                                           value="{{ old('pro_fecha_vencimiento') }}"
                                           required>
                                    @error('pro_fecha_vencimiento')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Para perecederos</small>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning fw-semibold">
                                <i class="bi bi-save"></i> Guardar Producto
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

    @push('scripts')
        <script>
            function previewImage(input) {
                const preview = document.getElementById('imagePreview');
                const previewImg = document.getElementById('previewImg');

                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        preview.classList.remove('d-none');
                    };
                    reader.readAsDataURL(input.files[0]);
                } else {
                    preview.classList.add('d-none');
                }
            }

            document.addEventListener('DOMContentLoaded', function() {
                const valorCompra = document.getElementById('pro_valor_compra');
                const precioVenta = document.getElementById('pro_precio_venta');
                const alertMargen = document.getElementById('alertMargen');
                const margenGanancia = document.getElementById('margenGanancia');

                function calcularMargen() {
                    const compra = parseFloat(valorCompra.value) || 0;
                    const venta = parseFloat(precioVenta.value) || 0;

                    if (compra > 0 && venta > 0) {
                        const margen = ((venta - compra) / compra * 100).toFixed(2);
                        margenGanancia.textContent = margen + '%';
                        alertMargen.classList.remove('d-none');

                        if (margen < 10) {
                            alertMargen.className = 'alert alert-warning mt-3';
                        } else if (margen < 30) {
                            alertMargen.className = 'alert alert-info mt-3';
                        } else {
                            alertMargen.className = 'alert alert-success mt-3';
                        }
                    } else {
                        alertMargen.classList.add('d-none');
                    }
                }

                valorCompra.addEventListener('input', calcularMargen);
                precioVenta.addEventListener('input', calcularMargen);
            });

            // Toggle campo de porcentaje de oferta
            function toggleOferta() {
                const checkbox = document.getElementById('pro_en_oferta');
                const campoOferta = document.getElementById('campo-porcentaje-oferta');
                
                if (checkbox.checked) {
                    campoOferta.style.display = 'block';
                } else {
                    campoOferta.style.display = 'none';
                    document.getElementById('pro_porcentaje_oferta').value = 0;
                }
            }

            // Inicializar al cargar
            if (document.getElementById('pro_en_oferta').checked) {
                toggleOferta();
            }
        </script>
    @endpush
@endsection
