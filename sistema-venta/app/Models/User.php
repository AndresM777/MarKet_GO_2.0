<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // 1. Le decimos que use TU TABLA de personal
    protected $table = 'usuarios_sistema';

    // 2. Definimos los campos que puede llenar
    protected $fillable = [
        'nombre_completo',
        'usuario',
        'password',
        'rol_postgres',  // ← Rol de PostgreSQL vinculado
        'estado',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // 3. ¡IMPORTANTE! Laravel busca 'email' por defecto.
    // Aquí le decimos que para MarketGO use 'usuario'
    public function getAuthIdentifierName()
    {
        return 'usuario';
    }
}
