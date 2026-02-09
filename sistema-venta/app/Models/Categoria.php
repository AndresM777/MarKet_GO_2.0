<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'categorias';
    protected $primaryKey = 'id_categoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_categoria',
        'cat_descripcion',
        'cat_icono',
        'estado_cat'
    ];

    /**
     * Relación con productos
     */
    public function productos()
    {
        return $this->hasMany(Productos::class, 'id_categoria', 'id_categoria');
    }

    /**
     * Scope para categorías activas
     */
    public function scopeActivas($query)
    {
        return $query->where('estado_cat', 'ACT');
    }

    /**
     * Contar productos por categoría
     */
    public function cantidadProductos()
    {
        return $this->productos()->where('estado_prod', 'ACT')->count();
    }
}
