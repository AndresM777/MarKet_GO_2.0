<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnidadMedidaSeeder extends Seeder
{
    public function run(): void
    {
        $unidades = [
            ['id_Unidad_Medida' => 'UNI', 'um_Descripcion' => 'UNIDAD'],
            ['id_Unidad_Medida' => 'KG', 'um_Descripcion' => 'KILOGRAMO'],
            ['id_Unidad_Medida' => 'LT', 'um_Descripcion' => 'LITRO'],
            ['id_Unidad_Medida' => 'DOC', 'um_Descripcion' => 'DOCENA'],
            ['id_Unidad_Medida' => 'CAJ', 'um_Descripcion' => 'CAJA'],
            ['id_Unidad_Medida' => 'GR', 'um_Descripcion' => 'GRAMO'],
            ['id_Unidad_Medida' => 'ML', 'um_Descripcion' => 'MILILITRO'],
            ['id_Unidad_Medida' => 'PAQ', 'um_Descripcion' => 'PAQUETE'],
        ];

        DB::table('UNIDADES_MEDIDAS')->insert($unidades);
    }
}
