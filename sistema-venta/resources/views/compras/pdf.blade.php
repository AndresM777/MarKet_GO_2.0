<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Listado de Órdenes de Compra</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #b10000;
            padding-bottom: 10px;
        }

        .header h1 {
            color: #b10000;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .header p {
            color: #666;
            font-size: 10px;
        }

        .info-general {
            margin-bottom: 15px;
            font-size: 9px;
        }

        .info-general strong {
            color: #b10000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        thead th {
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
            color: #333;
        }

        tbody td {
            border: 1px solid #ddd;
            padding: 6px;
            font-size: 9px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .badge {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }

        .badge-success {
            background: #28a745;
            color: white;
        }

        .badge-danger {
            background: #dc3545;
            color: white;
        }

        .totales {
            margin-top: 15px;
            text-align: right;
            font-size: 11px;
        }

        .totales div {
            margin-bottom: 5px;
        }

        .totales strong {
            color: #b10000;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>MARKETGO - SISTEMA DE GESTIÓN</h1>
        <p>Listado de Órdenes de Compra</p>
    </div>

    <div class="info-general">
        <strong>Fecha de generación:</strong> {{ now()->format('d/m/Y H:i:s') }}
        <br>
        <strong>Total de órdenes:</strong> {{ $ordenes->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Código</th>
                <th style="width: 25%;">Proveedor</th>
                <th style="width: 15%;">Fecha</th>
                <th style="width: 12%;" class="text-right">Subtotal</th>
                <th style="width: 12%;" class="text-right">IVA (15%)</th>
                <th style="width: 14%;" class="text-right">Total</th>
                <th style="width: 10%;" class="text-center">Estado</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalSubtotal = 0;
                $totalIva = 0;
                $totalGeneral = 0;
            @endphp

            @forelse($ordenes as $orden)
                @php
                    $totalSubtotal += $orden->oc_subtotal;
                    $totalIva += $orden->oc_iva;
                    $totalGeneral += $orden->total;
                @endphp
                <tr>
                    <td>{{ $orden->id_compra }}</td>
                    <td>{{ $orden->proveedor->prv_nombre ?? 'N/A' }}</td>
                    <td>{{ \Carbon\Carbon::parse($orden->oc_fecha_creacion)->format('d/m/Y H:i') }}</td>
                    <td class="text-right">${{ number_format($orden->oc_subtotal, 2) }}</td>
                    <td class="text-right">${{ number_format($orden->oc_iva, 2) }}</td>
                    <td class="text-right"><strong>${{ number_format($orden->total, 2) }}</strong></td>
                    <td class="text-center">
                        @if($orden->isActiva())
                            <span class="badge badge-success">ACTIVA</span>
                        @else
                            <span class="badge badge-danger">ANULADA</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">No se encontraron órdenes de compra</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($ordenes->count() > 0)
        <div class="totales">
            <div>Subtotal General: <strong>${{ number_format($totalSubtotal, 2) }}</strong></div>
            <div>IVA General: <strong>${{ number_format($totalIva, 2) }}</strong></div>
            <div style="font-size: 13px; margin-top: 8px;">
                TOTAL GENERAL: <strong style="color: #28a745;">${{ number_format($totalGeneral, 2) }}</strong>
            </div>
        </div>
    @endif

    <div class="footer">
        © {{ now()->year }} MarketGO - Sistema de Gestión | Documento generado automáticamente
    </div>

</body>

</html>