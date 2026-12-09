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
        Schema::create('telecom_tratar_importacao', function (Blueprint $table) {
            $table->id();
            
            // Campos do arquivo conforme especificado
            $table->string('tel')->nullable();
            $table->string('secao')->nullable();
            $table->date('data')->nullable();
            $table->time('hora')->nullable();
            $table->string('origem_uf_destino')->nullable();
            $table->string('numero')->nullable();
            $table->string('duracao_quantidade')->nullable();
            $table->decimal('tarifa', 10, 2)->nullable();
            $table->decimal('valor', 10, 2)->nullable();
            $table->decimal('valor_cobrado', 10, 2)->nullable();
            $table->string('nome')->nullable();
            $table->string('cc')->nullable();
            $table->string('matricula')->nullable();
            $table->string('sub_secao')->nullable();
            $table->string('tipo_imposto')->nullable();
            $table->text('descricao')->nullable();
            $table->string('cargo')->nullable();
            $table->string('nome_local_origem')->nullable();
            $table->string('nome_local_destino')->nullable();
            $table->string('codigo_local_origem')->nullable();
            $table->string('codigo_local_destino')->nullable();
            
            // Campos de relacionamento
            $table->unsignedBigInteger('id_empresa');
            $table->unsignedBigInteger('id_operadora');
            $table->unsignedBigInteger('id_conta');
            $table->date('data_vencimento');
            
            // Campos de auditoria
            $table->string('login_usuario');
            $table->timestamps();

            // Foreign keys
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('cascade');
            $table->foreign('id_operadora')->references('id')->on('telecom_operadoras')->onDelete('cascade');
            $table->foreign('id_conta')->references('id')->on('telecom_contas')->onDelete('cascade');
            
            // Indexes
            $table->index('id_empresa');
            $table->index('id_operadora');
            $table->index('id_conta');
            $table->index('data');
            $table->index('data_vencimento');
            $table->index('numero');
            $table->index('valor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_tratar_importacao');
    }
};