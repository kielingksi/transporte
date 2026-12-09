<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('telecom_perfis', function (Blueprint $table) {
            // Abas dos subformulários
            $table->boolean('aba_importar')->default(true)->after('acao_export');
            $table->boolean('aba_eventos')->default(true)->after('aba_importar');
            $table->boolean('aba_cadastro')->default(true)->after('aba_eventos');
            $table->boolean('aba_processar')->default(true)->after('aba_cadastro');
            $table->boolean('aba_analisar')->default(true)->after('aba_processar');
            $table->boolean('aba_historico')->default(true)->after('aba_analisar');
            $table->boolean('aba_acessos')->default(true)->after('aba_historico');
        });
        
        // Atualizar registros existentes para ter todas as abas liberadas por padrão
        DB::table('telecom_perfis')->update([
            'aba_importar' => true,
            'aba_eventos' => true,
            'aba_cadastro' => true,
            'aba_processar' => true,
            'aba_analisar' => true,
            'aba_historico' => true,
            'aba_acessos' => true,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_perfis', function (Blueprint $table) {
            $table->dropColumn([
                'aba_importar',
                'aba_eventos',
                'aba_cadastro',
                'aba_processar',
                'aba_analisar',
                'aba_historico',
                'aba_acessos',
            ]);
        });
    }
};

