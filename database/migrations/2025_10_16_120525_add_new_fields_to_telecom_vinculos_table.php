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
        Schema::table('telecom_vinculos', function (Blueprint $table) {
            // Adicionar campo operadora (campo que estava faltando)
            if (!Schema::hasColumn('telecom_vinculos', 'operadora')) {
                $table->string('operadora', 255)->nullable()->after('cpf');
            }
            
            // Remover campo duplicado 'contratado' se existir (já temos 'contratados')
            if (Schema::hasColumn('telecom_vinculos', 'contratado')) {
                $table->dropColumn('contratado');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_vinculos', function (Blueprint $table) {
            // Remover campo operadora
            if (Schema::hasColumn('telecom_vinculos', 'operadora')) {
                $table->dropColumn('operadora');
            }
            
            // Restaurar campo contratado
            $table->string('contratado', 255)->nullable();
        });
    }
};
