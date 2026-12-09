<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_manifesto_historico')) {
            return;
        }

        Schema::create('transportadora_manifesto_historico', function (Blueprint $table) {
            $table->id();
            $table->date('data_chegada')->nullable();
            $table->string('empresa')->nullable();
            $table->string('remetente')->nullable();
            $table->string('destinatario')->nullable();
            $table->string('destino')->nullable();
            $table->string('nota_fiscal', 40)->nullable();
            $table->string('numero_ctrc', 40)->nullable();
            $table->decimal('peso', 12, 2)->nullable();
            $table->decimal('volume', 12, 2)->nullable();
            $table->decimal('valor_frete', 15, 2)->nullable();
            $table->timestamps();

            $table->index('data_chegada');
            $table->index('numero_ctrc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_manifesto_historico');
    }
};
