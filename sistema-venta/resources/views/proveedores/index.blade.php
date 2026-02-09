@extends('layouts.app')

@section('title', 'Gestión de Proveedores')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-truck text-warning"></i> Gestión de Proveedores
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-info fw-bold text-white" onclick="migrarAMongo()" id="btn-migracion">
                <i class="bi bi-cloud-upload me-1"></i> MIGRAR A MONGO
            </button>
            <a href="{{ route('proveedores.create') }}" class="btn btn-warning fw-bold">
                <i class="bi bi-plus-circle me-1"></i> NUEVO PROVEEDOR
            </a>
        </div>
    </div>

    {{-- Alertas --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filtros de búsqueda --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-body">
            <form method="GET" action="{{ route('proveedores.index') }}" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-muted">Proveedor</label>
                    <input type="text" name="buscar" class="form-control search-input"
                        placeholder="Buscar por código, nombre, RUC o email..." value="{{ request('buscar') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted">Estado</label>
                    <select name="estado" class="form-select search-input">
                        <option value="">Todos los estados</option>
                        <option value="ACT" {{ request('estado') == 'ACT' ? 'selected' : '' }}>Activos</option>
                        <option value="INA" {{ request('estado') == 'INA' ? 'selected' : '' }}>Inactivos</option>
                        <option value="SUS" {{ request('estado') == 'SUS' ? 'selected' : '' }}>Suspendidos</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-warning me-2 fw-bold">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary fw-bold">
                        <i class="bi bi-x-circle"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla de proveedores --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Código</th>
                        <th>Razón Social</th>
                        <th>RUC</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Ciudad</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($proveedores as $proveedor)
                        <tr>
                            <td class="fw-bold text-muted">{{ trim($proveedor->id_proveedor) }}</td>
                            <td class="fw-semibold">{{ trim($proveedor->prv_nombre ?? '') }}</td>
                            <td>{{ $proveedor->prv_ruc ?? '' }}</td>
                            <td>
                                @if($proveedor->prv_telefono)
                                    <i class="bi bi-telephone text-primary"></i> {{ trim($proveedor->prv_telefono) }}
                                @endif
                                @if($proveedor->prv_celular)
                                    <br><i class="bi bi-phone text-success"></i> {{ trim($proveedor->prv_celular) }}
                                @endif
                            </td>
                            <td>
                                @if($proveedor->prv_email ?? null)
                                    <a href="mailto:{{ trim($proveedor->prv_email) }}" class="text-decoration-none">
                                        <i class="bi bi-envelope"></i> {{ trim($proveedor->prv_email) }}
                                    </a>
                                @endif
                            </td>
                            <td>
                                @if($proveedor->id_ciudad ?? null)
                                    <span class="badge bg-info">{{ trim($proveedor->id_ciudad) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if(($proveedor->estado_prv ?? 'ACT') == 'ACT')
                                    <span class="badge bg-success">Activo</span>
                                @elseif(($proveedor->estado_prv) == 'INA')
                                    <span class="badge bg-secondary">Inactivo</span>
                                @else
                                    <span class="badge bg-warning">Suspendido</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('proveedores.edit', $proveedor->id_proveedor) }}"
                                        class="btn btn-outline-primary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if(($proveedor->estado_prv ?? 'ACT') == 'ACT')
                                        <form action="{{ route('proveedores.destroy', $proveedor->id_proveedor) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('¿Está seguro de desactivar este proveedor?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Desactivar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No se encontraron proveedores
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de proveedores:</strong> {{ $proveedores->count() }}
    </div>

    @push('scripts')
        <script>
            function migrarAMongo() {
                const btn = document.getElementById('btn-migracion');
                const textoOriginal = btn.innerHTML;

                if (!confirm('¿Desea sincronizar todos los proveedores a MongoDB?')) {
                    return;
                }

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Migrando...';

                fetch('{{ route("proveedores.migrar-mongo") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(`✓ Migración exitosa!\n\nRegistros sincronizados: ${data.sincronizados}\nErrores: ${data.errores}`);
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error de conexión al servidor');
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = textoOriginal;
                    });
            }
        </script>
    @endpush
@endsection