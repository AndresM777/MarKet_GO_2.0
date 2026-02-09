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
        Schema::create('clientes', function (Blueprint $table) {
            $table->char('id_cliente', 7)->primary();
            $table->char('cli_nombre', 40)->nullable();
            $table->char('cli_ruc_ced', 13)->unique();
            $table->char('cli_telefono', 9)->nullable();
            $table->char('cli_mail', 60)->nullable();
            $table->char('id_ciudad', 3)->nullable();
            $table->char('cli_celular', 10)->nullable();
            $table->char('cli_direccion', 60)->nullable();
            $table->char('estado_cli', 3)->default('ACT');

            $table->foreign('id_ciudad')->references('id_ciudad')->on('ciudades');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
