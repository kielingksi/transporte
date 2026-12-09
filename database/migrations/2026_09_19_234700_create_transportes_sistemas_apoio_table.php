<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transportes_sistemas_apoio', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_empresa');
            $table->string('logo_sistema', 500)->nullable();
            $table->string('nome_sistema');
            $table->string('link_sistema', 500);
            $table->string('login')->nullable();
            $table->string('senha')->nullable();
            $table->text('descricao_sistema')->nullable();
            $table->string('login_usuario')->nullable();
            $table->timestamps();

            $table->index('id_empresa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportes_sistemas_apoio');
    }
};
