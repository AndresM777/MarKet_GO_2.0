<?php

namespace App\Models\Mongo;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Modelo MongoDB para la colección de usuarios sincronizados
 * Requiere: mongodb/laravel-mongodb
 */
class UsuarioMongo extends Model
{
    // Conexión a usar (definida en config/database.php)
    protected $connection = 'mongodb';

    // Nombre de la colección en MongoDB
    protected $collection = 'usuarios_sync';

    // Campos que se pueden llenar masivamente
    protected $fillable = [
        'postgres_id',      // ID original de PostgreSQL (para evitar duplicados)
        'usuario',
        'nombre_completo',
        'rol',
        'estado',
        'created_at',
        'updated_at',
        'sincronizado_at',  // Fecha de última sincronización
    ];

    // Campos de fecha
    protected $dates = [
        'created_at',
        'updated_at',
        'sincronizado_at',
    ];
}
