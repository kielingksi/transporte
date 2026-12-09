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
            // Índices para melhorar performance das consultas mais comuns
            $table->index(['status']);
            $table->index(['updated_at']);
            $table->index(['login_usuario']);
        });
        
        // Índice para descricao_evento limitado a 100 caracteres
        DB::statement('CREATE INDEX telecom_tipo_evento_descricao_evento_index ON telecom_tipo_evento (descricao_evento(100))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            // Remover índices
            $table->dropIndex(['status']);
            $table->dropIndex(['updated_at']);
            $table->dropIndex(['login_usuario']);
        });
        
        // Remover índice customizado
        DB::statement('DROP INDEX telecom_tipo_evento_descricao_evento_index ON telecom_tipo_evento');
    }
};
