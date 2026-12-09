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
        Schema::create('telecom_tratar_importacao_cadastro', function (Blueprint $table) {
            $table->id();
            $table->string('colaborador')->nullable();
            $table->string('telefone')->nullable();
            $table->string('plano')->nullable();
            $table->decimal('valor', 10, 2)->nullable();
            $table->string('contratados')->nullable();
            $table->string('cc1')->nullable();
            $table->string('cc2')->nullable();
            $table->string('cc3')->nullable();
            $table->unsignedBigInteger('id_empresa');
            $table->timestamps();
            
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            $table->index('id_empresa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_tratar_importacao_cadastro');
    }
};
