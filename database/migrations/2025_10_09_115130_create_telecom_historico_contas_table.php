<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('telecom_historico_contas', function (Blueprint $table) {
            $table->id();
            
            // Campos do arquivo - IDÊNTICOS a telecom_tratar_importacao
            $table->string('tel')->nullable();
            $table->string('secao')->nullable();
            $table->string('periodo')->nullable();
            $table->string('data')->nullable()->index();
            $table->string('hora')->nullable();
            $table->string('origem_uf_destino')->nullable();
            $table->string('origem_destino')->nullable(); // ESTE CAMPO EXISTE no histórico mas NÃO em tratar_importacao
            $table->string('numero')->nullable()->index();
            $table->string('duracao_quantidade')->nullable();
            $table->string('tarifa')->nullable();
            $table->string('valor')->nullable()->index();
            $table->string('valor_empresa')->nullable();
            $table->string('valor_cobrado')->nullable();
            $table->string('nome')->nullable();
            $table->string('cc')->nullable();
            $table->string('centro_custo2')->nullable();
            $table->string('centro_custo3')->nullable();
            $table->string('matricula')->nullable();
            $table->string('sub_secao')->nullable();
            $table->string('tipo_imposto')->nullable();
            $table->text('descricao')->nullable();
            $table->integer('tipo_importacao')->nullable();
            $table->string('cargo')->nullable();
            $table->string('nome_local_origem')->nullable();
            $table->string('nome_local_destino')->nullable();
            $table->string('codigo_local_origem')->nullable();
            $table->string('codigo_local_destino')->nullable();
            
            // Campos de relacionamento
            $table->unsignedBigInteger('id_empresa')->index();
            $table->unsignedBigInteger('id_operadora')->index();
            $table->unsignedBigInteger('id_conta')->index();
            $table->date('data_vencimento')->index();
            
            // Campos de auditoria
            $table->string('login_usuario');
            $table->string('login_alteracao')->nullable();
            
            // Campos de processamento
            $table->string('tipo_processamento', 10)->nullable();
            $table->string('ve', 10)->default('1');
            // NOTA: campo 'pf' NÃO existe em telecom_historico_contas (apenas em tratar_importacao)
            
            $table->timestamps();

            // Foreign Keys - IDÊNTICAS a telecom_tratar_importacao
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            $table->foreign('id_operadora')->references('id')->on('telecom_operadoras')->onDelete('cascade');
            $table->foreign('id_conta')->references('id')->on('telecom_contas')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_historico_contas');
    }
};
