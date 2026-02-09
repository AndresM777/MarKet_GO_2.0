<?php

namespace App\Services;

use Kreait\Firebase\Database;
use Kreait\Firebase\Database\Reference;

class FirebaseService
{
    protected Database $database;

    public function __construct()
    {
        $this->database = app('firebase.database');
    }

    /**
     * Get a reference to a path in the database.
     */
    public function getReference(string $path): Reference
    {
        return $this->database->getReference($path);
    }

    /**
     * Set data at a specific path (overwrites existing data).
     */
    public function setData(string $path, array $data): void
    {
        $this->database->getReference($path)->set($data);
    }

    /**
     * Update data at a specific path (merges with existing data).
     */
    public function updateData(string $path, array $data): void
    {
        $this->database->getReference($path)->update($data);
    }

    /**
     * Get data from a specific path.
     */
    public function getData(string $path): mixed
    {
        return $this->database->getReference($path)->getValue();
    }

    /**
     * Delete data at a specific path.
     */
    public function deleteData(string $path): void
    {
        $this->database->getReference($path)->remove();
    }

    /**
     * Sync multiple products to Firebase.
     * Uses multi-path update for efficiency.
     */
    public function syncProducts(array $products, string $basePath = '/products'): int
    {
        if (empty($products)) {
            return 0;
        }

        $updates = [];
        foreach ($products as $product) {
            $productId = $product['id'] ?? $product['id_producto'] ?? null;
            if ($productId) {
                $updates["{$basePath}/{$productId}"] = $product;
            }
        }

        if (!empty($updates)) {
            $this->database->getReference()->update($updates);
        }

        return count($updates);
    }

    /**
     * Test connection to Firebase.
     */
    public function testConnection(): bool
    {
        try {
            $this->database->getReference('/.info/connected')->getValue();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
