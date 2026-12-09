<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telecom_resumo_agrupado', function (Blueprint $table) {
            $table->id();
            $table->string('origem', 20); // tratamento | historico
            $table->unsignedBigInteger('id_empresa')->nullable();
            $table->unsignedBigInteger('id_operadora')->nullable();
            $table->unsignedBigInteger('id_conta')->nullable();
            $table->date('data_vencimento')->nullable();
            $table->unsignedInteger('qtd_telefones')->default(0);
            $table->decimal('valor_total', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(
                ['origem', 'id_empresa', 'id_operadora', 'id_conta', 'data_vencimento'],
                'uniq_telecom_resumo_agrupado'
            );
            $table->index(['origem', 'id_empresa', 'data_vencimento'], 'idx_resumo_origem_empresa_venc');
            $table->index(['origem', 'data_vencimento'], 'idx_resumo_origem_venc');
        });

        // Índices compostos para acelerar a regeneração do resumo
        Schema::table('telecom_historico_contas', function (Blueprint $table) {
            $table->index(
                ['id_empresa', 'id_operadora', 'id_conta', 'data_vencimento'],
                'idx_hist_grupo_resumo'
            );
        });

        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->index(
                ['id_empresa', 'id_operadora', 'id_conta', 'data_vencimento'],
                'idx_trat_grupo_resumo'
            );
        });

        // Popular resumo inicial (histórico pode demorar ~1 min com ~400k linhas)
        @set_time_limit(600);
        $this->popularResumo('tratamento', 'telecom_tratar_importacao');
        $this->popularResumo('historico', 'telecom_historico_contas');
    }

    public function down(): void
    {
        Schema::table('telecom_historico_contas', function (Blueprint $table) {
            $table->dropIndex('idx_hist_grupo_resumo');
        });

        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->dropIndex('idx_trat_grupo_resumo');
        });

        Schema::dropIfExists('telecom_resumo_agrupado');
    }

    private function popularResumo(string $origem, string $tabela): void
    {
        DB::statement("
            INSERT INTO telecom_resumo_agrupado
                (origem, id_empresa, id_operadora, id_conta, data_vencimento, qtd_telefones, valor_total, created_at, updated_at)
            SELECT
                ?,
                id_empresa,
                id_operadora,
                id_conta,
                data_vencimento,
                COUNT(DISTINCT tel),
                COALESCE(SUM(CAST(valor AS DECIMAL(14,2))), 0),
                NOW(),
                NOW()
            FROM {$tabela}
            GROUP BY id_empresa, id_operadora, id_conta, data_vencimento
        ", [$origem]);
    }
};
