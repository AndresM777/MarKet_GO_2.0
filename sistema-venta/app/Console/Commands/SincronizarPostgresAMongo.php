<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SincronizarPostgresAMongo extends Command
{
    /**
     * Nombre y firma del comando
     * Uso: php artisan sync:postgres-mongo
     */
    protected $signature = 'sync:postgres-mongo 
                            {--tabla=usuarios : Tabla de PostgreSQL a sincronizar}
                            {--forzar : Forzar sincronización completa ignorando última fecha}';

    protected $description = 'Sincroniza datos de PostgreSQL a MongoDB (carga incremental)';

    /**
     * Ejecutar el comando
     */
    public function handle()
    {
        $tabla = $this->option('tabla');
        $forzar = $this->option('forzar');

        $this->info("=== SINCRONIZACIÓN PostgreSQL → MongoDB ===");
        $this->info("Tabla origen: {$tabla}");
        $this->info("Fecha/hora: " . now()->toDateTimeString());
        $this->newLine();

        try {
            // 1. Obtener la última fecha de sincronización desde MongoDB
            $ultimaFecha = $this->obtenerUltimaFechaSincronizacion($tabla, $forzar);

            if ($ultimaFecha) {
                $this->info("Última sincronización: {$ultimaFecha}");
            } else {
                $this->warn("Primera sincronización (carga completa)");
            }

            // 2. Consultar registros nuevos/actualizados en PostgreSQL
            $registros = $this->obtenerRegistrosPostgres($tabla, $ultimaFecha);
            $total = count($registros);

            if ($total === 0) {
                $this->info("✓ No hay registros nuevos para sincronizar.");
                return Command::SUCCESS;
            }

            $this->info("Registros a sincronizar: {$total}");
            $bar = $this->output->createProgressBar($total);
            $bar->start();

            // 3. Insertar/Actualizar en MongoDB
            $sincronizados = 0;
            $errores = 0;

            foreach ($registros as $registro) {
                try {
                    $this->sincronizarAMongo($tabla, $registro);
                    $sincronizados++;
                } catch (\Exception $e) {
                    $errores++;
                    Log::error("Error sincronizando registro ID {$registro->id}: " . $e->getMessage());
                }
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            // 4. Resumen
            $this->info("=== RESUMEN ===");
            $this->info("✓ Sincronizados: {$sincronizados}");
            if ($errores > 0) {
                $this->error("✗ Errores: {$errores}");
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error fatal: " . $e->getMessage());
            Log::error("Sincronización fallida: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Obtener la última fecha de sincronización guardada en MongoDB
     */
    private function obtenerUltimaFechaSincronizacion(string $tabla, bool $forzar): ?string
    {
        if ($forzar) {
            return null;
        }

        try {
            // Buscamos el registro más reciente en la colección de MongoDB
            $ultimoRegistro = DB::connection('mongodb')
                ->table($tabla . '_sync')
                ->orderBy('updated_at', 'desc')
                ->first();

            return $ultimoRegistro['updated_at'] ?? null;
        } catch (\Exception $e) {
            // Si falla (primera vez, colección no existe), retornamos null
            return null;
        }
    }

    /**
     * Consultar registros de PostgreSQL con updated_at > última fecha
     */
    private function obtenerRegistrosPostgres(string $tabla, ?string $ultimaFecha): array
    {
        $query = DB::connection('pgsql')->table($tabla);

        if ($ultimaFecha) {
            $query->where('updated_at', '>', $ultimaFecha);
        }

        return $query->orderBy('updated_at', 'asc')->get()->toArray();
    }

    /**
     * Insertar o actualizar registro en MongoDB usando postgres_id como referencia
     */
    private function sincronizarAMongo(string $tabla, object $registro): void
    {
        $coleccion = $tabla . '_sync';

        // Convertir objeto a array
        $datos = (array) $registro;

        // Agregar campo postgres_id para evitar duplicados
        $postgresId = $datos['id'] ?? null;

        if (!$postgresId) {
            throw new \Exception("El registro no tiene campo 'id'");
        }

        // Agregar metadatos de sincronización
        $datos['postgres_id'] = $postgresId;
        $datos['sincronizado_at'] = now()->toDateTimeString();

        // updateOrInsert: Si existe postgres_id, actualiza; si no, inserta
        DB::connection('mongodb')
            ->table($coleccion)
            ->updateOrInsert(
                ['postgres_id' => $postgresId],  // Criterio de búsqueda
                $datos                            // Datos a insertar/actualizar
            );
    }
}
