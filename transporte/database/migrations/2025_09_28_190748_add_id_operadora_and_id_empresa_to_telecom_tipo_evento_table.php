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
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            $table->unsignedBigInteger('id_empresa')->nullable()->after('id');
            $table->unsignedBigInteger('id_operadora')->nullable()->after('id_empresa');
            
            // Adicionar chaves estrangeiras
            $table->foreign('id_empresa')->references('id')->on('telecom_empresas')->onDelete('set null');
            $table->foreign('id_operadora')->references('id')->on('telecom_operadoras')->onDelete('set null');
            
            // Adicionar índices
            $table->index('id_empresa');
            $table->index('id_operadora');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            // Remover chaves estrangeiras e índices primeiro
            $table->dropForeign(['id_empresa']);
            $table->dropForeign(['id_operadora']);
            $table->dropIndex(['id_empresa']);
            $table->dropIndex(['id_operadora']);
            
            // Remover colunas
            $table->dropColumn(['id_empresa', 'id_operadora']);
        });
    }
};
