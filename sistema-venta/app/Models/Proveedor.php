<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Proveedor extends Model
{
    protected $table = 'proveedores';
    protected $primaryKey = 'id_proveedor';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_proveedor',
        'prv_nombre',
        'prv_ruc',
        'prv_telefono',
        'prv_email',
        'id_ciudad',
        'prv_celular',
        'prv_direccion',
        'estado_prv'
    ];

    /**
     * Relación con Ciudad
     */
    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad', 'id_ciudad');
    }

    /**
     * Relación con Compras
     */
    public function compras()
    {
        return $this->hasMany(Compra::class, 'id_proveedor', 'id_proveedor');
    }

    /**
     * Scope para proveedores activos
     */
    public function scopeActivos($query)
    {
        return $query->where('estado_prv', 'ACT');
    }

    /**
     * Verificar si tiene transacciones
     */
    public function tieneTransacciones()
    {
        return $this->compras()->exists();
    }

    /**
     * Obtener coordenadas GPS como array
     * CORREGIDO: Usando ST_X y ST_Y correctamente
     */
    public function getCoordenadasAttribute()
    {
        if (!$this->id_proveedor) {
            return null;
        }

        try {
            $result = DB::selectOne("
                SELECT
                    ST_Y(prv_ubicacion_gps) as latitud,
                    ST_X(prv_ubicacion_gps) as longitud
                FROM proveedores
                WHERE id_proveedor = ?
                AND prv_ubicacion_gps IS NOT NULL
            ", [$this->id_proveedor]);

            if ($result && isset($result->latitud) && isset($result->longitud)) {
                return [
                    'lat' => (float) $result->latitud,
                    'lng' => (float) $result->longitud
                ];
            }
        } catch (\Exception $e) {
            \Log::error("Error al obtener coordenadas: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Establecer coordenadas GPS
     * CORREGIDO: Sintaxis correcta para PostGIS
     */
    public static function setUbicacionGPS($id_proveedor, $latitud, $longitud)
    {
        if (!$latitud || !$longitud) {
            return false;
        }

        try {
            // Validar rangos
            if ($latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
                \Log::error("Coordenadas fuera de rango: lat={$latitud}, lng={$longitud}");
                return false;
            }

            // Actualizar con ST_SetSRID y ST_MakePoint
            $affected = DB::update("
                UPDATE proveedores
                SET prv_ubicacion_gps = ST_SetSRID(ST_MakePoint(?, ?), 4326)
                WHERE id_proveedor = ?
            ", [$longitud, $latitud, $id_proveedor]);

            return $affected > 0;

        } catch (\Exception $e) {
            \Log::error("Error al guardar ubicación GPS: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Eliminar ubicación GPS
     */
    public static function eliminarUbicacionGPS($id_proveedor)
    {
        try {
            return DB::update("
                UPDATE proveedores
                SET prv_ubicacion_gps = NULL
                WHERE id_proveedor = ?
            ", [$id_proveedor]) > 0;
        } catch (\Exception $e) {
            \Log::error("Error al eliminar ubicación GPS: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener proveedores cercanos a una ubicación
     * @param float $lat Latitud
     * @param float $lng Longitud
     * @param float $radio Radio en kilómetros
     * @return \Illuminate\Support\Collection
     */
    public static function getCercanos($lat, $lng, $radio = 5)
    {
        try {
            return DB::select("
                SELECT
                    id_proveedor,
                    prv_nombre,
                    ST_Distance(
                        prv_ubicacion_gps::geography,
                        ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                    ) / 1000 AS distancia_km
                FROM proveedores
                WHERE prv_ubicacion_gps IS NOT NULL
                AND estado_prv = 'ACT'
                AND ST_Distance(
                    prv_ubicacion_gps::geography,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                ) / 1000 <= ?
                ORDER BY distancia_km
            ", [$lng, $lat, $lng, $lat, $radio]);
        } catch (\Exception $e) {
            \Log::error("Error al buscar proveedores cercanos: " . $e->getMessage());
            return collect([]);
        }
    }
}
