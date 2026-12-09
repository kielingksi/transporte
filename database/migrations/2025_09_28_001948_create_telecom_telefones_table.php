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
        Schema::create('telecom_telefones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_empresa');
            $table->unsignedBigInteger('id_operadora');
            $table->unsignedBigInteger('id_conta');
            $table->string('numero_telefone');
            $table->string('chip')->nullable();
            $table->unsignedBigInteger('id_plano')->nullable();
            $table->unsignedBigInteger('id_cc1')->nullable();
            $table->unsignedBigInteger('id_cc2')->nullable();
            $table->unsignedBigInteger('id_dependente')->nullable();
            $table->unsignedBigInteger('id_tratamento')->nullable();
            $table->boolean('status')->default(true);
            $table->string('login_usuario')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            $table->foreign('id_operadora')->references('id')->on('telecom_operadoras')->onDelete('cascade');
            $table->foreign('id_conta')->references('id')->on('telecom_contas')->onDelete('cascade');
            $table->foreign('id_plano')->references('id')->on('telecom_planos')->onDelete('set null');
            $table->foreign('id_cc1')->references('id')->on('telecom_cc')->onDelete('set null');
            $table->foreign('id_cc2')->references('id')->on('telecom_cc')->onDelete('set null');
            
            // Indexes
            $table->index('id_empresa');
            $table->index('id_operadora');
            $table->index('id_conta');
            $table->index('numero_telefone');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_telefones');
    }
};
