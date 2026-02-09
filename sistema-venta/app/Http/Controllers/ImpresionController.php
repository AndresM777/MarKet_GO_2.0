<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Controlador para impresión térmica POS
 * Configuración:
 * - Impresora térmica 80mm
 * - Comandos ESC/POS
 * - Puerto USB001
 * - Driver Epson TMUSB
 */
class ImpresionController extends Controller
{
    // Configuración de impresora
    const ANCHO_PAPEL = 48; // Caracteres por línea (80mm)
    const IMPRESORA = 'USB001'; // Puerto de impresora

    /**
     * Generar ticket térmico para factura
     * GET /facturas/{id}/ticket
     */
    public function ticketFactura($id)
    {
        try {
            // Obtener datos de la factura
            $factura = DB::table('v_facturas')
                ->where('id_factura', $id)
                ->first();

            if (!$factura) {
                return response()->json([
                    'success' => false,
                    'message' => 'Factura no encontrada'
                ], 404);
            }

            // Obtener detalles
            $detalles = DB::table('v_facturas_detalle')
                ->where('id_factura', $id)
                ->get();

            // Generar comandos ESC/POS
            $ticket = $this->generarTicketESCPOS($factura, $detalles);

            return response()->json([
                'success' => true,
                'ticket' => $ticket,
                'factura' => $factura,
                'detalles' => $detalles
            ]);

        } catch (\Exception $e) {
            Log::error('Error generando ticket: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar comandos ESC/POS para ticket térmico
     */
    private function generarTicketESCPOS($factura, $detalles)
    {
        $cmds = [];

        // === COMANDOS ESC/POS ===
        // Inicializar impresora
        $cmds[] = "\x1B\x40"; // ESC @ - Reset
        $cmds[] = "\x1B\x61\x01"; // Centrar texto

        // === ENCABEZADO ===
        $cmds[] = "\x1B\x21\x30"; // Texto grande (doble ancho/alto)
        $cmds[] = "SUPERMERCADOS\n";
        $cmds[] = "MARKET GO\n";
        $cmds[] = "\x1B\x21\x00"; // Texto normal

        $cmds[] = "RUC: 0992877391001\n";
        $cmds[] = "Dir: AV. PRINCIPAL S/N\n";
        $cmds[] = "Tel: 04-2123456\n";
        $cmds[] = str_repeat("-", self::ANCHO_PAPEL) . "\n";

        // === DATOS FACTURA ===
        $cmds[] = "\x1B\x21\x08"; // Negrita
        $cmds[] = "FACTURA ELECTRONICA\n";
        $cmds[] = "\x1B\x21\x00"; // Normal

        $cmds[] = "\x1B\x61\x00"; // Alinear izquierda
        $cmds[] = "No: " . $factura->id_factura . "\n";
        $cmds[] = "Fecha: " . date('d/m/Y H:i', strtotime($factura->fecha)) . "\n";

        // === CLIENTE ===
        $cmds[] = str_repeat("-", self::ANCHO_PAPEL) . "\n";
        $cliente = $factura->cliente ?? 'CONSUMIDOR FINAL';
        $cedula = $factura->cedula ?? '9999999999999';
        $cmds[] = "Cliente: " . substr(strtoupper($cliente), 0, 30) . "\n";
        $cmds[] = "RUC/CI: " . $cedula . "\n";

        // === DETALLE DE PRODUCTOS ===
        $cmds[] = str_repeat("=", self::ANCHO_PAPEL) . "\n";
        $cmds[] = $this->formatearLinea("PRODUCTO", "CANT", "P.U.", "TOTAL") . "\n";
        $cmds[] = str_repeat("-", self::ANCHO_PAPEL) . "\n";

        foreach ($detalles as $item) {
            // Nombre del producto (máx 20 caracteres)
            $nombre = substr(strtoupper($item->producto ?? 'PRODUCTO'), 0, 20);
            $cant = $item->cantidad ?? 1;
            $precio = number_format($item->precio_unitario ?? 0, 2);
            $subtotal = number_format($item->subtotal ?? 0, 2);

            $cmds[] = $nombre . "\n";
            $cmds[] = $this->formatearLinea("", $cant, '$' . $precio, '$' . $subtotal) . "\n";
        }

        // === TOTALES ===
        $cmds[] = str_repeat("=", self::ANCHO_PAPEL) . "\n";

        $subtotal = number_format($factura->subtotal ?? 0, 2);
        $descuento = number_format($factura->descuento ?? 0, 2);
        $iva = number_format($factura->iva ?? 0, 2);
        $total = $factura->total ?? $factura->total_pagar ??
            (($factura->subtotal ?? 0) - ($factura->descuento ?? 0) + ($factura->iva ?? 0));
        $total = number_format($total, 2);

        $cmds[] = "\x1B\x61\x02"; // Alinear derecha
        $cmds[] = "SUBTOTAL 0%:      \$0.00\n";
        $cmds[] = "SUBTOTAL 15%:   \$" . $subtotal . "\n";
        $cmds[] = "DESCUENTO:      \$" . $descuento . "\n";
        $cmds[] = "IVA 15%:        \$" . $iva . "\n";

        $cmds[] = "\x1B\x21\x30"; // Texto grande
        $cmds[] = "TOTAL:  \$" . $total . "\n";
        $cmds[] = "\x1B\x21\x00"; // Normal

        // === FORMA DE PAGO ===
        $cmds[] = "\x1B\x61\x00"; // Izquierda
        $cmds[] = str_repeat("-", self::ANCHO_PAPEL) . "\n";
        $formaPago = $this->obtenerFormaPago($factura->forma_pago ?? 'EFE');
        $cmds[] = "Forma Pago: " . $formaPago . "\n";

        // === PIE DE TICKET ===
        $cmds[] = str_repeat("-", self::ANCHO_PAPEL) . "\n";
        $cmds[] = "\x1B\x61\x01"; // Centrar
        $cmds[] = "** GRACIAS POR SU COMPRA **\n";
        $cmds[] = "Conserve este ticket como\n";
        $cmds[] = "comprobante de pago\n";
        $cmds[] = "\n";
        $cmds[] = date('d/m/Y H:i:s') . "\n";

        // === CORTE DE PAPEL ===
        $cmds[] = "\n\n\n";
        $cmds[] = "\x1D\x56\x00"; // GS V 0 - Corte total

        return implode('', $cmds);
    }

    /**
     * Formatear línea con columnas para ticket 80mm
     */
    private function formatearLinea($col1, $col2, $col3, $col4)
    {
        $anchos = [20, 6, 10, 10]; // Total = 46, dejamos 2 para espacios

        $linea = str_pad(substr($col1, 0, $anchos[0]), $anchos[0]);
        $linea .= str_pad($col2, $anchos[1], ' ', STR_PAD_LEFT);
        $linea .= str_pad($col3, $anchos[2], ' ', STR_PAD_LEFT);
        $linea .= str_pad($col4, $anchos[3], ' ', STR_PAD_LEFT);

        return $linea;
    }

    /**
     * Obtener nombre de forma de pago
     */
    private function obtenerFormaPago($codigo)
    {
        $formas = [
            'EFE' => 'EFECTIVO',
            'TAR' => 'TARJETA',
            'TRA' => 'TRANSFERENCIA',
            'CHE' => 'CHEQUE'
        ];
        return $formas[$codigo] ?? $codigo;
    }

    /**
     * Imprimir directo a impresora térmica (Windows)
     * POST /facturas/{id}/imprimir-directo
     */
    public function imprimirDirecto($id)
    {
        try {
            // Obtener ticket
            $response = $this->ticketFactura($id);
            $data = json_decode($response->getContent(), true);

            if (!$data['success']) {
                return response()->json($data, 400);
            }

            $ticket = $data['ticket'];

            // Guardar ticket en archivo temporal
            $tempFile = storage_path('app/ticket_' . $id . '.txt');
            file_put_contents($tempFile, $ticket);

            // Enviar a impresora (Windows)
            // Opción 1: Usando COPY
            $impresora = env('IMPRESORA_POS', 'USB001');
            $comando = "copy /b \"{$tempFile}\" \"{$impresora}\"";

            // Ejecutar comando
            exec($comando, $output, $returnCode);

            // Limpiar archivo temporal
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }

            if ($returnCode === 0) {
                Log::info("Ticket impreso correctamente: {$id}");
                return response()->json([
                    'success' => true,
                    'message' => 'Ticket enviado a impresora'
                ]);
            } else {
                Log::warning("Error imprimiendo ticket: {$id}, código: {$returnCode}");
                return response()->json([
                    'success' => false,
                    'message' => 'Error al imprimir. Código: ' . $returnCode
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Error impresión directa: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
