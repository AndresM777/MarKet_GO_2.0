@extends('layouts.app')

@section('title', 'Nuevo Proveedor')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold">
                        <i class="bi bi-plus-circle text-warning"></i> Nuevo Proveedor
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

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">

                    <form action="{{ route('proveedores.store') }}" method="POST" id="formProveedor">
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
                                        <strong>Código automático:</strong> El sistema generará un código único (ej: PRV0001)
                                    </div>
                                </div>

                                <div class="col-md-8">
                                    <label for="prv_nombre" class="form-label fw-semibold">
                                        Razón Social <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="prv_nombre"
                                           id="prv_nombre"
                                           class="form-control search-input @error('prv_nombre') is-invalid @enderror"
                                           value="{{ old('prv_nombre') }}"
                                           maxlength="60"
                                           placeholder="Nombre del proveedor"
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
                                           class="form-control search-input @error('prv_ruc') is-invalid @enderror"
                                           value="{{ old('prv_ruc') }}"
                                           maxlength="13"
                                           placeholder="1234567890001"
                                           required>
                                    @error('prv_ruc')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div id="ruc-feedback" class="small mt-1"></div>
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
                                    <label for="prv_telefono" class="form-label fw-semibold">
                                        Teléfono <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="prv_telefono"
                                           id="prv_telefono"
                                           class="form-control search-input @error('prv_telefono') is-invalid @enderror"
                                           value="{{ old('prv_telefono') }}"
                                           maxlength="9"
                                           pattern="[0-9]{9}"
                                           title="Debe contener exactamente 9 dígitos numéricos"
                                           placeholder="023456789"
                                           required>
                                    @error('prv_telefono')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div id="telefono-feedback" class="small mt-1"></div>
                                </div>

                                <div class="col-md-4">
                                    <label for="prv_celular" class="form-label fw-semibold">
                                        Celular <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="prv_celular"
                                           id="prv_celular"
                                           class="form-control search-input @error('prv_celular') is-invalid @enderror"
                                           value="{{ old('prv_celular') }}"
                                           maxlength="10"
                                           pattern="[0-9]{10}"
                                           title="Debe contener exactamente 10 dígitos numéricos"
                                           placeholder="0987654321"
                                           required>
                                    @error('prv_celular')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div id="celular-feedback" class="small mt-1"></div>
                                </div>

                                <div class="col-md-4">
                                    <label for="prv_email" class="form-label fw-semibold">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           name="prv_email"
                                           id="prv_email"
                                           class="form-control search-input @error('prv_email') is-invalid @enderror"
                                           value="{{ old('prv_email') }}"
                                           maxlength="60"
                                           placeholder="proveedor@ejemplo.com"
                                           required>
                                    @error('prv_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div id="email-feedback" class="small mt-1"></div>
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
                                        Ciudad<span class="text-danger">*</span>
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
                                    <label for="prv_direccion" class="form-label fw-semibold">
                                        Dirección   <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="prv_direccion"
                                           id="prv_direccion"
                                           class="form-control search-input @error('prv_direccion') is-invalid @enderror"
                                           value="{{ old('prv_direccion') }}"
                                           maxlength="60"
                                           placeholder="Calle principal y secundaria"
                                           required>
                                    @error('prv_direccion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Mapa Interactivo --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold">
                                        <i class="bi bi-pin-map-fill text-danger"></i> Ubicación GPS (Opcional)
                                    </label>
                                    <div class="alert alert-info">
                                        <small><i class="bi bi-info-circle me-1"></i> Haga clic en el mapa para marcar la ubicación del proveedor</small>
                                    </div>
                                    <div id="map" style="height: 400px; border-radius: 10px; border: 2px solid #ddd;"></div>
                                    <input type="hidden" name="latitud" id="latitud" value="{{ old('latitud') }}">
                                    <input type="hidden" name="longitud" id="longitud" value="{{ old('longitud') }}">
                                    @error('latitud')
                                        <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                    @error('longitud')
                                        <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                    <div class="mt-2" id="coordenadas-info">
                                        <small class="text-muted">
                                            <i class="bi bi-crosshair"></i> Coordenadas:
                                            <span id="coord-display">No seleccionadas</span>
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
                                <i class="bi bi-save"></i> Guardar Proveedor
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

            // Validación de RUC con feedback en tiempo real
            const rucInput = document.getElementById('prv_ruc');
            const rucFeedback = document.getElementById('ruc-feedback');
            
            rucInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                validarRUC();
            });
            
            function validarRUC() {
                const valor = rucInput.value;
                const longitud = valor.length;
                let mensajes = [];
                let esValido = true;
                
                if (longitud === 0) {
                    rucFeedback.innerHTML = '<span class="text-muted"><i class="bi bi-info-circle"></i> Ingrese 13 dígitos (debe terminar en 001)</span>';
                    rucInput.classList.remove('is-valid', 'is-invalid');
                    return;
                }
                
                // Verificar longitud
                if (longitud < 13) {
                    const faltan = 13 - longitud;
                    mensajes.push(`<i class="bi bi-exclamation-circle"></i> Faltan ${faltan} dígito${faltan > 1 ? 's' : ''} (${longitud}/13)`);
                    esValido = false;
                }
                
                // Verificar terminación en 001
                if (longitud >= 3) {
                    const ultimos3 = valor.slice(-3);
                    if (longitud === 13 && ultimos3 !== '001') {
                        mensajes.push('<i class="bi bi-x-circle"></i> El RUC debe terminar en 001');
                        esValido = false;
                    } else if (longitud < 13 && longitud >= 10) {
                        // Advertencia preventiva
                        const posibleFinal = valor.slice(10);
                        if (posibleFinal && !('001'.startsWith(posibleFinal))) {
                            mensajes.push('<i class="bi bi-exclamation-triangle"></i> Recuerde: debe terminar en 001');
                        }
                    }
                }
                
                // Mostrar feedback
                if (esValido && longitud === 13) {
                    rucFeedback.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> RUC válido</span>';
                    rucInput.classList.remove('is-invalid');
                    rucInput.classList.add('is-valid');
                } else {
                    rucFeedback.innerHTML = '<span class="text-danger">' + mensajes.join('<br>') + '</span>';
                    rucInput.classList.remove('is-valid');
                    if (longitud > 0) rucInput.classList.add('is-invalid');
                }
            }
            
            // Validar al cargar si hay valor antiguo
            if (rucInput.value) validarRUC();

            // Validación de teléfono (9 dígitos)
            const telefonoInput = document.getElementById('prv_telefono');
            const telefonoFeedback = document.getElementById('telefono-feedback');
            
            telefonoInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                validarTelefono();
            });
            
            function validarTelefono() {
                const valor = telefonoInput.value;
                const longitud = valor.length;
                
                if (longitud === 0) {
                    telefonoFeedback.innerHTML = '<span class="text-muted"><i class="bi bi-info-circle"></i> 9 dígitos</span>';
                    telefonoInput.classList.remove('is-valid', 'is-invalid');
                } else if (longitud < 9) {
                    const faltan = 9 - longitud;
                    telefonoFeedback.innerHTML = `<span class="text-danger"><i class="bi bi-exclamation-circle"></i> Faltan ${faltan} dígito${faltan > 1 ? 's' : ''} (${longitud}/9)</span>`;
                    telefonoInput.classList.remove('is-valid');
                    telefonoInput.classList.add('is-invalid');
                } else {
                    telefonoFeedback.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> Válido</span>';
                    telefonoInput.classList.remove('is-invalid');
                    telefonoInput.classList.add('is-valid');
                }
            }
            
            if (telefonoInput.value) validarTelefono();

            // Validación de celular (10 dígitos)
            const celularInput = document.getElementById('prv_celular');
            const celularFeedback = document.getElementById('celular-feedback');
            
            celularInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                validarCelular();
            });
            
            function validarCelular() {
                const valor = celularInput.value;
                const longitud = valor.length;
                
                if (longitud === 0) {
                    celularFeedback.innerHTML = '<span class="text-muted"><i class="bi bi-info-circle"></i> 10 dígitos</span>';
                    celularInput.classList.remove('is-valid', 'is-invalid');
                } else if (longitud < 10) {
                    const faltan = 10 - longitud;
                    celularFeedback.innerHTML = `<span class="text-danger"><i class="bi bi-exclamation-circle"></i> Faltan ${faltan} dígito${faltan > 1 ? 's' : ''} (${longitud}/10)</span>`;
                    celularInput.classList.remove('is-valid');
                    celularInput.classList.add('is-invalid');
                } else {
                    celularFeedback.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> Válido</span>';
                    celularInput.classList.remove('is-invalid');
                    celularInput.classList.add('is-valid');
                }
            }
            
            if (celularInput.value) validarCelular();

            // Validación de email en tiempo real
            const emailInput = document.getElementById('prv_email');
            const emailFeedback = document.getElementById('email-feedback');
            
            emailInput.addEventListener('input', function(e) {
                validarEmail();
            });
            
            emailInput.addEventListener('blur', function(e) {
                validarEmail();
            });
            
            function validarEmail() {
                const valor = emailInput.value.trim();
                
                if (valor.length === 0) {
                    emailFeedback.innerHTML = '<span class="text-muted"><i class="bi bi-info-circle"></i> Formato: ejemplo@correo.com</span>';
                    emailInput.classList.remove('is-valid', 'is-invalid');
                    return;
                }
                
                let errores = [];
                
                // Verificar si tiene @
                if (!valor.includes('@')) {
                    errores.push('Falta el símbolo @');
                } else {
                    const partes = valor.split('@');
                    
                    // Verificar usuario antes del @
                    if (partes[0].length === 0) {
                        errores.push('Falta el nombre de usuario antes del @');
                    }
                    
                    // Verificar dominio después del @
                    if (partes.length > 1) {
                        const dominio = partes[1];
                        if (dominio.length === 0) {
                            errores.push('Falta el dominio después del @');
                        } else if (!dominio.includes('.')) {
                            errores.push('El dominio debe incluir un punto (ej: .com, .ec)');
                        } else {
                            const partesdominio = dominio.split('.');
                            if (partesdominio[partesdominio.length - 1].length < 2) {
                                errores.push('La extensión del dominio es muy corta');
                            }
                        }
                    }
                }
                
                // Verificar caracteres inválidos
                const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (errores.length === 0 && !regexEmail.test(valor)) {
                    errores.push('Formato de correo inválido');
                }
                
                // Mostrar feedback
                if (errores.length === 0) {
                    emailFeedback.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> Correo válido</span>';
                    emailInput.classList.remove('is-invalid');
                    emailInput.classList.add('is-valid');
                } else {
                    emailFeedback.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-circle"></i> ' + errores.join(', ') + '</span>';
                    emailInput.classList.remove('is-valid');
                    emailInput.classList.add('is-invalid');
                }
            }
            
            if (emailInput.value) validarEmail();
        });
    </script>
@endpush
