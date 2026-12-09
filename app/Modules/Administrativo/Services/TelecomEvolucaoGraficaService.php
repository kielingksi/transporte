<?php

namespace App\Modules\Administrativo\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TelecomEvolucaoGraficaService
{
    public static function consultar(Request $request, string $tabela, ?int $empresaIdUsuario = null): array
    {
        $metricRaw = (string) $request->input('metric', 'valor_empresa');
        $metric = in_array($metricRaw, ['valor', 'valor_empresa', 'receita', 'uso_dados', 'uso_voz', 'voz_x_dados', 'excedente'], true)
            ? $metricRaw
            : 'valor_empresa';
        $formato = match ($metric) {
            'uso_dados' => 'gb',
            'uso_voz' => 'hora',
            'voz_x_dados' => 'quantidade',
            default => 'moeda',
        };

        $vazio = [
            'success' => true,
            'labels' => [],
            'valores' => [],
            'metric' => $metric,
            'metric_label' => self::labelMetric($metric),
            'total' => 0,
            'media' => 0,
            'qtd_periodos' => 0,
            'formato' => $formato,
            'tipo_grafico' => $metric === 'voz_x_dados' ? 'comparativo' : 'evolucao',
        ];

        if (!Schema::hasTable($tabela)) {
            return $vazio;
        }

        $exprCampo = function (string $campo, string $alias = 'tti', string $precision = '14,2'): string {
            return "CAST(REPLACE(REPLACE(COALESCE(NULLIF({$alias}.{$campo}, ''), '0'), ',', '.'), ' ', '') AS DECIMAL({$precision}))";
        };

        $exprValor = $exprCampo('valor');
        $exprValorEmpresa = $exprCampo('valor_empresa');
        $exprQuantidade = $exprCampo('duracao_quantidade', 'tti', '18,6');
        $somaValorEmpresa = "COALESCE(SUM(CASE
            WHEN CAST(tti.ve AS CHAR) = '1' THEN {$exprValorEmpresa}
            ELSE 0
        END), 0)";
        $somaValor = "COALESCE(SUM({$exprValor}), 0)";

        $exprSegundosVoz = "CASE
            WHEN TRIM(COALESCE(tti.duracao_quantidade, '')) REGEXP '^[0-9]{1,2}:[0-9]{1,2}:[0-9]{1,2}$' THEN
                (CAST(SUBSTRING_INDEX(TRIM(tti.duracao_quantidade), ':', 1) AS UNSIGNED) * 3600)
                + (CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(TRIM(tti.duracao_quantidade), ':', 2), ':', -1) AS UNSIGNED) * 60)
                + CAST(SUBSTRING_INDEX(TRIM(tti.duracao_quantidade), ':', -1) AS UNSIGNED)
            ELSE 0
        END";

        $condDados = "(
            LOWER(COALESCE(tti.secao, '')) LIKE '%dados%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%internet%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%trafego%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%tráfego%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%uso de dado%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%dados%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%internet%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%trafego%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%tráfego%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%uso de dado%'
        )";

        $condVoz = "(
            LOWER(COALESCE(tti.secao, '')) LIKE '%voz%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%vdi%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%chamada%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%liga%'
            OR LOWER(COALESCE(tti.secao, '')) LIKE '%minuto%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%voz%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%vdi%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%chamada%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%liga%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%minuto%'
        )";

        $condFranquia = "(
            LOWER(COALESCE(tti.secao, '')) LIKE '%franquia%'
            OR LOWER(COALESCE(tti.sub_secao, '')) LIKE '%franquia%'
        )";

        $query = DB::table($tabela . ' as tti')
            ->whereNotNull('tti.data_vencimento');

        if (Schema::hasColumn($tabela, 'pf') && Schema::hasTable('telecom_posicao_fatura')) {
            $query->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id');
            $condDados .= " OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%dados%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%internet%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%trafego%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%tráfego%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%uso de dado%'";
            $condVoz .= " OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%voz%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%vdi%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%chamada%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%liga%'
                OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%minuto%'";
            $condFranquia .= " OR LOWER(COALESCE(pf.nome_agrupador, '')) LIKE '%franquia%'";
            if (Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')) {
                $condDados .= " OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%dados%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%internet%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%trafego%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%tráfego%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%dado%'";
                $condVoz .= " OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%voz%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%vdi%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%chamada%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%liga%'
                    OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%minuto%'";
                $condFranquia .= " OR LOWER(COALESCE(pf.nome_posicao_fatura, '')) LIKE '%franquia%'";
            }
        }

        $somaUsoDados = "COALESCE(ROUND(SUM(CASE WHEN {$condDados} THEN {$exprQuantidade} ELSE 0 END) / 1024, 2), 0)";
        $somaUsoVoz = "COALESCE(SUM(CASE WHEN {$condVoz} THEN ({$exprSegundosVoz}) ELSE 0 END), 0)";
        $somaExcedente = "COALESCE(SUM(CASE WHEN NOT ({$condFranquia}) THEN {$exprValor} ELSE 0 END), 0)";
        $countVoz = "COALESCE(SUM(CASE WHEN {$condVoz} THEN 1 ELSE 0 END), 0)";
        $countDados = "COALESCE(SUM(CASE WHEN {$condDados} THEN 1 ELSE 0 END), 0)";

        if ($empresaIdUsuario) {
            $query->where('tti.id_empresa', $empresaIdUsuario);
        } elseif ($request->filled('id_empresa')) {
            $query->where('tti.id_empresa', $request->id_empresa);
        }

        if ($request->filled('id_conta')) {
            $query->where('tti.id_conta', $request->id_conta);
        }

        if ($request->filled('telefone')) {
            $query->where('tti.tel', 'like', '%' . trim((string) $request->telefone) . '%');
        }

        if ($request->filled('data_inicio')) {
            $query->whereDate('tti.data_vencimento', '>=', $request->input('data_inicio'));
        }

        if ($request->filled('data_fim')) {
            $query->whereDate('tti.data_vencimento', '<=', $request->input('data_fim'));
        }

        if ($metric === 'voz_x_dados') {
            $dados = $query
                ->selectRaw("DATE_FORMAT(tti.data_vencimento, '%Y-%m') as periodo_mes, {$countVoz} as total_voz, {$countDados} as total_dados")
                ->groupBy(DB::raw("DATE_FORMAT(tti.data_vencimento, '%Y-%m')"))
                ->orderBy(DB::raw("DATE_FORMAT(tti.data_vencimento, '%Y-%m')"))
                ->havingRaw('total_voz > 0 OR total_dados > 0')
                ->get();

            $labels = [];
            $valoresVoz = [];
            $valoresDados = [];
            foreach ($dados as $item) {
                $periodo = (string) ($item->periodo_mes ?? '');
                if (preg_match('/^(\d{4})-(\d{2})$/', $periodo, $m)) {
                    $labels[] = $m[2] . '/' . $m[1];
                } else {
                    $labels[] = $periodo !== '' ? $periodo : 'N/A';
                }
                $valoresVoz[] = (int) $item->total_voz;
                $valoresDados[] = (int) $item->total_dados;
            }

            $totalVoz = (int) array_sum($valoresVoz);
            $totalDados = (int) array_sum($valoresDados);

            return [
                'success' => true,
                'labels' => $labels,
                'valores' => [],
                'valores_voz' => $valoresVoz,
                'valores_dados' => $valoresDados,
                'metric' => $metric,
                'metric_label' => self::labelMetric($metric),
                'total' => $totalVoz + $totalDados,
                'total_voz' => $totalVoz,
                'total_dados' => $totalDados,
                'media' => 0,
                'qtd_periodos' => count($labels),
                'formato' => $formato,
                'tipo_grafico' => 'comparativo',
            ];
        }

        if ($metric === 'valor') {
            $somaExpr = $somaValor;
        } elseif ($metric === 'receita') {
            $somaExpr = "({$somaValorEmpresa} - {$somaValor})";
        } elseif ($metric === 'uso_dados') {
            $somaExpr = $somaUsoDados;
        } elseif ($metric === 'uso_voz') {
            $somaExpr = $somaUsoVoz;
        } elseif ($metric === 'excedente') {
            $somaExpr = $somaExcedente;
        } else {
            $somaExpr = $somaValorEmpresa;
        }

        $queryDados = $query
            ->selectRaw("tti.data_vencimento, {$somaExpr} as total")
            ->groupBy('tti.data_vencimento')
            ->orderBy('tti.data_vencimento');

        if (in_array($metric, ['uso_dados', 'uso_voz', 'excedente'], true)) {
            $queryDados->havingRaw('total > 0');
        }

        $dados = $queryDados->get();

        $labels = [];
        $valores = [];
        foreach ($dados as $item) {
            $data = $item->data_vencimento
                ? \Carbon\Carbon::parse($item->data_vencimento)->format('d/m/Y')
                : 'N/A';
            $labels[] = $data;
            if ($metric === 'uso_voz') {
                $valores[] = (int) round((float) $item->total);
            } else {
                $valores[] = round((float) $item->total, 2);
            }
        }

        $total = $metric === 'uso_voz'
            ? (int) array_sum($valores)
            : round(array_sum($valores), 2);
        $media = count($valores)
            ? ($metric === 'uso_voz'
                ? (int) round($total / count($valores))
                : round($total / count($valores), 2))
            : 0;

        return [
            'success' => true,
            'labels' => $labels,
            'valores' => $valores,
            'metric' => $metric,
            'metric_label' => self::labelMetric($metric),
            'total' => $total,
            'media' => $media,
            'qtd_periodos' => count($valores),
            'formato' => $formato,
            'tipo_grafico' => 'evolucao',
        ];
    }

    public static function labelMetric(string $metric): string
    {
        return match ($metric) {
            'valor' => 'Valor',
            'receita' => 'Receita',
            'uso_dados' => 'Uso de Dados',
            'uso_voz' => 'Uso de Voz',
            'voz_x_dados' => 'Voz x Dados',
            'excedente' => 'Excedente',
            default => 'Valor Empresa',
        };
    }
}
