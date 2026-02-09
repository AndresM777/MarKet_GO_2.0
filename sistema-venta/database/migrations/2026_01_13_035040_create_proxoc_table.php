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
        Schema::create('proxoc', function (Blueprint $table) {
            $table->char('id_compra', 10);
            $table->char('id_producto', 7);
            $table->integer('pxo_cantidad')->default(0);
            $table->decimal('pxo_valor', 10, 2)->default(0);
            $table->decimal('pxo_subtotal', 10, 2)->default(0);
            $table->char('estado_pxoc', 3)->default('ACT');

            // Clave primaria compuesta
            $table->primary(['id_compra', 'id_producto']);

            // Foreign keys
            $table->foreign('id_compra')->references('id_compra')->on('compras');
            $table->foreign('id_producto')->references('id_producto')->on('productos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proxoc');
    }
};
