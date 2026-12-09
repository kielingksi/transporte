<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telecom_resumo_agrupado', function (Blueprint $table) {
            $table->decimal('valor_empresa_integracao', 14, 2)->default(0)->after('valor_empresa_total');
        });

        @set_time_limit(600);

        DB::table('telecom_resumo_agrupado')->truncate();

        $exprValorEmpresaIntegracao = "
            COALESCE(SUM(CASE
                WHEN CAST(ve AS CHAR) = '1'
                THEN CAST(REPLACE(REPLACE(COALESCE(NULLIF(valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))
                ELSE 0
            END), 0)
        ";

        foreach ([
            'tratamento' => 'telecom_tratar_importacao',
            'historico' => 'telecom_historico_contas',
        ] as $origem => $tabela) {
            DB::statement("
                INSERT INTO telecom_resumo_agrupado
                    (origem, id_empresa, id_operadora, id_conta, data_vencimento, qtd_telefones, valor_total, valor_empresa_total, valor_empresa_integracao, created_at, updated_at)
                SELECT
                    ?,
                    id_empresa,
                    id_operadora,
                    id_conta,
                    data_vencimento,
                    COUNT(DISTINCT tel),
                    COALESCE(SUM(CAST(REPLACE(REPLACE(COALESCE(NULLIF(valor, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))), 0),
                    COALESCE(SUM(CAST(REPLACE(REPLACE(COALESCE(NULLIF(valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))), 0),
                    {$exprValorEmpresaIntegracao},
                    NOW(),
                    NOW()
                FROM {$tabela}
                GROUP BY id_empresa, id_operadora, id_conta, data_vencimento
            ", [$origem]);
        }
    }

    public function down(): void
    {
        Schema::table('telecom_resumo_agrupado', function (Blueprint $table) {
            $table->dropColumn('valor_empresa_integracao');
        });
    }
};
