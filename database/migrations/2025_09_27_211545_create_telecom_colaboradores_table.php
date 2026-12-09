<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telecom_colaboradores', function (Blueprint $table) {
            $table->id();
            $table->string('nome_colaborador');
            $table->unsignedBigInteger('id_empresa')->nullable();
            $table->unsignedBigInteger('id_centro_custo')->nullable();
            $table->string('cpf')->nullable()->unique();
            $table->boolean('status')->default(true);
            $table->string('login_usuario')->nullable();
            $table->string('login')->nullable();
            $table->string('senha')->nullable();
            $table->string('perfil')->nullable();
            $table->string('cidade')->nullable();
            $table->string('uf', 2)->nullable();
            $table->string('cep', 10)->nullable();
            $table->string('endereco')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cargo')->nullable();
            $table->string('email_contato')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('cpf');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telecom_colaboradores');
    }
};
