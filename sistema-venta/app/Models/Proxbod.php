<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proxbod extends Model
{
    protected $table = 'proxbod';
    public $incrementing = false;
    public $timestamps = false;

    // Clave primaria compuesta
    protected $primaryKey = ['id_producto', 'id_bodega'];

    protected $fillable = [
        'id_producto',
        'id_bodega',
        'pxb_saldo_inicial',
        'pxb_qty_ingresos',
        'pxb_qty_egresos',
        'pxb_qty_ajustes',
        'pxb_saldo_final',
        'estado_pxb'
    ];

    protected $casts = [
        'pxb_saldo_inicial' => 'integer',
        'pxb_qty_ingresos' => 'integer',
        'pxb_qty_egresos' => 'integer',
        'pxb_qty_ajustes' => 'integer',
        'pxb_saldo_final' => 'integer'
    ];

    /**
     * Relación con Producto
     */
    public function producto()
    {
        return $this->belongsTo(Productos::class, 'id_producto', 'id_producto');
    }

    /**
     * Relación con Bodega
     */
    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'id_bodega', 'id_bodega');
    }

    /**
     * Override para manejar clave primaria compuesta
     */
    public function getKey()
    {
        return $this->id_producto . '-' . $this->id_bodega;
    }

    /**
     * Obtener stock de un producto en una bodega específica
     */
    public static function getStock($idProducto, $idBodega = 'BOD0001')
    {
        $record = self::where('id_producto', $idProducto)
            ->where('id_bodega', $idBodega)
            ->where('estado_pxb', 'ACT')
            ->first();

        return $record ? $record->pxb_saldo_final : 0;
    }

    /**
     * Obtener stock total de un producto en todas las bodegas
     */
    public static function getStockTotal($idProducto)
    {
        return self::where('id_producto', $idProducto)
            ->where('estado_pxb', 'ACT')
            ->sum('pxb_saldo_final');
    }

    /**
     * Verificar si hay suficiente stock
     */
    public static function hayStock($idProducto, $cantidad, $idBodega = 'BOD0001')
    {
        return self::getStock($idProducto, $idBodega) >= $cantidad;
    }

    /**
     * Obtener productos con stock bajo
     */
    public static function productosStockBajo($idBodega = null)
    {
        $query = self::join('productos', 'proxbod.id_producto', '=', 'productos.id_producto')
            ->join('bodegas', 'proxbod.id_bodega', '=', 'bodegas.id_bodega')
            ->whereColumn('proxbod.pxb_saldo_final', '<', 'productos.pro_stock_minimo')
            ->where('proxbod.estado_pxb', 'ACT')
            ->select(
                'proxbod.id_producto',
                'proxbod.id_bodega',
                'productos.pro_descripcion',
                'bodegas.bod_descripcion',
                'proxbod.pxb_saldo_final as stock_actual',
                'productos.pro_stock_minimo'
            );

        if ($idBodega) {
            $query->where('proxbod.id_bodega', $idBodega);
        }

        return $query->get();
    }
}
