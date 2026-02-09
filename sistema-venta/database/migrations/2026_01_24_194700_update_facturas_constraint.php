<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Eliminar la restricción actual
        DB::statement("ALTER TABLE facturas DROP CONSTRAINT IF EXISTS facturas_fac_tipo_check");

        // 2. Volver a crearla incluyendo 'FE'
        // Tipos originales detectados: CF, FA. Añadido: FE
        DB::statement("ALTER TABLE facturas ADD CONSTRAINT facturas_fac_tipo_check CHECK (fac_tipo::text = ANY (ARRAY['CF'::character varying, 'FA'::character varying, 'FE'::character varying]::text[]))");
    }

    public function down(): void
    {
        // Revertir a solo CF y FA
        DB::statement("ALTER TABLE facturas DROP CONSTRAINT IF EXISTS facturas_fac_tipo_check");
        DB::statement("ALTER TABLE facturas ADD CONSTRAINT facturas_fac_tipo_check CHECK (fac_tipo::text = ANY (ARRAY['CF'::character varying, 'FA'::character varying]::text[]))");
    }
};
