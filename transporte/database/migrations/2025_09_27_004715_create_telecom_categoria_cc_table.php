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
        Schema::create('telecom_categoria_cc', function (Blueprint $table) {
            $table->id();
            $table->string('nome_categoria');
            $table->unsignedBigInteger('id_empresa');
            $table->boolean('status')->default(true);
            $table->string('login_usuario');
            $table->timestamps();
            
            // Chave estrangeira para empresa
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            
            // Índice único para nome_categoria por empresa
            $table->unique(['id_empresa', 'nome_categoria'], 'unique_categoria_por_empresa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_categoria_cc');
    }
};