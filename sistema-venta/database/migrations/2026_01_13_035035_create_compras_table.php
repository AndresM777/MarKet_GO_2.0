<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->char('id_compra', 10)->primary();
            $table->char('id_proveedor', 7);
            $table->timestamp('oc_fecha_hora')->nullable();
            $table->decimal('oc_subtotal', 10, 2)->default(0);
            $table->decimal('oc_iva', 10, 2)->default(0);
            $table->char('estado_oc', 3)->default('ACT');

            $table->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
