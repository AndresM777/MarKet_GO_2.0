<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('usuarios_sistema', function (Blueprint $table) {
            $table->id(); // id autoincremental
            $table->string('nombre_completo', 100);
            $table->string('usuario', 20)->unique(); // Ej: cajero01
            $table->string('password');
            $table->enum('rol', ['CAJERO', 'ADMINISTRADOR', 'OPERATIVO']);
            $table->string('estado', 3)->default('ACT'); // ACT, INA
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuarios_sistema');
    }
};
