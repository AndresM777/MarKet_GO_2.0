<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\FirebaseService;

class SyncAuxiliaryTablesToFirebase extends Command
{
    protected $signature = 'sync:auxiliary-to-firebase {--dry-run}';
    protected $description = 'Sincroniza tablas auxiliares (ciudades, unidades_medida, categorias, bodegas) a Firebase';

    public function handle(FirebaseService $firebase): int
    {
        $dryRun = $this->option('dry-run');
        $this->info("🔄 Sincronizando tablas auxiliares a Firebase...");

        // 1. CIUDADES
        $this->syncTable($firebase, 'ciudades', '/auxiliares/ciudades', [
            'id_ciudad' => 'id',
            'ciu_descripcion' => 'name'
        ], $dryRun);

        // 2. UNIDADES DE MEDIDA
        $this->syncTable($firebase, 'unidades_medidas', '/auxiliares/unidades_medida', [
            'id_unidad_medida' => 'id',
            'um_descripcion' => 'name',
            'um_abreviatura' => 'abbreviation'
        ], $dryRun);

        // 3. CATEGORÍAS
        $this->syncTable($firebase, 'categorias', '/auxiliares/categorias', [
            'id_categoria' => 'id',
            'cat_descripcion' => 'name',
            'cat_padre' => 'parent_id',
            'estado_cat' => 'status'
        ], $dryRun, "estado_cat = 'ACT'");

        // 4. BODEGAS
        $this->syncTable($firebase, 'bodegas', '/auxiliares/bodegas', [
            'id_bodega' => 'id',
            'bod_descripcion' => 'name',
            'estado_bod' => 'status'
        ], $dryRun);

        $this->newLine();
        $this->info("✅ Sincronización de tablas auxiliares completada.");
        return Command::SUCCESS;
    }

    private function syncTable($firebase, $tableName, $firebasePath, $mapping, $dryRun, $where = null)
    {
        $this->info("   📦 Procesando: {$tableName}...");

        try {
            $query = DB::table($tableName);
            if ($where) {
                $query->whereRaw($where);
            }
            $records = $query->get();

            if ($records->isEmpty()) {
                $this->warn("      ⚠️ No hay registros en {$tableName}");
                return;
            }

            $transformed = $records->map(function ($record) use ($mapping) {
                $item = ['updated_at' => now()->toIso8601String()];
                foreach ($mapping as $dbCol => $fbKey) {
                    $item[$fbKey] = $record->{$dbCol} ?? null;
                }
                return $item;
            })->toArray();

            if ($dryRun) {
                $this->info("      [DRY-RUN] Se sincronizarían " . count($transformed) . " registros");
                return;
            }

            $synced = $firebase->syncProducts($transformed, $firebasePath);
            $this->info("      ✅ Sincronizados: {$synced} registros");

        } catch (\Exception $e) {
            $this->error("      ❌ Error en {$tableName}: " . $e->getMessage());
        }
    }
}
