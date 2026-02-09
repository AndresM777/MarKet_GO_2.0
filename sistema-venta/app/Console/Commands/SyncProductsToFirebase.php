<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\FirebaseService;

class SyncProductsToFirebase extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sync:products-to-firebase 
                            {--bodega= : ID de la bodega a sincronizar (default: BOD0002)}
                            {--dry-run : Simular sincronización sin escribir a Firebase}
                            {--skip-images : No sincronizar imágenes a GitHub (más rápido)}';

    /**
     * The console command description.
     */
    protected $description = 'Sincroniza productos de PostgreSQL a Firebase Realtime Database (ETL)';

    /**
     * Execute the console command.
     */
    public function handle(FirebaseService $firebase): int
    {
        $bodegaId = $this->option('bodega') ?? config('firebase.sync_bodega_id', 'BOD0002');
        $dryRun = $this->option('dry-run');

        $this->info("🔄 Iniciando sincronización ETL...");
        $this->info("   Bodega: {$bodegaId}");
        $this->newLine();

        // ========================================
        // PASO 0: Sincronizar imágenes a GitHub
        // ========================================
        if (!$this->option('skip-images')) {
            $this->syncImagesToGitHub($dryRun);
        } else {
            $this->info("   ⏭️  Omitiendo sincronización de imágenes...");
        }
        $this->newLine();

        // ========================================
        // EXTRACT: Obtener productos de PostgreSQL
        // ========================================
        $this->info("📥 [EXTRACT] Consultando productos de PostgreSQL...");

        $products = $this->extractProducts($bodegaId);

        if ($products->isEmpty()) {
            $this->warn("⚠️ No se encontraron productos con stock > 0 en la bodega {$bodegaId}");
            return Command::SUCCESS;
        }

        $this->info("   Encontrados: {$products->count()} productos");
        $this->newLine();

        // ========================================
        // TRANSFORM: Formatear datos para Firebase
        // ========================================
        $this->info("🔧 [TRANSFORM] Transformando datos...");

        $transformedProducts = $this->transformProducts($products);

        $this->info("   Productos transformados: " . count($transformedProducts));
        $this->newLine();

        // ========================================
        // LOAD: Escribir a Firebase
        // ========================================
        if ($dryRun) {
            $this->warn("🔍 [DRY-RUN] Modo simulación - No se escribirá a Firebase");
            $this->table(
                ['ID', 'Nombre', 'Precio', 'Stock'],
                collect($transformedProducts)->map(fn($p) => [
                    $p['id'],
                    substr($p['name'], 0, 40),
                    '$' . number_format($p['price'], 2),
                    $p['stock']
                ])->toArray()
            );
            return Command::SUCCESS;
        }

        $this->info("📤 [LOAD] Sincronizando a Firebase...");

        try {
            $productsPath = config('firebase.products_path', '/products');
            $synced = $firebase->syncProducts($transformedProducts, $productsPath);

            $this->newLine();
            $this->info("✅ Sincronización completada exitosamente!");
            $this->info("   Productos sincronizados: {$synced}");
            $this->info("   Destino: Firebase Realtime Database ({$productsPath})");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error al sincronizar con Firebase: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * EXTRACT: Obtener productos con stock de PostgreSQL
     */
    protected function extractProducts(string $bodegaId)
    {
        return DB::table('productos as p')
            ->join('proxbod as pb', 'p.id_producto', '=', 'pb.id_producto')
            ->leftJoin('categorias as c', 'p.id_categoria', '=', 'c.id_categoria')
            ->where('pb.id_bodega', $bodegaId)
            ->where('pb.pxb_saldo_final', '>=', 0)
            ->where('pb.estado_pxb', 'ACT')
            ->where('p.estado_prod', 'ACT')
            ->select([
                'p.id_producto',
                'p.pro_descripcion',
                'p.pro_codigo_barras',
                'p.pro_precio_venta',
                'p.pro_imagen',
                'p.pro_en_oferta',
                'p.pro_porcentaje_oferta',
                'pb.pxb_saldo_final',
                'c.cat_descripcion as categoria_nombre'
            ])
            ->get();
    }

    /**
     * TRANSFORM: Convertir datos al formato Firebase
     */
    protected function transformProducts($products): array
    {
        $imagesBaseUrl = config('firebase.images_base_url', '');

        return $products->map(function ($product) use ($imagesBaseUrl) {
            // Calcular precio final (con oferta si aplica)
            $price = (float) $product->pro_precio_venta;
            $onSale = (bool) $product->pro_en_oferta;
            $discountPercentage = (float) ($product->pro_porcentaje_oferta ?? 0);

            $finalPrice = $price;
            if ($onSale && $discountPercentage > 0) {
                $finalPrice = $price * (1 - ($discountPercentage / 100));
            }

            // Construir URL de imagen desde GitHub
            $imageUrl = null;
            if ($product->pro_imagen) {
                // URL base de GitHub raw
                $githubBaseUrl = 'https://raw.githubusercontent.com/AndresM777/imagenes_marketgo/main/';
                $imageUrl = $githubBaseUrl . basename($product->pro_imagen);
            }

            return [
                'id' => $product->id_producto,
                'name' => $product->pro_descripcion,
                'barcode' => $product->pro_codigo_barras,
                'price' => round($price, 2),
                'final_price' => round($finalPrice, 2),
                'stock' => (int) $product->pxb_saldo_final,
                'image' => $imageUrl,
                'category' => $product->categoria_nombre,
                'on_sale' => $onSale,
                'discount_percentage' => $discountPercentage,
                'updated_at' => now()->toIso8601String(),
            ];
        })->toArray();
    }

    /**
     * Sincroniza imágenes nuevas al repositorio de GitHub
     */
    protected function syncImagesToGitHub(bool $dryRun): void
    {
        $this->info("📸 [IMAGES] Sincronizando imágenes a GitHub...");

        $sourcePath = base_path('public/assets/img/productos');
        $repoPath = base_path('imagenes_repo');

        // Verificar que existe el repo clonado
        if (!is_dir($repoPath)) {
            $this->warn("   ⚠️ Repositorio no encontrado en: {$repoPath}");
            $this->warn("   Ejecuta primero: git clone https://github.com/AndresM777/imagenes_marketgo.git imagenes_repo");
            return;
        }

        // Copiar imágenes nuevas
        $sourceFiles = glob("{$sourcePath}/*");
        $copied = 0;

        foreach ($sourceFiles as $file) {
            $filename = basename($file);
            $destFile = "{$repoPath}/{$filename}";

            // Solo copiar si no existe o es más nuevo
            if (!file_exists($destFile) || filemtime($file) > filemtime($destFile)) {
                if (!$dryRun) {
                    copy($file, $destFile);
                }
                $copied++;
            }
        }

        if ($copied === 0) {
            $this->info("   ✓ No hay imágenes nuevas para sincronizar");
            return;
        }

        $this->info("   Copiadas: {$copied} imágenes nuevas");

        if ($dryRun) {
            $this->warn("   [DRY-RUN] No se hará push a GitHub");
            return;
        }

        // Git add, commit, push
        $this->info("   Subiendo a GitHub...");

        $commands = [
            "cd \"{$repoPath}\" && git add .",
            "cd \"{$repoPath}\" && git commit -m \"Sync: " . date('Y-m-d H:i:s') . "\"",
            "cd \"{$repoPath}\" && git pull --rebase origin main",
            "cd \"{$repoPath}\" && git push origin main"
        ];

        foreach ($commands as $cmd) {
            exec($cmd . ' 2>&1', $output, $returnCode);
            if ($returnCode !== 0 && strpos(implode(' ', $output), 'nothing to commit') === false) {
                $this->error("   Error ejecutando git: " . implode("\n", $output));
                return;
            }
        }

        $this->info("   ✅ Imágenes subidas a GitHub exitosamente");
    }
}
