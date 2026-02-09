@extends('layouts.app')

@section('title', 'Editar Cliente')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-pencil-square text-warning"></i> Editar Cliente
                    </h3>
                    <p class="text-muted mb-0">RF3.2: Actualizar cliente {{ $cliente->id_cliente }}</p>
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

            <div class="alert alert-secondary d-flex align-items-center mb-3">
                <i class="bi bi-info-circle-fill me-2"></i>
                <div>
                    <strong>Código:</strong> {{ $cliente->id_cliente }}
                    <span class="ms-3">
                        <strong>Estado:</strong>
                        @if($cliente->estado_cli == 'ACT')
                            <span class="badge bg-success">Activo</span>
                        @elseif($cliente->estado_cli == 'INA')
                            <span class="badge bg-secondary">Inactivo</span>
                        @else
                            <span class="badge bg-warning">Suspendido</span>
                        @endif
                    </span>
                </div>
            </div>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">

                    <form action="{{ route('clientes.update', $cliente->id_cliente) }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- Sección: Identificación --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-card-text me-1"></i> Identificación
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label for="cli_nombre" class="form-label fw-semibold">
                                        Nombre / Razón Social <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cli_nombre"
                                           id="cli_nombre"
                                           class="form-control search-input @error('cli_nombre') is-invalid @enderror"
                                           value="{{ old('cli_nombre', $cliente->cli_nombre) }}"
                                           maxlength="40"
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
                                           value="{{ old('cli_ruc_ced', $cliente->cli_ruc_ced) }}"
                                           maxlength="13"
                                           required>
                                    @error('cli_ruc_ced')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">No se puede modificar</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_sexo" class="form-label fw-semibold">
                                        Sexo
                                    </label>
                                    <select name="cli_sexo"
                                            id="cli_sexo"
                                            class="form-select search-input @error('cli_sexo') is-invalid @enderror">
                                        <option value="">Seleccione...</option>
                                        <option value="M" {{ old('cli_sexo', $cliente->cli_sexo) == 'M' ? 'selected' : '' }}>Masculino</option>
                                        <option value="F" {{ old('cli_sexo', $cliente->cli_sexo) == 'F' ? 'selected' : '' }}>Femenino</option>
                                        <option value="O" {{ old('cli_sexo', $cliente->cli_sexo) == 'O' ? 'selected' : '' }}>Otro</option>
                                    </select>
                                    @error('cli_sexo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_fecha_nacimiento" class="form-label fw-semibold">
                                        Fecha de Nacimiento
                                    </label>
                                    <input type="date"
                                           name="cli_fecha_nacimiento"
                                           id="cli_fecha_nacimiento"
                                           class="form-control search-input @error('cli_fecha_nacimiento') is-invalid @enderror"
                                           value="{{ old('cli_fecha_nacimiento', $cliente->cli_fecha_nacimiento) }}"
                                           max="{{ date('Y-m-d') }}">
                                    @error('cli_fecha_nacimiento')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Opcional</small>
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
                                    <label for="cli_telefono" class="form-label fw-semibold">Teléfono</label>
                                    <input type="text"
                                           name="cli_telefono"
                                           id="cli_telefono"
                                           class="form-control search-input"
                                           value="{{ old('cli_telefono', trim($cliente->cli_telefono ?? '')) }}"
                                           maxlength="10">
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_celular" class="form-label fw-semibold">Celular</label>
                                    <input type="text"
                                           name="cli_celular"
                                           id="cli_celular"
                                           class="form-control search-input"
                                           value="{{ old('cli_celular', trim($cliente->cli_celular ?? '')) }}"
                                           maxlength="10">
                                </div>

                                <div class="col-md-4">
                                    <label for="cli_email" class="form-label fw-semibold">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           name="cli_email"
                                           id="cli_email"
                                           class="form-control search-input @error('cli_email') is-invalid @enderror"
                                           value="{{ old('cli_email', $cliente->cli_email) }}"
                                           maxlength="60"
                                           required>
                                    @error('cli_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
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
                                               {{ old('cli_afiliado', $cliente->cli_afiliado) ? 'checked' : '' }}
                                               onchange="toggleDescuento()">
                                        <label class="form-check-label fw-semibold" for="cli_afiliado">
                                            Cliente Afiliado
                                        </label>
                                    </div>
                                    <small class="text-muted">Clientes afiliados reciben descuentos especiales</small>
                                </div>

                                <div class="col-md-6" id="campo-descuento" style="display: {{ old('cli_afiliado', $cliente->cli_afiliado) ? 'block' : 'none' }};">
                                    <label for="cli_porcentaje_descuento" class="form-label fw-semibold">
                                        Porcentaje de Descuento
                                    </label>
                                    <div class="input-group">
                                        <input type="number"
                                               name="cli_porcentaje_descuento"
                                               id="cli_porcentaje_descuento"
                                               class="form-control search-input @error('cli_porcentaje_descuento') is-invalid @enderror"
                                               value="{{ old('cli_porcentaje_descuento', $cliente->cli_porcentaje_descuento ?? 0) }}"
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

                        {{-- Sección: Ubicación CON MAPA --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-geo-alt me-1"></i> Ubicación
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="id_ciudad" class="form-label fw-semibold">Ciudad</label>
                                    <select name="id_ciudad" id="id_ciudad" class="form-select search-input">
                                        <option value="">Seleccione una ciudad...</option>
                                        @foreach($ciudades as $ciudad)
                                            <option value="{{ $ciudad->id_ciudad }}"
                                                {{ old('id_ciudad', $cliente->id_ciudad) == $ciudad->id_ciudad ? 'selected' : '' }}>
                                                {{ trim($ciudad->ciu_descripcion) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="cli_direccion" class="form-label fw-semibold">Dirección</label>
                                    <input type="text"
                                           name="cli_direccion"
                                           id="cli_direccion"
                                           class="form-control search-input"
                                           value="{{ old('cli_direccion', trim($cliente->cli_direccion ?? '')) }}"
                                           maxlength="100">
                                </div>

                                {{-- Mapa Interactivo --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold">
                                        <i class="bi bi-pin-map-fill text-danger"></i> Ubicación GPS
                                    </label>
                                    <div class="alert alert-info">
                                        <small><i class="bi bi-info-circle me-1"></i> Haga clic en el mapa para actualizar la ubicación</small>
                                    </div>
                                    <div id="map" style="height: 400px; border-radius: 10px; border: 2px solid #ddd;"></div>
                                    <input type="hidden" name="latitud" id="latitud" value="{{ old('latitud', $cliente->coordenadas['lat'] ?? '') }}">
                                    <input type="hidden" name="longitud" id="longitud" value="{{ old('longitud', $cliente->coordenadas['lng'] ?? '') }}">
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="bi bi-crosshair"></i> Coordenadas:
                                            <span id="coord-display">
                                                @if($cliente->coordenadas)
                                                    {{ number_format($cliente->coordenadas['lat'], 6) }}, {{ number_format($cliente->coordenadas['lng'], 6) }}
                                                @else
                                                    No seleccionadas
                                                @endif
                                            </span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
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
@endsection

@push('scripts')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Coordenadas guardadas o por defecto (Quito)
            const savedLat = parseFloat(document.getElementById('latitud').value) || -0.1807;
            const savedLng = parseFloat(document.getElementById('longitud').value) || -78.4678;

            const map = L.map('map').setView([savedLat, savedLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);

            let marker = L.marker([savedLat, savedLng]).addTo(map);

            map.on('click', function(e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;

                if (marker) {
                    map.removeLayer(marker);
                }

                marker = L.marker([lat, lng]).addTo(map);
                document.getElementById('latitud').value = lat;
                document.getElementById('longitud').value = lng;
                document.getElementById('coord-display').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            });

            // Validaciones
            document.getElementById('cli_ruc_ced').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            document.getElementById('cli_telefono').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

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
        });
    </script>
@endpush
