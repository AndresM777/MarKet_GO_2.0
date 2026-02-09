<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recepcion extends Model
{
    protected $table = 'recepciones';
    protected $primaryKey = 'id_recepcion';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_recepcion',
        'id_compra',
        'id_bodega',
        'rec_fecha_hora',
        'rec_descripcion',
        'rec_usuario',
        'rec_num_productos',
        'estado_rec'
    ];

    // Relaciones
    public function compra()
    {
        return $this->belongsTo(Compra::class, 'id_compra', 'id_compra');
    }

    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'id_bodega', 'id_bodega');
    }

    public function detalle()
    {
        return $this->hasMany(DetalleRecepcion::class, 'id_recepcion', 'id_recepcion');
    }

    // Helpers
    public function isPendiente()
    {
        return $this->estado_rec === 'PEN';
    }

    public function isConfirmada()
    {
        return $this->estado_rec === 'CON';
    }

    public function isAnulada()
    {
        return $this->estado_rec === 'ANU';
    }
}
