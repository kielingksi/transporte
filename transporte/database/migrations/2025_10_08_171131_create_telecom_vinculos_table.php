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
        Schema::create('telecom_vinculos', function (Blueprint $table) {
            $table->id();
            $table->string('telefone', 20)->nullable();
            $table->string('colaborador', 255)->nullable();
            $table->string('empresa', 255)->nullable();
            $table->string('operadora', 255)->nullable();
            $table->string('conta', 255)->nullable();
            $table->string('plano', 255)->nullable();
            $table->string('c1', 255)->nullable();
            $table->string('c2', 255)->nullable();
            $table->string('c3', 255)->nullable();
            $table->timestamps();
            
            // Índices para melhorar performance
            $table->index('telefone');
            $table->index('colaborador');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_vinculos');
    }
};
