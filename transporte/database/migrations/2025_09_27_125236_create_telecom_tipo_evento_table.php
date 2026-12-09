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
        Schema::create('telecom_tipo_evento', function (Blueprint $table) {
            $table->id();
            $table->string('nome_evento');
            $table->text('descricao_evento')->nullable();
            $table->boolean('ve')->default(true);
            $table->boolean('pf')->default(true);
            $table->boolean('status')->default(true);
            $table->string('login_usuario');
            $table->timestamps();
            
            // Índice único para nome_evento
            $table->unique('nome_evento', 'unique_nome_evento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_tipo_evento');
    }
};