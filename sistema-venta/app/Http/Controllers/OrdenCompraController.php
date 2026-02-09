<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompraRequest;
use App\Http\Requests\UpdateCompraRequest;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Productos;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class OrdenCompraController extends Controller
{
    /**
     * RF5.4 - Listar órdenes de compra con búsqueda y filtros
     */
    public function index(Request $request)
    {
        $query = Compra::with('proveedor');

        // Búsqueda por código de orden
        if ($request->filled('codigo')) {
            $query->where('id_compra', 'ILIKE', '%' . $request->codigo . '%');
        }

        // Filtro por proveedor (búsqueda por texto)
        if ($request->filled('proveedor')) {
            $proveedor = $request->proveedor;
            $query->whereHas('proveedor', function ($q) use ($proveedor) {
                $q->where('prv_nombre', 'ILIKE', "%{$proveedor}%")
                    ->orWhere('id_proveedor', 'ILIKE', "%{$proveedor}%");
            });
        }

        // Filtro por estado
        if ($request->filled('estado')) {
            $query->where('estado_oc', $request->estado);
        }

        // Filtro por rango de fechas
        if ($request->filled('fecha_desde')) {
            $query->whereDate('oc_fecha_creacion', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('oc_fecha_creacion', '<=', $request->fecha_hasta);
        }

        $ordenes = $query->orderBy('oc_fecha_creacion', 'desc')->get();
        $proveedores = Proveedor::where('estado_prv', 'ACT')->orderBy('prv_nombre')->get();

        return view('compras.index', compact('ordenes', 'proveedores'));
    }

    /**
     * RF5.1 - Mostrar formulario de creación
     */
    public function create()
    {
        $proveedores = Proveedor::where('estado_prv', 'ACT')->orderBy('prv_nombre')->get();
        $productos = Productos::where('estado_prod', 'ACT')->orderBy('pro_descripcion')->get();

        return view('compras.create', compact('proveedores', 'productos'));
    }

    /**
     * RF5.1 - Guardar nueva orden de compra
     */
    public function store(StoreCompraRequest $request)
    {
        try {
            DB::beginTransaction();

            // Generar código automático de forma más robusta
            $ultimoNumero = DB::selectOne("
                SELECT COALESCE(MAX(CAST(SUBSTRING(id_compra FROM 4) AS INTEGER)), 0) as ultimo
                FROM compras
            ");

            $nuevoNumero = ($ultimoNumero->ultimo ?? 0) + 1;
            $codigoOrden = 'OC-' . str_pad($nuevoNumero, 4, '0', STR_PAD_LEFT);

            // Crear orden de compra
            $orden = Compra::create([
                'id_compra' => $codigoOrden,
                'id_proveedor' => $request->id_proveedor,
                'oc_fecha_creacion' => now(),
                'oc_subtotal' => 0,
                'oc_iva' => 0,
                'estado_oc' => 'ABI'  // ABI=Abierta, APR=Aprobada, ANU=Anulada
            ]);

            // Crear detalles
            $subtotalOrden = 0;
            $productosExcedidos = [];

            // VALIDAR STOCK MÁXIMO antes de crear la orden
            foreach ($request->productos as $prod) {
                // Obtener stock actual, pendiente en órdenes y máximo del producto
                // MEJORA: Solo contamos órdenes 'APR' (Aprobadas) como "pendiente real"
                $stockInfo = DB::selectOne("
                    SELECT 
                        p.pro_descripcion,
                        p.pro_stock_maximo,
                        COALESCE(SUM(pb.pxb_saldo_final), 0) as stock_actual,
                        COALESCE((
                            SELECT SUM(d.pxo_cantidad)
                            FROM proxoc d
                            JOIN compras c ON d.id_compra = c.id_compra
                            WHERE d.id_producto = p.id_producto
                            AND c.estado_oc = 'APR' -- Solo las aprobadas bloquean
                        ), 0) as pendiente_ordenes
                    FROM productos p
                    LEFT JOIN proxbod pb ON p.id_producto = pb.id_producto
                    WHERE p.id_producto = ?
                    GROUP BY p.id_producto, p.pro_descripcion, p.pro_stock_maximo
                ", [$prod['id_producto']]);

                if ($stockInfo && $stockInfo->pro_stock_maximo > 0) {
                    // Margen de tolerancia del 50% (más flexible aún)
                    $maximoConMargen = $stockInfo->pro_stock_maximo * 1.50;

                    // Stock proyectado = SOLO lo que hay hoy + lo que quieres comprar ahora
                    // Ignoramos lo "aprobado" porque el usuario sigue vendiendo y necesita stock físico.
                    $stockProyectado = $stockInfo->stock_actual + $prod['cantidad'];

                    if ($stockProyectado > $maximoConMargen) {
                        $disponible = $maximoConMargen - $stockInfo->stock_actual;
                        $disponible = max(0, (int) $disponible);
                        $productosExcedidos[] = $stockInfo->pro_descripcion .
                            " (En Bodega: {$stockInfo->stock_actual}, Intentas comprar: {$prod['cantidad']}, Límite con Margen: " . (int) $maximoConMargen . ", Puedes pedir hasta: {$disponible} unidades más)";
                    }
                }
            }

            // Si hay productos que exceden stock máximo, rechazar
            if (!empty($productosExcedidos)) {
                DB::rollBack();
                return back()
                    ->withInput()
                    ->with('error', 'No se puede crear la orden. Los siguientes productos excederían su stock máximo: ' . implode('; ', $productosExcedidos));
            }

            foreach ($request->productos as $prod) {
                $subtotal = $prod['cantidad'] * $prod['precio'];
                $subtotalOrden += $subtotal;

                // pxo_subtotal es columna GENERADA, no se inserta manualmente
                DetalleCompra::create([
                    'id_compra' => $codigoOrden,
                    'id_producto' => $prod['id_producto'],
                    'pxo_cantidad' => $prod['cantidad'],
                    'pxo_valor' => $prod['precio'],
                    'estado_pxoc' => 'ABI'  // ABI=Abierto
                ]);
            }

            // Actualizar totales (IVA 15%)
            $orden->oc_subtotal = $subtotalOrden;
            $orden->oc_iva = $subtotalOrden * 0.15;
            $orden->save();

            DB::commit();

            return redirect()
                ->route('compras.index')
                ->with('success', "Orden de compra {$codigoOrden} creada exitosamente.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Error al crear la orden de compra: ' . $e->getMessage());
        }
    }

    /**
     * RF5.2 - Mostrar formulario de edición
     */
    public function edit($id)
    {
        $orden = Compra::with('detalles.producto', 'proveedor')->findOrFail($id);

        if ($orden->isAnulada()) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'No se puede modificar una orden anulada.');
        }

        $proveedores = Proveedor::where('estado_prv', 'ACT')->orderBy('prv_nombre')->get();
        $productos = Productos::where('estado_prod', 'ACT')->orderBy('pro_descripcion')->get();

        return view('compras.edit', compact('orden', 'proveedores', 'productos'));
    }

    /**
     * RF5.2 - Actualizar orden de compra
     */
    public function update(UpdateCompraRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $orden = Compra::findOrFail($id);

            if ($orden->isAnulada()) {
                return back()->with('error', 'No se puede modificar una orden anulada.');
            }

            // Actualizar proveedor
            $orden->id_proveedor = $request->id_proveedor;

            // Procesar productos eliminados
            if ($request->filled('eliminar_productos')) {
                DetalleCompra::where('id_compra', $id)
                    ->whereIn('id_producto', $request->eliminar_productos)
                    ->delete();
            }

            $subtotalOrden = 0;

            // Actualizar productos existentes
            if ($request->filled('productos')) {
                foreach ($request->productos as $idProducto => $data) {
                    $detalle = DetalleCompra::where('id_compra', $id)
                        ->where('id_producto', $idProducto)
                        ->first();

                    if ($detalle) {
                        $detalle->update([
                            'id_producto' => $data['id_producto'],
                            'pxo_cantidad' => $data['cantidad'],
                            'pxo_valor' => $data['precio'],
                            'pxo_subtotal' => $data['cantidad'] * $data['precio']
                        ]);
                        $subtotalOrden += $detalle->pxo_subtotal;
                    }
                }
            }

            // Agregar nuevos productos
            if ($request->filled('nuevos_productos')) {
                foreach ($request->nuevos_productos as $prod) {
                    $subtotal = $prod['cantidad'] * $prod['precio'];
                    $subtotalOrden += $subtotal;

                    DetalleCompra::create([
                        'id_compra' => $orden->id_compra,
                        'id_producto' => $prod['id_producto'],
                        'pxo_cantidad' => $prod['cantidad'],
                        'pxo_valor' => $prod['precio'],
                        'pxo_subtotal' => $subtotal,
                        'estado_pxoc' => 'ACT'
                    ]);
                }
            }

            // Recalcular totales
            $orden->oc_subtotal = $subtotalOrden;
            $orden->oc_iva = $subtotalOrden * 0.15;
            $orden->save();

            DB::commit();

            return redirect()
                ->route('compras.index')
                ->with('success', 'Orden de compra actualizada exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Error al actualizar la orden: ' . $e->getMessage());
        }
    }

    /**
     * RF5.3 - Anular orden de compra
     */
    public function anular($id)
    {
        try {
            $orden = Compra::findOrFail($id);

            if ($orden->isAnulada()) {
                return back()->with('error', 'La orden ya se encuentra anulada.');
            }

            $orden->estado_oc = 'ANU';
            $orden->save();

            return back()->with('success', 'Orden de compra anulada correctamente.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error al anular la orden: ' . $e->getMessage());
        }
    }

    /**
     * RF5.5 - Aprobar orden de compra (solo admin)
     * Usa stored procedure que crea:
     * - Recepción automática (tabla recepciones/proxrec)
     * - Asiento contable (tabla asientos/ctaxasi)
     * - Actualiza stock de productos
     */
    public function aprobar($id)
    {
        try {
            $orden = Compra::findOrFail($id);

            if ($orden->isAnulada()) {
                return back()->with('error', 'No se puede aprobar una orden anulada.');
            }

            if ($orden->isAprobada()) {
                return back()->with('error', 'La orden ya se encuentra aprobada.');
            }

            // Intentar usar stored procedure que hace todo automáticamente
            try {
                $result = DB::select("SELECT p_aprobar_compra(?) as mensaje", [$id]);
                $mensaje = $result[0]->mensaje ?? 'Sin respuesta';

                if (str_contains($mensaje, 'ERROR')) {
                    return back()->with('error', $mensaje);
                }

                return back()->with('success', '✅ ' . $mensaje);

            } catch (\Exception $spError) {
                // Si el stored procedure falla, hacer aprobación manual
                \Log::warning('Stored procedure p_aprobar_compra falló: ' . $spError->getMessage());

                // Aprobar manualmente sin crear recepción/asiento
                $orden->estado_oc = 'APR';
                $orden->save();

                // Crear recepción manualmente
                $this->crearRecepcionManual($orden);

                return back()->with('success', 'Orden aprobada (modo manual). Recepción creada pendiente de verificación.');
            }

        } catch (\Exception $e) {
            return back()->with('error', 'Error al aprobar la orden: ' . $e->getMessage());
        }
    }

    /**
     * Crear recepción manualmente si el stored procedure falla
     */
    private function crearRecepcionManual($orden)
    {
        try {
            // Generar ID de recepción usando id_recibo (nombre correcto de la columna)
            $lastId = DB::table('recepciones')
                ->selectRaw("MAX(CAST(SUBSTRING(id_recibo FROM 4) AS INTEGER)) as max_id")
                ->first();
            $newId = 'REC' . str_pad(($lastId->max_id ?? 0) + 1, 4, '0', STR_PAD_LEFT);

            // Contar productos
            $numProductos = DB::table('proxoc')->where('id_compra', $orden->id_compra)->count();

            // Insertar recepción con nombres correctos de columnas
            DB::table('recepciones')->insert([
                'id_recibo' => $newId,
                'user_id' => auth()->id() ?? null,
                'rec_descripcion' => 'OC: ' . $orden->id_compra . ' - Firmado: Auxiliar Comercial (Prueba)',
                'rec_fecha_hora' => now(),
                'rec_num_produc' => $numProductos,
                'estado_rec' => 'PEN' // Pendiente de verificación/firma
            ]);

            // Copiar detalle de productos a proxrec
            $detalles = DB::table('proxoc')->where('id_compra', $orden->id_compra)->get();
            foreach ($detalles as $det) {
                DB::table('proxrec')->insert([
                    'id_recibo' => $newId,
                    'id_producto' => $det->id_producto,
                    'pxr_cantidad' => $det->pxo_cantidad,
                    'pxr_qty_recibida' => $det->pxo_cantidad,
                    'estado_pxrec' => 'PEN'
                ]);
            }

            \Log::info("Recepción {$newId} creada manualmente para orden {$orden->id_compra}");

        } catch (\Exception $e) {
            \Log::error("Error al crear recepción manual: " . $e->getMessage());
        }
    }

    /**
     * Mostrar detalle completo de una orden
     */
    public function show($id)
    {
        $orden = Compra::with('detalles.producto', 'proveedor')->findOrFail($id);
        return view('compras.show', compact('orden'));
    }

    /**
     * Generar PDF de órdenes de compra
     */
    public function pdf(Request $request)
    {
        $query = Compra::with('proveedor', 'detalles.producto');

        // Aplicar filtros si existen
        if ($request->filled('codigo')) {
            $query->where('id_compra', 'ILIKE', '%' . $request->codigo . '%');
        }
        if ($request->filled('proveedor')) {
            $query->where('id_proveedor', $request->proveedor);
        }
        if ($request->filled('estado')) {
            $query->where('estado_oc', $request->estado);
        }

        $ordenes = $query->orderBy('oc_fecha_hora', 'desc')->get();

        $pdf = Pdf::loadView('compras.pdf', compact('ordenes'));
        $pdf->setPaper('a4', 'landscape');

        return $pdf->stream('ordenes_compra_' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Generar PDF de una orden específica
     */
    public function pdfOrden($id)
    {
        $orden = Compra::with('detalles.producto', 'proveedor')->findOrFail($id);

        $pdf = Pdf::loadView('compras.pdf-orden', compact('orden'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('orden_' . $orden->id_compra . '.pdf');
    }

    /**
     * Migrar compras y detalles a MongoDB
     * POST /compras/migrar-mongo
     */
    public function migrarAMongo()
    {
        try {
            // Obtener todas las compras
            $compras = Compra::with('detalles', 'proveedor')->get();

            $sincronizados = 0;
            $errores = 0;

            foreach ($compras as $compra) {
                try {
                    $datos = [
                        'postgres_id' => $compra->id_compra,
                        'id_compra' => $compra->id_compra,
                        'id_proveedor' => $compra->id_proveedor,
                        'proveedor_nombre' => $compra->proveedor->prv_nombre ?? null,
                        'oc_fecha_creacion' => $compra->oc_fecha_creacion,
                        'oc_subtotal' => $compra->oc_subtotal,
                        'oc_iva' => $compra->oc_iva,
                        'total' => $compra->total,
                        'estado_oc' => $compra->estado_oc,
                        'detalles' => $compra->detalles->map(function ($d) {
                            return [
                                'id_producto' => $d->id_producto,
                                'producto_nombre' => $d->producto->pro_descripcion ?? null,
                                'pxo_cantidad' => $d->pxo_cantidad,
                                'pxo_valor' => $d->pxo_valor,
                                'pxo_subtotal' => $d->pxo_subtotal,
                            ];
                        })->toArray(),
                        'sincronizado_at' => now()->toDateTimeString()
                    ];

                    DB::connection('mongodb')
                        ->table('compras_sync')
                        ->updateOrInsert(
                            ['postgres_id' => $compra->id_compra],
                            $datos
                        );

                    $sincronizados++;
                } catch (\Exception $e) {
                    $errores++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Migración completada',
                'sincronizados' => $sincronizados,
                'errores' => $errores
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error en migración: ' . $e->getMessage()
            ], 500);
        }
    }
}
