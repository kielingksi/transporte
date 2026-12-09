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
            // Otimizar campos VE e PF para melhor performance
            // TINYINT(1) já é otimizado, mas vamos garantir que sejam INT
            $table->integer('ve')->default(0)->change();
            $table->integer('pf')->default(0)->change();
            
            // Adicionar índice para melhor performance nas consultas
            $table->index(['ve', 'pf']);
            $table->index(['id_empresa', 'id_operadora', 'id_plano']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            // Remover índices
            $table->dropIndex(['ve', 'pf']);
            $table->dropIndex(['id_empresa', 'id_operadora', 'id_plano']);
            
            // Reverter para TINYINT(1)
            $table->boolean('ve')->default(false)->change();
            $table->boolean('pf')->default(false)->change();
        });
    }
};
