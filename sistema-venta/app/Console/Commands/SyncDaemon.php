<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncDaemon extends Command
{
    protected $signature = 'sync:daemon 
                            {--interval=30 : Segundos entre cada sincronización}
                            {--skip-products : No sincronizar productos}
                            {--only-invoices : Solo sincronizar facturas (más rápido)}';

    protected $description = 'Ejecuta sincronización continua en tiempo real';

    protected $running = true;

    public function handle(): int
    {
        $interval = (int) $this->option('interval');
        $onlyInvoices = $this->option('only-invoices');

        // Capturar Ctrl+C para salir limpiamente
        if (extension_loaded('pcntl')) {
            pcntl_signal(SIGINT, function () {
                $this->running = false;
                $this->newLine();
                $this->warn('⏹️  Deteniendo daemon...');
            });
        }

        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║       🔄 SINCRONIZACIÓN EN TIEMPO REAL - MarketGo            ║');
        $this->info('╠══════════════════════════════════════════════════════════════╣');
        $this->info("║  Intervalo: cada {$interval} segundos                              ║");
        $this->info('║  Presiona Ctrl+C para detener                                ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->newLine();

        $cycle = 1;

        while ($this->running) {
            $startTime = microtime(true);
            $timestamp = now()->format('H:i:s');

            $this->info("━━━ Ciclo #{$cycle} - {$timestamp} ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");

            try {
                if ($onlyInvoices) {
                    // Sincronización rápida Bidireccional (Entrada/Salida Crítica)
                    $this->info("   ▼ [RX] Buscando pedidos nuevos...");
                    $this->call('sync:firebase-to-postgres');

                    $this->info("   ▲ [TX] Actualizando stock y categorías en tiempo real...");
                    $this->call('sync:products-to-firebase');
                    $this->call('sync:auxiliary-to-firebase');
                } else {
                    // Sincronización completa (Bidireccional)
                    $this->info("   ♻️ [FULL] Ejecutando ciclo completo ETL...");
                    $this->call('sync:all');
                }
            } catch (\Exception $e) {
                $this->error("   ❌ Error: " . $e->getMessage());
            }

            $elapsed = round(microtime(true) - $startTime, 2);
            $this->info("   ⏱️  Ciclo completado en {$elapsed}s");
            $this->newLine();

            // Esperar el intervalo
            $sleepSeconds = max(1, $interval - (int) $elapsed);

            for ($i = 0; $i < $sleepSeconds && $this->running; $i++) {
                sleep(1);

                // Procesar señales en cada segundo
                if (extension_loaded('pcntl')) {
                    pcntl_signal_dispatch();
                }
            }

            $cycle++;
        }

        $this->info('✅ Daemon detenido correctamente.');
        return Command::SUCCESS;
    }
}
