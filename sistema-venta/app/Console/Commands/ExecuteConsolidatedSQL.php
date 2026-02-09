<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExecuteConsolidatedSQL extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:execute-consolidated';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ejecuta el script SQL consolidado con datos, vistas, procedures y roles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Ejecutando script SQL consolidado...');

        $sqlFile = base_path('SQL_Consolidado_Clean.sql');

        if (!file_exists($sqlFile)) {
            $this->error('Archivo SQL_Consolidado_Clean.sql no encontrado');
            return 1;
        }

        try {
            $sql = file_get_contents($sqlFile);
            DB::unprepared($sql);

            $this->info('✓ Script ejecutado exitosamente');

            // Verificar resultados
            $this->info('');
            $this->info('Verificando resultados:');
            $this->info('  Ciudades: ' . DB::table('ciudades')->count());
            $this->info('  Unidades de medida: ' . DB::table('unidades_medidas')->count());
            $this->info('  Categorías: ' . DB::table('categorias')->count());
            $this->info('  Departamentos: ' . DB::table('departamentos')->count());
            $this->info('  Roles: ' . DB::table('roles')->count());

            return 0;
        } catch (\Exception $e) {
            $this->error('Error al ejecutar el script:');
            $this->error($e->getMessage());
            return 1;
        }
    }
}
