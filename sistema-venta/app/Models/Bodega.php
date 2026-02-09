<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bodega extends Model
{
    protected $table = 'bodegas';
    protected $primaryKey = 'id_bodega';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_bodega',
        'bod_descripcion',
        'bod_direccion',
        'bod_responsable',
        'bod_fecha_alta',
        'estado_bode'
    ];

    /**
     * Relación con inventario (proxbod)
     */
    public function inventario()
    {
        return $this->hasMany(Proxbod::class, 'id_bodega', 'id_bodega');
    }

    /**
     * Obtener productos con stock en esta bodega
     */
    public function productosConStock()
    {
        return $this->inventario()
            ->where('estado_pxb', 'ACT')
            ->where('pxb_saldo_final', '>', 0)
            ->with('producto');
    }

    /**
     * Obtener productos bajo stock mínimo en esta bodega
     */
    public function productosStockBajo()
    {
        return Proxbod::productosStockBajo($this->id_bodega);
    }

    /**
     * Scope: solo bodegas activas
     */
    public function scopeActivas($query)
    {
        return $query->where('estado_bode', 'ACT');
    }

    public function isActiva()
    {
        return $this->estado_bode === 'ACT';
    }
}
