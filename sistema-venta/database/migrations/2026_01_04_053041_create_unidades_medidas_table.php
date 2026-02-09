<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('UNIDADES_MEDIDAS', function (Blueprint $table) {
            $table->char('id_Unidad_Medida', 3)->primary();
            $table->char('um_Descripcion', 30);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('UNIDADES_MEDIDAS');
    }
};
