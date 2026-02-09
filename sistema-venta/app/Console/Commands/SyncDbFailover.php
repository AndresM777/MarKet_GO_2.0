<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Cliente;
use App\Models\Productos;
use App\Models\Compra;
use App\Models\Proxbod;
use App\Models\DetalleCompra;

class SyncDbFailover extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:db-failover 
                            {--table=all : Tabla específica a sincronizar (clientes, productos, compras, inventario)}
                            {--chunk=100 : Datosa procesar por lote}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sincroniza manualmente datos desde DB Primaria hacia DB Failover';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $table = $this->option('table');
        $chunkSize = (int) $this->option('chunk');

        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║       REPLICACIÓN DE BASE DE DATOS (Master -> Failover)      ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');

        try {
            DB::connection('pgsql_failover')->getPdo();
            $this->info("✅ Conexión a Failover establecida con éxito.");
        } catch (\Exception $e) {
            $this->error("❌ No se pudo conectar a la DB Failover: " . $e->getMessage());
            return Command::FAILURE;
        }

        if ($table === 'all' || $table === 'clientes') {
            $this->syncTable('clientes', Cliente::class, 'id_cliente', $chunkSize);
        }

        if ($table === 'all' || $table === 'productos') {
            $this->syncTable('productos', Productos::class, 'id_producto', $chunkSize);
        }

        if ($table === 'all' || $table === 'inventario') {
            $this->syncTable('proxbod', Proxbod::class, ['id_producto', 'id_bodega'], $chunkSize);
        }

        if ($table === 'all' || $table === 'compras') {
            $this->syncTable('compras', Compra::class, 'id_compra', $chunkSize);
            $this->syncTable('proxoc', DetalleCompra::class, ['id_compra', 'id_producto'], $chunkSize);
        }

        $this->newLine();
        $this->info('🚀 Sincronización manual completada.');

        return Command::SUCCESS;
    }

    protected function syncTable($tableName, $modelClass, $pk, $chunkSize)
    {
        $this->line("🔄 Sincronizando tabla: <comment>{$tableName}</comment>...");

        // Usar Query Builder directo para evitar errores de Eloquent con Claves Compuestas (Array)
        $query = DB::table($tableName);

        if (is_array($pk)) {
            foreach ($pk as $k) {
                $query->orderBy($k);
            }
        } else {
            $query->orderBy($pk);
        }

        $total = $query->count();
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $query->chunk($chunkSize, function ($records) use ($tableName, $pk, $bar) {
            foreach ($records as $record) {
                try {
                    // Convertir objeto stdClass a array
                    $attributes = (array) $record;

                    // Construir query de existencia en destino
                    $check = DB::connection('pgsql_failover')->table($tableName);

                    if (is_array($pk)) {
                        foreach ($pk as $key) {
                            $check->where($key, $attributes[$key] ?? null);
                        }
                    } else {
                        $check->where($pk, $attributes[$pk] ?? null);
                    }

                    if ($check->exists()) {
                        // Update
                        $update = DB::connection('pgsql_failover')->table($tableName);
                        if (is_array($pk)) {
                            foreach ($pk as $key) {
                                $update->where($key, $attributes[$key] ?? null);
                            }
                        } else {
                            $update->where($pk, $attributes[$pk] ?? null);
                        }
                        $update->update($attributes);
                    } else {
                        // Insert
                        DB::connection('pgsql_failover')->table($tableName)->insert($attributes);
                    }

                } catch (\Exception $e) {
                    $idStr = is_array($pk)
                        ? implode('-', array_map(fn($k) => $attributes[$k] ?? '?', $pk))
                        : ($attributes[$pk] ?? '?');
                    $this->error("Error en ID {$idStr}: " . $e->getMessage());
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
    }
}
