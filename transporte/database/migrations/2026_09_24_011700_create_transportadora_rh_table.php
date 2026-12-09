<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_rh')) {
            return;
        }

        Schema::create('transportadora_rh', function (Blueprint $table) {
            $table->id();
            $table->string('nome_completo');
            $table->string('endereco')->nullable();
            $table->string('cpf', 20)->nullable();
            $table->string('rg', 30)->nullable();
            $table->string('tipo_pessoa', 10)->default('pf');
            $table->string('cnpj', 20)->nullable();
            $table->string('banco')->nullable();
            $table->string('agencia', 20)->nullable();
            $table->string('conta', 30)->nullable();
            $table->string('pix')->nullable();
            $table->string('funcao', 30)->nullable();
            $table->double('valor_diaria')->nullable();
            $table->text('obrigacoes')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE transportadora_rh MODIFY valor_diaria DOUBLE(10,2) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_rh');
    }
};
