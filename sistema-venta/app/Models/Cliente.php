<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Cliente extends Model
{
    protected $table = 'clientes';
    protected $primaryKey = 'id_cliente';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_cliente',
        'cli_nombre',
        'cli_ruc_ced',
        'cli_sexo',
        'cli_fecha_nacimiento',
        'cli_telefono',
        'cli_celular',
        'cli_email',
        'cli_direccion',
        'id_ciudad',
        'cli_afiliado',
        'cli_porcentaje_descuento',
        'estado_cli'
    ];

    /**
     * Relación con Ciudad
     */
    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad', 'id_ciudad');
    }

    /**
     * Obtener coordenadas GPS como array
     */
    public function getCoordenadasAttribute()
    {
        if (!$this->id_cliente) {
            return null;
        }

        try {
            $result = DB::selectOne("
                SELECT
                    ST_Y(cli_ubicacion_gps) as latitud,
                    ST_X(cli_ubicacion_gps) as longitud
                FROM clientes
                WHERE id_cliente = ?
                AND cli_ubicacion_gps IS NOT NULL
            ", [$this->id_cliente]);

            if ($result && isset($result->latitud) && isset($result->longitud)) {
                return [
                    'lat' => (float) $result->latitud,
                    'lng' => (float) $result->longitud
                ];
            }
        } catch (\Exception $e) {
            Log::error("Error al obtener coordenadas: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Establecer coordenadas GPS
     */
    public static function setUbicacionGPS($id_cliente, $latitud, $longitud)
    {
        Log::info("setUbicacionGPS llamado", [
            'id_cliente' => $id_cliente,
            'latitud' => $latitud,
            'longitud' => $longitud
        ]);

        if (!$latitud || !$longitud) {
            Log::warning("Coordenadas vacías, no se guarda ubicación");
            return false;
        }

        try {
            // Validar rangos
            if ($latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
                Log::error("Coordenadas fuera de rango: lat={$latitud}, lng={$longitud}");
                return false;
            }

            // Actualizar con ST_SetSRID y ST_MakePoint
            $affected = DB::update("
                UPDATE clientes
                SET cli_ubicacion_gps = ST_SetSRID(ST_MakePoint(?, ?), 4326)
                WHERE id_cliente = ?
            ", [$longitud, $latitud, $id_cliente]);

            Log::info("Ubicación GPS guardada", [
                'id_cliente' => $id_cliente,
                'filas_afectadas' => $affected
            ]);

            return $affected > 0;

        } catch (\Exception $e) {
            Log::error("Error al guardar ubicación GPS: " . $e->getMessage(), [
                'id_cliente' => $id_cliente,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'exception' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Validar RUC o Cédula
     * RUC: 13 dígitos terminados en 001
     * Cédula: 10 dígitos
     */
    public function validarRucCedula()
    {
        $valor = trim($this->cli_ruc_ced);

        // Validar RUC (13 dígitos terminados en 001)
        if (strlen($valor) === 13) {
            return preg_match('/^\d{10}001$/', $valor);
        }

        // Validar Cédula (10 dígitos)
        if (strlen($valor) === 10) {
            return preg_match('/^\d{10}$/', $valor);
        }

        return false;
    }

    /**
     * Formatear RUC/Cédula para mostrar
     */
    public function getRucCedulaFormateadoAttribute()
    {
        $valor = trim($this->cli_ruc_ced);

        if (strlen($valor) === 13) {
            // RUC: 1234567890-001
            return substr($valor, 0, 10) . '-001';
        }

        return $valor;
    }
}
