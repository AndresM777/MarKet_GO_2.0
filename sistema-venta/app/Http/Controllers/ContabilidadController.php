<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ContabilidadController extends Controller
{
    /**
     * Listar asientos contables
     * GET /contabilidad
     */
    public function index(Request $request)
    {
        try {
            // Usar stored procedure para listar asientos (SEGURO)
            $asientos = DB::select(
                "SELECT * FROM p_listar_asientos(?, ?, ?)",
                [
                    $request->input('fecha_desde'),
                    $request->input('fecha_hasta'),
                    $request->input('estado')
                ]
            );

            // Si es request JSON, retornar JSON
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $asientos
                ]);
            }

            // Si no, retornar vista Blade con datos
            return view('contabilidad.index', ['asientos' => collect($asientos)]);

        } catch (\Exception $e) {
            Log::error('Error al listar asientos: ' . $e->getMessage());

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al obtener asientos: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al obtener asientos: ' . $e->getMessage());
        }
    }

    /**
     * Ver detalle de un asiento contable
     * GET /contabilidad/asiento/{id}
     */
    public function show(Request $request, $id)
    {
        try {
            // Obtener cabecera del asiento
            $asientoResult = DB::select("SELECT * FROM v_asientos WHERE id_asiento = ?", [$id]);

            if (empty($asientoResult)) {
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Asiento no encontrado'
                    ], 404);
                }
                return back()->with('error', 'Asiento no encontrado');
            }

            $asiento = $asientoResult[0];

            // Obtener detalle del asiento usando procedure
            $detalle = DB::select("SELECT * FROM p_detalle_asiento(?)", [$id]);

            // Si es request JSON, retornar JSON
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'asiento' => $asiento,
                        'detalle' => $detalle
                    ]
                ]);
            }

            // Si no, retornar vista Blade
            return view('contabilidad.show', [
                'asiento' => $asiento,
                'detalle' => collect($detalle)
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener asiento: ' . $e->getMessage());

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al obtener asiento: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al obtener asiento: ' . $e->getMessage());
        }
    }

    /**
     * Listar plan de cuentas
     * GET /contabilidad/cuentas
     */
    public function cuentas(Request $request)
    {
        try {
            // Usar stored procedure para listar cuentas
            $cuentas = DB::select(
                "SELECT * FROM p_listar_cuentas(?, ?)",
                [
                    $request->input('tipo'),
                    $request->input('buscar', '')
                ]
            );

            // Calcular totales
            $totalDebe = collect($cuentas)->sum('total_debe');
            $totalHaber = collect($cuentas)->sum('total_haber');

            // Si es request JSON, retornar JSON
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $cuentas,
                    'totales' => [
                        'debe' => $totalDebe,
                        'haber' => $totalHaber
                    ]
                ]);
            }

            // Si no, retornar vista Blade
            return view('contabilidad.cuentas', [
                'cuentas' => collect($cuentas),
                'totalDebe' => $totalDebe,
                'totalHaber' => $totalHaber
            ]);

        } catch (\Exception $e) {
            Log::error('Error al listar cuentas: ' . $e->getMessage());

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al obtener cuentas: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al obtener cuentas: ' . $e->getMessage());
        }
    }
}
