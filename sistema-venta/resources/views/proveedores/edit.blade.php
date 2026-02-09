@extends('layouts.app')

@section('title', 'Editar Proveedor')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-pencil-square text-warning"></i> Editar Proveedor
                    </h3>
                </div>
                <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">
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
                    <strong>Código:</strong> {{ $proveedor->id_proveedor }}
                    <span class="ms-3">
                        <strong>Estado:</strong>
                        @if($proveedor->estado_prv == 'ACT')
                            <span class="badge bg-success">Activo</span>
                        @elseif($proveedor->estado_prv == 'INA')
                            <span class="badge bg-secondary">Inactivo</span>
                        @else
                            <span class="badge bg-warning">Suspendido</span>
                        @endif
                    </span>
                </div>
            </div>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">

                    <form action="{{ route('proveedores.update', $proveedor->id_proveedor) }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- Sección: Identificación --}}
                        <div class="mb-4">
                            <h6 class="fw-bold text-warning border-bottom pb-2 mb-3">
                                <i class="bi bi-card-text me-1"></i> Identificación
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label for="prv_nombre" class="form-label fw-semibold">
                                        Razón Social <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="prv_nombre"
                                           id="prv_nombre"
                                           class="form-control search-input @error('prv_nombre') is-invalid @enderror"
                                           value="{{ old('prv_nombre', $proveedor->prv_nombre) }}"
                                           maxlength="40"
                                           required>
                                    @error('prv_nombre')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="prv_ruc" class="form-label fw-semibold">
                                        RUC <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="prv_ruc"
                                           id="prv_ruc"
                                           class="form-control search-input bg-light @error('prv_ruc') is-invalid @enderror"
                                           value="{{ old('prv_ruc', $proveedor->prv_ruc) }}"
                                           maxlength="13"
                                           readonly
                                           required>
                                    @error('prv_ruc')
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
                                    <label for="prv_telefono" class="form-label fw-semibold">Teléfono</label>
                                    <input type="text"
                                           name="prv_telefono"
                                           id="prv_telefono"
                                           class="form-control search-input"
                                           value="{{ old('prv_telefono', trim($proveedor->prv_telefono ?? '')) }}"
                                           maxlength="10">
                                </div>

                                <div class="col-md-4">
                                    <label for="prv_celular" class="form-label fw-semibold">Celular</label>
                                    <input type="text"
                                           name="prv_celular"
                                           id="prv_celular"
                                           class="form-control search-input"
                                           value="{{ old('prv_celular', trim($proveedor->prv_celular ?? '')) }}"
                                           maxlength="10">
                                </div>

                                <div class="col-md-4">
                                    <label for="prv_email" class="form-label fw-semibold">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           name="prv_email"
                                           id="prv_email"
                                           class="form-control search-input @error('prv_email') is-invalid @enderror"
                                           value="{{ old('prv_email', $proveedor->prv_email) }}"
                                           maxlength="60"
                                           required>
                                    @error('prv_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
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
                                                {{ old('id_ciudad', $proveedor->id_ciudad) == $ciudad->id_ciudad ? 'selected' : '' }}>
                                                {{ trim($ciudad->ciu_descripcion) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="prv_direccion" class="form-label fw-semibold">Dirección</label>
                                    <input type="text"
                                           name="prv_direccion"
                                           id="prv_direccion"
                                           class="form-control search-input"
                                           value="{{ old('prv_direccion', trim($proveedor->prv_direccion ?? '')) }}"
                                           maxlength="60">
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
                                    <input type="hidden" name="latitud" id="latitud" value="{{ old('latitud', $proveedor->coordenadas['lat'] ?? '') }}">
                                    <input type="hidden" name="longitud" id="longitud" value="{{ old('longitud', $proveedor->coordenadas['lng'] ?? '') }}">
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="bi bi-crosshair"></i> Coordenadas:
                                            <span id="coord-display">
                                                @if($proveedor->coordenadas)
                                                    {{ number_format($proveedor->coordenadas['lat'], 6) }}, {{ number_format($proveedor->coordenadas['lng'], 6) }}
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
                            <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">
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
            document.getElementById('prv_ruc').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            document.getElementById('prv_telefono').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            document.getElementById('prv_celular').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        });
    </script>
@endpush
