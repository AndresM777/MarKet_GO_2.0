<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Forzamos la eliminación por si acaso quedó algo a medias
        DB::statement("DROP VIEW IF EXISTS v_proveedores");

        // Usamos SELECT * para evitar errores de nombres de columnas
        DB::statement("
            CREATE VIEW v_proveedores AS
            SELECT * FROM PROVEEDORES
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_proveedores");
    }
};
