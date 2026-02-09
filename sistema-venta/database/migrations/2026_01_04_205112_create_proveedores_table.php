<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores', function (Blueprint $table) {
            $table->char('id_proveedor', 7)->primary();
            $table->char('prv_nombre', 40)->nullable();
            $table->char('prv_ruc_ced', 13)->unique();
            $table->char('prv_telefono', 9)->nullable();
            $table->char('prv_mail', 60)->nullable();
            $table->char('id_ciudad', 3)->nullable();
            $table->char('prv_celular', 10)->nullable();
            $table->char('prv_direccion', 60)->nullable();
            $table->char('estado_prv', 3)->default('ACT');

            $table->foreign('id_ciudad')->references('id_ciudad')->on('ciudades');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores');
    }
};
