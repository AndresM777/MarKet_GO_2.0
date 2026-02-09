<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Orden de Compra - {{ $orden->id_compra }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #333;
            padding: 20px;
        }

        .header {
            border-bottom: 3px solid #b10000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .header-row {
            display: table;
            width: 100%;
        }

        .header-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }

        .header-right {
            display: table-cell;
            width: 50%;
            text-align: right;
            vertical-align: top;
        }

        .header-left h1 {
            color: #b10000;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .header-left p {
            font-size: 10px;
            color: #666;
        }

        .orden-box {
            border: 2px solid #b10000;
            padding: 10px;
            background: #f9f9f9;
        }

        .orden-box h2 {
            color: #b10000;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .orden-box p {
            margin: 3px 0;
            font-size: 10px;
        }

        .section-title {
            background: #b10000;
            color: white;
            padding: 8px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-size: 12px;
            font-weight: bold;
        }

        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .info-row {
            display: table-row;
        }

        .info-label {
            display: table-cell;
            width: 30%;
            padding: 5px;
            font-weight: bold;
            color: #666;
            font-size: 10px;
        }

        .info-value {
            display: table-cell;
            width: 70%;
            padding: 5px;
            border-bottom: 1px dotted #ddd;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        thead th {
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
        }

        tbody td {
            border: 1px solid #ddd;
            padding: 8px;
            font-size: 10px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .totales-box {
            float: right;
            width: 250px;
            margin-top: 15px;
            border: 1px solid #ddd;
            padding: 10px;
            background: #f9f9f9;
        }

        .totales-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-size: 11px;
        }

        .totales-row.total {
            border-top: 2px solid #b10000;
            padding-top: 10px;
            margin-top: 5px;
            font-size: 13px;
            font-weight: bold;
            color: #28a745;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 9px;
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

        .footer {
            position: fixed;
            bottom: 20px;
            width: calc(100% - 40px);
            text-align: center;
            font-size: 9px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }

        .firma-box {
            margin-top: 50px;
            text-align: center;
        }

        .firma-linea {
            width: 200px;
            border-top: 1px solid #333;
            margin: 0 auto;
            margin-top: 40px;
        }

        .firma-text {
            font-size: 10px;
            margin-top: 5px;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="header-row">
            <div class="header-left">
                <h1>MARKETGO</h1>
                <p>Sistema de Gestión Comercial</p>
                <p>RUC: 1754550158</p>
                <p>Dirección: AV 12 de octubre PUCE</p>
                <p>Tel: 0979199243 | Email: rodrigolucano2004@gmail.com</p>
            </div>
            <div class="header-right">
                <div class="orden-box">
                    <h2>ORDEN DE COMPRA</h2>
                    <p><strong>No. {{ $orden->id_compra }}</strong></p>
                    <p>Fecha: {{ \Carbon\Carbon::parse($orden->oc_fecha_creacion)->format('d/m/Y H:i') }}</p>
                    <p>
                        Estado:
                        @if($orden->estado_oc == 'APR')
                            <span class="badge badge-success">APROBADA</span>
                        @elseif($orden->estado_oc == 'ABI')
                            <span class="badge" style="background: #ffc107; color: #000;">ABIERTA</span>
                        @else
                            <span class="badge badge-danger">ANULADA</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="section-title">INFORMACIÓN DEL PROVEEDOR</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="info-label">Nombre / Razón Social:</div>
            <div class="info-value">{{ $orden->proveedor->prv_nombre ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">RUC:</div>
            <div class="info-value">{{ $orden->proveedor->prv_ruc ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Teléfono:</div>
            <div class="info-value">{{ $orden->proveedor->prv_telefono ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Email:</div>
            <div class="info-value">{{ $orden->proveedor->prv_email ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Dirección:</div>
            <div class="info-value">{{ $orden->proveedor->prv_direccion ?? 'N/A' }}</div>
        </div>
    </div>

    <div class="section-title">DETALLE DE PRODUCTOS</div>

    <table>
        <thead>
            <tr>
                <th style="width: 8%;" class="text-center">#</th>
                <th style="width: 15%;">Código</th>
                <th style="width: 40%;">Descripción</th>
                <th style="width: 10%;" class="text-center">Cantidad</th>
                <th style="width: 13%;" class="text-right">Precio Unit.</th>
                <th style="width: 14%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orden->detalles as $index => $detalle)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $detalle->id_producto }}</td>
                    <td><strong>{{ $detalle->producto->pro_descripcion ?? 'N/A' }}</strong></td>
                    <td class="text-center"><strong>{{ $detalle->pxo_cantidad }}</strong></td>
                    <td class="text-right">${{ number_format($detalle->pxo_valor, 2) }}</td>
                    <td class="text-right"><strong>${{ number_format($detalle->pxo_subtotal, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totales-box">
        <div class="totales-row">
            <span>SUBTOTAL:</span>
            <strong>${{ number_format($orden->oc_subtotal, 2) }}</strong>
        </div>
        <div class="totales-row">
            <span>IVA (15%):</span>
            <strong>${{ number_format($orden->oc_iva, 2) }}</strong>
        </div>
        <div class="totales-row total">
            <span>TOTAL:</span>
            <span>${{ number_format($orden->total, 2) }}</span>
        </div>
    </div>

    <div style="clear: both;"></div>

    <div class="firma-box">
        <div class="firma-linea"></div>
        <div class="firma-text">
            <strong>Firma Autorizada</strong><br>
            Responsable de Compras
        </div>
    </div>

    <div class="footer">
        © {{ now()->year }} MarketGO | Documento generado el {{ now()->format('d/m/Y H:i:s') }}
    </div>

</body>

</html>