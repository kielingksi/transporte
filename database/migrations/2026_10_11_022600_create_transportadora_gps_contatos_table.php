<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_gps_contatos')) {
            return;
        }

        Schema::create('transportadora_gps_contatos', function (Blueprint $table) {
            $table->id();
            $table->string('cidade_id', 40);
            $table->string('nome', 255);
            $table->string('bairro', 120)->nullable();
            $table->string('nome_contato', 255)->nullable();
            $table->string('telefone', 40)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('endereco', 255)->nullable();
            $table->timestamps();
            $table->unique(['cidade_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_gps_contatos');
    }
};
