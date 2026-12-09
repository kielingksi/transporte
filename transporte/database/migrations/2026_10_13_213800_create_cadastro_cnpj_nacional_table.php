<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cadastro_cnpj_nacional')) {
            return;
        }

        Schema::create('cadastro_cnpj_nacional', function (Blueprint $table) {
            $table->string('cnpj', 14)->primary();
            $table->string('razao_social');
            $table->string('nome_fantasia')->nullable();
            $table->string('situacao', 30)->nullable();
            $table->string('endereco')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cep', 9)->nullable();
            $table->string('municipio', 80)->nullable();
            $table->char('uf', 2)->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('telefone_2', 20)->nullable();
            $table->string('email')->nullable();
            $table->char('ibge', 7);
            $table->timestamps();

            $table->index('ibge');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cadastro_cnpj_nacional');
    }
};
