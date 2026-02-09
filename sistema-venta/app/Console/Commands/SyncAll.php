<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncAll extends Command
{
    protected $signature = 'sync:all 
                            {--dry-run : Simular sin escribir cambios}
                            {--skip-images : No sincronizar imágenes a GitHub}';

    protected $description = 'Ejecuta TODOS los procesos de sincronización (ETL completo)';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $skipImages = $this->option('skip-images');

        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║          🔄 SINCRONIZACIÓN COMPLETA - MarketGo               ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->newLine();

        $startTime = microtime(true);
        $errors = [];

        // ========================================
        // 1. FIREBASE → POSTGRES (Pedidos nuevos)
        // ========================================
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info('📥 [1/4] FIREBASE → POSTGRES (Pedidos)');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $options = $dryRun ? ['--dry-run' => true] : [];
        $result = $this->call('sync:firebase-to-postgres', $options);
        if ($result !== 0)
            $errors[] = 'firebase-to-postgres';
        $this->newLine();

        // ========================================
        // 2. CLIENTES → FIREBASE
        // ========================================
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info('👥 [2/4] CLIENTES → FIREBASE');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $result = $this->call('sync:clients-to-firebase', $options);
        if ($result !== 0)
            $errors[] = 'clients-to-firebase';
        $this->newLine();

        // ========================================
        // 3. TABLAS AUXILIARES → FIREBASE
        // ========================================
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info('📋 [3/4] TABLAS AUXILIARES → FIREBASE');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $result = $this->call('sync:auxiliary-to-firebase', $options);
        if ($result !== 0)
            $errors[] = 'auxiliary-to-firebase';
        $this->newLine();

        // ========================================
        // 4. PRODUCTOS → FIREBASE (incluye imágenes a GitHub)
        // ========================================
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info('📦 [4/4] PRODUCTOS → FIREBASE');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $result = $this->call('sync:products-to-firebase', $options);
        if ($result !== 0)
            $errors[] = 'products-to-firebase';
        $this->newLine();

        // ========================================
        // RESUMEN FINAL
        // ========================================
        $elapsed = round(microtime(true) - $startTime, 2);

        $this->info('╔══════════════════════════════════════════════════════════════╗');
        if (empty($errors)) {
            $this->info('║  ✅ SINCRONIZACIÓN COMPLETA EXITOSA                          ║');
        } else {
            $this->error('║  ⚠️ SINCRONIZACIÓN COMPLETADA CON ERRORES                    ║');
        }
        $this->info('╠══════════════════════════════════════════════════════════════╣');
        $this->info("║  ⏱️  Tiempo total: {$elapsed} segundos                            ║");
        $this->info('╚══════════════════════════════════════════════════════════════╝');

        if (!empty($errors)) {
            $this->error('Comandos con errores: ' . implode(', ', $errors));
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
