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
        Schema::create('telecom_planos', function (Blueprint $table) {
            $table->id();
            $table->string('nome_plano');
            $table->unsignedBigInteger('id_empresa');
            $table->boolean('status')->default(true);
            $table->decimal('valor', 10, 2)->nullable();
            $table->string('login_usuario');
            $table->timestamps();
            
            // Chave estrangeira
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            
            // Índice único para nome_plano por empresa
            $table->unique(['id_empresa', 'nome_plano'], 'unique_plano_por_empresa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_planos');
    }
};