<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_nome_tomador')) {
            return;
        }

        Schema::create('transportadora_nome_tomador', function (Blueprint $table) {
            $table->id();
            $table->string('numero_documento_tomador')->nullable();
            $table->string('nome_tomador')->nullable();
            $table->string('grupo_economico')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_nome_tomador');
    }
};
