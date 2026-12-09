<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_cotacao')) {
            return;
        }

        Schema::create('transportadora_cotacao', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj_remetente', 14);
            $table->string('cnpj_destinatario', 14);
            $table->string('cep_remetente', 8);
            $table->string('cep_destinatario', 8);
            $table->string('tipo_documento', 20);
            $table->string('numero_documento', 60)->nullable();
            $table->decimal('valor_nfe', 12, 2);
            $table->string('cubagem', 120);
            $table->string('nome_contato', 120);
            $table->string('telefone_contato', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_cotacao');
    }
};
