<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('PRODUCTOS', function (Blueprint $table) {
            // ID Auto-incremental
            $table->id('id_Producto');

            // Info básica
            $table->string('pro_Codigo', 10)->unique(); // Código generado: PROD0001
            $table->string('pro_Nombre', 100);
            $table->text('pro_Descripcion')->nullable();
            $table->string('pro_Imagen', 255)->nullable();
            $table->char('pro_Categoria', 3)->nullable(); // FK a categorías

            // Unidad de medida de venta
            $table->char('pro_UM_Venta', 3);
            $table->foreign('pro_UM_Venta')
                ->references('id_Unidad_Medida')
                ->on('UNIDADES_MEDIDAS');

            // Precio de venta
            $table->decimal('pro_Precio_Venta', 10, 2)->default(0);

            // Control de inventario (se actualiza con compras/ventas)
            $table->integer('pro_Stock_Actual')->default(0);
            $table->integer('pro_Stock_Minimo')->default(5);

            // Estado
            $table->char('ESTADO_PROD', 3)->default('ACT');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('PRODUCTOS');
    }
};
