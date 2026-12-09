<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_manifesto_rte')) {
            return;
        }

        Schema::create('transportadora_manifesto_rte', function (Blueprint $table) {
            $table->id();
            $table->string('nr_ctrc', 40);
            $table->string('nota', 40)->nullable();
            $table->string('tipo', 20)->nullable();
            $table->string('vol', 20)->nullable();
            $table->string('remetente')->nullable();
            $table->string('coleta')->nullable();
            $table->string('destinatario')->nullable();
            $table->string('entrega')->nullable();
            $table->decimal('peso', 12, 2)->nullable();
            $table->decimal('valor_ctrc', 15, 2)->nullable();
            $table->timestamps();

            $table->index(['nr_ctrc', 'nota']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_manifesto_rte');
    }
};
