<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('KARDEX', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_producto')->constrained('PRODUCTOS', 'id_Producto');
            $table->date('kar_Fecha');
            $table->enum('kar_Tipo', ['COMPRA', 'VENTA', 'AJUSTE']);
            $table->string('kar_Referencia', 50); // Nro. de orden o factura
            $table->integer('kar_Cantidad_Entrada')->default(0);
            $table->integer('kar_Cantidad_Salida')->default(0);
            $table->integer('kar_Saldo');
            $table->decimal('kar_Costo_Unitario', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('KARDEX');
    }
};
