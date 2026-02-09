<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    protected $table = 'compras';
    protected $primaryKey = 'id_compra';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_compra',
        'id_proveedor',
        'oc_fecha_creacion',
        'oc_subtotal',
        'oc_iva',
        'estado_oc'
    ];

    protected $casts = [
        'oc_subtotal' => 'decimal:2',
        'oc_iva' => 'decimal:2',
    ];

    /**
     * Una orden de compra tiene muchos detalles
     */
    public function detalles()
    {
        return $this->hasMany(DetalleCompra::class, 'id_compra', 'id_compra');
    }

    /**
     * Una orden de compra pertenece a un proveedor
     */
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    /**
     * Calcular el total (subtotal + IVA)
     */
    public function getTotalAttribute()
    {
        return $this->oc_subtotal + $this->oc_iva;
    }

    /**
     * Verificar si la orden está activa (abierta)
     */
    public function isActiva()
    {
        return $this->estado_oc === 'ABI';
    }

    /**
     * Verificar si la orden está anulada
     */
    public function isAnulada()
    {
        return $this->estado_oc === 'ANU';
    }

    /**
     * Scope para órdenes activas (abiertas)
     */
    public function scopeActivas($query)
    {
        return $query->where('estado_oc', 'ABI');
    }

    /**
     * Scope para órdenes anuladas
     */
    public function scopeAnuladas($query)
    {
        return $query->where('estado_oc', 'ANU');
    }

    /**
     * Verificar si la orden está aprobada
     */
    public function isAprobada()
    {
        return $this->estado_oc === 'APR';
    }

    /**
     * Verificar si la orden está pendiente (abierta, no aprobada)
     */
    public function isPendiente()
    {
        return $this->estado_oc === 'ABI';
    }

    /**
     * Scope para órdenes pendientes (abiertas, no aprobadas)
     */
    public function scopePendientes($query)
    {
        return $query->where('estado_oc', 'ABI');
    }

    /**
     * Scope para órdenes aprobadas
     */
    public function scopeAprobadas($query)
    {
        return $query->where('estado_oc', 'APR');
    }
}
