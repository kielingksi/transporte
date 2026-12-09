<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_nota_fiscal_historico')) {
            return;
        }

        Schema::create('transportadora_nota_fiscal_historico', function (Blueprint $table) {
            $table->id();
            $table->string('numero_documento')->nullable();
            $table->string('nome_prestador')->nullable();
            $table->string('nome_tomador')->nullable();
            $table->string('numero_documento_tomador')->nullable();
            $table->string('numero_nfse')->nullable();
            $table->string('data_emissao')->nullable();
            $table->string('valor_total_nfse')->nullable();
            $table->string('descricao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_nota_fiscal_historico');
    }
};
