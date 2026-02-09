<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait DistributedModel
{
    /**
     * Intercept the save method to perform Dual-Write.
     *
     * @param  array  $options
     * @return bool
     */
    public function save(array $options = [])
    {
        // 1. Perform operation on Primary (Default)
        // If this fails, we throw an exception (standard behavior).
        // Real Failover for WRITES is dangerous without UUIDs, so we prioritize consistency here.
        $saved = parent::save($options);

        // 2. Replicate to Secondary (Failover Node)
        if ($saved) {
            $this->replicateToSecondary('save');
        }

        return $saved;
    }

    /**
     * Intercept the delete method to perform Dual-Delete.
     *
     * @return bool|null
     */
    public function delete()
    {
        $deleted = parent::delete();

        if ($deleted) {
            $this->replicateToSecondary('delete');
        }

        return $deleted;
    }

    /**
     * Replicates the current state to the secondary database.
     *
     * @param string $action 'save' or 'delete'
     */
    protected function replicateToSecondary($action)
    {
        try {
            $table = $this->getTable();
            $keyName = $this->getKeyName();

            // Use Query Builder on the secondary connection
            $query = DB::connection('pgsql_failover')->table($table);

            // Handle Composite Keys
            if (is_array($keyName)) {
                foreach ($keyName as $key) {
                    $query->where($key, $this->getAttribute($key));
                }
            } else {
                $query->where($keyName, $this->getKey());
            }

            if ($action === 'delete') {
                $query->delete();
                Log::info("DistributedModel: Deleted from {$table} on Secondary.");
                return;
            }

            // For SAVE (Insert/Update)
            $attributes = $this->getAttributes();

            // Check if record exists in Secondary
            // We use the same query constraints we built above, but we need to clone/rebuild it because exists() executes it.
            $checkQuery = DB::connection('pgsql_failover')->table($table);
            if (is_array($keyName)) {
                foreach ($keyName as $key) {
                    $checkQuery->where($key, $this->getAttribute($key));
                }
            } else {
                $checkQuery->where($keyName, $this->getKey());
            }

            $exists = $checkQuery->exists();

            if ($exists) {
                // Update
                $updateQuery = DB::connection('pgsql_failover')->table($table);
                if (is_array($keyName)) {
                    foreach ($keyName as $key) {
                        $updateQuery->where($key, $this->getAttribute($key));
                    }
                } else {
                    $updateQuery->where($keyName, $this->getKey());
                }
                $updateQuery->update($attributes);
            } else {
                // Insert
                DB::connection('pgsql_failover')->table($table)->insert($attributes);
            }

        } catch (\Exception $e) {
            // Log but do NOT stop execution.
            Log::error("DistributedModel: Replication failed for {$this->getTable()}: " . $e->getMessage());
        }
    }
}
