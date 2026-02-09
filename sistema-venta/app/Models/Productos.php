<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Productos extends Model
{
    protected $table = 'productos';
    protected $primaryKey = 'id_producto';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_producto',
        'pro_descripcion',
        'pro_codigo_barras',
        'id_categoria',
        'id_proveedor',
        'pro_um_compra',
        'pro_um_venta',
        'pro_valor_compra',
        'pro_precio_venta',
        'pro_stock_minimo',
        'pro_stock_maximo',
        'pro_fecha_vencimiento',
        'pro_imagen',
        'pro_en_oferta',
        'pro_porcentaje_oferta',
        'estado_prod'
    ];

    /**
     * Relación con inventario por bodega (KARDEX)
     */
    public function inventarioBodegas()
    {
        return $this->hasMany(Proxbod::class, 'id_producto', 'id_producto');
    }

    /**
     * Obtener stock total del producto
     */
    public function getStockTotalAttribute()
    {
        return $this->inventarioBodegas()->where('estado_pxb', 'ACT')->sum('pxb_saldo_final');
    }

    /**
     * Obtener stock en bodega principal
     */
    public function getStockPrincipalAttribute()
    {
        return Proxbod::getStock($this->id_producto, 'BOD0001');
    }

    /**
     * Verificar si está bajo stock mínimo
     */
    public function getBajoStockAttribute()
    {
        return $this->stock_total < $this->pro_stock_minimo;
    }

    /**
     * Relación con Proveedor
     */
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    /**
     * Relación con Categoría
     */
    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    /**
     * Relación con Unidad de Medida de Venta
     */
    public function unidadMedidaVenta()
    {
        return $this->belongsTo(UnidadMedida::class, 'pro_um_venta', 'id_unidad_medida');
    }

    /**
     * Relación con Unidad de Medida de Compra
     */
    public function unidadMedidaCompra()
    {
        return $this->belongsTo(UnidadMedida::class, 'pro_um_compra', 'id_unidad_medida');
    }

    /**
     * Obtener URL completa de la imagen
     */
    public function getImagenUrlAttribute()
    {
        if ($this->pro_imagen && file_exists(public_path('assets/img/productos/' . $this->pro_imagen))) {
            return asset('assets/img/productos/' . $this->pro_imagen);
        }
        return asset('assets/img/productos/default.png');
    }
}
