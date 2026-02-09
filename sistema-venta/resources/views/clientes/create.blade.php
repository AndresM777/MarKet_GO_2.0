@extends('layouts.app')

@section('title', 'Nuevo Cliente')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-plus-circle text-warning"></i> Nuevo Cliente
                    </h3>
                    <p class="text-muted mb-0">RF3.1: Registro de nuevo cliente</p>
                </div>
                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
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

                    <form action="{{ route('clientes.store') }}" method="POST" id="formCliente">
                        @csrf

                        {{-- Sección: Identificación --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-card-text me-1"></i> Identificación
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-12">
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>Código automático:</strong> El sistema generará un código único (ej: CLI0001)
                                    </div>
                                </div>

                                <div class="col-md-8">
                                    <label for="cli_nombre" class="form-label fw-semibold">
                                        Nombre / Razón Social <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cli_nombre"
                                           id="cli_nombre"
                                           class="form-control search-input @error('cli_nombre') is-invalid @enderror"
                                           value="{{ old('cli_nombre') }}"
                                           maxlength="40"
                                           placeholder="Nombre del cliente"
                                           required>
                                    @error('cli_nombre')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_ruc_ced" class="form-label fw-semibold">
                                        RUC / Cédula <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cli_ruc_ced"
                                           id="cli_ruc_ced"
                                           class="form-control search-input @error('cli_ruc_ced') is-invalid @enderror"
                                           value="{{ old('cli_ruc_ced') }}"
                                           maxlength="13"
                                           placeholder="1234567890 o 1234567890001"
                                           required>
                                    @error('cli_ruc_ced')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">10 dígitos (Cédula) o 13 dígitos (RUC)</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_sexo" class="form-label fw-semibold">
                                        Sexo <span class="text-danger">*</span>
                                    </label>
                                    <select name="cli_sexo"
                                            id="cli_sexo"
                                            class="form-select search-input @error('cli_sexo') is-invalid @enderror"
                                            required>
                                        <option value="">Seleccione...</option>
                                        <option value="M" {{ old('cli_sexo') == 'M' ? 'selected' : '' }}>Masculino</option>
                                        <option value="F" {{ old('cli_sexo') == 'F' ? 'selected' : '' }}>Femenino</option>
                                        <option value="O" {{ old('cli_sexo') == 'O' ? 'selected' : '' }}>Otro</option>
                                    </select>
                                    @error('cli_sexo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_fecha_nacimiento" class="form-label fw-semibold">
                                        Fecha de Nacimiento <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="cli_fecha_nacimiento"
                                           id="cli_fecha_nacimiento"
                                           class="form-control search-input @error('cli_fecha_nacimiento') is-invalid @enderror"
                                           value="{{ old('cli_fecha_nacimiento') }}"
                                           max="{{ date('Y-m-d') }}"
                                           required>
                                    @error('cli_fecha_nacimiento')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Contacto --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-telephone me-1"></i> Información de Contacto
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="cli_telefono" class="form-label fw-semibold">
                                        Teléfono <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cli_telefono"
                                           id="cli_telefono"
                                           class="form-control search-input @error('cli_telefono') is-invalid @enderror"
                                           value="{{ old('cli_telefono') }}"
                                           maxlength="10"
                                           pattern="[0-9]{10}"
                                           title="Debe contener exactamente 10 dígitos numéricos"
                                           placeholder="0234567890"
                                           required>
                                    @error('cli_telefono')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">10 dígitos</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_celular" class="form-label fw-semibold">
                                        Celular <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cli_celular"
                                           id="cli_celular"
                                           class="form-control search-input @error('cli_celular') is-invalid @enderror"
                                           value="{{ old('cli_celular') }}"
                                           maxlength="10"
                                           pattern="[0-9]{10}"
                                           title="Debe contener exactamente 10 dígitos numéricos"
                                           placeholder="0987654321"
                                           required>
                                    @error('cli_celular')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">10 dígitos</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_email" class="form-label fw-semibold">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           name="cli_email"
                                           id="cli_email"
                                           class="form-control search-input @error('cli_email') is-invalid @enderror"
                                           value="{{ old('cli_email') }}"
                                           maxlength="60"
                                           placeholder="cliente@ejemplo.com"
                                           required>
                                    @error('cli_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Ubicación --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-geo-alt me-1"></i> Ubicación
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="id_ciudad" class="form-label fw-semibold">
                                        Ciudad <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_ciudad"
                                            id="id_ciudad"
                                            class="form-select search-input @error('id_ciudad') is-invalid @enderror"
                                            required>
                                        <option value="">Seleccione una ciudad...</option>
                                        @foreach($ciudades as $ciudad)
                                            <option value="{{ $ciudad->id_ciudad }}"
                                                {{ old('id_ciudad') == $ciudad->id_ciudad ? 'selected' : '' }}>
                                                {{ trim($ciudad->ciu_descripcion) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_ciudad')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="cli_direccion" class="form-label fw-semibold">
                                        Dirección <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cli_direccion"
                                           id="cli_direccion"
                                           class="form-control search-input @error('cli_direccion') is-invalid @enderror"
                                           value="{{ old('cli_direccion') }}"
                                           maxlength="60"
                                           placeholder="Calle principal y secundaria"
                                           required>
                                    @error('cli_direccion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Mapa Interactivo --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold">
                                        <i class="bi bi-pin-map-fill text-danger"></i> Ubicación GPS (Opcional)
                                    </label>
                                    <div class="alert alert-info">
                                        <small><i class="bi bi-info-circle me-1"></i> Haga clic en el mapa para marcar la ubicación del cliente</small>
                                    </div>
                                    <div id="map" style="height: 400px; border-radius: 10px; border: 2px solid #ddd;"></div>
                                    <input type="hidden" name="latitud" id="latitud" value="{{ old('latitud') }}">
                                    <input type="hidden" name="longitud" id="longitud" value="{{ old('longitud') }}">
                                    <div class="mt-2" id="coordenadas-info">
                                        <small class="text-muted">
                                            <i class="bi bi-crosshair"></i> Coordenadas:
                                            <span id="coord-display">No seleccionadas</span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Afiliación y Descuentos --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-star me-1"></i> Afiliación y Descuentos
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-2">
                                        <input type="checkbox"
                                               name="cli_afiliado"
                                               id="cli_afiliado"
                                               class="form-check-input"
                                               value="1"
                                               {{ old('cli_afiliado') ? 'checked' : '' }}
                                               onchange="toggleDescuento()">
                                        <label class="form-check-label fw-semibold" for="cli_afiliado">
                                            Cliente Afiliado
                                        </label>
                                    </div>
                                    <small class="text-muted">Clientes afiliados reciben descuentos especiales</small>
                                </div>

                                <div class="col-md-6" id="campo-descuento" style="display: none;">
                                    <label for="cli_porcentaje_descuento" class="form-label fw-semibold">
                                        Porcentaje de Descuento
                                    </label>
                                    <div class="input-group">
                                        <input type="number"
                                               name="cli_porcentaje_descuento"
                                               id="cli_porcentaje_descuento"
                                               class="form-control search-input @error('cli_porcentaje_descuento') is-invalid @enderror"
                                               value="{{ old('cli_porcentaje_descuento', 0) }}"
                                               min="0"
                                               max="100"
                                               step="0.01"
                                               placeholder="0.00">
                                        <span class="input-group-text">%</span>
                                        @error('cli_porcentaje_descuento')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted">Entre 0 y 100%</small>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning fw-semibold">
                                <i class="bi bi-save"></i> Guardar Cliente
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    {{-- Leaflet CSS y JS --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Coordenadas por defecto: Quito, Ecuador
            const defaultLat = -0.1807;
            const defaultLng = -78.4678;

            // Inicializar mapa
            const map = L.map('map').setView([defaultLat, defaultLng], 13);

            // Agregar capa de OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);

            let marker = null;

            // Si hay coordenadas antiguas (old), mostrarlas
            const oldLat = document.getElementById('latitud').value;
            const oldLng = document.getElementById('longitud').value;
            if (oldLat && oldLng) {
                const lat = parseFloat(oldLat);
                const lng = parseFloat(oldLng);
                marker = L.marker([lat, lng]).addTo(map);
                map.setView([lat, lng], 15);
                document.getElementById('coord-display').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }

            // Click en el mapa para colocar marcador
            map.on('click', function(e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;

                // Remover marcador anterior
                if (marker) {
                    map.removeLayer(marker);
                }

                // Agregar nuevo marcador
                marker = L.marker([lat, lng]).addTo(map);

                // Guardar en inputs hidden
                document.getElementById('latitud').value = lat;
                document.getElementById('longitud').value = lng;

                // Mostrar coordenadas
                document.getElementById('coord-display').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            });

            // Validación de RUC/Cédula (solo números)
            document.getElementById('cli_ruc_ced').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            // Validación de teléfono
            document.getElementById('cli_telefono').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            // Validación de celular
            document.getElementById('cli_celular').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            // Toggle campo de descuento
            function toggleDescuento() {
                const checkbox = document.getElementById('cli_afiliado');
                const campoDescuento = document.getElementById('campo-descuento');
                
                if (checkbox.checked) {
                    campoDescuento.style.display = 'block';
                } else {
                    campoDescuento.style.display = 'none';
                    document.getElementById('cli_porcentaje_descuento').value = 0;
                }
            }

            // Hacer función global
            window.toggleDescuento = toggleDescuento;

            // Inicializar al cargar
            if (document.getElementById('cli_afiliado').checked) {
                toggleDescuento();
            }
        });
    </script>
@endpush
