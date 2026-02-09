<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\FacturaCreada;

class FacturaController extends Controller
{
    /**
     * Listar facturas
     * GET /facturas
     */
    public function index(Request $request)
    {
        try {
            // Usar stored procedure para listar facturas (SEGURO)
            $facturas = DB::select(
                "SELECT * FROM p_listar_facturas(?, ?, ?, ?)",
                [
                    $request->input('fecha_desde'),
                    $request->input('fecha_hasta'),
                    $request->input('estado'),
                    $request->input('cliente')
                ]
            );

            // Si es request JSON, retornar JSON
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $facturas
                ]);
            }

            // Si no, retornar vista Blade con datos
            return view('facturas.index', ['facturas' => collect($facturas)]);

        } catch (\Exception $e) {
            Log::error('Error al listar facturas: ' . $e->getMessage());

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al obtener facturas: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al obtener facturas: ' . $e->getMessage());
        }
    }

    /**
     * Mostrar formulario para crear factura
     * GET /facturas/create
     */
    public function create()
    {
        return view('facturas.create');
    }

    /**
     * Buscar productos disponibles para factura  
     * GET /facturas/productos-disponibles
     */
    public function productosDisponibles(Request $request)
    {
        try {
            $buscar = $request->input('buscar', '');
            $bodega = $request->input('bodega', 'BOD0001');

            // Usar stored procedure para productos disponibles (SEGURO)
            $productos = DB::select(
                "SELECT * FROM p_productos_disponibles(?, ?)",
                [$buscar, $bodega]
            );

            return response()->json([
                'success' => true,
                'data' => $productos
            ]);
        } catch (\Exception $e) {
            Log::error('Error en productosDisponibles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al buscar productos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear nueva factura usando p_crear_factura()
     * POST /api/facturas
     */
    public function store(Request $request)
    {
        // Validar request
        $validated = $request->validate([
            'id_cliente' => 'nullable|string|max:7',
            'tipo_factura' => 'required|in:CF,CD',
            'forma_pago' => 'required|in:EFE,TAR,TRA,CHE',
            'monto_recibido' => 'nullable|numeric|min:0',
            'cajero' => 'nullable|string|max:60',
            'productos' => 'required|array|min:1',
            'productos.*.id' => 'required|string|max:7',
            'productos.*.cantidad' => 'required|integer|min:1',
            'productos.*.precio' => 'required|numeric|min:0',
            'descuento_total' => 'nullable|numeric|min:0'
        ], [
            'tipo_factura.required' => 'El tipo de factura es obligatorio',
            'tipo_factura.in' => 'Tipo de factura inválido. Use CF (Consumidor Final) o CD (Con Datos)',
            'forma_pago.required' => 'La forma de pago es obligatoria',
            'forma_pago.in' => 'Forma de pago inválida',
            'productos.required' => 'Debe incluir al menos un producto',
            'productos.min' => 'Debe incluir al menos un producto',
            'productos.*.id.required' => 'El ID del producto es obligatorio',
            'productos.*.cantidad.required' => 'La cantidad es obligatoria',
            'productos.*.cantidad.min' => 'La cantidad debe ser mayor a 0',
            'productos.*.precio.required' => 'El precio es obligatorio',
            'productos.*.precio.min' => 'El precio debe ser mayor a 0'
        ]);

        try {
            // Preparar parámetros para el stored procedure
            $params = [
                $validated['id_cliente'] ?? null,
                $validated['tipo_factura'],
                $validated['forma_pago'],
                $validated['monto_recibido'] ?? null,
                $validated['cajero'] ?? auth()->user()->name ?? 'SISTEMA',
                json_encode($validated['productos']),
                $validated['descuento_total'] ?? 0
            ];

            // Llamar al stored procedure con tipos explícitos
            $result = DB::select("
                SELECT * FROM p_crear_factura(
                    p_id_cliente := ?::VARCHAR,
                    p_tipo_factura := ?::VARCHAR,
                    p_forma_pago := ?::VARCHAR,
                    p_monto_recibido := ?::NUMERIC,
                    p_cajero := ?::VARCHAR,
                    p_productos := ?::JSONB,
                    p_descuento_global := ?::NUMERIC
                )
            ", $params);

            // Verificar resultado
            if (empty($result)) {
                throw new \Exception('El procedure no retornó resultados');
            }

            $procedureResult = $result[0];

            if ($procedureResult->success) {
                Log::info('Factura creada exitosamente', [
                    'factura_id' => $procedureResult->factura_id,
                    'cajero' => $validated['cajero'] ?? 'SISTEMA'
                ]);

                // --- INICIO ENVÍO CORREO ---
                try {
                    $newId = $procedureResult->factura_id;

                    // Obtener datos completos para el PDF/Correo (mismo lógica que descargarPDF)
                    $facturaFull = DB::table('v_facturas')->where('id_factura', $newId)->first();
                    $detallesFull = DB::table('v_facturas_detalle')->where('id_factura', $newId)->get();

                    if ($facturaFull && !empty($facturaFull->cliente_email)) {
                        Mail::to($facturaFull->cliente_email)->send(new FacturaCreada($facturaFull, $detallesFull));
                        Log::info("Correo enviado a {$facturaFull->cliente_email} para factura {$newId}");
                    }
                } catch (\Exception $eMail) {
                    Log::error("No se pudo enviar correo factura {$procedureResult->factura_id}: " . $eMail->getMessage());
                    // No interrumpimos el flujo principal, solo logueamos
                }
                // --- FIN ENVÍO CORREO ---

                return response()->json([
                    'success' => true,
                    'message' => $procedureResult->message,
                    'data' => [
                        'factura_id' => $procedureResult->factura_id,
                        'total' => $procedureResult->total,
                        'vuelto' => $procedureResult->vuelto
                    ]
                ], 201);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $procedureResult->message
                ], 400);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            Log::error('Error al crear factura: ' . $e->getMessage(), [
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al crear factura: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ver detalle de una factura
     * GET /facturas/{id}
     */
    public function show(Request $request, $id)
    {
        try {
            // Usar stored procedure para obtener cabecera (SEGURO)
            $facturaResult = DB::select("SELECT * FROM p_detalle_factura(?)", [$id]);

            if (empty($facturaResult)) {
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Factura no encontrada'
                    ], 404);
                }
                return back()->with('error', 'Factura no encontrada');
            }

            $factura = $facturaResult[0];

            // Usar stored procedure para obtener items (SEGURO)
            $detalle = DB::select("SELECT * FROM p_items_factura(?)", [$id]);

            // Si es request JSON, retornar JSON
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'factura' => $factura,
                        'detalle' => $detalle
                    ]
                ]);
            }

            // Si no, retornar vista Blade
            return view('facturas.show', ['factura' => $factura, 'detalle' => collect($detalle)]);

        } catch (\Exception $e) {
            Log::error('Error al obtener factura: ' . $e->getMessage());

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al obtener factura: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al obtener factura: ' . $e->getMessage());
        }
    }
    /**
     * Anular factura usando p_anular_factura()
     * POST /api/facturas/{id}/anular
     */
    public function anular($id)
    {
        try {
            // Llamar al stored procedure
            $result = DB::select("SELECT * FROM p_anular_factura(?)", [$id]);

            if (empty($result)) {
                throw new \Exception('El procedure no retornó resultados');
            }

            $procedureResult = $result[0];

            if ($procedureResult->success) {
                Log::info('Factura anulada exitosamente', [
                    'factura_id' => $id,
                    'usuario' => auth()->user()->name ?? 'SISTEMA'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => $procedureResult->message
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $procedureResult->message
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Error al anular factura: ' . $e->getMessage(), [
                'factura_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al anular factura: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar PDF de una factura específica
     * GET /facturas/{id}/pdf
     */
    public function descargarPDF($id)
    {
        try {
            // Obtener factura usando vista (SEGURO)
            $factura = DB::table('v_facturas')
                ->where('id_factura', $id)
                ->first();

            if (!$factura) {
                abort(404, 'Factura no encontrada');
            }

            // Obtener detalles usando vista (SEGURO)
            $detalles = DB::table('v_facturas_detalle')
                ->where('id_factura', $id)
                ->get();

            // Generar PDF usando Barryvdh\DomPDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('facturas.pdf', [
                'factura' => $factura,
                'detalles' => $detalles
            ]);

            $pdf->setPaper('a4', 'portrait');

            return $pdf->stream('Factura_' . $factura->id_factura . '.pdf');

        } catch (\Exception $e) {
            Log::error('Error al generar PDF de factura: ' . $e->getMessage());
            return back()->with('error', 'Error al generar PDF: ' . $e->getMessage());
        }
    }

    /**
     * Generar Ticket para impresora térmica (80mm)
     * GET /facturas/{id}/ticket
     */
    public function imprimirTicket($id)
    {
        try {
            $factura = DB::table('v_facturas')->where('id_factura', $id)->first();
            if (!$factura)
                abort(404);

            $detalles = DB::table('v_facturas_detalle')->where('id_factura', $id)->get();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('facturas.ticket', [
                'factura' => $factura,
                'detalles' => $detalles
            ]);

            // 80mm de ancho = 226.77 pt. Largo 600pt para que no se corte (flexible)
            $pdf->setPaper([0, 0, 226.77, 800], 'portrait');

            return $pdf->stream('Ticket_' . $factura->id_factura . '.pdf');
        } catch (\Exception $e) {
            Log::error('Error al generar Ticket: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Migrar facturas con detalles a MongoDB
     * POST /facturas/migrar-mongo
     */
    public function migrarAMongo()
    {
        try {
            // Obtener todas las facturas desde PostgreSQL
            $facturas = DB::connection('pgsql')
                ->table('v_facturas')
                ->get();

            $sincronizados = 0;
            $errores = 0;

            foreach ($facturas as $factura) {
                try {
                    $postgresId = $factura->id_factura ?? null;

                    if (!$postgresId) {
                        $errores++;
                        continue;
                    }

                    // Obtener detalles de la factura (productos vendidos)
                    $detalles = DB::connection('pgsql')
                        ->table('v_facturas_detalle')
                        ->where('id_factura', $postgresId)
                        ->get()
                        ->map(function ($d) {
                            return [
                                'id_producto' => $d->id_producto ?? null,
                                'producto' => $d->producto ?? null,
                                'cantidad' => $d->cantidad ?? null,
                                'precio_unitario' => $d->precio_unitario ?? null,
                                'subtotal' => $d->subtotal ?? null,
                            ];
                        })
                        ->toArray();

                    // Construir documento con factura y detalles
                    $datos = [
                        'postgres_id' => $postgresId,
                        'id_factura' => $factura->id_factura,
                        'fecha' => $factura->fecha ?? null,
                        'cliente' => $factura->cliente ?? null,
                        'fac_tipo' => $factura->fac_tipo ?? null,
                        'forma_pago' => $factura->forma_pago ?? null,
                        'subtotal' => $factura->subtotal ?? null,
                        'iva' => $factura->iva ?? null,
                        'total' => $factura->total ?? $factura->total_pagar ?? null,
                        'estado' => $factura->estado ?? null,
                        'cajero' => $factura->cajero ?? 'APP MOVIL',
                        'detalles' => $detalles,
                        'sincronizado_at' => now()->toDateTimeString()
                    ];

                    // Insertar o actualizar en MongoDB
                    DB::connection('mongodb')
                        ->table('facturas_sync')
                        ->updateOrInsert(
                            ['postgres_id' => $postgresId],
                            $datos
                        );

                    $sincronizados++;
                } catch (\Exception $e) {
                    $errores++;
                    Log::error("Error migrando factura {$factura->id_factura}: " . $e->getMessage());
                }
            }

            Log::info("Migración MongoDB completada: {$sincronizados} sincronizados, {$errores} errores");

            return response()->json([
                'success' => true,
                'message' => 'Migración completada',
                'sincronizados' => $sincronizados,
                'errores' => $errores
            ]);

        } catch (\Exception $e) {
            Log::error('Error en migración a MongoDB: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error en migración: ' . $e->getMessage()
            ], 500);
        }
    }
}

