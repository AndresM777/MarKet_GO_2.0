<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnidadMedida extends Model
{
    protected $table = 'unidades_medidas';
    protected $primaryKey = 'id_unidad_medida';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_unidad_medida',
        'um_descripcion'
    ];

    /**
     * Relación con productos (unidad de compra)
     */
    public function productosCompra()
    {
        return $this->hasMany(Productos::class, 'pro_um_compra', 'id_unidad_medida');
    }

    /**
     * Relación con productos (unidad de venta)
     */
    public function productosVenta()
    {
        return $this->hasMany(Productos::class, 'pro_um_venta', 'id_unidad_medida');
    }
}
