<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\FirebaseService;

class SyncClientsToFirebase extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sync:clients-to-firebase {--dry-run : Simular sincronización}';

    /**
     * The console command description.
     */
    protected $description = 'Sincroniza clientes de PostgreSQL a Firebase';

    /**
     * Execute the console command.
     */
    public function handle(FirebaseService $firebase): int
    {
        $dryRun = $this->option('dry-run');

        $this->info("🔄 Iniciando sincronización de Clientes...");

        // ========================================
        // EXTRACT
        // ========================================
        $this->info("📥 [EXTRACT] Consultando clientes activos...");

        $clientes = DB::table('clientes')
            ->where('estado_cli', 'ACT')
            ->select([
                'id_cliente',
                'cli_nombre',
                'cli_ruc_ced',
                'cli_email',
                'cli_direccion',
                'cli_telefono',
                'cli_celular',
                'id_ciudad',
                'cli_porcentaje_descuento'
            ])
            ->take(500) // Limitar por lote para no saturar en pruebas
            ->get();

        $this->info("   Encontrados: {$clientes->count()} clientes");
        $this->newLine();

        if ($clientes->isEmpty()) {
            return Command::SUCCESS;
        }

        // ========================================
        // TRANSFORM
        // ========================================
        $this->info("🔧 [TRANSFORM] Transformando datos...");

        $transformedClients = $clientes->map(function ($client) {
            return [
                'id' => $client->id_cliente,
                'name' => $client->cli_nombre,
                'tax_id' => $client->cli_ruc_ced,
                'email' => $client->cli_email,
                'address' => $client->cli_direccion,
                'phone' => $client->cli_celular ?? $client->cli_telefono,
                'city_id' => $client->id_ciudad,
                'discount_percentage' => (float) $client->cli_porcentaje_descuento,
                'updated_at' => now()->toIso8601String(),
            ];
        })->toArray();

        // ========================================
        // LOAD
        // ========================================
        if ($dryRun) {
            $this->warn("🔍 [DRY-RUN] Modo simulación");
            $this->table(
                ['ID', 'Nombre', 'RUC/CI', 'Email'],
                collect($transformedClients)->take(10)->map(fn($c) => [
                    $c['id'],
                    mb_substr($c['name'], 0, 30),
                    $c['tax_id'],
                    $c['email']
                ])->toArray()
            );
            return Command::SUCCESS;
        }

        $this->info("📤 [LOAD] Sincronizando a Firebase (/clients)...");

        try {
            // Usamos syncProducts logic pero para clients (es genérico el update masivo)
            $synced = $firebase->syncProducts($transformedClients, '/clients');

            $this->newLine();
            $this->info("✅ Clientes sincronizados exitosamente: {$synced}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error al sincronizar clientes: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
