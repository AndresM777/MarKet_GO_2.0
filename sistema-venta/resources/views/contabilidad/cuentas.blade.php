@extends('layouts.app')

@section('title', 'Plan de Cuentas')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-list-columns text-primary"></i> Plan de Cuentas
            </h3>
            <p class="text-muted mb-0">Catálogo de cuentas contables con saldos actuales</p>
        </div>
        <div>
            <a href="{{ route('contabilidad.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-journal-bookmark me-1"></i> Ver Asientos
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-body">
            <form method="GET" action="{{ route('contabilidad.cuentas') }}" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small text-muted">Tipo de Cuenta</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos los tipos</option>
                        <option value="ACT" {{ request('tipo') == 'ACT' ? 'selected' : '' }}>Activo</option>
                        <option value="PAS" {{ request('tipo') == 'PAS' ? 'selected' : '' }}>Pasivo</option>
                        <option value="PAT" {{ request('tipo') == 'PAT' ? 'selected' : '' }}>Patrimonio</option>
                        <option value="ING" {{ request('tipo') == 'ING' ? 'selected' : '' }}>Ingreso</option>
                        <option value="GAS" {{ request('tipo') == 'GAS' ? 'selected' : '' }}>Gasto</option>
                        <option value="DET" {{ request('tipo') == 'DET' ? 'selected' : '' }}>Detalle</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted">Buscar</label>
                    <input type="text" name="buscar" class="form-control" 
                           placeholder="Código o descripción..." value="{{ request('buscar') }}">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ route('contabilidad.cuentas') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Resumen de totales --}}
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Cuentas</h6>
                            <h3 class="mb-0 fw-bold">{{ $cuentas->count() }}</h3>
                        </div>
                        <i class="bi bi-list-columns display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 15px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Suma Debe</h6>
                            <h3 class="mb-0 fw-bold">${{ number_format($totalDebe, 2) }}</h3>
                        </div>
                        <i class="bi bi-arrow-up-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 15px; background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Suma Haber</h6>
                            <h3 class="mb-0 fw-bold">${{ number_format($totalHaber, 2) }}</h3>
                        </div>
                        <i class="bi bi-arrow-down-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla de cuentas --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 12%;">Código</th>
                        <th style="width: 35%;">Descripción</th>
                        <th style="width: 10%;">Tipo</th>
                        <th style="width: 5%;" class="text-center">Nivel</th>
                        <th style="width: 12%;" class="text-end">Debe</th>
                        <th style="width: 12%;" class="text-end">Haber</th>
                        <th style="width: 14%;" class="text-end">Saldo Actual</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cuentas as $cuenta)
                        <tr>
                            <td class="fw-bold text-primary">{{ $cuenta->id_cuenta }}</td>
                            <td>
                                @if($cuenta->nivel > 1)
                                    <span style="margin-left: {{ ($cuenta->nivel - 1) * 15 }}px;">
                                        {{ $cuenta->nivel > 2 ? '└─ ' : '' }}{{ $cuenta->descripcion }}
                                    </span>
                                @else
                                    <strong>{{ $cuenta->descripcion }}</strong>
                                @endif
                            </td>
                            <td>
                                @switch($cuenta->tipo)
                                    @case('ACT')
                                        <span class="badge bg-primary">{{ $cuenta->tipo_texto }}</span>
                                        @break
                                    @case('PAS')
                                        <span class="badge bg-danger">{{ $cuenta->tipo_texto }}</span>
                                        @break
                                    @case('PAT')
                                        <span class="badge bg-info">{{ $cuenta->tipo_texto }}</span>
                                        @break
                                    @case('ING')
                                        <span class="badge bg-success">{{ $cuenta->tipo_texto }}</span>
                                        @break
                                    @case('GAS')
                                        <span class="badge bg-warning text-dark">{{ $cuenta->tipo_texto }}</span>
                                        @break
                                    @default
                                        <span class="badge bg-secondary">{{ $cuenta->tipo_texto }}</span>
                                @endswitch
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark">{{ $cuenta->nivel }}</span>
                            </td>
                            <td class="text-end">
                                @if($cuenta->total_debe > 0)
                                    <span class="text-success">${{ number_format($cuenta->total_debe, 2) }}</span>
                                @else
                                    <span class="text-muted">$0.00</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($cuenta->total_haber > 0)
                                    <span class="text-danger">${{ number_format($cuenta->total_haber, 2) }}</span>
                                @else
                                    <span class="text-muted">$0.00</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold">
                                @if($cuenta->saldo_actual > 0)
                                    <span class="text-success">${{ number_format($cuenta->saldo_actual, 2) }}</span>
                                @elseif($cuenta->saldo_actual < 0)
                                    <span class="text-danger">${{ number_format($cuenta->saldo_actual, 2) }}</span>
                                @else
                                    <span class="text-muted">$0.00</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-list-columns display-4 d-block mb-2"></i>
                                No se encontraron cuentas contables
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 text-muted small">
        <strong>Total de cuentas:</strong> {{ $cuentas->count() }}
    </div>
@endsection
