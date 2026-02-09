<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleCompra extends Model
{
    protected $table = 'detalle_compras';
    protected $primaryKey = 'id_detalle';
    public $timestamps = false;

    protected $fillable = [
        'id_compra',
        'id_producto',
        'dc_cantidad',
        'dc_precio',
        'dc_subtotal'
    ];

    protected $casts = [
        'dc_cantidad' => 'integer',
        'dc_precio' => 'decimal:2',
        'dc_subtotal' => 'decimal:2',
    ];

    /**
     * El detalle pertenece a una orden de compra
     */
    public function compra()
    {
        return $this->belongsTo(Compra::class, 'id_compra', 'id_compra');
    }

    /**
     * El detalle pertenece a un producto
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    /**
     * Calcular el subtotal automáticamente
     */
    public static function boot()
    {
        parent::boot();

        static::creating(function ($detalle) {
            $detalle->dc_subtotal = $detalle->dc_cantidad * $detalle->dc_precio;
        });

        static::updating(function ($detalle) {
            $detalle->dc_subtotal = $detalle->dc_cantidad * $detalle->dc_precio;
        });
    }
}
