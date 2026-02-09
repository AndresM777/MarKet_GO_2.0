@extends('layouts.app')

@section('content')

    <div class="card mb-4">
        <div class="card-header">
            <strong>Detalle de la Orden {{ $orden->id_compra }}</strong>
        </div>

        <div class="card-body">

            <form method="POST" action="{{ route('compras.detalle.store', $orden->id_compra) }}">
                @csrf

                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label class="form-label">Producto <span class="text-danger">*</span></label>
                        <select name="id_producto" class="form-select" required>
                            <option value="">Seleccione</option>
                            @foreach($productos as $prod)
                                <option value="{{ $prod->id_producto }}">
                                    {{ $prod->pro_descripcion }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label">Cantidad <span class="text-danger">*</span></label>
                        <input type="number" name="dc_cantidad" min="1" class="form-control" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Precio <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="dc_precio" class="form-control" required>
                    </div>
                </div>

                <button class="btn btn-warning">Agregar Producto</button>
            </form>

        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <strong>Productos Agregados</strong>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($detalles as $det)
                        <tr>
                            <td>{{ $det->producto->pro_descripcion }}</td>
                            <td>{{ $det->dc_cantidad }}</td>
                            <td>{{ number_format($det->dc_precio, 2) }}</td>
                            <td>{{ number_format($det->dc_subtotal, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">
                                No hay productos agregados
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection