<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Mail;
use App\Mail\FacturaCreada;
use Carbon\Carbon;

class SyncFirebaseToPostgres extends Command
{
    protected $signature = 'sync:firebase-to-postgres 
                            {--bodega= : ID de la bodega a sincronizar (default: BOD0002)}
                            {--dry-run : Simular sin actualizar base de datos}
                            {--force-all : Forzar sincronización completa (ignorar timestamps)}';

    protected $description = 'Sincroniza cambios desde Firebase hacia PostgreSQL (Polling)';

    public function handle(FirebaseService $firebase): int
    {
        $bodegaId = $this->option('bodega') ?? config('firebase.sync_bodega_id', 'BOD0002');
        $dryRun = $this->option('dry-run');
        $forceAll = $this->option('force-all');

        $lastSyncFile = storage_path('app/last_firebase_sync.txt');
        $lastSync = ($forceAll || !file_exists($lastSyncFile)) ? null : file_get_contents($lastSyncFile);

        $this->info("🔄 Iniciando sincronización inversa (Firebase -> PostgreSQL)...");
        if ($forceAll) {
            $this->warn("   ⚠️ MODO FORZADO: Ignorando timestamps (Sincronización completa)");
        } elseif ($lastSync) {
            $this->info("   Última sincronización: {$lastSync}");
        }

        // 1. Sincronizar Productos (DESHABILITADO: El stock se controla desde PostgreSQL/Facturación)
        // $this->syncProductsFromFirebase($firebase, $bodegaId, $lastSync, $dryRun);
        $this->syncClientsFromFirebase($firebase, $lastSync, $dryRun);
        $this->syncInvoicesFromFirebase($firebase, $dryRun);

        if (!$dryRun) {
            file_put_contents($lastSyncFile, Carbon::now()->toIso8601String());
        }

        $this->newLine();
        $this->info("✅ Ciclo de sincronización inversa completado.");

        return Command::SUCCESS;
    }

    protected function syncProductsFromFirebase($firebase, $bodegaId, $lastSync, $dryRun)
    {
        $this->info("🔍 Buscando cambios en Productos...");
        $products = $firebase->getData(config('firebase.products_path', '/products'));

        if (empty($products))
            return;

        $count = 0;
        foreach ($products as $p) {
            if (!isset($p['updated_at']))
                continue;

            $fbDate = Carbon::parse($p['updated_at']);
            if (!$lastSync || $fbDate->gt(Carbon::parse($lastSync))) {
                $id = $p['id'];
                $stock = $p['stock'] ?? 0;
                $price = $p['price'] ?? 0;

                if ($dryRun) {
                    $this->info("   [DRY-RUN] Producto {$id} cambiaría");
                    continue;
                }

                try {
                    DB::transaction(function () use ($id, $bodegaId, $stock, $price) {
                        DB::table('productos')->where('id_producto', $id)->update(['pro_precio_venta' => $price]);
                        $kardex = DB::table('proxbod')->where('id_producto', $id)->where('id_bodega', $bodegaId)->first();
                        if ($kardex && ($diff = $stock - $kardex->pxb_saldo_final) != 0) {
                            DB::table('proxbod')->where('id_producto', $id)->where('id_bodega', $bodegaId)
                                ->update(['pxb_saldo_final' => $stock, 'pxb_qty_ajustes' => $kardex->pxb_qty_ajustes + $diff]);
                        }
                    });
                    $count++;
                } catch (\Exception $e) {
                    $this->error("   ❌ Error producto {$id}: " . $e->getMessage());
                }
            }
        }
        $this->info("   Productos actualizados: {$count}");
    }

