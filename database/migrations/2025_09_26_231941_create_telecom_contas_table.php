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
        Schema::create('telecom_contas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_operadora');
            $table->string('nome_conta');
            $table->boolean('status')->default(true);
            $table->string('login_usuario');
            $table->timestamps();
            
            // Chave estrangeira para operadora
            $table->foreign('id_operadora')->references('id')->on('telecom_operadoras')->onDelete('cascade');
            
            // Índice único para nome_conta por operadora
            $table->unique(['id_operadora', 'nome_conta'], 'unique_conta_por_operadora');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_contas');
    }
};