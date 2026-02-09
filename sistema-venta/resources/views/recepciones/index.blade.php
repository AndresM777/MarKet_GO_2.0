@extends('layouts.app')

@section('title', 'Recepciones de Mercadería')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">
                <i class="bi bi-box-arrow-in-down text-success"></i> Recepciones de Mercadería
            </h3>
            <p class="text-muted mb-0">Verificar y firmar recepciones de órdenes de compra</p>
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

    @if(isset($error))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $error }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Estadísticas --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Total Recepciones</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $recepciones->count() }}</h3>
                        </div>
                        <i class="bi bi-box-arrow-in-down display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Pendientes de Firma</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $recepciones->where('estado_rec', 'PEN')->count() }}</h3>
                        </div>
                        <i class="bi bi-pen display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Confirmadas</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $recepciones->where('estado_rec', 'CON')->count() }}</h3>
                        </div>
                        <i class="bi bi-check-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"
                style="border-radius: 15px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 opacity-75">Rechazadas</h6>
                            <h3 class="mb-0 fw-bold mt-2">{{ $recepciones->where('estado_rec', 'ANU')->count() }}</h3>
                        </div>
                        <i class="bi bi-x-circle display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Nota informativa --}}
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle me-2"></i>
        <strong>Flujo:</strong> Compra Aprobada → Recepción PEN (pendiente) → <strong>Firmar</strong> → Stock se incrementa
        en PROXBOD
    </div>

    {{-- Lista de recepciones --}}
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Recepciones</h5>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>ID Recibo</th>
                        <th>Descripción</th>
                        <th>Fecha</th>
                        <th class="text-center">Productos</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recepciones as $rec)
                        <tr>
                            <td class="fw-bold text-success">{{ $rec->id_recepcion }}</td>
                            <td>{{ $rec->rec_descripcion }}</td>
                            <td>{{ \Carbon\Carbon::parse($rec->rec_fecha_hora)->format('d/m/Y H:i') }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary">{{ $rec->rec_num_productos ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info">{{ $rec->num_items ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                @if($rec->estado_rec === 'PEN')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-pen"></i> Pendiente Firma</span>
                                @elseif($rec->estado_rec === 'CON')
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Confirmada</span>
                                @elseif($rec->estado_rec === 'APR')
                                    <span class="badge bg-primary"><i class="bi bi-check"></i> Aprobada</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Anulada</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('recepciones.show', $rec->id_recepcion) }}" class="btn btn-outline-info"
                                        title="Ver Detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($rec->estado_rec === 'PEN')
                                        <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                            data-bs-target="#modalFirmar{{ str_replace('-', '', $rec->id_recepcion) }}"
                                            title="Firmar y Confirmar">
                                            <i class="bi bi-pen"></i> Firmar
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal"
                                            data-bs-target="#modalRechazar{{ str_replace('-', '', $rec->id_recepcion) }}"
                                            title="Rechazar">
                                            <i class="bi bi-x"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- Modal Firmar --}}
                        @if($rec->estado_rec === 'PEN')
                            <div class="modal fade" id="modalFirmar{{ str_replace('-', '', $rec->id_recepcion) }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title"><i class="bi bi-pen me-2"></i>Firmar Recepción</h5>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="{{ route('recepciones.confirmar', $rec->id_recepcion) }}" method="POST">
                                            @csrf
                                            <div class="modal-body">
                                                <div class="alert alert-info">
                                                    <strong>Recepción:</strong> {{ $rec->id_recepcion }}<br>
                                                    <strong>Descripción:</strong> {{ $rec->rec_descripcion }}
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Bodega Destino</label>
                                                    <select name="id_bodega" class="form-select">
                                                        <option value="BOD0001">BODEGA PRINCIPAL</option>
                                                        <option value="BOD0002">BODEGA SECUNDARIA</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Nombre del Responsable</label>
                                                    <input type="text" name="firma_responsable" class="form-control"
                                                        value="{{ Auth::user()->nombre_completo ?? '' }}"
                                                        placeholder="Ingrese su nombre completo">
                                                </div>
                                                <div class="alert alert-warning mb-0">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                                    Al firmar, el <strong>stock se incrementará en PROXBOD</strong>.
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-success">
                                                    <i class="bi bi-check2-all me-1"></i> Firmar y Confirmar
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- Modal Rechazar --}}
                            <div class="modal fade" id="modalRechazar{{ str_replace('-', '', $rec->id_recepcion) }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Rechazar Recepción</h5>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="{{ route('recepciones.anular', $rec->id_recepcion) }}" method="POST">
                                            @csrf
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Motivo del Rechazo</label>
                                                    <textarea name="motivo_rechazo" class="form-control" rows="3"
                                                        placeholder="Indique el motivo..."></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="bi bi-x-circle me-1"></i> Rechazar
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No hay recepciones.<br>
                                <small>Las recepciones se generan al aprobar órdenes de compra.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection