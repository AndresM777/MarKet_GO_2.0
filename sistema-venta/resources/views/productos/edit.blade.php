@extends('layouts.app')

@section('title', 'Editar Producto')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-pencil-square text-warning"></i> Editar Producto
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

                    <form action="{{ route('productos.update', $producto->id_producto) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-upc-scan me-1"></i> Identificación
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Código</label>
                                    <input type="text" class="form-control search-input"
                                           value="{{ $producto->id_producto }}" disabled>
                                    <small class="text-muted">No modificable</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="pro_descripcion" class="form-label fw-semibold">
                                        Descripción <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="pro_descripcion" id="pro_descripcion"
                                           class="form-control search-input @error('pro_descripcion') is-invalid @enderror"
                                           value="{{ old('pro_descripcion', $producto->pro_descripcion) }}"
                                           maxlength="40" required>
                                    @error('pro_descripcion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="id_categoria" class="form-label fw-semibold">
                                        Categoría
                                    </label>
                                    <select name="id_categoria" id="id_categoria"
                                            class="form-select search-input @error('id_categoria') is-invalid @enderror">
                                        <option value="">Sin categoría</option>
                                        @foreach($categorias as $categoria)
                                            <option value="{{ $categoria->id_categoria }}"
                                                {{ old('id_categoria', $producto->id_categoria) == $categoria->id_categoria ? 'selected' : '' }}>
                                                {{ $categoria->cat_descripcion }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_categoria')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-12">
                                    <label for="id_proveedor" class="form-label fw-semibold">
                                        Proveedor Principal
                                    </label>
                                    <select name="id_proveedor"
                                            id="id_proveedor"
                                            class="form-select search-input @error('id_proveedor') is-invalid @enderror">
                                        <option value="">Sin proveedor asignado</option>
                                        @if(isset($proveedores))
                                            @foreach($proveedores as $proveedor)
                                                <option value="{{ $proveedor->id_proveedor }}"
                                                    {{ old('id_proveedor', $producto->id_proveedor) == $proveedor->id_proveedor ? 'selected' : '' }}>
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
                                        {{ $producto->pro_imagen ? 'Cambiar Imagen' : 'Cargar Imagen' }}
                                    </label>
                                    <input type="file"
                                           name="pro_imagen"
                                           id="pro_imagen"
                                           class="form-control search-input @error('pro_imagen') is-invalid @enderror"
                                           accept="image/jpeg,image/png,image/jpg,image/gif"
                                           onchange="previewImage(this)">
                                    @error('pro_imagen')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Formatos: JPG, PNG, GIF. Máximo 2MB</small>
                                </div>

                                <div class="col-md-12 text-center">
                                    <div id="imagePreview" class="{{ $producto->pro_imagen ? '' : 'd-none' }}">
                                        @if($producto->pro_imagen)
                                            <p class="mb-1 text-muted small">Imagen Actual:</p>
                                            <img id="previewImg" src="{{ asset('assets/img/productos/' . $producto->pro_imagen) }}" 
                                                 alt="Vista previa" class="img-thumbnail" style="max-height: 200px;">
                                        @else
                                            <img id="previewImg" src="" alt="Vista previa" class="img-thumbnail" style="max-height: 200px;">
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-rulers me-1"></i> Unidades de Medida
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="pro_um_compra" class="form-label fw-semibold">
                                        Unidad de Compra <span class="text-danger">*</span>
                                    </label>
                                    <select name="pro_um_compra" id="pro_um_compra"
                                            class="form-select search-input @error('pro_um_compra') is-invalid @enderror" required>
                                        @foreach($unidadesMedida as $unidad)
                                            <option value="{{ $unidad->id_unidad_medida }}"
                                                {{ old('pro_um_compra', $producto->pro_um_compra) == $unidad->id_unidad_medida ? 'selected' : '' }}>
                                                {{ $unidad->id_unidad_medida }} - {{ $unidad->um_descripcion }}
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
                                    <select name="pro_um_venta" id="pro_um_venta"
                                            class="form-select search-input @error('pro_um_venta') is-invalid @enderror" required>
                                        @foreach($unidadesMedida as $unidad)
                                            <option value="{{ $unidad->id_unidad_medida }}"
                                                {{ old('pro_um_venta', $producto->pro_um_venta) == $unidad->id_unidad_medida ? 'selected' : '' }}>
                                                {{ $unidad->id_unidad_medida }} - {{ $unidad->um_descripcion }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('pro_um_venta')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-currency-dollar me-1"></i> Precios
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="pro_valor_compra" class="form-label fw-semibold">
                                        Valor de Compra <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" name="pro_valor_compra" id="pro_valor_compra"
                                               class="form-control search-input @error('pro_valor_compra') is-invalid @enderror"
                                               value="{{ old('pro_valor_compra', $producto->pro_valor_compra) }}"
                                               step="0.01" min="0" required>
                                        @error('pro_valor_compra')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="pro_precio_venta" class="form-label fw-semibold">
                                        Precio de Venta <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" name="pro_precio_venta" id="pro_precio_venta"
                                               class="form-control search-input @error('pro_precio_venta') is-invalid @enderror"
                                               value="{{ old('pro_precio_venta', $producto->pro_precio_venta) }}"
                                               step="0.01" min="0" required>
                                        @error('pro_precio_venta')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3" id="alertMargen">
                                <strong>Margen de ganancia:</strong> <span id="margenGanancia">0%</span>
                            </div>
                        </div>

                        {{-- Sección: Ofertas --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-danger border-bottom pb-2 mb-3">
                                <i class="bi bi-tag-fill me-1"></i> Ofertas y Descuentos
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-2">
                                        <input type="checkbox"
                                               name="pro_en_oferta"
                                               id="pro_en_oferta"
                                               class="form-check-input"
                                               value="1"
                                               {{ old('pro_en_oferta', $producto->pro_en_oferta ?? false) ? 'checked' : '' }}
                                               onchange="toggleOferta()">
                                        <label class="form-check-label fw-semibold" for="pro_en_oferta">
                                            <i class="bi bi-percent text-danger"></i> Producto en Oferta
                                        </label>
                                    </div>
                                    <small class="text-muted">Activar para aplicar descuento especial</small>
                                </div>

                                <div class="col-md-6" id="campo-oferta" style="display: none;">
                                    <label for="pro_porcentaje_oferta" class="form-label fw-semibold">
                                        Porcentaje de Descuento
                                    </label>
                                    <div class="input-group">
                                        <input type="number"
                                               name="pro_porcentaje_oferta"
                                               id="pro_porcentaje_oferta"
                                               class="form-control search-input @error('pro_porcentaje_oferta') is-invalid @enderror"
                                               value="{{ old('pro_porcentaje_oferta', $producto->pro_porcentaje_oferta ?? 0) }}"
                                               min="0"
                                               max="100"
                                               step="0.01"
                                               placeholder="0.00"
                                               onchange="calcularPrecioOferta()">
                                        <span class="input-group-text">%</span>
                                        @error('pro_porcentaje_oferta')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted">Entre 0 y 100%</small>
                                </div>
                            </div>

                            <div class="alert alert-danger mt-3" id="alertOferta" style="display: none;">
                                <i class="bi bi-tag-fill me-1"></i>
                                <strong>Precio en Oferta:</strong> $<span id="precioOferta">0.00</span>
                                <span class="text-decoration-line-through text-muted ms-2">$<span id="precioOriginal">0.00</span></span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-box-seam me-1"></i> Inventario por Bodega (Solo lectura)
                            </h6>

                            @forelse($stockBodegas as $stock)
                                <div class="card mb-3 border-0 bg-light">
                                    <div class="card-body py-2">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="badge bg-info me-2">{{ $stock->id_bodega }}</span>
                                            <strong>{{ $stock->bodega ?? 'Bodega' }}</strong>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col">
                                                <small class="text-muted d-block">Saldo Inicial</small>
                                                <span class="fw-bold">{{ $stock->saldo_inicial ?? 0 }}</span>
                                            </div>
                                            <div class="col">
                                                <small class="text-muted d-block">Ingresos</small>
                                                <span class="fw-bold text-success">+{{ $stock->ingresos ?? 0 }}</span>
                                            </div>
                                            <div class="col">
                                                <small class="text-muted d-block">Egresos</small>
                                                <span class="fw-bold text-danger">-{{ abs($stock->egresos ?? 0) }}</span>
                                            </div>
                                            <div class="col">
                                                <small class="text-muted d-block">Ajustes</small>
                                                <span class="fw-bold text-warning">{{ ($stock->ajustes ?? 0) >= 0 ? '+' : '' }}{{ $stock->ajustes ?? 0 }}</span>
                                            </div>
                                            <div class="col">
                                                <small class="text-muted d-block">Stock Actual</small>
                                                <span class="fw-bold {{ ($stock->saldo_final ?? 0) < 10 ? 'text-danger' : 'text-success' }}" style="font-size: 1.2em;">
                                                    {{ $stock->saldo_final ?? 0 }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Este producto no tiene stock asignado en ninguna bodega.
                                </div>
                            @endforelse

                            @if($stockBodegas->count() > 0)
                                <div class="alert alert-success mt-2 mb-0">
                                    <strong><i class="bi bi-calculator me-2"></i>Stock Total:</strong>
                                    <span class="fs-5 fw-bold">{{ $stockBodegas->sum('saldo_final') }}</span> unidades
                                </div>
                            @endif
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning fw-semibold">
                                <i class="bi bi-save"></i> Guardar Cambios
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
                    // Si no hay archivo seleccionado, no ocultamos si ya hay imagen (manejado por blade)
                    // Solo si no habia imagen previa
                    if (!previewImg.src || previewImg.src === window.location.href) { 
                       preview.classList.add('d-none');
                    }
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

                        if (margen < 10) {
                            alertMargen.className = 'alert alert-warning mt-3';
                        } else if (margen < 30) {
                            alertMargen.className = 'alert alert-info mt-3';
                        } else {
                            alertMargen.className = 'alert alert-success mt-3';
                        }
                    }
                    
                    // También recalcular precio de oferta
                    calcularPrecioOferta();
                }

                calcularMargen();
                valorCompra.addEventListener('input', calcularMargen);
                precioVenta.addEventListener('input', calcularMargen);
                
                // Inicializar campos de oferta
                toggleOferta();
            });
            
            // Toggle mostrar/ocultar campo de porcentaje
            function toggleOferta() {
                const checkbox = document.getElementById('pro_en_oferta');
                const campoOferta = document.getElementById('campo-oferta');
                const alertOferta = document.getElementById('alertOferta');
                
                if (checkbox.checked) {
                    campoOferta.style.display = 'block';
                    calcularPrecioOferta();
                } else {
                    campoOferta.style.display = 'none';
                    alertOferta.style.display = 'none';
                    document.getElementById('pro_porcentaje_oferta').value = 0;
                }
            }
            
            // Calcular precio con descuento
            function calcularPrecioOferta() {
                const checkbox = document.getElementById('pro_en_oferta');
                const porcentaje = parseFloat(document.getElementById('pro_porcentaje_oferta').value) || 0;
                const precioVenta = parseFloat(document.getElementById('pro_precio_venta').value) || 0;
                const alertOferta = document.getElementById('alertOferta');
                
                if (checkbox.checked && porcentaje > 0 && precioVenta > 0) {
                    const descuento = precioVenta * (porcentaje / 100);
                    const precioOferta = precioVenta - descuento;
                    
                    document.getElementById('precioOferta').textContent = precioOferta.toFixed(2);
                    document.getElementById('precioOriginal').textContent = precioVenta.toFixed(2);
                    alertOferta.style.display = 'block';
                } else {
                    alertOferta.style.display = 'none';
                }
            }
        </script>
    @endpush
@endsection
