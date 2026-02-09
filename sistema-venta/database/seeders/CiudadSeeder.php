<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CiudadSeeder extends Seeder
{
    public function run(): void
    {
        $ciudades = [
            ['id_ciudad' => 'UIO', 'ciu_descripcion' => 'QUITO'],
            ['id_ciudad' => 'GYE', 'ciu_descripcion' => 'GUAYAQUIL'],
            ['id_ciudad' => 'CUE', 'ciu_descripcion' => 'CUENCA'],
            ['id_ciudad' => 'AMB', 'ciu_descripcion' => 'AMBATO'],
            ['id_ciudad' => 'MCH', 'ciu_descripcion' => 'MACHALA'],
            ['id_ciudad' => 'MIL', 'ciu_descripcion' => 'MANTA'],
            ['id_ciudad' => 'LOJ', 'ciu_descripcion' => 'LOJA'],
            ['id_ciudad' => 'RIE', 'ciu_descripcion' => 'RIOBAMBA'],
            ['id_ciudad' => 'ESM', 'ciu_descripcion' => 'ESMERALDAS'],
            ['id_ciudad' => 'IBA', 'ciu_descripcion' => 'IBARRA'],
            ['id_ciudad' => 'SCO', 'ciu_descripcion' => 'SANTO DOMINGO'],
            ['id_ciudad' => 'LAT', 'ciu_descripcion' => 'LATACUNGA'],
        ];

        DB::table('ciudades')->insert($ciudades);
    }
}
