@extends('layouts.app')

@section('title', 'Gestión de Clientes')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Clientes</li>
@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-people text-warning"></i> Gestión de Clientes
            </h3>
            <p class="text-muted mb-0">RF3: Repositorio de clientes y ventas</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-info fw-bold text-white" onclick="migrarAMongo()" id="btn-migracion">
                <i class="bi bi-cloud-upload me-1"></i> MIGRAR A MONGO
            </button>
            <a href="{{ route('clientes.create') }}" class="btn btn-warning fw-bold">
                <i class="bi bi-plus-circle me-1"></i> NUEVO CLIENTE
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
            <form method="GET" action="{{ route('clientes.index') }}" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="buscar" class="form-control search-input"
                        placeholder="Buscar por código, nombre, RUC/Cédula o email..." value="{{ request('buscar') }}">
                </div>
                <div class="col-md-3">
                    <select name="estado" class="form-select search-input">
                        <option value="">Todos los estados</option>
                        <option value="ACT" {{ request('estado') == 'ACT' ? 'selected' : '' }}>Activos</option>
                        <option value="INA" {{ request('estado') == 'INA' ? 'selected' : '' }}>Inactivos</option>
                        <option value="SUS" {{ request('estado') == 'SUS' ? 'selected' : '' }}>Suspendidos</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla de clientes --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Código</th>
                        <th>Nombre / Razón Social</th>
                        <th>RUC / Cédula</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Ciudad</th>
                        <th>Afiliación</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clientes as $cliente)
                        <tr>
                            <td class="fw-bold text-muted">{{ trim($cliente->id_cliente) }}</td>
                            <td class="fw-semibold">{{ trim($cliente->cliente ?? $cliente->cli_nombre ?? '') }}</td>
                            <td class="font-monospace">
                                {{ $cliente->cedula ?? $cliente->cli_ruc_ced ?? $cliente->ruc_cedula_formateado ?? '' }}
                            </td>
                            <td>
                                @php $telefono = $cliente->telefono ?? $cliente->cli_telefono ?? null; @endphp
                                @php $celular = $cliente->celular ?? $cliente->cli_celular ?? null; @endphp
                                @if($telefono)
                                    <i class="bi bi-telephone text-primary"></i> {{ trim($telefono) }}
                                @endif
                                @if($celular)
                                    <br><i class="bi bi-phone text-success"></i> {{ trim($celular) }}
                                @endif
                                @if(!$telefono && !$celular)
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @php $email = $cliente->email ?? $cliente->cli_email ?? null; @endphp
                                @if($email)
                                    <a href="mailto:{{ trim($email) }}" class="text-decoration-none">
                                        <i class="bi bi-envelope"></i> {{ trim($email) }}
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($cliente->ciudad ?? null)
                                    <span
                                        class="badge bg-info">{{ trim(is_object($cliente->ciudad) ? $cliente->ciudad->ciu_descripcion : $cliente->ciudad) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @php $afiliado = $cliente->afiliado ?? $cliente->cli_afiliado ?? false; @endphp
                                @php $descuento = $cliente->descuento ?? $cliente->cli_porcentaje_descuento ?? 0; @endphp
                                @if($afiliado)
                                    <span class="badge bg-success">
                                        <i class="bi bi-star-fill"></i> Afiliado {{ number_format($descuento, 1) }}%
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @php $estado = $cliente->estado ?? $cliente->estado_cli ?? 'ACT'; @endphp
                                @if($estado == 'ACT')
                                    <span class="badge bg-success">Activo</span>
                                @elseif($estado == 'INA')
                                    <span class="badge bg-secondary">Inactivo</span>
                                @else
                                    <span class="badge bg-warning">Suspendido</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('clientes.edit', $cliente->id_cliente) }}" class="btn btn-outline-primary"
                                        title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if(($cliente->estado ?? $cliente->estado_cli ?? 'ACT') == 'ACT')
                                        <form action="{{ route('clientes.destroy', $cliente->id_cliente) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('¿Está seguro de desactivar este cliente?')">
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
                                No se encontraron clientes
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de clientes:</strong> {{ $clientes->count() }}
    </div>

    @push('scripts')
        <script>
            function migrarAMongo() {
                const btn = document.getElementById('btn-migracion');
                const textoOriginal = btn.innerHTML;

                if (!confirm('¿Desea sincronizar todos los clientes a MongoDB?')) {
                    return;
                }

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Migrando...';

                fetch('{{ route("clientes.migrar-mongo") }}', {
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