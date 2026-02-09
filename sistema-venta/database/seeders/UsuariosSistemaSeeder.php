<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuariosSistemaSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'usuario' => 'admin01',
                'password' => Hash::make('admin123'),
                'nombre_completo' => 'Administrador Principal',
                'rol' => 'ADMINISTRADOR',  // ← CORREGIDO
                'estado' => 'ACT',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'usuario' => 'cajero01',
                'password' => Hash::make('cajero123'),
                'nombre_completo' => 'Cajero de Sitio',
                'rol' => 'CAJERO',  // ← CORREGIDO
                'estado' => 'ACT',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'usuario' => 'vendedor01',
                'password' => Hash::make('vendedor123'),
                'nombre_completo' => 'Vendedor Operativo',
                'rol' => 'OPERATIVO',  // ← CORREGIDO
                'estado' => 'ACT',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('usuarios_sistema')->insert($usuarios);
    }
}
