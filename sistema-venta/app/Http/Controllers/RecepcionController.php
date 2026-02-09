<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecepcionController extends Controller
{
    /**
     * Lista de recepciones usando stored procedure (SEGURO)
     */
    public function index(Request $request)
    {
        try {
            // Usar stored procedure para listar recepciones
            $recepciones = DB::select(
                "SELECT * FROM p_listar_recepciones(?)",
                [$request->input('estado')]
            );

            return view('recepciones.index', [
                'recepciones' => collect($recepciones)
            ]);

        } catch (\Exception $e) {
            return view('recepciones.index', [
                'recepciones' => collect([]),
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Ver detalle de recepción usando stored procedures (SEGURO)
     */
    public function show($id)
    {
        try {
            // Obtener cabecera usando procedure
            $recepcionResult = DB::select("SELECT * FROM p_detalle_recepcion(?)", [$id]);

            if (empty($recepcionResult)) {
                return redirect()->route('recepciones.index')->with('error', 'Recepción no encontrada');
            }

            $recepcion = $recepcionResult[0];

            // Obtener orden de compra usando vista (si existe id_compra)
            $ordenCompra = null;
            if (!empty($recepcion->id_compra)) {
                $ocResult = DB::select(
                    "SELECT * FROM v_compras_cabecera WHERE id_compra = ?",
                    [$recepcion->id_compra]
                );
                $ordenCompra = !empty($ocResult) ? $ocResult[0] : null;
            }

            // Obtener items usando procedure
            $detalle = DB::select("SELECT * FROM p_items_recepcion(?)", [$id]);

            return view('recepciones.show', [
                'recepcion' => $recepcion,
                'ordenCompra' => $ordenCompra,
                'detalle' => collect($detalle)
            ]);
        } catch (\Exception $e) {
            return redirect()->route('recepciones.index')->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Firmar/Confirmar recepción usando stored procedure (SEGURO)
     */
    public function confirmar(Request $request, $id)
    {
        try {
            $firma = $request->input('firma_responsable', auth()->user()->nombre_completo ?? 'Sistema');
            $bodega = $request->input('id_bodega', 'BOD0001');

            // Usar stored procedure (ya existente)
            $result = DB::select("SELECT p_confirmar_recepcion(?, ?, ?) as mensaje", [$id, $bodega, $firma]);
            $mensaje = $result[0]->mensaje ?? 'Sin respuesta';

            if (str_contains($mensaje, 'ERROR')) {
                return back()->with('error', $mensaje);
            }

            return redirect()
                ->route('recepciones.index')
                ->with('success', '✅ ' . $mensaje);
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Rechazar/Anular recepción usando stored procedure (SEGURO)
     */
    public function anular(Request $request, $id)
    {
        try {
            $motivo = $request->input('motivo_rechazo', 'Sin motivo');

            // Usar stored procedure para rechazar
            $result = DB::select("SELECT p_rechazar_recepcion(?, ?) as mensaje", [$id, $motivo]);
            $mensaje = $result[0]->mensaje ?? 'Sin respuesta';

            if (str_contains($mensaje, 'ERROR')) {
                return back()->with('error', $mensaje);
            }

            return redirect()
                ->route('recepciones.index')
                ->with('success', $mensaje);
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}

