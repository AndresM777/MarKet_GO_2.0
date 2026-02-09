<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AjusteController extends Controller
{
    /**
     * Lista de ajustes y transferencias
     */
    public function index(Request $request)
    {
        try {
            $tipo = $request->input('tipo'); // AJU, TRA o null para todos

            $ajustes = DB::select(
                "SELECT * FROM p_listar_ajustes(?)",
                [$tipo]
            );

            // Obtener bodegas para el formulario
            $bodegas = DB::select("SELECT id_bodega, bod_descripcion FROM bodegas WHERE estado_bode = 'ACT' ORDER BY bod_descripcion");

            return view('ajustes.index', [
                'ajustes' => collect($ajustes),
                'bodegas' => collect($bodegas),
                'tipoFiltro' => $tipo
            ]);

        } catch (\Exception $e) {
            return view('ajustes.index', [
                'ajustes' => collect([]),
                'bodegas' => collect([]),
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Formulario para crear ajuste
     */
    public function create()
    {
        try {
            $bodegas = DB::select("SELECT id_bodega, bod_descripcion FROM bodegas WHERE estado_bode = 'ACT' ORDER BY bod_descripcion");

            return view('ajustes.create', [
                'bodegas' => collect($bodegas)
            ]);
        } catch (\Exception $e) {
            return redirect()->route('ajustes.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Crear ajuste de inventario
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'descripcion' => 'required|string|max:30',
            'id_bodega' => 'required|string|max:7',
            'productos' => 'required|array|min:1',
            'productos.*.id' => 'required|string|max:7',
            'productos.*.cantidad' => 'required|integer'
        ]);

        try {
            $result = DB::select("
                SELECT * FROM p_crear_ajuste(
                    p_descripcion := ?::VARCHAR,
                    p_id_bodega := ?::VARCHAR,
                    p_productos := ?::JSONB,
                    p_usuario := ?::VARCHAR
                )
            ", [
                $validated['descripcion'],
                $validated['id_bodega'],
                json_encode($validated['productos']),
                auth()->user()->name ?? 'SISTEMA'
            ]);

            if (!empty($result) && $result[0]->success) {
                return response()->json([
                    'success' => true,
                    'message' => $result[0]->message,
                    'ajuste_id' => $result[0]->ajuste_id
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result[0]->message ?? 'Error desconocido'
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Error al crear ajuste: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Formulario para transferencia entre bodegas
     */
    public function transferencia()
    {
        try {
            $bodegas = DB::select("SELECT id_bodega, bod_descripcion FROM bodegas WHERE estado_bode = 'ACT' ORDER BY bod_descripcion");

            return view('ajustes.transferencia', [
                'bodegas' => collect($bodegas)
            ]);
        } catch (\Exception $e) {
            return redirect()->route('ajustes.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Ejecutar transferencia entre bodegas
     */
    public function storeTransferencia(Request $request)
    {
        $validated = $request->validate([
            'descripcion' => 'required|string|max:30',
            'bodega_origen' => 'required|string|max:7',
            'bodega_destino' => 'required|string|max:7|different:bodega_origen',
            'productos' => 'required|array|min:1',
            'productos.*.id' => 'required|string|max:7',
            'productos.*.cantidad' => 'required|integer|min:1'
        ]);

        try {
            $result = DB::select("
                SELECT * FROM p_transferir_bodega(
                    p_descripcion := ?::VARCHAR,
                    p_bodega_origen := ?::VARCHAR,
                    p_bodega_destino := ?::VARCHAR,
                    p_productos := ?::JSONB,
                    p_usuario := ?::VARCHAR
                )
            ", [
                $validated['descripcion'],
                $validated['bodega_origen'],
                $validated['bodega_destino'],
                json_encode($validated['productos']),
                auth()->user()->name ?? 'SISTEMA'
            ]);

            if (!empty($result) && $result[0]->success) {
                return response()->json([
                    'success' => true,
                    'message' => $result[0]->message,
                    'ajuste_id' => $result[0]->ajuste_id
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result[0]->message ?? 'Error desconocido'
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Error en transferencia: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ver detalle de un ajuste
     */
    public function show($id)
    {
        try {
            // Obtener cabecera
            $ajuste = DB::selectOne("SELECT * FROM v_ajustes WHERE id_ajuste = ?", [$id]);

            if (!$ajuste) {
                return redirect()->route('ajustes.index')->with('error', 'Ajuste no encontrado');
            }

            // Obtener detalle
            $detalle = DB::select("SELECT * FROM v_ajustes_detalle WHERE id_ajuste = ?", [$id]);

            return view('ajustes.show', [
                'ajuste' => $ajuste,
                'detalle' => collect($detalle)
            ]);

        } catch (\Exception $e) {
            return redirect()->route('ajustes.index')->with('error', $e->getMessage());
        }
    }

    /**
     * API: Obtener inventario de una bodega
     */
    public function inventarioBodega(Request $request)
    {
        try {
            $bodega = $request->input('bodega');

            $inventario = DB::select("SELECT * FROM p_inventario_bodega(?)", [$bodega]);

            return response()->json([
                'success' => true,
                'data' => $inventario
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Buscar productos en una bodega específica
     */
    public function buscarProductos(Request $request)
    {
        try {
            $buscar = $request->input('q', '');
            $bodega = $request->input('bodega', 'BOD0001');

            $productos = DB::select("
                SELECT 
                    pb.id_producto,
                    p.pro_descripcion,
                    p.pro_codigo_barras,
                    pb.pxb_saldo_final as stock,
                    pb.id_bodega
                FROM proxbod pb
                JOIN productos p ON pb.id_producto = p.id_producto
                WHERE pb.id_bodega = ?
                  AND pb.pxb_saldo_final > 0
                  AND (p.pro_descripcion ILIKE ? OR p.id_producto ILIKE ? OR p.pro_codigo_barras ILIKE ?)
                ORDER BY p.pro_descripcion
                LIMIT 20
            ", [$bodega, "%$buscar%", "%$buscar%", "%$buscar%"]);

            return response()->json([
                'success' => true,
                'data' => $productos
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
