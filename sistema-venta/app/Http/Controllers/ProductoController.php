<?php

namespace App\Http\Controllers;

use App\Models\Productos;
use App\Models\UnidadMedida;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\DetalleCompra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProductoController extends Controller
{
    /**
     * RF2.4 - Listar productos con búsqueda y filtros
     */
    public function index(Request $request)
    {
        $query = Productos::with(['categoria', 'unidadMedidaVenta', 'unidadMedidaCompra']);

        // Búsqueda por parámetro
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('id_producto', 'ILIKE', "%{$buscar}%")
                    ->orWhere('pro_descripcion', 'ILIKE', "%{$buscar}%");
            });
        }

        // Filtro por estado
        if ($request->filled('estado')) {
            $query->where('estado_prod', $request->estado);
        }

        // Filtro por categoría
        if ($request->filled('categoria')) {
            $query->where('id_categoria', $request->categoria);
        }

        $productos = $query->orderBy('id_producto')->get();
        $categorias = Categoria::activas()->orderBy('cat_descripcion')->get();

        // Obtener stock por bodega usando vista (SEGURO)
        $stockPorBodega = DB::table('v_inventario_bodega')
            ->select('id_producto', 'id_bodega', 'bodega', 'saldo_inicial', 'ingresos', 'egresos', 'ajustes', 'saldo_final as stock_actual')
            ->get()
            ->groupBy('id_producto');

        return view('productos.index', compact('productos', 'categorias', 'stockPorBodega'));
    }

    /**
     * RF2.1 - Mostrar formulario de creación
     */
    public function create()
    {
        $unidadesMedida = UnidadMedida::all();
        $categorias = Categoria::activas()->orderBy('cat_descripcion')->get();
        // Usar modelo Proveedor directamente (más robusto)
        $proveedores = Proveedor::where('estado_prv', 'ACT')->get();
        // Obtener bodegas activas para stock inicial
        $bodegas = DB::table('bodegas')
            ->where('estado_bode', 'ACT')
            ->orderBy('bod_descripcion')
            ->get();

        return view('productos.create', compact('unidadesMedida', 'categorias', 'proveedores', 'bodegas'));
    }

    /**
     * RF2.1 - Guardar nuevo producto usando p_crear_producto()
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pro_descripcion' => 'required|string|max:60',
            'pro_codigo_barras' => 'nullable|string|max:13',
            'id_categoria' => 'nullable|exists:categorias,id_categoria',
            'id_proveedor' => 'nullable|string|max:7',
            'pro_um_compra' => 'required|exists:unidades_medidas,id_unidad_medida',
            'pro_um_venta' => 'required|exists:unidades_medidas,id_unidad_medida',
            'pro_valor_compra' => 'required|numeric|min:0|max:99999.99',
            'pro_precio_venta' => 'required|numeric|min:0|max:99999.99',
            'pro_stock_minimo' => 'nullable|integer|min:0',
            'pro_stock_maximo' => 'nullable|integer|min:0',
            'pro_saldo_inicial' => 'nullable|integer|min:0', // Stock inicial
            'id_bodega' => 'nullable|string|max:10', // Bodega para stock inicial
            'pro_fecha_vencimiento' => 'nullable|date',
            'pro_imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        try {
            // Guardar imagen si existe
            $nombreImagen = null;
            if ($request->hasFile('pro_imagen')) {
                $imagen = $request->file('pro_imagen');

                // Verificar que el archivo es válido
                if (!$imagen->isValid()) {
                    Log::warning('Imagen de producto no válida', [
                        'error' => $imagen->getErrorMessage()
                    ]);
                } else {
                    $nombreImagen = 'producto_' . time() . '.' . $imagen->getClientOriginalExtension();
                    $rutaDestino = public_path('assets/img/productos');

                    // Crear directorio si no existe
                    if (!File::exists($rutaDestino)) {
                        File::makeDirectory($rutaDestino, 0755, true);
                    }

                    try {
                        $imagen->move($rutaDestino, $nombreImagen);

                        // Verificar que el archivo se guardó correctamente
                        if (!File::exists($rutaDestino . '/' . $nombreImagen)) {
                            Log::error('La imagen no se guardó correctamente', [
                                'nombre' => $nombreImagen,
                                'ruta' => $rutaDestino
                            ]);
                            $nombreImagen = null;
                        } else {
                            Log::info('Imagen guardada exitosamente', [
                                'nombre' => $nombreImagen,
                                'ruta' => $rutaDestino . '/' . $nombreImagen
                            ]);
                        }
                    } catch (\Exception $imgError) {
                        Log::error('Error al guardar imagen', [
                            'error' => $imgError->getMessage()
                        ]);
                        $nombreImagen = null;
                    }
                }
            }

            // Preparar parámetros para el stored procedure
            $params = [
                strtoupper($validated['pro_descripcion']),
                $validated['pro_codigo_barras'] ?? null,
                $validated['id_categoria'] ?? null,
                $validated['id_proveedor'] ?? null,
                $validated['pro_um_compra'],
                $validated['pro_um_venta'],
                $validated['pro_valor_compra'],
                $validated['pro_precio_venta'],
                $validated['pro_stock_minimo'] ?? 0,
                $validated['pro_stock_maximo'] ?? 0,
                $validated['pro_fecha_vencimiento'] ?? null
            ];

            // Llamar al stored procedure
            $result = DB::select("
                SELECT * FROM p_crear_producto(
                    p_descripcion := ?,
                    p_codigo_barras := ?,
                    p_id_categoria := ?,
                    p_id_proveedor := ?,
                    p_um_compra := ?,
                    p_um_venta := ?,
                    p_valor_compra := ?,
                    p_precio_venta := ?,
                    p_stock_minimo := ?,
                    p_stock_maximo := ?,
                    p_fecha_vencimiento := ?
                )
            ", $params);

            if (empty($result)) {
                throw new \Exception('El procedure no retornó resultados');
            }

            $procedureResult = $result[0];

            if ($procedureResult->success) {
                // Si se creó exitosamente y hay imagen, actualizar el producto con la imagen
                if ($nombreImagen) {
                    DB::table('productos')
                        ->where('id_producto', $procedureResult->producto_id)
                        ->update(['pro_imagen' => $nombreImagen]);
                }

                // Crear stock inicial en PROXBOD si se proporcionó
                $stockInicial = $validated['pro_saldo_inicial'] ?? 0;
                $bodegaStock = $request->input('id_bodega', 'BOD0001'); // Bodega seleccionada o principal por defecto
                if ($stockInicial > 0 && $bodegaStock) {
                    // Insertar en proxbod (bodega seleccionada)
                    DB::table('proxbod')->updateOrInsert(
                        [
                            'id_producto' => $procedureResult->producto_id,
                            'id_bodega' => $bodegaStock
                        ],
                        [
                            'pxb_saldo_inicial' => $stockInicial,
                            'pxb_saldo_final' => $stockInicial,
                            'pxb_qty_ingresos' => 0,
                            'pxb_qty_egresos' => 0,
                            'pxb_qty_ajustes' => 0,
                            'estado_pxb' => 'ACT'
                        ]
                    );
                    Log::info('Stock inicial creado', ['producto' => $procedureResult->producto_id, 'bodega' => $bodegaStock, 'cantidad' => $stockInicial]);
                }

                return redirect()
                    ->route('productos.index')
                    ->with('success', $procedureResult->message);
            } else {
                // Si falló, eliminar la imagen si se subió
                if ($nombreImagen) {
                    $rutaImagen = public_path('assets/img/productos/' . $nombreImagen);
                    if (File::exists($rutaImagen)) {
                        File::delete($rutaImagen);
                    }
                }

                return back()
                    ->withInput()
                    ->with('error', $procedureResult->message);
            }

        } catch (\Exception $e) {
            // Eliminar imagen si hubo error
            if (isset($nombreImagen)) {
                $rutaImagen = public_path('assets/img/productos/' . $nombreImagen);
                if (File::exists($rutaImagen)) {
                    File::delete($rutaImagen);
                }
            }

            return back()
                ->withInput()
                ->with('error', 'Error al registrar el producto: ' . $e->getMessage());
        }
    }

    /**
     * RF2.2 - Mostrar formulario de edición
     */
    public function edit($id)
    {
        $producto = Productos::findOrFail($id);
        $unidadesMedida = UnidadMedida::all();
        $categorias = Categoria::activas()->orderBy('cat_descripcion')->get();
        // Usar modelo Proveedor directamente (más robusto)
        $proveedores = Proveedor::where('estado_prv', 'ACT')->get();

        // Obtener stock de TODAS las bodegas desde vista v_inventario_bodega (SEGURO)
        $stockBodegas = DB::table('v_inventario_bodega')
            ->where('id_producto', $id)
            ->orderBy('id_bodega')
            ->get();

        return view('productos.edit', compact('producto', 'unidadesMedida', 'categorias', 'stockBodegas', 'proveedores'));
    }

    /**
     * RF2.2 - Actualizar producto
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'pro_descripcion' => 'required|string|max:40',
            'id_categoria' => 'nullable|exists:categorias,id_categoria',
            'id_proveedor' => 'nullable|string|max:7', // Added validation
            'pro_um_compra' => 'required|exists:unidades_medidas,id_unidad_medida',
            'pro_um_venta' => 'required|exists:unidades_medidas,id_unidad_medida',
            'pro_valor_compra' => 'required|numeric|min:0|max:99999.99',
            'pro_precio_venta' => 'required|numeric|min:0|max:99999.99',
            'pro_imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'pro_en_oferta' => 'nullable|boolean',
            'pro_porcentaje_oferta' => 'nullable|numeric|min:0|max:100',
        ]);

        try {
            DB::beginTransaction();

            $producto = Productos::findOrFail($id);

            // Actualizar imagen si se sube una nueva
            if ($request->hasFile('pro_imagen')) {
                // Eliminar imagen anterior
                if ($producto->pro_imagen) {
                    $rutaAnterior = public_path('assets/img/productos/' . $producto->pro_imagen);
                    if (File::exists($rutaAnterior)) {
                        File::delete($rutaAnterior);
                    }
                }

                // Guardar nueva imagen
                $imagen = $request->file('pro_imagen');
                $nombreImagen = $producto->id_producto . '_' . time() . '.' . $imagen->getClientOriginalExtension();

                $rutaDestino = public_path('assets/img/productos');
                if (!File::exists($rutaDestino)) {
                    File::makeDirectory($rutaDestino, 0755, true);
                }

                $imagen->move($rutaDestino, $nombreImagen);
                $validated['pro_imagen'] = $nombreImagen;
            }

            $producto->update([
                'pro_descripcion' => strtoupper($validated['pro_descripcion']),
                'id_categoria' => $validated['id_categoria'] ?? null,
                'id_proveedor' => $validated['id_proveedor'] ?? null, // Added update
                'pro_um_compra' => $validated['pro_um_compra'],
                'pro_um_venta' => $validated['pro_um_venta'],
                'pro_valor_compra' => $validated['pro_valor_compra'],
                'pro_precio_venta' => $validated['pro_precio_venta'],
                'pro_imagen' => $validated['pro_imagen'] ?? $producto->pro_imagen,
                'pro_en_oferta' => $request->has('pro_en_oferta'),
                'pro_porcentaje_oferta' => $validated['pro_porcentaje_oferta'] ?? 0
            ]);

            DB::commit();

            return redirect()
                ->route('productos.index')
                ->with('success', 'Producto actualizado exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Error al actualizar el producto: ' . $e->getMessage());
        }
    }

    /**
     * RF2.3 - Eliminar producto (lógicamente)
     */
    public function destroy($id)
    {
        try {
            $producto = Productos::findOrFail($id);

            // Validación H3-E1: Verificar si el producto tiene transacciones asociadas
            $tieneCompras = DetalleCompra::where('id_producto', $id)->exists();

            if ($tieneCompras) {
                return back()->with(
                    'error',
                    'No se puede eliminar el producto porque tiene órdenes de compra asociadas. '
                    . 'El producto debe permanecer activo para mantener la integridad de las transacciones.'
                );
            }

            // Si no tiene transacciones, proceder con la eliminación lógica
            $producto->update(['estado_prod' => 'INA']);

            return redirect()
                ->route('productos.index')
                ->with('success', 'Producto desactivado exitosamente.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error al desactivar el producto: ' . $e->getMessage());
        }
    }

    /**
     * API: Obtener productos de un proveedor específico
     * GET /api/productos/proveedor/{id}
     */
    public function porProveedor($id)
    {
        try {
            // Obtener productos con stock actual
            $productos = DB::table('productos as p')
                ->leftJoin('proxbod as pb', 'p.id_producto', '=', 'pb.id_producto')
                ->where('p.id_proveedor', $id)
                ->where('p.estado_prod', 'ACT')
                ->select(
                    'p.id_producto',
                    'p.pro_descripcion',
                    'p.pro_valor_compra',
                    'p.pro_stock_minimo',
                    'p.pro_stock_maximo',
                    DB::raw('COALESCE(SUM(pb.pxb_saldo_final), 0) as stock_actual')
                )
                ->groupBy('p.id_producto', 'p.pro_descripcion', 'p.pro_valor_compra', 'p.pro_stock_minimo', 'p.pro_stock_maximo')
                ->orderBy('p.pro_descripcion')
                ->get();

            // Calcular límite de compra con margen del 50%
            $productos->transform(function ($prod) {
                $maximo = $prod->pro_stock_maximo > 0 ? $prod->pro_stock_maximo : 999999;

                // Margen de tolerancia del 50% (Igual que en OrdenCompraController)
                $maximoConMargen = $maximo * 1.50;

                // Disponible considerando lo que ya hay en bodega
                $disponible = $maximoConMargen - $prod->stock_actual;
                $disponible = max(0, (int) $disponible);

                $prod->max_compra_fs = $disponible; // 'fs' = Full Stock (con margen)
                return $prod;
            });

            return response()->json([
                'success' => true,
                'data' => $productos
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener productos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Migrar productos a MongoDB
     * POST /productos/migrar-mongo
     */
    public function migrarAMongo()
    {
        try {
            // Obtener todos los productos desde PostgreSQL usando la vista
            $productos = DB::connection('pgsql')
                ->table('v_inventario_bodega')
                ->get();

            $sincronizados = 0;
            $errores = 0;

            foreach ($productos as $producto) {
                try {
                    $datos = (array) $producto;
                    $postgresId = $datos['id_producto'] ?? null;

                    if (!$postgresId) {
                        $errores++;
                        continue;
                    }

                    // Agregar metadatos de sincronización
                    $datos['postgres_id'] = $postgresId;
                    $datos['sincronizado_at'] = now()->toDateTimeString();

                    // Insertar o actualizar en MongoDB
                    DB::connection('mongodb')
                        ->table('productos_sync')
                        ->updateOrInsert(
                            ['postgres_id' => $postgresId],
                            $datos
                        );

                    $sincronizados++;
                } catch (\Exception $e) {
                    $errores++;
                    Log::error("Error migrando producto {$producto->id_producto}: " . $e->getMessage());
                }
            }

            Log::info("Migración MongoDB productos completada: {$sincronizados} sincronizados, {$errores} errores");

            return response()->json([
                'success' => true,
                'message' => 'Migración completada',
                'sincronizados' => $sincronizados,
                'errores' => $errores
            ]);

        } catch (\Exception $e) {
            Log::error('Error en migración de productos a MongoDB: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error en migración: ' . $e->getMessage()
            ], 500);
        }
    }
}
