<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Factura - {{ $factura->id_factura }}</title>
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

        .factura-box {
            border: 2px solid #b10000;
            padding: 10px;
            background: #f9f9f9;
        }

        .factura-box h2 {
            color: #b10000;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .factura-box p {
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
            display: table;
            width: 100%;
            padding: 5px 0;
            font-size: 11px;
        }

        .totales-row span:first-child {
            display: table-cell;
            text-align: left;
        }

        .totales-row span:last-child,
        .totales-row strong {
            display: table-cell;
            text-align: right;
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

        .badge-warning {
            background: #ffc107;
            color: #000;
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

        .mensaje-agradecimiento {
            margin-top: 30px;
            padding: 15px;
            background: #f0fff4;
            border: 1px solid #28a745;
            border-radius: 5px;
            text-align: center;
        }

        .mensaje-agradecimiento p {
            color: #28a745;
            font-size: 12px;
            margin: 5px 0;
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
                <div class="factura-box">
                    <h2>FACTURA</h2>
                    <p><strong>No. {{ $factura->id_factura }}</strong></p>
                    <p>Fecha: {{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y H:i') }}</p>
                    <p>
                        Tipo:
                        @if($factura->fac_tipo == 'CF')
                            <span class="badge badge-warning">CONSUMIDOR FINAL</span>
                        @else
                            <span class="badge badge-success">CON DATOS</span>
                        @endif
                    </p>
                    <p>
                        Estado:
                        @if($factura->estado == 'EMI')
                            <span class="badge badge-success">EMITIDA</span>
                        @else
                            <span class="badge badge-danger">ANULADA</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="section-title">INFORMACIÓN DEL CLIENTE</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="info-label">Nombre / Razón Social:</div>
            <div class="info-value">{{ $factura->cliente ?? 'CONSUMIDOR FINAL' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Cédula / RUC:</div>
            <div class="info-value">{{ $factura->cliente_cedula ?? '9999999999999' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Dirección:</div>
            <div class="info-value">{{ $factura->cliente_direccion ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Email:</div>
            <div class="info-value">{{ $factura->cliente_email ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Forma de Pago:</div>
            <div class="info-value">
                @switch($factura->fac_forma_pago)
                    @case('EFE') Efectivo @break
                    @case('TAR') Tarjeta @break
                    @case('TRA') Transferencia @break
                    @case('CHE') Cheque @break
                    @default {{ $factura->fac_forma_pago }}
                @endswitch
            </div>
        </div>
        <div class="info-row">
            <div class="info-label">Cajero:</div>
            <div class="info-value">{{ $factura->cajero ?? 'SISTEMA' }}</div>
        </div>
    </div>

    <div class="section-title">DETALLE DE PRODUCTOS</div>

    <table>
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">#</th>
                <th style="width: 12%;">Código</th>
                <th style="width: 35%;">Descripción</th>
                <th style="width: 12%;">Código Barras</th>
                <th style="width: 8%;" class="text-center">Cant.</th>
                <th style="width: 12%;" class="text-right">P. Unit.</th>
                <th style="width: 15%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detalles as $index => $detalle)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $detalle->id_producto }}</td>
                    <td><strong>{{ $detalle->producto ?? 'N/A' }}</strong></td>
                    <td>{{ $detalle->pro_codigo_barras ?? '-' }}</td>
                    <td class="text-center"><strong>{{ $detalle->cantidad }}</strong></td>
                    <td class="text-right">${{ number_format($detalle->precio_unitario, 2) }}</td>
                    <td class="text-right"><strong>${{ number_format($detalle->subtotal, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totales-box">
        <div class="totales-row">
            <span>SUBTOTAL:</span>
            <strong>${{ number_format($factura->subtotal, 2) }}</strong>
        </div>
        @if($factura->descuento > 0)
            <div class="totales-row">
                <span>DESCUENTO:</span>
                <strong>-${{ number_format($factura->descuento, 2) }}</strong>
            </div>
        @endif
        <div class="totales-row">
            <span>IVA (15%):</span>
            <strong>${{ number_format($factura->iva, 2) }}</strong>
        </div>
        <div class="totales-row total">
            <span>TOTAL:</span>
            <span>${{ number_format($factura->total, 2) }}</span>
        </div>
        @if($factura->monto_recibido > 0)
            <div class="totales-row" style="margin-top: 10px; border-top: 1px dashed #ccc; padding-top: 8px;">
                <span>Recibido:</span>
                <strong>${{ number_format($factura->monto_recibido, 2) }}</strong>
            </div>
            <div class="totales-row">
                <span>Cambio:</span>
                <strong>${{ number_format($factura->monto_recibido - $factura->total, 2) }}</strong>
            </div>
        @endif
    </div>

    <div style="clear: both;"></div>

    <div class="mensaje-agradecimiento">
        <p><strong>¡Gracias por su compra!</strong></p>
        <p>Conserve este documento como comprobante de su transacción.</p>
    </div>

    <div class="footer">
        © {{ now()->year }} MarketGO | Documento generado el {{ now()->format('d/m/Y H:i:s') }}
    </div>

</body>

</html>
