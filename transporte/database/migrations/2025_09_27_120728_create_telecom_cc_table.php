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
        Schema::create('telecom_cc', function (Blueprint $table) {
            $table->id();
            $table->string('nome_cc');
            $table->unsignedBigInteger('id_categoria');
            $table->unsignedBigInteger('id_empresa');
            $table->boolean('status')->default(true);
            $table->string('login_usuario');
            $table->timestamps();
            
            // Chaves estrangeiras
            $table->foreign('id_categoria')->references('id')->on('telecom_categoria_cc')->onDelete('cascade');
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            
            // Índice único para nome_cc por categoria e empresa
            $table->unique(['id_categoria', 'id_empresa', 'nome_cc'], 'unique_cc_por_categoria_empresa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_cc');
    }
};