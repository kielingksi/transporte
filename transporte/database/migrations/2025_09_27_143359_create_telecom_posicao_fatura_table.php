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
        Schema::create('telecom_posicao_fatura', function (Blueprint $table) {
            $table->id();
            $table->string('nome_agrupador');
            $table->string('posicao');
            $table->boolean('status')->default(true);
            $table->string('login_usuario');
            $table->timestamps();
            
            // Índice único para nome_agrupador
            $table->unique('nome_agrupador', 'unique_nome_agrupador');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_posicao_fatura');
    }
};