<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Ciudad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClienteController extends Controller
{
    /**
     * RF3.4 - Listar clientes con búsqueda y filtros usando modelo Eloquent
     */
    public function index(Request $request)
    {
        // Usar modelo Cliente directamente (más robusto que vista)
        $query = Cliente::with('ciudad');

        // 1. Lógica de Búsqueda (por texto)
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('id_cliente', 'ILIKE', "%{$buscar}%")
                    ->orWhere('cli_nombre', 'ILIKE', "%{$buscar}%")
                    ->orWhere('cli_ruc_ced', 'ILIKE', "%{$buscar}%")
                    ->orWhere('cli_email', 'ILIKE', "%{$buscar}%");
            });
        }

        // 2. Lógica de Estado
        if ($request->filled('estado')) {
            $query->where('estado_cli', $request->estado);
        } else {
            // Por defecto solo activos
            $query->where('estado_cli', 'ACT');
        }

        // 3. Ordenamiento
        $query->orderByRaw("CAST(SUBSTRING(id_cliente FROM 4) AS INTEGER) ASC");

        $clientes = $query->get();

        // Si es request JSON (para facturas)
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $clientes->map(function ($cliente) {
                    return [
                        'id_cliente' => $cliente->id_cliente,
                        'nombre' => trim($cliente->cli_nombre),
                        'identificacion' => $cliente->cli_ruc_ced,
                        'cli_afiliado' => (bool) ($cliente->cli_afiliado ?? false),
                        'cli_porcentaje_descuento' => (float) ($cliente->cli_porcentaje_descuento ?? 0)
                    ];
                })
            ]);
        }

        return view('clientes.index', compact('clientes'));
    }

    /**
     * RF3.1 - Mostrar formulario de creación
     */
    public function create()
    {
        $ciudades = Ciudad::orderBy('ciu_descripcion')->get();
        return view('clientes.create', compact('ciudades'));
    }

    /**
     * RF3.1 - Guardar nuevo cliente usando p_crear_cliente()
     */
    public function store(Request $request)
    {
        // REGISTRO RÁPIDO DESDE FACTURAS
        if ($request->input('registro_rapido')) {
            $validated = $request->validate([
                'cli_ruc_ced' => 'required|string|min:10|max:13|unique:clientes,cli_ruc_ced',
                'cli_nombre' => 'required|string|max:60',
                'cli_telefono' => 'required|regex:/^\d{10}$/',
                'cli_email' => 'nullable|email|max:60',
                'cli_direccion' => 'nullable|string|max:100'
            ]);

            try {
                $params = [
                    strtoupper($validated['cli_nombre']),
                    trim($validated['cli_ruc_ced']),
                    null,
                    $validated['cli_telefono'],
                    null,
                    $validated['cli_email'] ?? 'sincorreo@ejemplo.com',
                    $validated['cli_direccion'] ?? null,
                    null,
                    false,
                    0
                ];

                $result = DB::select("SELECT * FROM p_crear_cliente(?, ?, NULL, NULL, ?, NULL, ?, ?, NULL, ?, ?)", $params);

                if ($result[0]->success) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Cliente registrado',
                        'data' => ['id_cliente' => $result[0]->id_cliente]
                    ]);
                } else {
                    return response()->json(['success' => false, 'message' => $result[0]->message], 400);
                }
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
            }
        }

        // REGISTRO NORMAL
        $validated = $request->validate([
            'cli_nombre' => 'required|string|max:40',
            'cli_ruc_ced' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $valor = trim($value);
                    $longitud = strlen($valor);

                    if ($longitud === 10) {
                        if (!preg_match('/^[0-9]{10}$/', $valor)) {
                            $fail('La cédula debe contener exactamente 10 dígitos numéricos');
                        }
                    } elseif ($longitud === 13) {
                        if (!preg_match('/^[0-9]{13}$/', $valor)) {
                            $fail('El RUC debe contener exactamente 13 dígitos numéricos');
                        } elseif (!str_ends_with($valor, '001')) {
                            $fail('El RUC debe terminar en 001');
                        }
                    } else {
                        $fail('Debe ingresar una cédula válida (10 dígitos) o un RUC válido (13 dígitos terminados en 001)');
                    }
                }
            ],
            'cli_telefono' => 'nullable|regex:/^\d{10}$/',
            'cli_celular' => 'nullable|regex:/^\d{10}$/',
            'cli_email' => 'required|email|max:60',
            'id_ciudad' => 'nullable|exists:ciudades,id_ciudad',
            'cli_direccion' => 'nullable|string|max:100',
            'cli_sexo' => 'nullable|in:M,F,O',
            'cli_fecha_nacimiento' => 'nullable|date|before:today',
            'cli_afiliado' => 'nullable|boolean',
            'cli_porcentaje_descuento' => 'nullable|numeric|min:0|max:100',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180'
        ], [
            'cli_telefono.regex' => 'El teléfono debe tener 10 dígitos',
            'cli_celular.regex' => 'El celular debe tener 10 dígitos',
            'cli_email.required' => 'El email es obligatorio',
            'cli_email.email' => 'Ingrese un email válido',
            'cli_fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy'
        ]);

        try {
            // Preparar parámetros para el stored procedure
            $params = [
                strtoupper(trim($validated['cli_nombre'])),
                trim($validated['cli_ruc_ced']),
                $validated['cli_sexo'] ?? null,
                $validated['cli_fecha_nacimiento'] ?? null,
                $validated['cli_telefono'] ?? null,
                $validated['cli_celular'] ?? null,
                $validated['cli_email'],
                $validated['cli_direccion'] ?? null,
                $validated['id_ciudad'] ?? null,
                $validated['cli_afiliado'] ?? false,
                $validated['cli_porcentaje_descuento'] ?? 0
            ];

            // Llamar al stored procedure
            $result = DB::select("
                SELECT * FROM p_crear_cliente(
                    p_nombre := ?,
                    p_ruc_ced := ?,
                    p_sexo := ?,
                    p_fecha_nacimiento := ?,
                    p_telefono := ?,
                    p_celular := ?,
                    p_email := ?,
                    p_direccion := ?,
                    p_id_ciudad := ?,
                    p_afiliado := ?,
                    p_porcentaje_descuento := ?
                )
            ", $params);

            if (empty($result)) {
                throw new \Exception('El procedure no retornó resultados');
            }

            $procedureResult = $result[0];

            if ($procedureResult->success) {
                // Guardar ubicación GPS si existe
                Log::info('Datos GPS recibidos', [
                    'latitud_filled' => $request->filled('latitud'),
                    'longitud_filled' => $request->filled('longitud'),
                    'latitud_raw' => $request->input('latitud'),
                    'longitud_raw' => $request->input('longitud'),
                    'latitud_validated' => $validated['latitud'] ?? 'NO EXISTE',
                    'longitud_validated' => $validated['longitud'] ?? 'NO EXISTE'
                ]);

                if ($request->filled('latitud') && $request->filled('longitud')) {
                    // El stored procedure retorna 'cliente_id', no 'id_cliente'
                    $idCliente = $procedureResult->cliente_id ?? null;
                    Log::info('Intentando guardar GPS', ['id_cliente' => $idCliente]);

                    if ($idCliente) {
                        $resultado = Cliente::setUbicacionGPS(
                            $idCliente,
                            $validated['latitud'],
                            $validated['longitud']
                        );
                        Log::info('Resultado setUbicacionGPS', ['resultado' => $resultado]);
                    }
                }

                return redirect()
                    ->route('clientes.index')
                    ->with('success', $procedureResult->message);
            } else {
                return back()
                    ->withInput()
                    ->with('error', $procedureResult->message);
            }

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Error al registrar el cliente: ' . $e->getMessage());
        }
    }

    /**
     * RF3.2 - Mostrar formulario de edición
     */
    public function edit($id)
    {
        $cliente = Cliente::findOrFail($id);
        $ciudades = Ciudad::orderBy('ciu_descripcion')->get();

        return view('clientes.edit', compact('cliente', 'ciudades'));
    }

    /**
     * RF3.2 - Actualizar cliente usando p_actualizar_cliente()
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'cli_nombre' => 'required|string|max:60',
            'cli_telefono' => 'nullable|regex:/^\d{10}$/',
            'cli_celular' => 'nullable|regex:/^\d{10}$/',
            'cli_email' => 'required|email|max:60',
            'id_ciudad' => 'nullable|exists:ciudades,id_ciudad',
            'cli_direccion' => 'nullable|string|max:100',
            'cli_sexo' => 'nullable|in:M,F,O',
            'cli_fecha_nacimiento' => 'nullable|date|before:today',
            'cli_afiliado' => 'nullable|boolean',
            'cli_porcentaje_descuento' => 'nullable|numeric|min:0|max:100',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180'
        ], [
            'cli_nombre.required' => 'El nombre es obligatorio',
            'cli_telefono.regex' => 'El teléfono debe tener 10 dígitos',
            'cli_celular.regex' => 'El celular debe tener 10 dígitos',
            'cli_email.required' => 'El email es obligatorio',
            'cli_email.email' => 'Ingrese un email válido',
            'cli_fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy'
        ]);

        try {
            // Preparar parámetros para el stored procedure (POSICIONALES)
            $params = [
                $id,                                          // 1. p_id_cliente
                strtoupper(trim($validated['cli_nombre'])),   // 2. p_nombre
                $validated['cli_sexo'] ?? null,               // 3. p_sexo
                $validated['cli_fecha_nacimiento'] ?? null,   // 4. p_fecha_nacimiento
                $validated['cli_telefono'] ?? null,           // 5. p_telefono
                $validated['cli_celular'] ?? null,            // 6. p_celular
                $validated['cli_email'],                      // 7. p_email
                $validated['cli_direccion'] ?? null,          // 8. p_direccion
                $validated['id_ciudad'] ?? null,              // 9. p_id_ciudad
                $validated['cli_afiliado'] ?? false,          // 10. p_afiliado
                $validated['cli_porcentaje_descuento'] ?? 0   // 11. p_porcentaje_descuento
            ];

            // Llamar al stored procedure (SIN nombres de parámetros)
            $result = DB::select("SELECT * FROM p_actualizar_cliente(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", $params);

            if (empty($result)) {
                throw new \Exception('El procedure no retornó resultados');
            }

            $procedureResult = $result[0];

            if ($procedureResult->success) {
                // Actualizar ubicación GPS si existe
                if ($request->filled('latitud') && $request->filled('longitud')) {
                    Cliente::setUbicacionGPS(
                        $id,
                        $validated['latitud'],
                        $validated['longitud']
                    );
                }

                return redirect()
                    ->route('clientes.index')
                    ->with('success', $procedureResult->message);
            } else {
                return back()
                    ->withInput()
                    ->with('error', $procedureResult->message);
            }

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Error al actualizar el cliente: ' . $e->getMessage());
        }
    }

    /**
     * RF3.3 - Eliminar cliente (lógicamente)
     */
    public function destroy($id)
    {
        try {
            $cliente = Cliente::findOrFail($id);
            $cliente->update(['estado_cli' => 'INA']);

            return redirect()
                ->route('clientes.index')
                ->with('success', 'Cliente desactivado exitosamente.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error al desactivar el cliente: ' . $e->getMessage());
        }
    }
    /**
     * Buscar cliente por cédula o RUC usando vista (SEGURO)
     */
    public function buscarPorCedula(Request $request)
    {
        $cedula = trim($request->input('cedula'));
        if (!$cedula) {
            return response()->json([
                'success' => false,
                'message' => 'Cédula requerida'
            ], 400);
        }

        // Buscar usando vista v_clientes (SEGURO)
        $query = DB::table('v_clientes')->where('estado', 'ACT');

        // Búsqueda EXACTA
        // El usuario solicitó que si ingresa RUC no encuentre Cédula y viceversa, debe ser exacto
        $cliente = $query->where(function ($q) use ($cedula) {
            $q->where('cedula', $cedula)
                ->orWhereRaw("TRIM(cedula) = ?", [$cedula]);
        })->first();

        if ($cliente) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id_cliente' => $cliente->id_cliente,
                    'cli_nombre' => trim($cliente->cliente),
                    'cli_ruc_ced' => trim($cliente->cedula),
                    'cli_email' => $cliente->email,
                    'cli_telefono' => $cliente->telefono ?? null,
                    'cli_afiliado' => (bool) ($cliente->afiliado ?? false),
                    'cli_porcentaje_descuento' => (float) ($cliente->descuento ?? 0)
                ]
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Cliente no encontrado'
            ]);
        }
    }

    /**
     * Obtener datos del cliente para facturas usando vista (SEGURO)
     */
    public function getDatos($id)
    {
        try {
            $cliente = DB::table('v_clientes')->where('id_cliente', $id)->first();

            if (!$cliente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cliente no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id_cliente' => $cliente->id_cliente,
                    'cli_nombre' => trim($cliente->cliente),
                    'cli_ruc_ced' => $cliente->cedula,
                    'cli_email' => $cliente->email,
                    'cli_afiliado' => (bool) ($cliente->afiliado ?? false),
                    'cli_porcentaje_descuento' => (float) ($cliente->descuento ?? 0)
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente no encontrado'
            ], 404);
        }
    }

    /**
     * Migrar clientes a MongoDB
     * POST /clientes/migrar-mongo
     */
    public function migrarAMongo()
    {
        try {
            $clientes = DB::connection('pgsql')
                ->table('v_clientes')
                ->get();

            $sincronizados = 0;
            $errores = 0;

            foreach ($clientes as $cliente) {
                try {
                    $datos = (array) $cliente;
                    $postgresId = $datos['id_cliente'] ?? null;

                    if (!$postgresId) {
                        $errores++;
                        continue;
                    }

                    $datos['postgres_id'] = $postgresId;
                    $datos['sincronizado_at'] = now()->toDateTimeString();

                    DB::connection('mongodb')
                        ->table('clientes_sync')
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