    protected function syncClientsFromFirebase($firebase, $lastSync, $dryRun)
    {
        $this->info("🔍 Buscando cambios en Clientes...");
        $clients = $firebase->getData('/clients');

        if (empty($clients))
            return;

        $count = 0;
        foreach ($clients as $c) {
            if (!isset($c['updated_at']) && !isset($c['created_at']) && !empty($c['postgres_id']))
                continue;

            $firebaseId = $c['id'];
            $ruc = $c['tax_id'] ?? null;
            $email = $c['email'] ?? null;
            $name = strtoupper($c['name'] ?? 'CONSUMIDOR FINAL');
            $hasPostgresId = !empty($c['postgres_id']);

            // Determinar fecha de referencia (updated_at > created_at > now)
            $dateStr = $c['updated_at'] ?? ($c['created_at'] ?? null);
            $fbDate = $dateStr ? Carbon::parse($dateStr) : Carbon::now();

            // LÓGICA DE FILTRADO:
            // 1. Si ya tiene postgres_id Y fecha es vieja -> SALTAR
            // 2. Si NO tiene postgres_id -> PROCESAR SIEMPRE (Es nuevo o falló antes)
            if ($hasPostgresId && $lastSync && $fbDate->lte(Carbon::parse($lastSync)))
                continue;

            if ($dryRun) {
                $this->info("   [DRY-RUN] Cliente {$name} se procesaría.");
                continue;
            }

            try {
                $pgId = null;
                $existingClient = null;

                // Buscar por postgres_id, RUC o Email
                if (!empty($c['postgres_id'])) {
                    $existingClient = DB::table('clientes')->where('id_cliente', $c['postgres_id'])->first();
                }
                if (!$existingClient && $ruc && strlen($ruc) >= 10) {
                    $existingClient = DB::table('clientes')->where('cli_ruc_ced', $ruc)->first();
                }
                if (!$existingClient && $email) {
                    $existingClient = DB::table('clientes')->where('cli_email', $email)->first();
                }

                if ($existingClient) {
                    // ACTUALIZAR usando Eloquent para disparar DistributedModel
                    $pgId = $existingClient->id_cliente;

                    // Convertir stdClass a Modelo si es necesario, o buscar
                    $clienteModel = \App\Models\Cliente::find($pgId);
                    if ($clienteModel) {
                        $clienteModel->update([
                            'cli_nombre' => $name,
                            'cli_ruc_ced' => $ruc,
                            'cli_email' => $email,
                            'cli_direccion' => $c['address'] ?? 'Ciudad',
                            'cli_celular' => $c['phone'] ?? null,
                            'id_ciudad' => $c['city_id'] ?? '1'
                        ]);
                        // El update dispara el save() del Trait, replicando a Failover
                    }

                    if (empty($c['postgres_id'])) {
                        $firebase->updateData("/clients/{$firebaseId}", ['postgres_id' => $pgId]);
                    }
                    $this->info("      ✓ Cliente actualizado (Dual-Write): {$pgId}");
                } else {
                    // CREAR usando el SP p_crear_cliente
                    $sexo = $c['sexo'] ?? 'M';
                    $fechaNac = $c['fecha_nacimiento'] ?? '2000-01-01';
                    $telefono = $c['phone'] ?? '0999999999';
                    $celular = $c['phone'] ?? '0999999999';
                    $ciudadId = $c['city_id'] ?? '1';

                    $result = DB::select("
                        SELECT * FROM p_crear_cliente(
                            ?::VARCHAR, ?::VARCHAR, ?::VARCHAR, ?::DATE,
                            ?::VARCHAR, ?::VARCHAR, ?::VARCHAR, ?::VARCHAR,
                            ?::VARCHAR, false, 0
                        )
                    ", [
                        $name,
                        $ruc ?? '9999999999999',
                        $sexo,
                        $fechaNac,
                        $telefono,
                        $celular,
                        $email ?? '',
                        $c['address'] ?? 'Ciudad',
                        $ciudadId
                    ]);

                    // El SP retorna (success, message, id_cliente)
                    $row = (array) $result[0];
                    $vals = array_values($row);
                    $success = $vals[0] ?? false;
                    $msg = $vals[1] ?? '';
                    $newId = $vals[2] ?? null;

                    if ($success && $newId) {
                        $pgId = $newId;
                        $this->info("   ✨ Cliente creado: {$pgId} - {$name}");

                        $firebase->updateData("/clients/{$firebaseId}", ['postgres_id' => $pgId]);
                    } else {
                        $this->error("   ❌ SP Error [{$name} | RUC: " . ($ruc ?? 'N/A') . "]: {$msg}");
                    }
                }
                $count++;
            } catch (\Exception $e) {
                $this->error("   ❌ Error cliente {$name}: " . $e->getMessage());
            }
        }
        $this->info("   Clientes procesados/actualizados: {$count}");
    }

    protected function syncInvoicesFromFirebase($firebase, $dryRun)
    {
        $this->info("🔍 Buscando nuevas facturas/pedidos en Firebase...");
        $invoices = $firebase->getData('/invoices');

        if (empty($invoices))
            return;

        $count = 0;
        foreach ($invoices as $inv) {
            if (isset($inv['postgres_id']) || ($inv['synced'] ?? false) === true)
                continue;

            $this->info("   🧾 Procesando pedido nuevo: " . ($inv['firebase_id'] ?? 'N/A'));
            if ($dryRun)
                continue;

            $customerId = null;

            // 1. postgres_id directo
            if (!empty($inv['customer_postgres_id'])) {
                $customerId = $inv['customer_postgres_id'];
            }

            // 2. Por RUC o Nombre
            if (!$customerId) {
                $ruc = $inv['customer_tax_id'] ?? null;
                $name = $inv['customer_name'] ?? '';

                if ($ruc) {
                    $c = DB::table('clientes')->where('cli_ruc_ced', $ruc)->first();
                    if ($c) {
                        $customerId = $c->id_cliente;
                        $this->info("      ✓ Cliente por RUC: {$customerId}");
                    }
                }
                if (!$customerId && $name) {
                    // Exacto
                    $c = DB::table('clientes')->whereRaw("UPPER(cli_nombre) = ?", [strtoupper($name)])->first();
                    if ($c) {
                        $customerId = $c->id_cliente;
                    }
                    // Parcial por CADA palabra (AND) - "Melany Analuisa" busca clientes que contengan AMBAS palabras
                    if (!$customerId) {
                        $words = preg_split('/\s+/', trim($name));
                        $query = DB::table('clientes');
                        foreach ($words as $word) {
                            if (strlen($word) >= 3) { // Ignorar palabras muy cortas
                                $query->where('cli_nombre', 'ILIKE', '%' . $word . '%');
                            }
                        }
                        $c = $query->first();
                        if ($c) {
                            $customerId = $c->id_cliente;
                            $this->info("      ✓ Cliente por coincidencia: {$c->cli_nombre}");
                        }
                    }
                    // Parcial por EMAIL (Si el nombre es en realidad un email o username)
                    if (!$customerId) {
                        $c = DB::table('clientes')->where('cli_email', 'ILIKE', $name . '%')->first();
                        if ($c) {
                            $customerId = $c->id_cliente;
                            $this->info("      ✓ Cliente por Email Match: {$c->cli_nombre}");
                        }
                    }
                }
            }

            if (!$customerId || !DB::table('clientes')->where('id_cliente', $customerId)->exists()) {
                $this->error("      ❌ Imposible facturar: Cliente no identificado.");
                $this->error("         Datos recibidos -> RUC: " . ($inv['customer_tax_id'] ?? 'NULL') .
                    " | Nombre: " . ($inv['customer_name'] ?? 'NULL') .
                    " | Email: " . ($inv['customer_email'] ?? 'NULL'));
                continue;
            }

            try {
                $items = array_map(fn($i) => ['id' => $i['product_id'], 'cantidad' => $i['quantity'], 'precio' => $i['unit_price']], $inv['items'] ?? []);

                $result = DB::select("
                    SELECT * FROM p_crear_factura(
                        p_id_cliente := ?::VARCHAR,
                        p_tipo_factura := 'FE',
                        p_forma_pago := 'FPE',
                        p_monto_recibido := ?::NUMERIC,
                        p_cajero := 'ECOMMERCE',
                        p_productos := ?::JSONB,
                        p_descuento_global := 0,
                        p_id_bodega := 'BOD0002'
                    )
                ", [$customerId, $inv['amount_received'] ?? 0, json_encode($items)]);

                if (!empty($result) && $result[0]->success) {
                    $newId = $result[0]->factura_id;
                    $firebase->updateData("/invoices/{$inv['id']}", ['synced' => true, 'postgres_id' => $newId, 'synced_at' => now()->toIso8601String()]);
                    $this->info("      ✅ Factura creada: {$newId}");

                    // ENVIAR CORREO
                    try {
                        $facturaFull = DB::table('v_facturas')->where('id_factura', $newId)->first();
                        $detallesFull = DB::table('v_facturas_detalle')->where('id_factura', $newId)->get();

                        if ($facturaFull && !empty($facturaFull->cliente_email)) {
                            Mail::to($facturaFull->cliente_email)->send(new FacturaCreada($facturaFull, $detallesFull));
                            $this->info("         📧 Correo enviado a: {$facturaFull->cliente_email}");
                        } else {
                            $this->warn("         ⚠️ No se envió correo (Email vacío o factura no encontrada en vista)");
                        }
                    } catch (\Exception $eMail) {
                        $this->error("         ⚠️ Falló envío de correo: " . $eMail->getMessage());
                    }

                    $count++;
                } else {
                    $this->error("      ❌ Error SP: " . ($result[0]->message ?? 'Unknown'));
                }
            } catch (\Exception $e) {
                $this->error("      ❌ Exception: " . $e->getMessage());
            }
        }
        $this->info("   Facturas nuevas creadas: {$count}");
    }
}
