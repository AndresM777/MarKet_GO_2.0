<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ciudad extends Model
{
    protected $table = 'ciudades';
    protected $primaryKey = 'id_ciudad';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_ciudad',
        'ciu_descripcion'
    ];

    /**
     * Relación con Proveedores
     */
    public function proveedores()
    {
        return $this->hasMany(Proveedor::class, 'id_ciudad', 'id_ciudad');
    }

    /**
     * Relación con Clientes
     */
    public function clientes()
    {
        return $this->hasMany(Cliente::class, 'id_ciudad', 'id_ciudad');
    }
}
