<?php

namespace App\Modules\Administrativo\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TelecomResumoAgrupadoService
{
    public const ORIGEM_TRATAMENTO = 'tratamento';
    public const ORIGEM_HISTORICO = 'historico';
    public const ORIGEM_BACKUP = 'backup';

    public static function tabelaDaOrigem(string $origem): string
    {
        return match ($origem) {
            self::ORIGEM_TRATAMENTO => 'telecom_tratar_importacao',
            self::ORIGEM_BACKUP => 'telecom_historico_contas_backup',
            default => 'telecom_historico_contas',
        };
    }

    public static function tabelaDisponivel(): bool
    {
        return Schema::hasTable('telecom_resumo_agrupado');
    }

    /**
     * Soma de valor_empresa apenas dos registros visualizáveis (ve = 1),
     * a mesma regra do total "Valor" do arquivo de integração.
     */
    private static function sqlValorEmpresaIntegracao(): string
    {
        return "COALESCE(SUM(CASE
            WHEN CAST(ve AS CHAR) = '1'
            THEN CAST(REPLACE(REPLACE(COALESCE(NULLIF(valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))
            ELSE 0
        END), 0)";
    }

    private static function sqlValorEmpresaTotal(): string
    {
        return "COALESCE(SUM(CAST(REPLACE(REPLACE(COALESCE(NULLIF(valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))), 0)";
    }

    private static function sqlValorOperadora(): string
    {
        return "COALESCE(SUM(CAST(REPLACE(REPLACE(COALESCE(NULLIF(valor, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))), 0)";
    }

    /**
     * Regenera o resumo agrupado a partir das tabelas de detalhe.
     */
    public static function atualizar(?string $origem = null): void
    {
        if (!self::tabelaDisponivel()) {
            return;
        }

        $map = [
            self::ORIGEM_TRATAMENTO => self::tabelaDaOrigem(self::ORIGEM_TRATAMENTO),
            self::ORIGEM_HISTORICO => self::tabelaDaOrigem(self::ORIGEM_HISTORICO),
        ];

        $origens = $origem ? [$origem => $map[$origem]] : $map;

        foreach ($origens as $origemKey => $tabela) {
            $inicio = microtime(true);
            DB::table('telecom_resumo_agrupado')->where('origem', $origemKey)->delete();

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
                    " . self::sqlValorOperadora() . ",
                    " . self::sqlValorEmpresaTotal() . ",
                    " . self::sqlValorEmpresaIntegracao() . ",
                    NOW(),
                    NOW()
                FROM {$tabela}
                GROUP BY id_empresa, id_operadora, id_conta, data_vencimento
            ", [$origemKey]);

            Log::info('Resumo agrupado atualizado', [
                'origem' => $origemKey,
                'segundos' => round(microtime(true) - $inicio, 2),
            ]);
        }
    }

    /**
     * Atualiza apenas um grupo específico (rápido após transferência de linha).
     */
    public static function atualizarGrupo(
        string $origem,
        $idEmpresa,
        $idOperadora,
        $idConta,
        $dataVencimento
    ): void {
        if (!self::tabelaDisponivel()) {
            return;
        }

        $tabela = self::tabelaDaOrigem($origem);

        $agg = DB::table($tabela)
            ->where('id_empresa', $idEmpresa)
            ->where('id_operadora', $idOperadora)
            ->where('id_conta', $idConta)
            ->where('data_vencimento', $dataVencimento)
            ->selectRaw('
                COUNT(DISTINCT tel) as qtd_telefones,
                ' . self::sqlValorOperadora() . ' as valor_total,
                ' . self::sqlValorEmpresaTotal() . ' as valor_empresa_total,
                ' . self::sqlValorEmpresaIntegracao() . ' as valor_empresa_integracao
            ')
            ->first();

        $chave = [
            'origem' => $origem,
            'id_empresa' => $idEmpresa,
            'id_operadora' => $idOperadora,
            'id_conta' => $idConta,
            'data_vencimento' => $dataVencimento,
        ];

        if (!$agg || (int) $agg->qtd_telefones === 0) {
            DB::table('telecom_resumo_agrupado')->where($chave)->delete();
            return;
        }

        $dados = [
            'qtd_telefones' => (int) $agg->qtd_telefones,
            'valor_total' => $agg->valor_total,
            'valor_empresa_total' => $agg->valor_empresa_total,
            'updated_at' => now(),
            'created_at' => now(),
        ];

        if (Schema::hasColumn('telecom_resumo_agrupado', 'valor_empresa_integracao')) {
            $dados['valor_empresa_integracao'] = $agg->valor_empresa_integracao;
        }

        DB::table('telecom_resumo_agrupado')->updateOrInsert($chave, $dados);
    }

    /**
     * Lista o resumo com nomes de empresa/operadora/conta.
     */
    public static function listar(string $origem, array $filtros = []): Collection
    {
        if (!self::tabelaDisponivel()) {
            return collect();
        }

        // Se o resumo estiver vazio mas a origem tiver dados, regenera sob demanda
        $temResumo = DB::table('telecom_resumo_agrupado')->where('origem', $origem)->exists();
        if (!$temResumo) {
            $tabela = self::tabelaDaOrigem($origem);
            if (DB::table($tabela)->exists()) {
                self::atualizar($origem);
            }
        }

        $query = DB::table('telecom_resumo_agrupado as r')
            ->leftJoin('telecom_empresas as e', 'r.id_empresa', '=', 'e.id')
            ->leftJoin('telecom_operadoras as o', 'r.id_operadora', '=', 'o.id')
            ->leftJoin('telecom_contas as c', 'r.id_conta', '=', 'c.id')
            ->where('r.origem', $origem);

        if (!empty($filtros['id_empresa'])) {
            $query->where('r.id_empresa', $filtros['id_empresa']);
        }

        if (!empty($filtros['id_conta'])) {
            $query->where('r.id_conta', $filtros['id_conta']);
        }

        if (!empty($filtros['data_vencimento'])) {
            $anoMes = $filtros['data_vencimento'];
            if (preg_match('/^\d{4}-\d{2}$/', $anoMes)) {
                $inicio = $anoMes . '-01';
                $fim = date('Y-m-t', strtotime($inicio));
                $query->whereBetween('r.data_vencimento', [$inicio, $fim]);
            } else {
                $query->where('r.data_vencimento', $anoMes);
            }
        }

        return $query->selectRaw('
                COALESCE(e.nome_fantasia, "N/A") as empresa,
                COALESCE(o.nome_operadora, "N/A") as operadora,
                COALESCE(c.nome_conta, "N/A") as conta,
                r.data_vencimento,
                r.id_empresa,
                r.id_operadora,
                r.id_conta,
                r.qtd_telefones,
                r.valor_total,
                COALESCE(r.valor_empresa_integracao, r.valor_empresa_total, 0) as valor_empresa_total,
                COALESCE(r.valor_empresa_integracao, r.valor_empresa_total, 0) as valor_empresa_integracao,
                (COALESCE(r.valor_empresa_integracao, r.valor_empresa_total, 0) - COALESCE(r.valor_total, 0)) as receita
            ')
            ->orderBy('r.data_vencimento', 'desc')
            ->get();
    }

    /**
     * Agrupa por empresa/operadora/vencimento (sem abrir por conta).
     * Retorna a quantidade de contas importadas por vencimento.
     */
    public static function listarPorVencimento(string $origem, array $filtros = []): Collection
    {
        $temFiltroDetalhe = !empty($filtros['posicoes'])
            || !empty($filtros['posicao'])
            || !empty($filtros['telefones'])
            || !empty($filtros['telefone']);

        if ($temFiltroDetalhe || $origem === self::ORIGEM_BACKUP) {
            return self::listarPorVencimentoDaOrigem($origem, $filtros);
        }

        if (!self::tabelaDisponivel()) {
            return collect();
        }

        $tabelaOrigem = self::tabelaDaOrigem($origem);

        $temResumo = DB::table('telecom_resumo_agrupado')
            ->where('origem', $origem)
            ->exists();

        if (!$temResumo && DB::table($tabelaOrigem)->exists()) {
            self::atualizar($origem);
        }

        $query = DB::table('telecom_resumo_agrupado as r')
            ->leftJoin('telecom_empresas as e', 'r.id_empresa', '=', 'e.id')
            ->leftJoin('telecom_operadoras as o', 'r.id_operadora', '=', 'o.id')
            ->where('r.origem', $origem);

        if (!empty($filtros['id_empresa'])) {
            $query->where('r.id_empresa', $filtros['id_empresa']);
        }

        if (!empty($filtros['data_vencimento'])) {
            $anoMes = $filtros['data_vencimento'];
            if (preg_match('/^\d{4}-\d{2}$/', $anoMes)) {
                $inicio = $anoMes . '-01';
                $fim = date('Y-m-t', strtotime($inicio));
                $query->whereBetween('r.data_vencimento', [$inicio, $fim]);
            } else {
                $query->where('r.data_vencimento', $anoMes);
            }
        }

        return $query->selectRaw('
                COALESCE(e.nome_fantasia, "N/A") as empresa,
                COALESCE(o.nome_operadora, "N/A") as operadora,
                r.data_vencimento,
                r.id_empresa,
                r.id_operadora,
                COUNT(DISTINCT r.id_conta) as qtd_contas,
                SUM(r.qtd_telefones) as qtd_telefones,
                SUM(r.valor_total) as valor_total,
                SUM(COALESCE(r.valor_empresa_integracao, r.valor_empresa_total, 0)) as valor_empresa_total,
                SUM(COALESCE(r.valor_empresa_integracao, r.valor_empresa_total, 0)) as valor_empresa_integracao,
                (SUM(COALESCE(r.valor_empresa_integracao, r.valor_empresa_total, 0)) - SUM(r.valor_total)) as receita
            ')
            ->groupBy('r.id_empresa', 'r.id_operadora', 'r.data_vencimento', 'e.nome_fantasia', 'o.nome_operadora')
            ->orderBy('r.data_vencimento', 'desc')
            ->orderBy('e.nome_fantasia')
            ->orderBy('o.nome_operadora')
            ->get();
    }

    /**
     * Agrupa por empresa/operadora/vencimento a partir da tabela de detalhe,
     * considerando apenas eventos da posição/telefone filtrados.
     * Qtd. de telefones e valores somam só linhas com a posição solicitada.
     */
    public static function listarPorVencimentoDaOrigem(string $origem, array $filtros = []): Collection
    {
        $tabela = self::tabelaDaOrigem($origem);

        if (!Schema::hasTable($tabela)) {
            return collect();
        }

        $valorOper = "COALESCE(SUM(CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))), 0)";
        $valorEmpr = "COALESCE(SUM(CASE
            WHEN CAST(tti.ve AS CHAR) = '1'
            THEN CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))
            ELSE 0
        END), 0)";

        $query = DB::table($tabela . ' as tti')
            ->leftJoin('telecom_empresas as e', 'tti.id_empresa', '=', 'e.id')
            ->leftJoin('telecom_operadoras as o', 'tti.id_operadora', '=', 'o.id');

        if (!empty($filtros['id_empresa'])) {
            $query->where('tti.id_empresa', $filtros['id_empresa']);
        }
        if (!empty($filtros['id_operadora'])) {
            $query->where('tti.id_operadora', $filtros['id_operadora']);
        }
        if (!empty($filtros['data_vencimento'])) {
            self::aplicarFiltroVencimento($query, 'tti.data_vencimento', $filtros['data_vencimento']);
        }

        self::aplicarFiltrosTelefonePosicao($query, $tabela, $filtros);

        return $query->selectRaw("
                COALESCE(e.nome_fantasia, 'N/A') as empresa,
                COALESCE(o.nome_operadora, 'N/A') as operadora,
                DATE(tti.data_vencimento) as data_vencimento,
                tti.id_empresa,
                tti.id_operadora,
                COUNT(DISTINCT tti.id_conta) as qtd_contas,
                COUNT(DISTINCT tti.tel) as qtd_telefones,
                {$valorOper} as valor_total,
                {$valorEmpr} as valor_empresa_total,
                {$valorEmpr} as valor_empresa_integracao,
                ({$valorEmpr} - {$valorOper}) as receita
            ")
            ->groupBy(
                'tti.id_empresa',
                'tti.id_operadora',
                DB::raw('DATE(tti.data_vencimento)'),
                'e.nome_fantasia',
                'o.nome_operadora'
            )
            ->orderByRaw('DATE(tti.data_vencimento) DESC')
            ->orderBy('e.nome_fantasia')
            ->orderBy('o.nome_operadora')
            ->get();
    }

    /**
     * Compatibilidade: histórico agrupado por vencimento.
     */
    public static function listarHistoricoPorVencimento(array $filtros = []): Collection
    {
        return self::listarPorVencimento(self::ORIGEM_HISTORICO, $filtros);
    }

    /**
     * Agrupa registros de tratamento/histórico por telefone e conta.
     */
    public static function listarPorTelefone(string $origem, array $filtros = []): Collection
    {
        $tabela = self::tabelaDaOrigem($origem);

        if (!Schema::hasTable($tabela)) {
            return collect();
        }

        $valorOper = "COALESCE(SUM(CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))), 0)";
        $valorEmpr = "COALESCE(SUM(CASE
            WHEN CAST(tti.ve AS CHAR) = '1'
            THEN CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))
            ELSE 0
        END), 0)";

        $query = DB::table($tabela . ' as tti')
            ->leftJoin('telecom_empresas as e', 'tti.id_empresa', '=', 'e.id')
            ->leftJoin('telecom_operadoras as o', 'tti.id_operadora', '=', 'o.id')
            ->leftJoin('telecom_contas as c', 'tti.id_conta', '=', 'c.id');

        if (!empty($filtros['id_empresa'])) {
            $query->where('tti.id_empresa', $filtros['id_empresa']);
        }
        if (!empty($filtros['id_operadora'])) {
            $query->where('tti.id_operadora', $filtros['id_operadora']);
        }
        if (!empty($filtros['data_vencimento'])) {
            self::aplicarFiltroVencimento($query, 'tti.data_vencimento', $filtros['data_vencimento']);
        }

        self::aplicarFiltrosTelefonePosicao($query, $tabela, $filtros);

        return $query->selectRaw("
                COALESCE(e.nome_fantasia, 'N/A') as empresa,
                COALESCE(o.nome_operadora, 'N/A') as operadora,
                tti.data_vencimento,
                tti.id_empresa,
                tti.id_operadora,
                tti.id_conta,
                COALESCE(c.nome_conta, 'N/A') as conta,
                tti.tel as telefone,
                {$valorOper} as valor_total,
                {$valorEmpr} as valor_empresa_total,
                ({$valorEmpr} - {$valorOper}) as receita
            ")
            ->groupBy(
                'tti.id_empresa',
                'tti.id_operadora',
                'tti.data_vencimento',
                'tti.id_conta',
                'tti.tel',
                'e.nome_fantasia',
                'o.nome_operadora',
                'c.nome_conta'
            )
            ->orderBy('c.nome_conta')
            ->orderBy('tti.tel')
            ->get();
    }

    /**
     * Lista registros por evento (seção) de um telefone/conta/vencimento.
     * Com $detalhado=true retorna linhas individuais com data e quantidade.
     */
    public static function listarPorEvento(string $origem, array $filtros = [], bool $detalhado = false): Collection
    {
        $tabela = self::tabelaDaOrigem($origem);

        if (!Schema::hasTable($tabela)) {
            return collect();
        }

        $valorOperLinha = "CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))";
        $valorEmprBrutoLinha = "CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(14,2))";
        $valorOper = "COALESCE(SUM({$valorOperLinha}), 0)";
        $valorEmprBruto = "COALESCE(SUM({$valorEmprBrutoLinha}), 0)";
        $valorEmpr = "COALESCE(SUM(CASE
            WHEN CAST(tti.ve AS CHAR) = '1'
            THEN {$valorEmprBrutoLinha}
            ELSE 0
        END), 0)";

        $query = DB::table($tabela . ' as tti')
            ->leftJoin('telecom_empresas as e', 'tti.id_empresa', '=', 'e.id')
            ->leftJoin('telecom_operadoras as o', 'tti.id_operadora', '=', 'o.id')
            ->leftJoin('telecom_contas as c', 'tti.id_conta', '=', 'c.id');

        $posicaoJoin = self::aplicarJoinPosicaoEvento($query, $tabela);
        $posicaoExpr = $posicaoJoin['nome'];
        $ordemExpr = $posicaoJoin['ordem'];

        if (!empty($filtros['id_empresa'])) {
            $query->where('tti.id_empresa', $filtros['id_empresa']);
        }
        if (!empty($filtros['id_operadora'])) {
            $query->where('tti.id_operadora', $filtros['id_operadora']);
        }
        if (!empty($filtros['id_conta'])) {
            $query->where('tti.id_conta', $filtros['id_conta']);
        }
        if (!empty($filtros['data_vencimento'])) {
            $query->whereDate('tti.data_vencimento', $filtros['data_vencimento']);
        }
        if (!empty($filtros['telefone'])) {
            $query->where('tti.tel', $filtros['telefone']);
        }

        self::aplicarFiltrosTelefonePosicao($query, $tabela, $filtros, true);

        if ($detalhado) {
            $usuarioExpr = self::aplicarJoinUsuarioTelefone($query);

            return $query->selectRaw("
                    COALESCE(e.nome_fantasia, 'N/A') as empresa,
                    {$usuarioExpr} as usuario,
                    COALESCE(o.nome_operadora, 'N/A') as operadora,
                    tti.data_vencimento,
                    tti.id_empresa,
                    tti.id_operadora,
                    tti.id_conta,
                    COALESCE(c.nome_conta, 'N/A') as conta,
                    tti.tel as telefone,
                    tti.data as data,
                    COALESCE(tti.secao, 'N/A') as evento,
                    {$posicaoExpr} as posicao,
                    {$ordemExpr} as posicao_ordem,
                    COALESCE(tti.duracao_quantidade, '') as quantidade,
                    CAST(tti.ve AS CHAR) as ve,
                    {$valorOperLinha} as valor_total,
                    CASE
                        WHEN CAST(tti.ve AS CHAR) = '1' THEN {$valorEmprBrutoLinha}
                        ELSE 0
                    END as valor_empresa_total,
                    {$valorEmprBrutoLinha} as valor_empresa_bruto,
                    (CASE
                        WHEN CAST(tti.ve AS CHAR) = '1' THEN {$valorEmprBrutoLinha}
                        ELSE 0
                    END - {$valorOperLinha}) as receita
                ")
                ->orderByRaw("{$ordemExpr} ASC")
                ->orderByRaw("{$posicaoExpr} ASC")
                ->orderBy('tti.secao')
                ->orderBy('tti.data')
                ->get();
        }

        return $query->selectRaw("
                COALESCE(e.nome_fantasia, 'N/A') as empresa,
                COALESCE(o.nome_operadora, 'N/A') as operadora,
                tti.data_vencimento,
                tti.id_empresa,
                tti.id_operadora,
                tti.id_conta,
                COALESCE(c.nome_conta, 'N/A') as conta,
                tti.tel as telefone,
                COALESCE(tti.secao, 'N/A') as evento,
                {$posicaoExpr} as posicao,
                {$ordemExpr} as posicao_ordem,
                CASE
                    WHEN SUM(CASE WHEN CAST(tti.ve AS CHAR) = '1' THEN 0 ELSE 1 END) = 0 THEN 1
                    ELSE 2
                END as ve,
                {$valorOper} as valor_total,
                {$valorEmpr} as valor_empresa_total,
                {$valorEmprBruto} as valor_empresa_bruto,
                ({$valorEmpr} - {$valorOper}) as receita
            ")
            ->groupBy(
                'tti.id_empresa',
                'tti.id_operadora',
                'tti.data_vencimento',
                'tti.id_conta',
                'tti.tel',
                'tti.secao',
                'e.nome_fantasia',
                'o.nome_operadora',
                'c.nome_conta',
                DB::raw($posicaoExpr),
                DB::raw($ordemExpr)
            )
            ->orderByRaw("{$ordemExpr} ASC")
            ->orderByRaw("{$posicaoExpr} ASC")
            ->orderBy('tti.secao')
            ->get();
    }

    /**
     * Liga o telefone cadastrado ao colaborador/usuário vinculado.
     */
    private static function aplicarJoinUsuarioTelefone($query): string
    {
        if (!Schema::hasTable('telecom_telefones') || !Schema::hasColumn('telecom_telefones', 'numero_telefone')) {
            return "'N/A'";
        }

        $query->leftJoin('telecom_telefones as tel', function ($join) {
            $join->on('tel.numero_telefone', '=', 'tti.tel');
            if (Schema::hasColumn('telecom_telefones', 'id_empresa')) {
                $join->on('tel.id_empresa', '=', 'tti.id_empresa');
            }
            if (Schema::hasColumn('telecom_telefones', 'id_conta')) {
                $join->on('tel.id_conta', '=', 'tti.id_conta');
            }
        });

        $partes = [];
        $temColaborador = Schema::hasTable('telecom_colaboradores')
            && Schema::hasColumn('telecom_telefones', 'id_colaborador');
        if ($temColaborador) {
            $query->leftJoin('telecom_colaboradores as col', 'col.id', '=', 'tel.id_colaborador');
            $partes[] = "NULLIF(TRIM(col.nome_colaborador), '')";
        }
        if (Schema::hasColumn('telecom_telefones', 'login_usuario')) {
            $partes[] = "NULLIF(TRIM(tel.login_usuario), '')";
        }
        $partes[] = "'N/A'";

        return 'COALESCE(' . implode(', ', $partes) . ')';
    }

    /**
     * Resolve a posição marcada no evento (pf da linha, cadastro de tipo de evento
     * ou sub_secao) e aplica os joins necessários.
     * Retorna expressões SQL do nome de exibição e da numeração (campo posicao).
     * @return array{nome:string,ordem:string}
     */
    private static function aplicarJoinPosicaoEvento($query, string $tabela): array
    {
        $nomeExpr = "'Sem posição'";
        $ordemExpr = '999999';
        $ordemCampo = function (string $coluna): string {
            return "CASE WHEN TRIM({$coluna}) REGEXP '^[0-9]+$' THEN CAST(TRIM({$coluna}) AS UNSIGNED) ELSE NULL END";
        };

        if (Schema::hasColumn($tabela, 'sub_secao')) {
            $nomeExpr = "COALESCE(NULLIF(TRIM(tti.sub_secao), ''), {$nomeExpr})";

            if (Schema::hasTable('telecom_posicao_fatura')) {
                $query->leftJoin('telecom_posicao_fatura as pf_sub', 'pf_sub.nome_agrupador', '=', 'tti.sub_secao');
                $ordemExpr = 'COALESCE(' . $ordemCampo('pf_sub.posicao') . ", {$ordemExpr})";
            }
        }

        $hasTipoEvento = Schema::hasTable('telecom_tipo_evento')
            && Schema::hasColumn('telecom_tipo_evento', 'nome_evento')
            && Schema::hasColumn('telecom_tipo_evento', 'pf')
            && Schema::hasTable('telecom_posicao_fatura');

        if ($hasTipoEvento) {
            $nomePosicao = Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')
                ? "COALESCE(NULLIF(TRIM(pf.nome_agrupador), ''), NULLIF(TRIM(pf.nome_posicao_fatura), ''))"
                : "NULLIF(TRIM(pf.nome_agrupador), '')";

            $sub = DB::table('telecom_tipo_evento as te')
                ->leftJoin('telecom_posicao_fatura as pf', 'te.pf', '=', 'pf.id')
                ->select(
                    'te.nome_evento',
                    DB::raw("MAX({$nomePosicao}) as nome"),
                    DB::raw('MIN(' . $ordemCampo('pf.posicao') . ') as ordem')
                )
                ->whereNotNull('te.pf')
                ->where('te.pf', '!=', 0)
                ->groupBy('te.nome_evento');

            $query->leftJoinSub($sub, 'te_pos', function ($join) {
                $join->on('te_pos.nome_evento', '=', 'tti.secao');
            });

            $nomeExpr = "COALESCE(NULLIF(TRIM(te_pos.nome), ''), {$nomeExpr})";
            $ordemExpr = "COALESCE(te_pos.ordem, {$ordemExpr})";
        }

        if (Schema::hasColumn($tabela, 'pf') && Schema::hasTable('telecom_posicao_fatura')) {
            $query->leftJoin('telecom_posicao_fatura as pf_row', 'tti.pf', '=', 'pf_row.id');
            $nomeLinha = Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')
                ? "COALESCE(NULLIF(TRIM(pf_row.nome_agrupador), ''), NULLIF(TRIM(pf_row.nome_posicao_fatura), ''))"
                : "NULLIF(TRIM(pf_row.nome_agrupador), '')";
            $nomeExpr = "COALESCE({$nomeLinha}, {$nomeExpr})";
            $ordemExpr = 'COALESCE(' . $ordemCampo('pf_row.posicao') . ", {$ordemExpr})";
        }

        return [
            'nome' => $nomeExpr,
            'ordem' => $ordemExpr,
        ];
    }

    /**
     * Aplica filtros de telefone(s) e posição(ões) nas consultas de detalhe.
     * No histórico (sem coluna pf), resolve a posição por sub_secao/secao e por
     * telecom_tipo_evento → telecom_posicao_fatura (nome_agrupador).
     * @param  bool  $jaFiltrouTelefoneUnico  quando true, não reaplica where telefone único
     */
    private static function aplicarFiltrosTelefonePosicao($query, string $tabela, array $filtros, bool $jaFiltrouTelefoneUnico = false): void
    {
        $telefones = [];
        if (!$jaFiltrouTelefoneUnico && !empty($filtros['telefone'])) {
            $telefones[] = trim((string) $filtros['telefone']);
        }
        if (!empty($filtros['telefones']) && is_array($filtros['telefones'])) {
            foreach ($filtros['telefones'] as $tel) {
                $tel = trim((string) $tel);
                if ($tel !== '') {
                    $telefones[] = $tel;
                }
            }
        }
        $telefones = array_values(array_unique($telefones));
        if ($telefones) {
            $query->whereIn('tti.tel', $telefones);
        }

        $posicoes = [];
        if (!empty($filtros['posicoes']) && is_array($filtros['posicoes'])) {
            foreach ($filtros['posicoes'] as $pos) {
                $pos = trim((string) $pos);
                if ($pos !== '') {
                    $posicoes[] = $pos;
                }
            }
        } elseif (!empty($filtros['posicao'])) {
            $pos = trim((string) $filtros['posicao']);
            if ($pos !== '') {
                $posicoes[] = $pos;
            }
        }
        $posicoes = array_values(array_unique($posicoes));
        if (!$posicoes) {
            return;
        }

        $hasPfCol = Schema::hasColumn($tabela, 'pf');
        $hasPfTable = Schema::hasTable('telecom_posicao_fatura');
        $hasNomePosicao = $hasPfTable && Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura');
        $hasTipoEvento = Schema::hasTable('telecom_tipo_evento')
            && Schema::hasColumn('telecom_tipo_evento', 'nome_evento')
            && Schema::hasColumn('telecom_tipo_evento', 'pf');

        $pfIds = [];
        if ($hasPfTable) {
            $pfIds = DB::table('telecom_posicao_fatura')
                ->where(function ($q) use ($posicoes, $hasNomePosicao) {
                    $q->whereIn('nome_agrupador', $posicoes);
                    if ($hasNomePosicao) {
                        $q->orWhereIn('nome_posicao_fatura', $posicoes);
                    }
                    if (Schema::hasColumn('telecom_posicao_fatura', 'posicao')) {
                        $q->orWhereIn('posicao', $posicoes);
                    }
                })
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->values()
                ->all();
        }

        $query->where(function ($q) use ($posicoes, $hasPfCol, $hasTipoEvento, $hasNomePosicao, $pfIds) {
            $q->whereIn('tti.sub_secao', $posicoes)
                ->orWhereIn('tti.secao', $posicoes);

            if ($hasPfCol && $pfIds) {
                $q->orWhereIn('tti.pf', $pfIds);
            }

            if ($hasTipoEvento) {
                $q->orWhereIn('tti.secao', function ($sub) use ($posicoes, $pfIds, $hasNomePosicao) {
                    $sub->select('te.nome_evento')
                        ->from('telecom_tipo_evento as te')
                        ->leftJoin('telecom_posicao_fatura as pf', 'te.pf', '=', 'pf.id')
                        ->where(function ($w) use ($posicoes, $pfIds, $hasNomePosicao) {
                            if ($pfIds) {
                                $w->whereIn('te.pf', $pfIds);
                            }
                            $w->orWhereIn('pf.nome_agrupador', $posicoes);
                            if ($hasNomePosicao) {
                                $w->orWhereIn('pf.nome_posicao_fatura', $posicoes);
                            }
                        });
                });
            }
        });
    }

    /**
     * Opções de telefone e posição para filtros do histórico.
     */
    public static function listarOpcoesFiltroHistorico(array $filtros = []): array
    {
        $tabela = 'telecom_historico_contas';
        if (!Schema::hasTable($tabela)) {
            return ['telefones' => [], 'posicoes' => []];
        }

        $queryTel = DB::table($tabela . ' as tti')
            ->whereNotNull('tti.tel')
            ->where('tti.tel', '!=', '');

        if (!empty($filtros['id_empresa'])) {
            $queryTel->where('tti.id_empresa', $filtros['id_empresa']);
        }
        if (!empty($filtros['id_operadora'])) {
            $queryTel->where('tti.id_operadora', $filtros['id_operadora']);
        }
        if (!empty($filtros['data_vencimento'])) {
            $queryTel->whereDate('tti.data_vencimento', $filtros['data_vencimento']);
        }

        $telefones = $queryTel->distinct()->orderBy('tti.tel')->limit(5000)->pluck('tti.tel')->values()->all();

        $posicoes = [];
        if (Schema::hasColumn($tabela, 'sub_secao')) {
            $sub = DB::table($tabela)
                ->whereNotNull('sub_secao')
                ->where('sub_secao', '!=', '')
                ->when(!empty($filtros['id_empresa']), fn ($q) => $q->where('id_empresa', $filtros['id_empresa']))
                ->distinct()
                ->orderBy('sub_secao')
                ->limit(500)
                ->pluck('sub_secao')
                ->all();
            $posicoes = array_merge($posicoes, $sub);
        }

        if (Schema::hasTable('telecom_posicao_fatura')) {
            $pfQuery = DB::table('telecom_posicao_fatura')
                ->whereNotNull('nome_agrupador')
                ->where('nome_agrupador', '!=', '');
            if (Schema::hasColumn('telecom_posicao_fatura', 'status')) {
                $pfQuery->where('status', true);
            }
            $pf = $pfQuery->orderBy('nome_agrupador')->pluck('nome_agrupador')->all();
            $posicoes = array_merge($posicoes, $pf);

            if (Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')) {
                $pfNome = DB::table('telecom_posicao_fatura')
                    ->whereNotNull('nome_posicao_fatura')
                    ->where('nome_posicao_fatura', '!=', '')
                    ->when(Schema::hasColumn('telecom_posicao_fatura', 'status'), fn ($q) => $q->where('status', true))
                    ->orderBy('nome_posicao_fatura')
                    ->pluck('nome_posicao_fatura')
                    ->all();
                $posicoes = array_merge($posicoes, $pfNome);
            }
        }

        $posicoes = array_values(array_unique(array_filter(array_map('trim', $posicoes))));
        sort($posicoes, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'telefones' => $telefones,
            'posicoes' => $posicoes,
        ];
    }

    /**
     * Regenera o resumo de todas as contas de um vencimento/empresa/operadora.
     */
    public static function atualizarPorVencimento(
        string $origem,
        $idEmpresa,
        $idOperadora,
        $dataVencimento
    ): void {
        if (!self::tabelaDisponivel()) {
            return;
        }

        $tabela = self::tabelaDaOrigem($origem);

        DB::table('telecom_resumo_agrupado')
            ->where('origem', $origem)
            ->where('id_empresa', $idEmpresa)
            ->where('id_operadora', $idOperadora)
            ->where('data_vencimento', $dataVencimento)
            ->delete();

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
                " . self::sqlValorOperadora() . ",
                " . self::sqlValorEmpresaTotal() . ",
                " . self::sqlValorEmpresaIntegracao() . ",
                NOW(),
                NOW()
            FROM {$tabela}
            WHERE id_empresa = ?
              AND id_operadora = ?
              AND data_vencimento = ?
            GROUP BY id_empresa, id_operadora, id_conta, data_vencimento
        ", [$origem, $idEmpresa, $idOperadora, $dataVencimento]);
    }

    /**
     * Vencimentos distintos (YYYY-MM) para o filtro do histórico ou backup.
     */
    public static function vencimentosDisponiveis(?int $idEmpresa = null, string $origem = self::ORIGEM_HISTORICO): array
    {
        if ($origem === self::ORIGEM_BACKUP) {
            return self::vencimentosDaTabela(self::tabelaDaOrigem($origem), $idEmpresa);
        }

        if (!self::tabelaDisponivel()) {
            return [];
        }

        $query = DB::table('telecom_resumo_agrupado')
            ->where('origem', self::ORIGEM_HISTORICO)
            ->whereNotNull('data_vencimento');

        if ($idEmpresa) {
            $query->where('id_empresa', $idEmpresa);
        }

        return self::mapearVencimentos($query);
    }

    private static function vencimentosDaTabela(string $tabela, ?int $idEmpresa = null): array
    {
        if (!Schema::hasTable($tabela)) {
            return [];
        }

        $query = DB::table($tabela)->whereNotNull('data_vencimento');
        if ($idEmpresa) {
            $query->where('id_empresa', $idEmpresa);
        }

        return self::mapearVencimentos($query);
    }

    private static function mapearVencimentos($query): array
    {
        return $query
            ->selectRaw("DATE_FORMAT(data_vencimento, '%Y-%m') as valor, DATE_FORMAT(data_vencimento, '%m/%Y') as descricao")
            ->distinct()
            ->orderByDesc('valor')
            ->get()
            ->map(fn ($item) => [
                'valor' => $item->valor,
                'descricao' => $item->descricao,
            ])
            ->values()
            ->all();
    }

    private static function aplicarFiltroVencimento($query, string $coluna, $valor): void
    {
        if (preg_match('/^\d{4}-\d{2}$/', (string) $valor)) {
            $inicio = $valor . '-01';
            $fim = date('Y-m-t', strtotime($inicio));
            $query->whereBetween($coluna, [$inicio, $fim]);
            return;
        }

        $query->whereDate($coluna, $valor);
    }
}
