<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleCompra extends Model
{
    // ✅ NOMBRE DE LA TABLA (CRÍTICO)
    protected $table = 'proxoc';

    // ✅ SIN CLAVE PRIMARIA (porque es compuesta)
    protected $primaryKey = null;
    public $incrementing = false;

    // ✅ SIN TIMESTAMPS
    public $timestamps = false;

    // ✅ CAMPOS PERMITIDOS (pxo_subtotal es GENERADA, no se incluye)
    protected $fillable = [
        'id_compra',
        'id_producto',
        'pxo_cantidad',
        'pxo_valor',
        'estado_pxoc'
    ];

    // ✅ CASTING DE TIPOS
    protected $casts = [
        'pxo_cantidad' => 'integer',
        'pxo_valor' => 'decimal:2',
        'pxo_subtotal' => 'decimal:2',
    ];

    /**
     * Relación: El detalle pertenece a una orden de compra
     */
    public function compra()
    {
        return $this->belongsTo(Compra::class, 'id_compra', 'id_compra');
    }

    /**
     * Relación: El detalle pertenece a un producto
     */
    public function producto()
    {
        return $this->belongsTo(Productos::class, 'id_producto', 'id_producto');
    }
}
