<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EntregaController extends Controller
{
    /**
     * Lista de entregas usando stored procedure (SEGURO)
     */
    public function index(Request $request)
    {
        try {
            // Usar stored procedure para listar entregas
            $entregas = DB::select(
                "SELECT * FROM p_listar_entregas(?)",
                [$request->input('estado')]
            );

            return view('entregas.index', [
                'entregas' => collect($entregas)
            ]);

        } catch (\Exception $e) {
            return view('entregas.index', [
                'entregas' => collect([]),
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Ver detalle de entrega usando vistas 
     */
    public function show($id)
    {
        try {
            // Usar vista para obtener cabecera
            $entregaResult = DB::select(
                "SELECT * FROM v_entregas WHERE id_entrega = ?",
                [$id]
            );

            if (empty($entregaResult)) {
                return redirect()->route('entregas.index')->with('error', 'Entrega no encontrada');
            }

            $entrega = $entregaResult[0];

            // Usar vista para detalle
            $detalle = DB::select(
                "SELECT * FROM v_entregas_detalle WHERE id_entrega = ?",
                [$id]
            );

            return view('entregas.show', [
                'entrega' => $entrega,
                'detalle' => collect($detalle)
            ]);
        } catch (\Exception $e) {
            return redirect()->route('entregas.index')->with('error', 'Error: ' . $e->getMessage());
        }
    }
}

