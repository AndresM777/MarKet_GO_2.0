<!DOCTYPE html>
<html>

<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #333;
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow: hidden;
        }

        .header {
            background-color: #b10000;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .content {
            padding: 20px;
        }

        .footer {
            background-color: #f4f4f4;
            padding: 10px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }

        .btn {
            display: inline-block;
            background-color: #b10000;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>MARKETGO</h1>
            <p>Tu compra ha sido procesada</p>
        </div>
        <div class="content">
            <p>Hola <strong>{{ $factura->cliente ?? 'Estimado Cliente' }}</strong>,</p>
            <p>Gracias por tu compra en MarketGo. Adjunto encontrarás tu factura electrónica con el detalle de tu
                transacción.</p>

            <p><strong>Detalles de la Factura:</strong></p>
            <ul>
                <li><strong>No. Factura:</strong> {{ $factura->id_factura }}</li>
                <li><strong>Fecha:</strong> {{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y H:i') }}</li>
                <li><strong>Total:</strong> ${{ number_format($factura->total, 2) }}</li>
            </ul>

            <p>Si tienes alguna pregunta, no dudes en contactarnos.</p>

            <p>Atentamente,<br>El equipo de MarketGo</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} MarketGo - Todos los derechos reservados.</p>
            <p>AV 12 de octubre PUCE, Quito - Ecuador</p>
        </div>
    </div>
</body>

</html>