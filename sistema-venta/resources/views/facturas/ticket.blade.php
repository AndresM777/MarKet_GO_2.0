<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Ticket - {{ $factura->id_factura }}</title>
    <style>
        @page {
            margin: 0;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10pt;
            width: 72mm;
            /* Ajustado para margen de error en 80mm */
            margin: 0 auto;
            padding: 5mm;
            color: #000;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .bold {
            font-weight: bold;
        }

        .header {
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
            margin-bottom: 5px;
        }

        .header h1 {
            font-size: 16pt;
            margin: 0;
            text-transform: uppercase;
        }

        .header p {
            font-size: 8pt;
            margin: 2px 0;
        }

        .info-factura {
            margin-bottom: 10px;
            font-size: 9pt;
        }

        .info-factura p {
            margin: 2px 0;
        }

        .separator {
            border-bottom: 1px dashed #000;
            margin: 5px 0;
        }

        .info-cliente {
            font-size: 9pt;
            margin-bottom: 5px;
        }

        .info-cliente p {
            margin: 2px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }

        th {
            border-bottom: 1px dashed #000;
            padding: 3px 0;
            text-align: left;
        }

        td {
            padding: 3px 0;
            vertical-align: top;
        }

        .totales {
            margin-top: 10px;
            width: 100%;
        }

        .totales-table {
            float: right;
            width: 100%;
        }

        .total-row {
            font-size: 11pt;
            border-top: 1px double #000;
            padding-top: 5px;
        }

        .footer {
            margin-top: 20px;
            font-size: 8pt;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }
    </style>
</head>

<body>

    <div class="header text-center">
        <h1>MARKETGO</h1>
        <p>Sistema de Gestión Comercial</p>
        <p>RUC: 1754550158</p>
        <p>AV 12 de octubre PUCE, Quito</p>
        <p>Tel: 0979199243</p>
    </div>

    <div class="info-factura text-center">
        <p class="bold">TICKET DE VENTA</p>
        <p class="bold">No. {{ $factura->id_factura }}</p>
        <p>Fecha: {{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y H:i') }}</p>
    </div>

    <div class="separator"></div>

    <div class="info-cliente">
        <p class="bold">CLIENTE:</p>
        <p>{{ $factura->cliente ?? 'CONSUMIDOR FINAL' }}</p>
        <p>CI/RUC: {{ $factura->cliente_cedula ?? '9999999999999' }}</p>
        @if(!empty($factura->cliente_direccion))
            <p>Dir: {{ $factura->cliente_direccion }}</p>
        @endif
    </div>

    <div class="separator"></div>

    <table>
        <thead>
            <tr>
                <th style="width: 10%">Cant</th>
                <th style="width: 50%">Descripción</th>
                <th style="width: 20%" class="text-right">P.U.</th>
                <th style="width: 20%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detalles as $detalle)
                <tr>
                    <td class="text-center">{{ (int) $detalle->cantidad }}</td>
                    <td>{{ $detalle->producto }}</td>
                    <td class="text-right">{{ number_format($detalle->precio_unitario, 2) }}</td>
                    <td class="text-right">{{ number_format($detalle->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="separator"></div>

    <div class="totales">
        <table class="totales-table">
            <tr>
                <td class="bold">SUBTOTAL:</td>
                <td class="text-right">${{ number_format($factura->subtotal, 2) }}</td>
            </tr>
            @if($factura->descuento > 0)
                <tr>
                    <td class="bold">DESCUENTO:</td>
                    <td class="text-right">-${{ number_format($factura->descuento, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td class="bold">IVA (15%):</td>
                <td class="text-right">${{ number_format($factura->iva, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td class="bold">TOTAL A PAGAR:</td>
                <td class="text-right bold">${{ number_format($factura->total, 2) }}</td>
            </tr>
        </table>
    </div>

    <div style="clear: both;"></div>

    @if($factura->monto_recibido > 0)
        <div style="margin-top: 5px; font-size: 8pt;">
            <p>Recibido: ${{ number_format($factura->monto_recibido, 2) }}</p>
            <p>Cambio: ${{ number_format($factura->monto_recibido - $factura->total, 2) }}</p>
        </div>
    @endif

    <div class="footer text-center">
        <p>¡Gracias por su compra!</p>
        <p>Forma de Pago: {{ $factura->fac_forma_pago ?? 'EFECTIVO' }}</p>
        <p>Cajero: {{ $factura->cajero ?? 'SISTEMA' }}</p>
        <br>
        <p>Documento generado el:</p>
        <p>{{ now()->format('d/m/Y H:i:s') }}</p>
    </div>

</body>

</html>