<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('telecom_recebe_vivo_txt')) {
            return;
        }

        Schema::create('telecom_recebe_vivo_txt', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_empresa');
            $table->unsignedBigInteger('id_operadora');
            $table->unsignedBigInteger('id_conta');
            $table->date('data_vencimento');
            $table->string('conta_arquivo', 20)->nullable();
            $table->char('tipo_registro', 4);
            $table->string('grupo', 20);
            $table->string('telefone', 20)->nullable();
            $table->dateTime('data_evento')->nullable();
            $table->date('periodo_inicio')->nullable();
            $table->date('periodo_fim')->nullable();
            $table->string('secao', 160)->nullable();
            $table->string('destino', 40)->nullable();
            $table->decimal('quantidade', 18, 2)->nullable();
            $table->string('unidade', 20)->nullable();
            $table->decimal('valor', 14, 2)->default(0);
            $table->string('nome_arquivo', 255)->nullable();
            $table->string('login_usuario', 100)->nullable();
            $table->timestamps();

            $table->index('id_empresa');
            $table->index('id_operadora');
            $table->index('id_conta');
            $table->index('data_vencimento');
            $table->index('tipo_registro');
            $table->index('grupo');
            $table->index('telefone');
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas');
            $table->foreign('id_operadora')->references('id')->on('telecom_operadoras');
            $table->foreign('id_conta')->references('id')->on('telecom_contas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telecom_recebe_vivo_txt');
    }
};
