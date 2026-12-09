<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_rh_arquivos')) {
            return;
        }

        Schema::create('transportadora_rh_arquivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transportadora_rh_id')->constrained('transportadora_rh')->cascadeOnDelete();
            $table->string('nome_original');
            $table->string('caminho');
            $table->string('mime', 120);
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_rh_arquivos');
    }
};
