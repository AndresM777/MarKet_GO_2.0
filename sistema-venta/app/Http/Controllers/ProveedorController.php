<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use App\Models\Ciudad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProveedorController extends Controller
{
    /**
     * RF1.4 - Listar proveedores con búsqueda usando modelo Eloquent
     */
    public function index(Request $request)
    {
        // Usar modelo Proveedor directamente (más robusto que vista)
        $query = Proveedor::query();

        // Búsqueda por parámetro
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('id_proveedor', 'ILIKE', "%{$buscar}%")
                    ->orWhere('prv_nombre', 'ILIKE', "%{$buscar}%")
                    ->orWhere('prv_ruc', 'ILIKE', "%{$buscar}%")
                    ->orWhere('prv_telefono', 'ILIKE', "%{$buscar}%")
                    ->orWhere('prv_celular', 'ILIKE', "%{$buscar}%")
                    ->orWhere("id_ciudad", "ILIKE", "%{$buscar}%")
                    ->orWhere("estado_prv", "ILIKE", "%{$buscar}%");
            });
        }

        // Filtro por estado
        if ($request->filled('estado')) {
            $query->where('estado_prv', $request->estado);
        }

        $proveedores = $query->orderBy('id_proveedor')->get();

        return view('proveedores.index', compact('proveedores'));
    }

    /**
     * RF1.1 - Mostrar formulario de creación
     */
    public function create()
    {
        $ciudades = Ciudad::orderBy('ciu_descripcion')->get();
        return view('proveedores.create', compact('ciudades'));
    }

    /**
     * RF1.1 - Guardar nuevo proveedor CON UBICACIÓN GPS
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'prv_nombre' => 'required|string|max:60',
            'prv_ruc' => ['required', 'string', 'size:13', 'unique:proveedores,prv_ruc', 'regex:/^[0-9]{10}001$/'],
            'prv_telefono' => 'required|string|size:9|regex:/^[0-9]{9}$/',
            'prv_celular' => 'required|string|size:10|regex:/^[0-9]{10}$/',
            'prv_email' => 'required|email|max:60',
            'prv_direccion' => 'required|string|max:60',
            'id_ciudad' => 'required|exists:ciudades,id_ciudad',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
        ], [
            'prv_nombre.required' => 'La razón social es obligatoria.',
            'prv_ruc.required' => 'El RUC es obligatorio.',
            'prv_ruc.size' => 'El RUC debe tener exactamente 13 dígitos.',
            'prv_ruc.regex' => 'El RUC debe contener 13 dígitos numéricos y terminar en 001.',
            'prv_ruc.unique' => 'Este RUC ya está registrado en el sistema.',
            'prv_telefono.required' => 'El teléfono es obligatorio.',
            'prv_telefono.size' => 'El teléfono debe tener exactamente 9 dígitos.',
            'prv_telefono.regex' => 'El teléfono debe contener exactamente 9 dígitos numéricos.',
            'prv_celular.required' => 'El celular es obligatorio.',
            'prv_celular.size' => 'El celular debe tener exactamente 10 dígitos.',
            'prv_celular.regex' => 'El celular debe contener exactamente 10 dígitos numéricos.',
            'prv_email.required' => 'El correo electrónico es obligatorio.',
            'prv_email.email' => 'El correo electrónico debe tener un formato válido (ej: ejemplo@correo.com).',
            'prv_direccion.required' => 'La dirección es obligatoria.',
            'id_ciudad.required' => 'Debe seleccionar una ciudad.',
            'id_ciudad.exists' => 'La ciudad seleccionada no existe.',
        ]);

        try {
            DB::beginTransaction();

            // Generar código automático
            $ultimoProveedor = DB::table('proveedores')
                ->orderByRaw("CAST(SUBSTRING(id_proveedor FROM '[0-9]+') AS INTEGER) DESC")
                ->first();

            $nuevoNumero = $ultimoProveedor
                ? ((int) filter_var($ultimoProveedor->id_proveedor, FILTER_SANITIZE_NUMBER_INT)) + 1
                : 1;

            $nuevoCodigo = 'PRV' . str_pad($nuevoNumero, 4, '0', STR_PAD_LEFT);

            // Crear proveedor
            Proveedor::create([
                'id_proveedor' => $nuevoCodigo,
                'prv_nombre' => strtoupper($validated['prv_nombre']),
                'prv_ruc' => $validated['prv_ruc'],
                'prv_telefono' => $validated['prv_telefono'],
                'prv_celular' => $validated['prv_celular'],
                'prv_email' => strtolower($validated['prv_email']),
                'prv_direccion' => strtoupper($validated['prv_direccion']),
                'id_ciudad' => $validated['id_ciudad'],
                'estado_prv' => 'ACT'
            ]);

            // Guardar ubicación GPS con query nativa
            if ($request->filled('latitud') && $request->filled('longitud')) {
                Proveedor::setUbicacionGPS(
                    $nuevoCodigo,
                    $validated['latitud'],
                    $validated['longitud']
                );
            }

            DB::commit();

            return redirect()
                ->route('proveedores.index')
                ->with('success', "Proveedor {$nuevoCodigo} registrado exitosamente.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Error al registrar el proveedor: ' . $e->getMessage());
        }
    }

    /**
     * RF1.2 - Mostrar formulario de edición
     */
    public function edit($id)
    {
        $proveedor = Proveedor::findOrFail($id);
        $ciudades = Ciudad::orderBy('ciu_descripcion')->get();
        return view('proveedores.edit', compact('proveedor', 'ciudades'));
    }

    /**
     * RF1.2 - Actualizar proveedor CON UBICACIÓN GPS
     */
    public function update(Request $request, $id)
    {
        $proveedor = Proveedor::findOrFail($id);

        $validated = $request->validate([
            'prv_nombre' => 'required|string|max:60',
            'prv_ruc' => 'required|string|size:13|regex:/^[0-9]{13}$/|unique:proveedores,prv_ruc,' . $id . ',id_proveedor',
            'prv_telefono' => 'nullable|string|size:10|regex:/^[0-9]{10}$/',
            'prv_celular' => 'nullable|string|size:10|regex:/^[0-9]{10}$/',
            'prv_email' => 'required|email|max:60',
            'prv_direccion' => 'nullable|string|max:60',
            'id_ciudad' => 'nullable|exists:ciudades,id_ciudad',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
        ]);

        try {
            DB::beginTransaction();

            $proveedor->update([
                'prv_nombre' => strtoupper($validated['prv_nombre']),
                'prv_ruc' => $validated['prv_ruc'],
                'prv_telefono' => $validated['prv_telefono'],
                'prv_celular' => $validated['prv_celular'],
                'prv_email' => strtolower($validated['prv_email']),
                'prv_direccion' => $validated['prv_direccion'] ? strtoupper($validated['prv_direccion']) : null,
                'id_ciudad' => $validated['id_ciudad'],
            ]);

            // Actualizar ubicación GPS
            if ($request->filled('latitud') && $request->filled('longitud')) {
                Proveedor::setUbicacionGPS(
                    $id,
                    $validated['latitud'],
                    $validated['longitud']
                );
            }

            DB::commit();

            return redirect()
                ->route('proveedores.index')
                ->with('success', 'Proveedor actualizado exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Error al actualizar el proveedor: ' . $e->getMessage());
        }
    }

    /**
     * RF1.3 - Eliminar proveedor (lógicamente)
     */
    public function destroy($id)
    {
        try {
            $proveedor = Proveedor::findOrFail($id);

            // RN-PROV-02: Verificar si tiene transacciones
            if ($proveedor->tieneTransacciones()) {
                return back()->with('error', 'No se puede eliminar el proveedor porque tiene órdenes de compra asociadas. Solo puede desactivarlo.');
            }

            $proveedor->update(['estado_prv' => 'INA']);

            return redirect()
                ->route('proveedores.index')
                ->with('success', 'Proveedor desactivado exitosamente.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error al desactivar el proveedor: ' . $e->getMessage());
        }
    }

    /**
     * Migrar proveedores a MongoDB
     * POST /proveedores/migrar-mongo
     */
    public function migrarAMongo()
    {
        try {
            // Usar modelo Proveedor directamente
            $proveedores = Proveedor::all();

            $sincronizados = 0;
            $errores = 0;

            foreach ($proveedores as $proveedor) {
                try {
                    $datos = (array) $proveedor;
                    $postgresId = $datos['id_proveedor'] ?? null;

                    if (!$postgresId) {
                        $errores++;
                        continue;
                    }

                    $datos['postgres_id'] = $postgresId;
                    $datos['sincronizado_at'] = now()->toDateTimeString();

                    DB::connection('mongodb')
                        ->table('proveedores_sync')
                        ->updateOrInsert(
                            ['postgres_id' => $postgresId],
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
