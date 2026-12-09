<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\TratarTelecom;
use App\Modules\Administrativo\Models\Importacao;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\Operadora;
use App\Modules\Administrativo\Models\Conta;
use App\Modules\Administrativo\Models\TipoEventoTel;
use App\Modules\Administrativo\Models\PosicaoFatura;
use App\Modules\Administrativo\Models\Telefone;
use App\Shared\Models\Colaborador;
use App\Modules\Administrativo\Models\Plano;
use App\Modules\Administrativo\Services\TelecomEvolucaoGraficaService;
use App\Modules\Administrativo\Services\TelecomResumoAgrupadoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Carbon\Carbon;

class TratarTelecomController extends Controller
{
    private array $idsEmpresasTratamentoCache = [];
    /**
     * Limpar output buffer antes de retornar JSON
     */
    private function clearOutputBuffer()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
    }

    /**
     * CondiÃ§Ã£o SQL para considerar posiÃ§Ã£o de fatura (pf) como DADOS.
     * Considera nome_agrupador e nome_posicao_fatura (ex.: importaÃ§Ãµes Vivo).
     */
    private function getCondicaoDadosPf()
    {
        $cond = "(pf.nome_agrupador LIKE '%dados%' OR pf.nome_agrupador LIKE '%Dados%' OR pf.nome_agrupador LIKE '%internet%' OR pf.nome_agrupador LIKE '%Internet%' OR pf.nome_agrupador LIKE '%Dado %' OR pf.nome_agrupador LIKE '%trÃ¡fego%' OR pf.nome_agrupador LIKE '%trafego%' OR pf.nome_agrupador LIKE '%Uso de dado%')";
        if (Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')) {
            $cond .= " OR (COALESCE(TRIM(pf.nome_posicao_fatura), '') != '' AND (pf.nome_posicao_fatura LIKE '%dados%' OR pf.nome_posicao_fatura LIKE '%Dados%' OR pf.nome_posicao_fatura LIKE '%internet%' OR pf.nome_posicao_fatura LIKE '%Internet%' OR pf.nome_posicao_fatura LIKE '%dado%' OR pf.nome_posicao_fatura LIKE '%trÃ¡fego%' OR pf.nome_posicao_fatura LIKE '%trafego%'))";
        }
        return $cond;
    }

    /**
     * CondiÃ§Ã£o SQL para considerar posiÃ§Ã£o de fatura (pf) como VOZ.
     * Considera nome_agrupador e nome_posicao_fatura (ex.: importaÃ§Ãµes Vivo).
     */
    private function getCondicaoVozPf()
    {
        $cond = "(pf.nome_agrupador LIKE '%voz%' OR pf.nome_agrupador LIKE '%Voz%' OR pf.nome_agrupador LIKE '%VDI%' OR pf.nome_agrupador LIKE '%vdi%' OR pf.nome_agrupador LIKE '%chamada%' OR pf.nome_agrupador LIKE '%Chamada%' OR pf.nome_agrupador LIKE '%liga%' OR pf.nome_agrupador LIKE '%Liga%' OR pf.nome_agrupador LIKE '%minuto%' OR pf.nome_agrupador LIKE '%Minuto%')";
        if (Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')) {
            $cond .= " OR (COALESCE(TRIM(pf.nome_posicao_fatura), '') != '' AND (pf.nome_posicao_fatura LIKE '%voz%' OR pf.nome_posicao_fatura LIKE '%Voz%' OR pf.nome_posicao_fatura LIKE '%VDI%' OR pf.nome_posicao_fatura LIKE '%vdi%' OR pf.nome_posicao_fatura LIKE '%chamada%' OR pf.nome_posicao_fatura LIKE '%liga%' OR pf.nome_posicao_fatura LIKE '%minuto%'))";
        }
        return $cond;
    }
    
    /**
     * Retorna o nome da empresa de uma conta (para sugestÃ£o de nome de arquivo)
     */
    public function obterNomeEmpresaConta(Request $request)
    {
        $contaId = $request->input('conta_id');
        
        if (!$contaId) {
            return response()->json(['nome_empresa' => 'Empresa']);
        }
        
        $conta = Conta::with('empresa')->find($contaId);
        
        if (!$conta || !$conta->empresa) {
            return response()->json(['nome_empresa' => 'Empresa']);
        }
        
        $nomeEmpresa = $conta->empresa->nome_fantasia ?: $conta->empresa->razao_social ?: 'Empresa';
        
        return response()->json(['nome_empresa' => $nomeEmpresa]);
    }
    
    /**
     * Retorna o ID da empresa associado ao usuÃ¡rio autenticado.
     * 
     * Master vê todas as empresas. Os demais perfis ficam na própria empresa.
     */
    private function getEmpresaIdDoUsuarioEmpresa(): ?int
    {
        if (function_exists('empresaIdDoPerfilLogado')) {
            return empresaIdDoPerfilLogado();
        }

        $user = auth()->user();

        if ($user instanceof Colaborador) {
            if ($user->isMaster()) {
                return null;
            }

            return $user->id_empresa ? (int) $user->id_empresa : -1;
        }

        return -1;
    }

    /**
     * Empresa usada no cadastro de telefones.
     * Só o master pode escolher outra empresa.
     * Os demais perfis continuam restritos à empresa do usuário.
     */
    private function empresaIdFiltroCadastro(Request $request): ?int
    {
        $empresaUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        if ($empresaUsuario !== null) {
            return $empresaUsuario;
        }

        if ($request->filled('id_empresa') && (int) $request->id_empresa > 0) {
            return (int) $request->id_empresa;
        }

        return null;
    }

    /**
     * Empresas presentes na importação de tratamento.
     */
    private function idsEmpresasImportacaoTratamento(?int $empresaIdUsuario = null): array
    {
        $chave = $empresaIdUsuario === null ? 'all' : (string) $empresaIdUsuario;
        if (array_key_exists($chave, $this->idsEmpresasTratamentoCache)) {
            return $this->idsEmpresasTratamentoCache[$chave];
        }

        $query = DB::table('telecom_tratar_importacao')
            ->whereNotNull('id_empresa')
            ->distinct();

        if ($empresaIdUsuario && $empresaIdUsuario > 0) {
            $query->where('id_empresa', $empresaIdUsuario);
        }

        return $this->idsEmpresasTratamentoCache[$chave] = $query->pluck('id_empresa')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Colaboradores, planos e centros de custo da aba Cadastro,
     * limitados às empresas dos registros importados para tratamento.
     */
    private function dadosFiltrosCadastroTelefones(?int $empresaIdUsuario = null): array
    {
        $ids = $this->idsEmpresasImportacaoTratamento($empresaIdUsuario);
        $filtrar = function ($query) use ($ids) {
            if (empty($ids)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('id_empresa', $ids);
        };

        return [
            'colaboradoresCadastro' => $filtrar(Colaborador::where('status', true))->orderBy('nome_colaborador')->get(),
            'planosCadastro' => $filtrar(Plano::where('status', true))->orderBy('nome_plano')->get(),
            'centrosCustoCadastro' => $filtrar(\App\Modules\Administrativo\Models\CentroCustoTel::where('status', true))->orderBy('nome_cc')->get(),
            'idsEmpresasTratamento' => $ids,
        ];
    }

    /**
     * Telefones presentes na importação de tratamento, por empresa.
     */
    private function queryTelsImportadosPorEmpresa(?int $empresaIdUsuario = null)
    {
        $q = DB::table('telecom_tratar_importacao')
            ->select('tel', 'id_empresa')
            ->whereNotNull('tel')
            ->where('tel', '!=', '')
            ->whereNotNull('id_empresa')
            ->distinct();

        if ($empresaIdUsuario && $empresaIdUsuario > 0) {
            $q->where('id_empresa', $empresaIdUsuario);
        }

        return $q;
    }

    /**
     * Na Home, a atualização de cadastro lista todos os telefones da empresa.
     * Na aba Cadastro de Tratar Telefonia, permanece limitada à importação.
     */
    private function cadastroConsultaTodosRegistros(Request $request): bool
    {
        return $request->boolean('consultar_todos');
    }

    /**
     * Query base dos telefones cadastrados.
     * Com $todosRegistros, usa telecom_telefones da empresa (sem cruzar com importação).
     */
    private function queryTelefonesCadastroBase(?int $empresaIdUsuario = null, bool $todosRegistros = false)
    {
        $query = Telefone::query()->from('telecom_telefones as t');

        if ($todosRegistros) {
            if ($empresaIdUsuario && $empresaIdUsuario > 0) {
                $query->where('t.id_empresa', $empresaIdUsuario);
            }

            return $query;
        }

        $query->joinSub($this->queryTelsImportadosPorEmpresa($empresaIdUsuario), 'imp', function ($join) {
            $join->on('imp.tel', '=', 't.numero_telefone')
                ->on('imp.id_empresa', '=', 't.id_empresa');
        });

        $ids = $this->idsEmpresasImportacaoTratamento($empresaIdUsuario);
        if (empty($ids)) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('t.id_empresa', $ids);
        }

        return $query;
    }

    /**
     * Telefones cadastrados sem registro de faturamento na importação da operadora.
     */
    private function queryTelefonesSemImportacaoBase(?int $empresaIdUsuario = null, bool $todosRegistros = false)
    {
        $faturados = $this->queryTelsImportadosPorEmpresa($empresaIdUsuario);

        $query = Telefone::query()
            ->from('telecom_telefones as t')
            ->leftJoinSub($faturados, 'imp', function ($join) {
                $join->on('imp.tel', '=', 't.numero_telefone')
                    ->on('imp.id_empresa', '=', 't.id_empresa');
            })
            ->whereNull('imp.tel');

        if ($todosRegistros) {
            if ($empresaIdUsuario && $empresaIdUsuario > 0) {
                $query->where('t.id_empresa', $empresaIdUsuario);
            }

            return $query;
        }

        $ids = $this->idsEmpresasImportacaoTratamento($empresaIdUsuario);
        if (empty($ids)) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('t.id_empresa', $ids);
        }

        return $query;
    }

    private function getResumoTelefonesCadastro(?int $empresaIdUsuario = null, bool $todosRegistros = false): array
    {
        $totais = $this->queryTelefonesCadastroBase($empresaIdUsuario, $todosRegistros)
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN t.id_colaborador IS NULL THEN 1 ELSE 0 END) as sem_colaborador')
            ->selectRaw('SUM(CASE WHEN t.id_plano IS NULL THEN 1 ELSE 0 END) as sem_plano')
            ->first();

        return [
            'total' => (int) ($totais->total ?? 0),
            'sem_colaborador' => (int) ($totais->sem_colaborador ?? 0),
            'sem_plano' => (int) ($totais->sem_plano ?? 0),
            'sem_importacao' => (int) $this->queryTelefonesSemImportacaoBase($empresaIdUsuario, $todosRegistros)->count(),
            'com_faturamento' => (int) $this->queryTelefonesCadastroBase($empresaIdUsuario, $todosRegistros)
                ->where('t.status', 0)
                ->count(),
        ];
    }

    private function listarTelefonesCadastro($query)
    {
        $colunas = [
            't.id',
            't.numero_telefone',
            't.id_empresa',
            't.id_colaborador',
            't.id_plano',
            't.id_cc1',
            't.id_cc2',
            't.id_cc3',
            't.status',
            'col.nome_colaborador as colaborador',
            'pl.nome_plano as plano',
            'pl.valor as plano_valor',
            'cc1.nome_cc as cc1',
            'cc2.nome_cc as cc2',
            'cc3.nome_cc as cc3',
        ];

        if (Schema::hasColumn('telecom_telefones', 'contrato_oper')) {
            $colunas[] = 't.contrato_oper';
        }

        return $query
            ->leftJoin('telecom_colaboradores as col', 'col.id', '=', 't.id_colaborador')
            ->leftJoin('telecom_planos as pl', 'pl.id', '=', 't.id_plano')
            ->leftJoin('telecom_cc as cc1', 'cc1.id', '=', 't.id_cc1')
            ->leftJoin('telecom_cc as cc2', 'cc2.id', '=', 't.id_cc2')
            ->leftJoin('telecom_cc as cc3', 'cc3.id', '=', 't.id_cc3')
            ->select($colunas)
            ->orderBy('t.numero_telefone')
            ->get()
            ->map(function ($telefone) {
                return [
                    'id' => $telefone->id,
                    'numero_telefone' => $telefone->numero_telefone,
                    'id_empresa' => $telefone->id_empresa,
                    'id_colaborador' => $telefone->id_colaborador,
                    'id_plano' => $telefone->id_plano,
                    'id_cc1' => $telefone->id_cc1,
                    'id_cc2' => $telefone->id_cc2,
                    'id_cc3' => $telefone->id_cc3,
                    'colaborador' => $telefone->colaborador ?: '-',
                    'plano' => $telefone->plano ?: '-',
                    'valor_franquia' => $telefone->plano_valor,
                    'cc1' => $telefone->cc1 ?: '-',
                    'cc2' => $telefone->cc2 ?: '-',
                    'cc3' => $telefone->cc3 ?: '-',
                    'contrato_oper' => $telefone->contrato_oper,
                    'status' => ((int) $telefone->status === 1) ? 1 : 0,
                ];
            })
            ->values();
    }

    private function montarResumoListaTelefones($telefones, ?int $semImportacao = null): array
    {
        $resumo = [
            'total' => $telefones->count(),
            'sem_colaborador' => $telefones->where('id_colaborador', null)->count(),
            'sem_plano' => $telefones->where('id_plano', null)->count(),
        ];

        if ($semImportacao !== null) {
            $resumo['sem_importacao'] = $semImportacao;
        }

        return $resumo;
    }
    
    /**
     * Monta a query base utilizada nos relatÃ³rios de fechamento (Processar x RelatÃ³rios).
     *
     * @return array{query:\Illuminate\Database\Query\Builder, alias:string, pf_disponivel:bool, sub_secao_disponivel:bool, valor_expr:string, valor_empresa_expr:string, duracao_expr:string}
     */
    private function construirQueryBaseFechamento(Request $request, bool $usarHistorico = false): array
    {
        $alias = $usarHistorico ? 'thc' : 'tti';
        $tabela = $usarHistorico ? 'telecom_historico_contas as thc' : 'telecom_tratar_importacao as tti';

        $query = DB::table($tabela)
            ->join('telecom_contas as c', "{$alias}.id_conta", '=', 'c.id')
            ->leftJoin('telecom_telefones as t', "{$alias}.tel", '=', 't.numero_telefone')
            ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
            ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id')
            ->leftJoin('telecom_cc as cc2', 't.id_cc2', '=', 'cc2.id');
        
        if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
            $query->where("{$alias}.id_empresa", $empresaId);
        }

        $pfDisponivel = !$usarHistorico || Schema::hasColumn('telecom_historico_contas', 'pf');
        if ($pfDisponivel) {
            $query->leftJoin('telecom_posicao_fatura as pf', "{$alias}.pf", '=', 'pf.id');
        }

        if ($request->filled('telefone')) {
            $query->where("{$alias}.tel", 'like', '%' . $request->telefone . '%');
        }
        if ($request->filled('operadora')) {
            $query->where("{$alias}.id_operadora", $request->operadora);
        }
        if ($request->filled('conta')) {
            $query->where("{$alias}.id_conta", $request->conta);
        }
        if ($request->filled('colaborador')) {
            $query->where('t.id_colaborador', $request->colaborador);
        }
        if ($request->filled('cc1')) {
            $query->where('t.id_cc1', $request->cc1);
        }
        if ($request->filled('cc2')) {
            $query->where('t.id_cc2', $request->cc2);
        }
        // Filtro por seÃ§Ã£o (quando os dados vÃªm de seÃ§Ã£o)
        if ($request->filled('secao')) {
            $query->where("{$alias}.secao", $request->secao);
        }
        // Filtro por sub_secao (posiÃ§Ã£o)
        if ($request->filled('sub_secao')) {
            $query->where("{$alias}.sub_secao", $request->sub_secao);
        }
        if ($request->filled('posicao')) {
            $query->where("{$alias}.sub_secao", $request->posicao);
        }
        // Filtro por data de vencimento (inicial e final)
        // Quando usarHistorico = true, usa thc.data_vencimento (telecom_historico_contas)
        // Quando usarHistorico = false, usa tti.data_vencimento (telecom_tratar_importacao)
        if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
            try {
                $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                $query->whereBetween("{$alias}.data_vencimento", [$dataInicio, $dataFim]);
                \Log::info("âœ… Filtro vencimento aplicado (between) em {$tabela}: {$alias}.data_vencimento BETWEEN {$dataInicio} AND {$dataFim}");
            } catch (\Exception $e) {
                \Log::error('âŒ Erro ao aplicar filtro de vencimento (between) em ' . $tabela . ': ' . $e->getMessage());
            }
        } elseif ($request->filled('vencimento_inicio')) {
            try {
                $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                $query->where("{$alias}.data_vencimento", '>=', $dataInicio);
                \Log::info("âœ… Filtro vencimento_inicio aplicado em {$tabela}: {$alias}.data_vencimento >= {$dataInicio}");
            } catch (\Exception $e) {
                \Log::error('âŒ Data de vencimento inicial invÃ¡lida informada: ' . $request->vencimento_inicio . ' - Erro: ' . $e->getMessage());
            }
        } elseif ($request->filled('vencimento_fim')) {
            try {
                $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                $query->where("{$alias}.data_vencimento", '<=', $dataFim);
                \Log::info("âœ… Filtro vencimento_fim aplicado em {$tabela}: {$alias}.data_vencimento <= {$dataFim}");
            } catch (\Exception $e) {
                \Log::error('âŒ Data de vencimento final invÃ¡lida informada: ' . $request->vencimento_fim . ' - Erro: ' . $e->getMessage());
            }
        } else {
            if ($usarHistorico) {
                \Log::warning('âš ï¸ Nenhum filtro de vencimento informado - exportando todos os registros de telecom_historico_contas');
            }
        }
        if ($request->filled('vencimento')) {
            try {
                $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                $query->whereDate("{$alias}.data_vencimento", '=', $dataUnica);
            } catch (\Exception $e) {
                \Log::warning('Data de vencimento invÃ¡lida informada: ' . $request->vencimento);
            }
        }

        $valorExpr = $usarHistorico
            ? "CAST(COALESCE(NULLIF(REPLACE({$alias}.valor, ',', '.'), ''), '0') AS DECIMAL(18,6))"
            : "{$alias}.valor";

        $valorEmpresaExpr = $usarHistorico
            ? "CAST(COALESCE(NULLIF(REPLACE({$alias}.valor_empresa, ',', '.'), ''), '0') AS DECIMAL(18,6))"
            : "{$alias}.valor_empresa";

        $duracaoExpr = $usarHistorico
            ? "CAST(COALESCE(NULLIF(REPLACE({$alias}.duracao_quantidade, ',', '.'), ''), '0') AS DECIMAL(18,6))"
            : "{$alias}.duracao_quantidade";

        $subSecaoDisponivel = !$usarHistorico || Schema::hasColumn('telecom_historico_contas', 'sub_secao');

        return [
            'query' => $query,
            'alias' => $alias,
            'pf_disponivel' => $pfDisponivel,
            'sub_secao_disponivel' => $subSecaoDisponivel,
            'valor_expr' => $valorExpr,
            'valor_empresa_expr' => $valorEmpresaExpr,
            'duracao_expr' => $duracaoExpr,
        ];
    }

    private function montarExpressaoCategoria(string $categoria, bool $pfDisponivel, string $valorExpr, string $alias, bool $subSecaoDisponivel): string
    {
        if ($pfDisponivel) {
            return "SUM(CASE WHEN pf.nome_agrupador = '{$categoria}' THEN {$valorExpr} ELSE 0 END)";
        }

        if (!$subSecaoDisponivel) {
            return '0';
        }

        $mapCategorias = [
            'franquia'   => ['franquia'],
            'serv adic'  => ['serv', 'adic', 'adicional'],
            'multa'      => ['multa'],
            'aparelhos'  => ['aparelho'],
            'voz'        => ['voz', 'chamada'],
            'dados'      => ['dados', 'internet'],
            'sms'        => ['sms', 'mensagem'],
            'outros'     => ['outro'],
            'vdi'        => ['vdi', 'exterior', 'roaming', 'internacional'],
        ];

        if (!isset($mapCategorias[$categoria])) {
            return '0';
        }

        $condicoes = array_map(function ($keyword) use ($alias) {
            $keyword = strtolower($keyword);
            return "(LOWER({$alias}.sub_secao) LIKE '%{$keyword}%')";
        }, $mapCategorias[$categoria]);

        if (empty($condicoes)) {
            return '0';
        }

        $condicaoSql = implode(' OR ', $condicoes);

        return "SUM(CASE WHEN {$alias}.sub_secao IS NOT NULL AND ({$condicaoSql}) THEN {$valorExpr} ELSE 0 END)";
    }

    private function normalizarValorNumerico($valor): float
    {
        if ($valor === null) {
            return 0.0;
        }

        if (is_numeric($valor)) {
            return (float) $valor;
        }

        $sanitizado = str_replace(' ', '', (string) $valor);

        if (strpos($sanitizado, ',') !== false && strpos($sanitizado, '.') !== false) {
            // Assume ponto como separador de milhar e vÃ­rgula como decimal
                $sanitizado = str_replace('.', '', $sanitizado);
                $sanitizado = str_replace(',', '.', $sanitizado);
        } elseif (strpos($sanitizado, ',') !== false) {
            $sanitizado = str_replace(',', '.', $sanitizado);
        }

        return is_numeric($sanitizado) ? (float) $sanitizado : 0.0;
    }

    private function formatarValorComVirgula($valor): string
    {
        $numero = $this->normalizarValorNumerico($valor);
        if ($numero === 0.0 && ($valor === null || $valor === '')) {
            return '';
        }

        return str_replace('.', ',', number_format($numero, 2, '.', ''));
    }

    /**
     * Formatar telefone no formato xx xxxxx-xxxx
     */
    private function formatarTelefone($telefone): string
    {
        if (empty($telefone)) {
            return '';
        }

        // Remove todos os caracteres nÃ£o numÃ©ricos
        $telefoneLimpo = preg_replace('/[^0-9]/', '', $telefone);

        // Verifica se tem pelo menos 10 dÃ­gitos (DDD + 9 dÃ­gitos) ou 11 dÃ­gitos (DDD + 10 dÃ­gitos)
        if (strlen($telefoneLimpo) >= 10) {
            // Formato: xx xxxxx-xxxx (DDD + 9 dÃ­gitos)
            if (strlen($telefoneLimpo) == 10) {
                return substr($telefoneLimpo, 0, 2) . ' ' . substr($telefoneLimpo, 2, 5) . '-' . substr($telefoneLimpo, 7, 4);
            }
            // Formato: xx xxxxx-xxxx (DDD + 10 dÃ­gitos, ignora o primeiro dÃ­gito se for 9)
            if (strlen($telefoneLimpo) == 11 && substr($telefoneLimpo, 2, 1) == '9') {
                return substr($telefoneLimpo, 0, 2) . ' ' . substr($telefoneLimpo, 2, 5) . '-' . substr($telefoneLimpo, 7, 4);
            }
            // Se tiver 11 dÃ­gitos mas nÃ£o comeÃ§ar com 9 no terceiro dÃ­gito, formata como 10 dÃ­gitos
            if (strlen($telefoneLimpo) == 11) {
                return substr($telefoneLimpo, 0, 2) . ' ' . substr($telefoneLimpo, 2, 5) . '-' . substr($telefoneLimpo, 7, 4);
            }
        }

        // Se nÃ£o tiver formato vÃ¡lido, retorna o telefone original
        return $telefone;
    }

    /**
     * Remove acentos e caracteres especiais de uma string
     */
    private function removerAcentos($string): string
    {
        if ($string === null || $string === '') {
            return '';
        }

        $string = (string) $string;

        // Recupera texto que tenha sido gravado com encoding misturado (ex.: PerÃ­odo)
        if (preg_match('/Ã.|Â.|Ã |Ã§|Ã£|Ã©|Ãª|Ã­|Ã³|Ãº/u', $string)) {
            $recuperado = @utf8_decode($string);
            if (is_string($recuperado) && $recuperado !== '') {
                $string = mb_convert_encoding($recuperado, 'UTF-8', 'ISO-8859-1');
            }
        }

        if (function_exists('iconv')) {
            $convertido = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $string);
            if ($convertido !== false && $convertido !== '') {
                $string = $convertido;
            }
        }

        $mapa = [
            "\u{00C0}" => 'A', "\u{00C1}" => 'A', "\u{00C2}" => 'A', "\u{00C3}" => 'A', "\u{00C4}" => 'A',
            "\u{00E0}" => 'a', "\u{00E1}" => 'a', "\u{00E2}" => 'a', "\u{00E3}" => 'a', "\u{00E4}" => 'a',
            "\u{00C8}" => 'E', "\u{00C9}" => 'E', "\u{00CA}" => 'E', "\u{00CB}" => 'E',
            "\u{00E8}" => 'e', "\u{00E9}" => 'e', "\u{00EA}" => 'e', "\u{00EB}" => 'e',
            "\u{00CC}" => 'I', "\u{00CD}" => 'I', "\u{00CE}" => 'I', "\u{00CF}" => 'I',
            "\u{00EC}" => 'i', "\u{00ED}" => 'i', "\u{00EE}" => 'i', "\u{00EF}" => 'i',
            "\u{00D2}" => 'O', "\u{00D3}" => 'O', "\u{00D4}" => 'O', "\u{00D5}" => 'O', "\u{00D6}" => 'O',
            "\u{00F2}" => 'o', "\u{00F3}" => 'o', "\u{00F4}" => 'o', "\u{00F5}" => 'o', "\u{00F6}" => 'o',
            "\u{00D9}" => 'U', "\u{00DA}" => 'U', "\u{00DB}" => 'U', "\u{00DC}" => 'U',
            "\u{00F9}" => 'u', "\u{00FA}" => 'u', "\u{00FB}" => 'u', "\u{00FC}" => 'u',
            "\u{00C7}" => 'C', "\u{00E7}" => 'c',
            "\u{00D1}" => 'N', "\u{00F1}" => 'n',
            "\u{00B0}" => '', "\u{00BA}" => 'o', "\u{00AA}" => 'a',
        ];

        $string = strtr($string, $mapa);

        // Recupera "ÇÃO" gravado como "??O" (ex.: ASSOCIA??O -> ASSOCIACAO)
        $string = preg_replace('/A\?+O\b/', 'ACAO', $string) ?? $string;
        $string = preg_replace('/a\?+o\b/', 'acao', $string) ?? $string;
        $string = str_replace('?', '', $string);

        return preg_replace('/[^\x20-\x7E]/', '', $string) ?? '';
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        
        $tratarTelecoms = TratarTelecom::when($empresaIdUsuario, function ($query, $empresaIdUsuario) {
                if (Schema::hasColumn('tratar_telecom', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        
        // Carregar dados necessÃ¡rios para o formulÃ¡rio de importaÃ§Ã£o
        $empresas = Empresa::when($empresaIdUsuario, fn($query) => $query->where('id', $empresaIdUsuario))
            ->orderBy('nome_fantasia')
            ->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_conta')
            ->get();
        // Contas presentes em telecom_tratar_importacao (para o filtro do sub Analisar)
        $contasAnalisar = \DB::table('telecom_contas as c')
            ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
            ->when($empresaIdUsuario, fn($query) => $query->where('tti.id_empresa', $empresaIdUsuario))
            ->select('c.id', 'c.nome_conta')
            ->distinct()
            ->orderBy('c.nome_conta')
            ->get();
        
    // Carregar dados para o subformulÃ¡rio de eventos
    $tipoEventos = TipoEventoTel::when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_tipo_evento', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_evento')
        ->get();
    $posicoesFatura = PosicaoFatura::where('status', true)
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_posicao_fatura', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_agrupador')
        ->get();

    // Tipos fixos + distintos do banco (garantir opÃ§Ãµes mesmo sem registros)
    $tiposFixos = collect(['PACOTE', 'PCT INT', 'BONUS', 'CONSUMO']);
    $tiposDinamicos = DB::table('telecom_tipo_evento')
        ->select('tipo')
        ->whereNotNull('tipo')
        ->where('tipo', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('tipo')
        ->pluck('tipo');
    $tiposEvento = $tiposFixos->merge($tiposDinamicos)->unique()->values();
    
    // Carregar valores distintos de sub_secao da tabela telecom_tratar_importacao para o filtro "PosiÃ§Ã£o"
    $subSecoes = DB::table('telecom_tratar_importacao')
        ->select('sub_secao')
        ->whereNotNull('sub_secao')
        ->where('sub_secao', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('sub_secao')
        ->get()
        ->pluck('sub_secao')
        ->filter()
        ->values();
    
    // Carregar dados para o subformulÃ¡rio de cadastro
    $telefonesQuery = Telefone::with(['colaborador', 'plano']);
    $colaboradoresQuery = Colaborador::where('status', true);
    
    // Para o sub RelatÃ³rios: Master e Parceiro veem todos, Empresa/Admin/User veem apenas da sua empresa
    $user = auth()->user();
    $isMasterOuParceiro = $user && $user instanceof Colaborador && in_array($user->perfil, ['master', 'parceiro']);
    
    // Aplicar filtro de empresa baseado no perfil do usuÃ¡rio
    if ($empresaIdUsuario) {
        $telefonesQuery->where('id_empresa', $empresaIdUsuario);
    }
    
    // Colaboradores para o sub RelatÃ³rios: Master e Parceiro veem todos, outros veem apenas da sua empresa
    if (!$isMasterOuParceiro && $empresaIdUsuario) {
        $colaboradoresQuery->where('id_empresa', $empresaIdUsuario);
    }
    // Se for Master ou Parceiro, nÃ£o aplica filtro (veem todos)
    
    $telefones = $telefonesQuery->orderBy('numero_telefone')->get();
    $colaboradores = $colaboradoresQuery->orderBy('nome_colaborador')->get();
    // Colaboradores vinculados a telefones presentes em telecom_tratar_importacao (para filtro do sub Analisar)
    $colaboradoresAnalisar = \DB::table('telecom_colaboradores as col')
        ->join('telecom_telefones as tt', 'tt.id_colaborador', '=', 'col.id')
        ->join('telecom_tratar_importacao as tti', 'tti.tel', '=', 'tt.numero_telefone')
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            $query->where('col.id_empresa', $empresaIdUsuario)
                  ->where('tti.id_empresa', $empresaIdUsuario);
        })
        ->select('col.id', 'col.nome_colaborador')
        ->distinct()
        ->orderBy('col.nome_colaborador')
        ->get();
    $planos = Plano::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_plano')
        ->get();
    $centrosCusto = \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_cc')
        ->get();
    
    // Contas para filtro do sub Processar e RelatÃ³rios
    // Master e Parceiro: buscar TODAS as contas (sem filtro)
    // Empresa, Admin e User: buscar apenas contas da empresa do usuÃ¡rio
    if ($isMasterOuParceiro) {
        // Para Master e Parceiro: buscar TODAS as contas cadastradas (sem filtro de empresa)
        $contasProcessar = \DB::table('telecom_contas as c')
            ->where('c.status', true)
            ->select('c.id', 'c.nome_conta', 'c.id_empresa')
            ->orderBy('c.nome_conta')
            ->get();
    } elseif ($empresaIdUsuario) {
        // Para Empresa, Admin e User: buscar todas as contas cadastradas para a empresa do usuÃ¡rio
        $contasProcessar = \DB::table('telecom_contas as c')
            ->where('c.status', true)
            ->where('c.id_empresa', $empresaIdUsuario)
            ->select('c.id', 'c.nome_conta', 'c.id_empresa')
            ->orderBy('c.nome_conta')
            ->get();
    } else {
        // Fallback: buscar apenas contas presentes em telecom_tratar_importacao
    $contasProcessar = \DB::table('telecom_contas as c')
        ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
        ->where('c.status', true)
        ->whereColumn('c.id_empresa', 'tti.id_empresa')
        ->select('c.id', 'c.nome_conta', 'c.id_empresa')
        ->distinct()
        ->orderBy('c.nome_conta')
        ->get();
    }
    
    // Centros de custo (CC1) para filtro do sub Processar e RelatÃ³rios
    // Master e Parceiro: buscar TODOS os centros de custo (sem filtro)
    // Empresa, Admin e User: buscar apenas centros de custo da empresa do usuÃ¡rio
    if ($isMasterOuParceiro) {
        // Para Master e Parceiro: buscar TODOS os centros de custo cadastrados (sem filtro de empresa)
        $centrosCustoProcessar = \DB::table('telecom_cc as cc')
            ->where('cc.status', true)
            ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
            ->orderBy('cc.nome_cc')
            ->get();
    } elseif ($empresaIdUsuario) {
        // Para Empresa, Admin e User: buscar todos os centros de custo cadastrados para a empresa do usuÃ¡rio
        $centrosCustoProcessar = \DB::table('telecom_cc as cc')
            ->where('cc.status', true)
            ->where('cc.id_empresa', $empresaIdUsuario)
            ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
            ->orderBy('cc.nome_cc')
            ->get();
    } else {
        // Fallback: buscar apenas CC1 vinculados a telefones presentes em telecom_tratar_importacao
    $centrosCustoProcessar = \DB::table('telecom_cc as cc')
        ->join('telecom_telefones as t', 't.id_cc1', '=', 'cc.id')
        ->join('telecom_tratar_importacao as tti', function($join) {
            $join->on('tti.tel', '=', 't.numero_telefone')
                 ->whereColumn('cc.id_empresa', 'tti.id_empresa');
        })
        ->where('cc.status', true)
        ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
        ->distinct()
        ->orderBy('cc.nome_cc')
        ->get();
    }
        
        // NOTA: A lista de importaÃ§Ãµes Ã© carregada via AJAX pela rota 'telecom.gestao-registros.listar-tratamento'
        // Por isso nÃ£o precisamos carregar $resumosImportacoes aqui (melhora performance)
        
        $isGestaoMaster = true; // Flag para identificar GestÃ£o Master
        $resumoTelefonesCadastro = [
            'total' => 0,
            'sem_colaborador' => 0,
            'sem_plano' => 0,
            'sem_importacao' => 0,
            'com_faturamento' => 0,
        ];
        return view('tratar-telecom.index', array_merge(
            compact('tratarTelecoms', 'empresas', 'operadoras', 'contas', 'contasAnalisar', 'tipoEventos', 'posicoesFatura', 'subSecoes', 'tiposEvento', 'telefones', 'colaboradores', 'colaboradoresAnalisar', 'planos', 'centrosCusto', 'contasProcessar', 'centrosCustoProcessar', 'isGestaoMaster', 'resumoTelefonesCadastro'),
            $this->dadosFiltrosCadastroTelefones($empresaIdUsuario)
        ));
    }

    /**
     * Display GestÃ£o Empresa - apenas abas Cadastro, RelatÃ³rios e Analisar.
     */
    public function indexEmpresa()
    {
        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

        $tratarTelecoms = TratarTelecom::when($empresaIdUsuario, function ($query, $empresaIdUsuario) {
                if (Schema::hasColumn('tratar_telecom', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        
        // Carregar dados necessÃ¡rios para o formulÃ¡rio de importaÃ§Ã£o
        // Master e Parceiro veem todas as empresas (quando $empresaIdUsuario Ã© null)
        // Empresa, Admin e User veem apenas sua empresa
        $empresas = Empresa::when($empresaIdUsuario, fn($query) => $query->where('id', $empresaIdUsuario))
            ->orderBy('nome_fantasia')
            ->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_conta')
            ->get();
        // Contas presentes em telecom_tratar_importacao (para o filtro do sub Analisar)
        $contasAnalisar = \DB::table('telecom_contas as c')
            ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
            ->when($empresaIdUsuario, fn($query) => $query->where('tti.id_empresa', $empresaIdUsuario))
            ->select('c.id', 'c.nome_conta')
            ->distinct()
            ->orderBy('c.nome_conta')
            ->get();
        
        // Carregar dados para o subformulÃ¡rio de eventos
        $tipoEventos = TipoEventoTel::when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
                if (Schema::hasColumn('telecom_tipo_evento', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('nome_evento')
            ->get();
        $posicoesFatura = PosicaoFatura::where('status', true)
            ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
                if (Schema::hasColumn('telecom_posicao_fatura', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('nome_agrupador')
            ->get();

        // Tipos fixos + distintos do banco (garantir opÃ§Ãµes mesmo sem registros)
        $tiposFixos = collect(['PACOTE', 'PCT INT', 'BONUS', 'CONSUMO']);
        $tiposDinamicos = DB::table('telecom_tipo_evento')
            ->select('tipo')
            ->whereNotNull('tipo')
            ->where('tipo', '!=', '')
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->distinct()
            ->orderBy('tipo')
            ->pluck('tipo');
        $tiposEvento = $tiposFixos->merge($tiposDinamicos)->unique()->values();
        
        // Carregar valores distintos de sub_secao da tabela telecom_tratar_importacao para o filtro "PosiÃ§Ã£o"
        $subSecoes = DB::table('telecom_tratar_importacao')
            ->select('sub_secao')
            ->whereNotNull('sub_secao')
            ->where('sub_secao', '!=', '')
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->distinct()
            ->orderBy('sub_secao')
            ->get()
            ->pluck('sub_secao')
            ->filter()
            ->values();
        
        // Carregar dados para o subformulÃ¡rio de cadastro
        $telefonesQuery = Telefone::with(['colaborador', 'plano']);
        $colaboradoresQuery = Colaborador::where('status', true);
        
        // Para o sub RelatÃ³rios: Master e Parceiro veem todos, Empresa/Admin/User veem apenas da sua empresa
        // Mas para telefones, manter o filtro normal (jÃ¡ que nÃ£o sÃ£o usados no sub RelatÃ³rios)
        if ($empresaIdUsuario) {
            $telefonesQuery->where('id_empresa', $empresaIdUsuario);
        }
        
        // Colaboradores para o sub RelatÃ³rios: Master e Parceiro veem todos, outros veem apenas da sua empresa
        $user = auth()->user();
        $isMasterOuParceiro = $user && $user instanceof \App\Shared\Models\Colaborador && in_array($user->perfil, ['master', 'parceiro']);
        
        if (!$isMasterOuParceiro && $empresaIdUsuario) {
            $colaboradoresQuery->where('id_empresa', $empresaIdUsuario);
        }
        // Se for Master ou Parceiro, nÃ£o aplica filtro (veem todos)
        
        $telefones = $telefonesQuery->orderBy('numero_telefone')->get();
        $colaboradores = $colaboradoresQuery->orderBy('nome_colaborador')->get();
        // Colaboradores vinculados a telefones presentes em telecom_tratar_importacao (para filtro do sub Analisar)
        $colaboradoresAnalisar = \DB::table('telecom_colaboradores as col')
            ->join('telecom_telefones as tt', 'tt.id_colaborador', '=', 'col.id')
            ->join('telecom_tratar_importacao as tti', 'tti.tel', '=', 'tt.numero_telefone')
            ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
                $query->where('col.id_empresa', $empresaIdUsuario)
                      ->where('tti.id_empresa', $empresaIdUsuario);
            })
            ->select('col.id', 'col.nome_colaborador')
            ->distinct()
            ->orderBy('col.nome_colaborador')
            ->get();
        $planos = Plano::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_plano')
            ->get();
        $centrosCusto = \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_cc')
            ->get();
        
        // Contas para filtro do sub Processar e RelatÃ³rios
        // Master e Parceiro: buscar TODAS as contas (sem filtro)
        // Empresa, Admin e User: buscar apenas contas da empresa do usuÃ¡rio
        $user = auth()->user();
        $isMasterOuParceiro = $user && $user instanceof \App\Shared\Models\Colaborador && in_array($user->perfil, ['master', 'parceiro']);
        
        if ($isMasterOuParceiro) {
            // Para Master e Parceiro: buscar TODAS as contas cadastradas (sem filtro de empresa)
            $contasProcessar = \DB::table('telecom_contas as c')
                ->where('c.status', true)
                ->select('c.id', 'c.nome_conta', 'c.id_empresa')
                ->orderBy('c.nome_conta')
                ->get();
        } elseif ($empresaIdUsuario) {
            // Para Empresa, Admin e User: buscar todas as contas cadastradas para a empresa do usuÃ¡rio
            $contasProcessar = \DB::table('telecom_contas as c')
                ->where('c.status', true)
                ->where('c.id_empresa', $empresaIdUsuario)
                ->select('c.id', 'c.nome_conta', 'c.id_empresa')
                ->orderBy('c.nome_conta')
                ->get();
        } else {
            // Fallback: buscar apenas contas presentes em telecom_tratar_importacao
        $contasProcessar = \DB::table('telecom_contas as c')
            ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
            ->where('c.status', true)
            ->whereColumn('c.id_empresa', 'tti.id_empresa')
            ->select('c.id', 'c.nome_conta', 'c.id_empresa')
            ->distinct()
            ->orderBy('c.nome_conta')
            ->get();
        }
        
        // Centros de custo (CC1) para filtro do sub Processar e RelatÃ³rios
        // Master e Parceiro: buscar TODOS os centros de custo (sem filtro)
        // Empresa, Admin e User: buscar apenas centros de custo da empresa do usuÃ¡rio
        if ($isMasterOuParceiro) {
            // Para Master e Parceiro: buscar TODOS os centros de custo cadastrados (sem filtro de empresa)
            $centrosCustoProcessar = \DB::table('telecom_cc as cc')
                ->where('cc.status', true)
                ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
                ->orderBy('cc.nome_cc')
                ->get();
        } elseif ($empresaIdUsuario) {
            // Para Empresa, Admin e User: buscar todos os centros de custo cadastrados para a empresa do usuÃ¡rio
            $centrosCustoProcessar = \DB::table('telecom_cc as cc')
                ->where('cc.status', true)
                ->where('cc.id_empresa', $empresaIdUsuario)
                ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
                ->orderBy('cc.nome_cc')
                ->get();
        } else {
            // Fallback: buscar apenas CC1 vinculados a telefones presentes em telecom_tratar_importacao
        $centrosCustoProcessar = \DB::table('telecom_cc as cc')
            ->join('telecom_telefones as t', 't.id_cc1', '=', 'cc.id')
            ->join('telecom_tratar_importacao as tti', function($join) {
                $join->on('tti.tel', '=', 't.numero_telefone')
                     ->whereColumn('cc.id_empresa', 'tti.id_empresa');
            })
            ->where('cc.status', true)
            ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
            ->distinct()
            ->orderBy('cc.nome_cc')
            ->get();
        }
        
        $isGestaoEmpresa = true;
        $resumoTelefonesCadastro = [
            'total' => 0,
            'sem_colaborador' => 0,
            'sem_plano' => 0,
            'sem_importacao' => 0,
            'com_faturamento' => 0,
        ];
        
        return view('tratar-telecom.index', array_merge(
            compact(
                'tratarTelecoms',
                'empresas',
                'operadoras',
                'contas',
                'contasAnalisar',
                'tipoEventos',
                'posicoesFatura',
                'subSecoes',
                'tiposEvento',
                'telefones',
                'colaboradores',
                'colaboradoresAnalisar',
                'planos',
                'centrosCusto',
                'contasProcessar',
                'centrosCustoProcessar',
                'isGestaoEmpresa',
                'resumoTelefonesCadastro'
            ),
            $this->dadosFiltrosCadastroTelefones($empresaIdUsuario)
        ));
    }

    public function listarHistoricoEmpresa(Request $request)
    {
        $empresaId = $this->getEmpresaIdDoUsuarioEmpresa();

        // Se for master ou parceiro ($empresaId serÃ¡ null), nÃ£o aplicar filtro de empresa
        // Se for empresa/admin/user, aplicar filtro
        if ($empresaId) {
            $request->merge(['id_empresa' => $empresaId]);
        }
        // Se $empresaId for null (master/parceiro), nÃ£o adiciona filtro e mostra todas as empresas

        return $this->listarHistorico($request);
    }

    /**
     * Display GestÃ£o Admin - mesma funcionalidade de GestÃ£o Master, mas sem Processar, HistÃ³rico e Importar
     */
    public function indexAdmin()
    {
        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        
        $tratarTelecoms = TratarTelecom::when($empresaIdUsuario, function ($query, $empresaIdUsuario) {
                if (Schema::hasColumn('tratar_telecom', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        
        // Carregar dados necessÃ¡rios
        $empresas = Empresa::when($empresaIdUsuario, fn($query) => $query->where('id', $empresaIdUsuario))
            ->orderBy('nome_fantasia')
            ->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_conta')
            ->get();
        // Contas presentes em telecom_tratar_importacao (para o filtro do sub Analisar)
        $contasAnalisar = \DB::table('telecom_contas as c')
            ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
            ->when($empresaIdUsuario, fn($query) => $query->where('tti.id_empresa', $empresaIdUsuario))
            ->select('c.id', 'c.nome_conta')
            ->distinct()
            ->orderBy('c.nome_conta')
            ->get();
        
    // Carregar dados para o subformulÃ¡rio de eventos
    $tipoEventos = TipoEventoTel::when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_tipo_evento', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_evento')
        ->get();
    $posicoesFatura = PosicaoFatura::where('status', true)
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_posicao_fatura', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_agrupador')
        ->get();

    // Tipos fixos + distintos do banco (garantir opÃ§Ãµes mesmo sem registros)
    $tiposFixos = collect(['PACOTE', 'PCT INT', 'BONUS', 'CONSUMO']);
    $tiposDinamicos = DB::table('telecom_tipo_evento')
        ->select('tipo')
        ->whereNotNull('tipo')
        ->where('tipo', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('tipo')
        ->pluck('tipo');
    $tiposEvento = $tiposFixos->merge($tiposDinamicos)->unique()->values();
    
    // Carregar valores distintos de sub_secao da tabela telecom_tratar_importacao para o filtro "PosiÃ§Ã£o"
    $subSecoes = DB::table('telecom_tratar_importacao')
        ->select('sub_secao')
        ->whereNotNull('sub_secao')
        ->where('sub_secao', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('sub_secao')
        ->get()
        ->pluck('sub_secao')
        ->filter()
        ->values();
    
    // Carregar dados para o subformulÃ¡rio de cadastro
    $telefonesQuery = Telefone::with(['colaborador', 'plano']);
    $colaboradoresQuery = Colaborador::where('status', true);
    
    // Aplicar filtro de empresa baseado no perfil do usuÃ¡rio
    if ($empresaIdUsuario) {
        $telefonesQuery->where('id_empresa', $empresaIdUsuario);
        $colaboradoresQuery->where('id_empresa', $empresaIdUsuario);
    }
    
    $telefones = $telefonesQuery->orderBy('numero_telefone')->get();
    $colaboradores = $colaboradoresQuery->orderBy('nome_colaborador')->get();
    // Colaboradores vinculados a telefones presentes em telecom_tratar_importacao (para filtro do sub Analisar)
    $colaboradoresAnalisar = \DB::table('telecom_colaboradores as col')
        ->join('telecom_telefones as tt', 'tt.id_colaborador', '=', 'col.id')
        ->join('telecom_tratar_importacao as tti', 'tti.tel', '=', 'tt.numero_telefone')
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            $query->where('col.id_empresa', $empresaIdUsuario)
                  ->where('tti.id_empresa', $empresaIdUsuario);
        })
        ->select('col.id', 'col.nome_colaborador')
        ->distinct()
        ->orderBy('col.nome_colaborador')
        ->get();
    $planos = Plano::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_plano')
        ->get();
    $centrosCusto = \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_cc')
        ->get();
    
    // Contas presentes em telecom_tratar_importacao (para filtro do sub Processar)
    // Filtrar apenas contas que pertencem Ã s empresas que estÃ£o na tabela
    $contasProcessar = \DB::table('telecom_contas as c')
        ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
        ->where('c.status', true)
        ->whereColumn('c.id_empresa', 'tti.id_empresa')
        ->when($empresaIdUsuario, fn($query) => $query->where('c.id_empresa', $empresaIdUsuario))
        ->select('c.id', 'c.nome_conta', 'c.id_empresa')
        ->distinct()
        ->orderBy('c.nome_conta')
        ->get();
    
    // Centros de custo (CC1) vinculados a telefones presentes em telecom_tratar_importacao (para filtro do sub Processar)
    // Filtrar apenas CC1 que pertencem Ã s empresas que estÃ£o na tabela
    $centrosCustoProcessar = \DB::table('telecom_cc as cc')
        ->join('telecom_telefones as t', 't.id_cc1', '=', 'cc.id')
        ->join('telecom_tratar_importacao as tti', function($join) {
            $join->on('tti.tel', '=', 't.numero_telefone')
                 ->whereColumn('cc.id_empresa', 'tti.id_empresa');
        })
        ->where('cc.status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('cc.id_empresa', $empresaIdUsuario))
        ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
        ->distinct()
        ->orderBy('cc.nome_cc')
        ->get();
        
        // Flag para identificar GestÃ£o Admin (oculta Importar, Processar e HistÃ³rico)
        $isGestaoAdmin = true;
        $resumoTelefonesCadastro = [
            'total' => 0,
            'sem_colaborador' => 0,
            'sem_plano' => 0,
            'sem_importacao' => 0,
            'com_faturamento' => 0,
        ];
        
        return view('tratar-telecom.index', array_merge(
            compact('tratarTelecoms', 'empresas', 'operadoras', 'contas', 'contasAnalisar', 'tipoEventos', 'posicoesFatura', 'subSecoes', 'tiposEvento', 'telefones', 'colaboradores', 'colaboradoresAnalisar', 'planos', 'centrosCusto', 'contasProcessar', 'centrosCustoProcessar', 'isGestaoAdmin', 'resumoTelefonesCadastro'),
            $this->dadosFiltrosCadastroTelefones($empresaIdUsuario)
        ));
    }

    /**
     * Display GestÃ£o Parceiro - cÃ³pia exata de GestÃ£o de Contas, mas independente
     */
    public function indexParceiro()
    {
        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        
        $tratarTelecoms = TratarTelecom::when($empresaIdUsuario, function ($query, $empresaIdUsuario) {
                if (Schema::hasColumn('tratar_telecom', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        
        // Carregar dados necessÃ¡rios para o formulÃ¡rio de importaÃ§Ã£o
        $empresas = Empresa::when($empresaIdUsuario, fn($query) => $query->where('id', $empresaIdUsuario))
            ->orderBy('nome_fantasia')
            ->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_conta')
            ->get();
        // Contas presentes em telecom_tratar_importacao (para o filtro do sub Analisar)
        $contasAnalisar = \DB::table('telecom_contas as c')
            ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
            ->when($empresaIdUsuario, fn($query) => $query->where('tti.id_empresa', $empresaIdUsuario))
            ->select('c.id', 'c.nome_conta')
            ->distinct()
            ->orderBy('c.nome_conta')
            ->get();
        
    // Carregar dados para o subformulÃ¡rio de eventos
    $tipoEventos = TipoEventoTel::when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_tipo_evento', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_evento')
        ->get();
    $posicoesFatura = PosicaoFatura::where('status', true)
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_posicao_fatura', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_agrupador')
        ->get();

    // Tipos fixos + distintos do banco (garantir opÃ§Ãµes mesmo sem registros)
    $tiposFixos = collect(['PACOTE', 'PCT INT', 'BONUS', 'CONSUMO']);
    $tiposDinamicos = DB::table('telecom_tipo_evento')
        ->select('tipo')
        ->whereNotNull('tipo')
        ->where('tipo', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('tipo')
        ->pluck('tipo');
    $tiposEvento = $tiposFixos->merge($tiposDinamicos)->unique()->values();
    
    // Carregar valores distintos de sub_secao da tabela telecom_tratar_importacao para o filtro "PosiÃ§Ã£o"
    $subSecoes = DB::table('telecom_tratar_importacao')
        ->select('sub_secao')
        ->whereNotNull('sub_secao')
        ->where('sub_secao', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('sub_secao')
        ->get()
        ->pluck('sub_secao')
        ->filter()
        ->values();
    
    // Carregar dados para o subformulÃ¡rio de cadastro
    $telefonesQuery = Telefone::with(['colaborador', 'plano']);
    $colaboradoresQuery = Colaborador::where('status', true);
    
    // Para o sub RelatÃ³rios: Master e Parceiro veem todos, Empresa/Admin/User veem apenas da sua empresa
    $user = auth()->user();
    $isMasterOuParceiro = $user && $user instanceof Colaborador && in_array($user->perfil, ['master', 'parceiro']);
    
    // Aplicar filtro de empresa baseado no perfil do usuÃ¡rio
    if ($empresaIdUsuario) {
        $telefonesQuery->where('id_empresa', $empresaIdUsuario);
    }
    
    // Colaboradores para o sub RelatÃ³rios: Master e Parceiro veem todos, outros veem apenas da sua empresa
    if (!$isMasterOuParceiro && $empresaIdUsuario) {
        $colaboradoresQuery->where('id_empresa', $empresaIdUsuario);
    }
    // Se for Master ou Parceiro, nÃ£o aplica filtro (veem todos)
    
    $telefones = $telefonesQuery->orderBy('numero_telefone')->get();
    $colaboradores = $colaboradoresQuery->orderBy('nome_colaborador')->get();
    // Colaboradores vinculados a telefones presentes em telecom_tratar_importacao (para filtro do sub Analisar)
    $colaboradoresAnalisar = \DB::table('telecom_colaboradores as col')
        ->join('telecom_telefones as tt', 'tt.id_colaborador', '=', 'col.id')
        ->join('telecom_tratar_importacao as tti', 'tti.tel', '=', 'tt.numero_telefone')
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            $query->where('col.id_empresa', $empresaIdUsuario)
                  ->where('tti.id_empresa', $empresaIdUsuario);
        })
        ->select('col.id', 'col.nome_colaborador')
        ->distinct()
        ->orderBy('col.nome_colaborador')
        ->get();
    $planos = Plano::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_plano')
        ->get();
    $centrosCusto = \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_cc')
        ->get();
    
    // Contas para filtro do sub Processar e RelatÃ³rios
    // Master e Parceiro: buscar TODAS as contas (sem filtro)
    // Empresa, Admin e User: buscar apenas contas da empresa do usuÃ¡rio
    if ($isMasterOuParceiro) {
        // Para Master e Parceiro: buscar TODAS as contas cadastradas (sem filtro de empresa)
        $contasProcessar = \DB::table('telecom_contas as c')
            ->where('c.status', true)
            ->select('c.id', 'c.nome_conta', 'c.id_empresa')
            ->orderBy('c.nome_conta')
            ->get();
    } elseif ($empresaIdUsuario) {
        // Para Empresa, Admin e User: buscar todas as contas cadastradas para a empresa do usuÃ¡rio
        $contasProcessar = \DB::table('telecom_contas as c')
            ->where('c.status', true)
            ->where('c.id_empresa', $empresaIdUsuario)
            ->select('c.id', 'c.nome_conta', 'c.id_empresa')
            ->orderBy('c.nome_conta')
            ->get();
    } else {
        // Fallback: buscar apenas contas presentes em telecom_tratar_importacao
    $contasProcessar = \DB::table('telecom_contas as c')
        ->join('telecom_tratar_importacao as tti', 'tti.id_conta', '=', 'c.id')
        ->where('c.status', true)
        ->whereColumn('c.id_empresa', 'tti.id_empresa')
        ->select('c.id', 'c.nome_conta', 'c.id_empresa')
        ->distinct()
        ->orderBy('c.nome_conta')
        ->get();
    }
    
    // Centros de custo (CC1) para filtro do sub Processar e RelatÃ³rios
    // Master e Parceiro: buscar TODOS os centros de custo (sem filtro)
    // Empresa, Admin e User: buscar apenas centros de custo da empresa do usuÃ¡rio
    if ($isMasterOuParceiro) {
        // Para Master e Parceiro: buscar TODOS os centros de custo cadastrados (sem filtro de empresa)
        $centrosCustoProcessar = \DB::table('telecom_cc as cc')
            ->where('cc.status', true)
            ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
            ->orderBy('cc.nome_cc')
            ->get();
    } elseif ($empresaIdUsuario) {
        // Para Empresa, Admin e User: buscar todos os centros de custo cadastrados para a empresa do usuÃ¡rio
        $centrosCustoProcessar = \DB::table('telecom_cc as cc')
            ->where('cc.status', true)
            ->where('cc.id_empresa', $empresaIdUsuario)
            ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
            ->orderBy('cc.nome_cc')
            ->get();
    } else {
        // Fallback: buscar apenas CC1 vinculados a telefones presentes em telecom_tratar_importacao
    $centrosCustoProcessar = \DB::table('telecom_cc as cc')
        ->join('telecom_telefones as t', 't.id_cc1', '=', 'cc.id')
        ->join('telecom_tratar_importacao as tti', function($join) {
            $join->on('tti.tel', '=', 't.numero_telefone')
                 ->whereColumn('cc.id_empresa', 'tti.id_empresa');
        })
        ->where('cc.status', true)
        ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
        ->distinct()
        ->orderBy('cc.nome_cc')
        ->get();
    }
        
        // NOTA: A lista de importaÃ§Ãµes Ã© carregada via AJAX pela rota 'gestao-parceiro.listar-tratamento'
        // Por isso nÃ£o precisamos carregar $resumosImportacoes aqui (melhora performance)
        
        $resumoTelefonesCadastro = [
            'total' => 0,
            'sem_colaborador' => 0,
            'sem_plano' => 0,
            'sem_importacao' => 0,
            'com_faturamento' => 0,
        ];
        return view('gestao-parceiro.index', array_merge(
            compact('tratarTelecoms', 'empresas', 'operadoras', 'contas', 'contasAnalisar', 'tipoEventos', 'posicoesFatura', 'subSecoes', 'tiposEvento', 'telefones', 'colaboradores', 'colaboradoresAnalisar', 'planos', 'centrosCusto', 'contasProcessar', 'centrosCustoProcessar', 'resumoTelefonesCadastro'),
            $this->dadosFiltrosCadastroTelefones($empresaIdUsuario)
        ));
    }

    /**
     * Display GestÃ£o ADM - mesma funcionalidade de GestÃ£o de Contas
     */
    public function indexADM()
    {
        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        
        $tratarTelecoms = TratarTelecom::when($empresaIdUsuario, function ($query, $empresaIdUsuario) {
                if (Schema::hasColumn('tratar_telecom', 'id_empresa')) {
                    $query->where('id_empresa', $empresaIdUsuario);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        
        // Carregar dados necessÃ¡rios para o formulÃ¡rio de importaÃ§Ã£o
        $empresas = Empresa::when($empresaIdUsuario, fn($query) => $query->where('id', $empresaIdUsuario))
            ->orderBy('nome_fantasia')
            ->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)
            ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
            ->orderBy('nome_conta')
            ->get();
        // Contas presentes em telecom_historico_contas (para o filtro do sub Analisar)
        $contasAnalisar = \DB::table('telecom_contas as c')
            ->join('telecom_historico_contas as thc', 'thc.id_conta', '=', 'c.id')
            ->when($empresaIdUsuario, fn($query) => $query->where('thc.id_empresa', $empresaIdUsuario))
            ->select('c.id', 'c.nome_conta')
            ->distinct()
            ->orderBy('c.nome_conta')
            ->get();
        
    // Carregar dados para o subformulÃ¡rio de eventos
    $tipoEventos = TipoEventoTel::when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_tipo_evento', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_evento')
        ->get();
    $posicoesFatura = PosicaoFatura::where('status', true)
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            if (Schema::hasColumn('telecom_posicao_fatura', 'id_empresa')) {
                $query->where('id_empresa', $empresaIdUsuario);
            }
        })
        ->orderBy('nome_agrupador')
        ->get();

    // Tipos fixos + distintos do banco (garantir opÃ§Ãµes mesmo sem registros)
    $tiposFixos = collect(['PACOTE', 'PCT INT', 'BONUS', 'CONSUMO']);
    $tiposDinamicos = DB::table('telecom_tipo_evento')
        ->select('tipo')
        ->whereNotNull('tipo')
        ->where('tipo', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('tipo')
        ->pluck('tipo');
    $tiposEvento = $tiposFixos->merge($tiposDinamicos)->unique()->values();
    
    // Carregar valores distintos de sub_secao da tabela telecom_historico_contas para o filtro "PosiÃ§Ã£o"
    $subSecoes = DB::table('telecom_historico_contas')
        ->select('sub_secao')
        ->whereNotNull('sub_secao')
        ->where('sub_secao', '!=', '')
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->distinct()
        ->orderBy('sub_secao')
        ->get()
        ->pluck('sub_secao')
        ->filter()
        ->values();
    
    // Carregar dados para o subformulÃ¡rio de cadastro
    $telefonesQuery = Telefone::with(['colaborador', 'plano']);
    $colaboradoresQuery = Colaborador::where('status', true);
    
    // Aplicar filtro de empresa baseado no perfil do usuÃ¡rio
    if ($empresaIdUsuario) {
        $telefonesQuery->where('id_empresa', $empresaIdUsuario);
        $colaboradoresQuery->where('id_empresa', $empresaIdUsuario);
    }
    $telefones = $telefonesQuery->orderBy('numero_telefone')->get();
    $colaboradores = $colaboradoresQuery->orderBy('nome_colaborador')->get();
    // Colaboradores vinculados a telefones presentes em telecom_historico_contas (para filtro do sub Analisar)
    $colaboradoresAnalisar = \DB::table('telecom_colaboradores as col')
        ->join('telecom_telefones as tt', 'tt.id_colaborador', '=', 'col.id')
        ->join('telecom_historico_contas as thc', 'thc.tel', '=', 'tt.numero_telefone')
        ->when($empresaIdUsuario, function ($query) use ($empresaIdUsuario) {
            $query->where('col.id_empresa', $empresaIdUsuario)
                  ->where('thc.id_empresa', $empresaIdUsuario);
        })
        ->select('col.id', 'col.nome_colaborador')
        ->distinct()
        ->orderBy('col.nome_colaborador')
        ->get();
    $planos = Plano::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_plano')
        ->get();
    $centrosCusto = \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
        ->orderBy('nome_cc')
        ->get();
    
    // Contas presentes em telecom_historico_contas (para filtro do sub Processar)
    // Filtrar apenas contas que pertencem Ã s empresas que estÃ£o na tabela
    $contasProcessar = \DB::table('telecom_contas as c')
        ->join('telecom_historico_contas as thc', 'thc.id_conta', '=', 'c.id')
        ->where('c.status', true)
        ->whereColumn('c.id_empresa', 'thc.id_empresa')
        ->when($empresaIdUsuario, fn($query) => $query->where('c.id_empresa', $empresaIdUsuario))
        ->select('c.id', 'c.nome_conta', 'c.id_empresa')
        ->distinct()
        ->orderBy('c.nome_conta')
        ->get();
    
    // Centros de custo (CC1) vinculados a telefones presentes em telecom_historico_contas (para filtro do sub Processar)
    // Filtrar apenas CC1 que pertencem Ã s empresas que estÃ£o na tabela
    $centrosCustoProcessar = \DB::table('telecom_cc as cc')
        ->join('telecom_telefones as t', 't.id_cc1', '=', 'cc.id')
        ->join('telecom_historico_contas as thc', function($join) {
            $join->on('thc.tel', '=', 't.numero_telefone')
                 ->whereColumn('cc.id_empresa', 'thc.id_empresa');
        })
        ->where('cc.status', true)
        ->when($empresaIdUsuario, fn($query) => $query->where('cc.id_empresa', $empresaIdUsuario))
        ->select('cc.id', 'cc.nome_cc', 'cc.id_empresa')
        ->distinct()
        ->orderBy('cc.nome_cc')
        ->get();
        
        // NOTA: A lista de histÃ³rico Ã© carregada via AJAX pela rota 'gestao-adm.listar-tratamento'
        // Por isso nÃ£o precisamos carregar $resumosImportacoes aqui (melhora performance)
        
        // Passar flag indicando que Ã© GestÃ£o ADM
        $isGestaoADM = true;
        $resumoTelefonesCadastro = [
            'total' => 0,
            'sem_colaborador' => 0,
            'sem_plano' => 0,
            'sem_importacao' => 0,
            'com_faturamento' => 0,
        ];
        
        return view('tratar-telecom.index', array_merge(
            compact('tratarTelecoms', 'empresas', 'operadoras', 'contas', 'contasAnalisar', 'tipoEventos', 'posicoesFatura', 'subSecoes', 'tiposEvento', 'telefones', 'colaboradores', 'colaboradoresAnalisar', 'planos', 'centrosCusto', 'contasProcessar', 'centrosCustoProcessar', 'isGestaoADM', 'resumoTelefonesCadastro'),
            $this->dadosFiltrosCadastroTelefones($empresaIdUsuario)
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('tratar-telecom.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tel' => 'nullable|string|max:255',
            'secao' => 'nullable|string|max:255',
            'data' => 'nullable|date',
            'horario' => 'nullable|date_format:H:i',
            'origem_destino' => 'nullable|string|max:255',
            'quantidade' => 'nullable|integer|min:0',
            'tarifa' => 'nullable|numeric|min:0',
            'valor' => 'nullable|numeric|min:0',
            'valor_cobrado' => 'nullable|numeric|min:0',
            'nome' => 'nullable|string|max:255',
            'cc' => 'nullable|string|max:255',
            'matricula' => 'nullable|string|max:255',
            'sub_secao' => 'nullable|string|max:255',
            'libera' => 'boolean',
            'valor_empresa' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        TratarTelecom::create($request->all());

        return redirect()->route('tratar-telecom.index')
            ->with('success', 'Registro criado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TratarTelecom $tratarTelecom)
    {
        return view('tratar-telecom.show', compact('tratarTelecom'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TratarTelecom $tratarTelecom)
    {
        return view('tratar-telecom.edit', compact('tratarTelecom'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TratarTelecom $tratarTelecom)
    {
        $validator = Validator::make($request->all(), [
            'tel' => 'nullable|string|max:255',
            'secao' => 'nullable|string|max:255',
            'data' => 'nullable|date',
            'horario' => 'nullable|date_format:H:i',
            'origem_destino' => 'nullable|string|max:255',
            'quantidade' => 'nullable|integer|min:0',
            'tarifa' => 'nullable|numeric|min:0',
            'valor' => 'nullable|numeric|min:0',
            'valor_cobrado' => 'nullable|numeric|min:0',
            'nome' => 'nullable|string|max:255',
            'cc' => 'nullable|string|max:255',
            'matricula' => 'nullable|string|max:255',
            'sub_secao' => 'nullable|string|max:255',
            'libera' => 'boolean',
            'valor_empresa' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $tratarTelecom->update($request->all());

        return redirect()->route('tratar-telecom.index')
            ->with('success', 'Registro atualizado com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TratarTelecom $tratarTelecom)
    {
        $tratarTelecom->delete();

        return redirect()->route('tratar-telecom.index')
            ->with('success', 'Registro excluÃ­do com sucesso!');
    }
    
    /**
     * Excluir importaÃ§Ã£o por empresa, operadora, conta e data de vencimento
     */
    public function excluirImportacao(Request $request)
    {
        return app(ImportacaoController::class)->destroyAll($request);

        \Log::info('Tentativa de exclusÃ£o de importaÃ§Ã£o', $request->all());
        
        $validator = Validator::make($request->all(), [
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_operadora' => 'required|exists:telecom_operadoras,id',
            'id_conta' => 'required|exists:telecom_contas,id',
            'data_vencimento' => 'required|date'
        ]);

        if ($validator->fails()) {
            \Log::error('ValidaÃ§Ã£o falhou', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Dados invÃ¡lidos para exclusÃ£o: ' . implode(', ', $validator->errors()->all())
            ], 400);
        }

        try {
            // Converter data para formato correto se necessÃ¡rio
            $dataVencimento = $request->data_vencimento;
            if (is_string($dataVencimento)) {
                try {
                    $dataVencimento = \Carbon\Carbon::parse($dataVencimento)->format('Y-m-d');
                } catch (\Exception $e) {
                    \Log::error('Erro ao converter data: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => 'Formato de data invÃ¡lido.'
                    ], 400);
                }
            }

            \Log::info('Executando exclusÃ£o com parÃ¢metros:', [
                'id_empresa' => $request->id_empresa,
                'id_operadora' => $request->id_operadora,
                'id_conta' => $request->id_conta,
                'data_vencimento' => $dataVencimento
            ]);

            // Excluir da tabela telecom_tratar_importacao
            $deleted = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $request->id_empresa)
                ->where('id_operadora', $request->id_operadora)
                ->where('id_conta', $request->id_conta)
                ->where('data_vencimento', $dataVencimento)
                ->delete();

            \Log::info('Registros excluÃ­dos: ' . $deleted);

            if ($deleted > 0) {
                return response()->json([
                    'success' => true,
                    'message' => "ImportaÃ§Ã£o excluÃ­da com sucesso! {$deleted} registros removidos."
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum registro encontrado para exclusÃ£o.'
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Erro ao excluir importaÃ§Ã£o: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor. Tente novamente.'
            ], 500);
        }
    }
    
    /**
     * Contar registros na tabela telecom_tratar_importacao
     */
    public function contarRegistrosImportacao()
    {
        try {
            $this->clearOutputBuffer();
            
            $totalRegistros = DB::table('telecom_tratar_importacao')->count();
            
            return response()->json([
                'success' => true,
                'total_registros' => $totalRegistros
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao contar registros: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'total_registros' => 0
            ], 500);
        }
    }
    
    /**
     * Limpar todos os registros da tabela telecom_tratar_importacao
     */
    public function limparTabelaImportacao()
    {
        try {
            $this->clearOutputBuffer();
            
            \Log::info('Iniciando limpeza da tabela telecom_tratar_importacao');
            
            // Contar registros antes de excluir
            $totalRegistros = DB::table('telecom_tratar_importacao')->count();
            
            if ($totalRegistros === 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'A tabela jÃ¡ estÃ¡ vazia.',
                    'registros_excluidos' => 0
                ]);
            }
            
            // Excluir todos os registros
            DB::table('telecom_tratar_importacao')->truncate();
            
            \Log::info("Tabela telecom_tratar_importacao limpa. Registros excluÃ­dos: {$totalRegistros}");
            
            return response()->json([
                'success' => true,
                'message' => "Tabela limpa com sucesso! {$totalRegistros} registros foram excluÃ­dos.",
                'registros_excluidos' => $totalRegistros
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao limpar tabela: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao limpar a tabela: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Atualizar campos VE e PF inline
     */
    public function updateInline(Request $request)
    {
        \Log::info('Tentativa de atualizaÃ§Ã£o inline', $request->all());
        
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:telecom_tipo_eventos,id',
            'field' => 'required|in:ve,pf',
            'value' => 'nullable'
        ]);
        
        // ValidaÃ§Ã£o especÃ­fica para campo VE
        if ($request->field === 've' && $request->has('value') && $request->value !== '') {
            if (!in_array($request->value, ['1', '2'])) {
                \Log::error('Valor invÃ¡lido para VE', ['value' => $request->value]);
                return response()->json([
                    'success' => false,
                    'message' => 'Valor invÃ¡lido para VE. Use 1 (Sim) ou 2 (NÃ£o).'
                ], 400);
            }
        }

        if ($validator->fails()) {
            \Log::error('ValidaÃ§Ã£o falhou', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Dados invÃ¡lidos para atualizaÃ§Ã£o.'
            ], 400);
        }

        try {
            \Log::info('Buscando tipo evento', ['id' => $request->id]);
            $tipoEvento = TipoEventoTel::findOrFail($request->id);
            
            if ($request->field === 've') {
                // Converter valor: 1 = Sim (true), 2 = NÃ£o (false)
                $veValue = null;
                if ($request->value === '1') {
                    $veValue = true;
                } elseif ($request->value === '2') {
                    $veValue = false;
                }
                \Log::info('Atualizando campo VE', ['old_value' => $tipoEvento->ve, 'new_value' => $veValue]);
                $tipoEvento->ve = $veValue;
            } elseif ($request->field === 'pf') {
                \Log::info('Atualizando campo PF', ['old_value' => $tipoEvento->pf, 'new_value' => $request->value]);
                $tipoEvento->pf = $request->value ?: null;
            }
            
            \Log::info('Salvando tipo evento');
            $tipoEvento->save();
            \Log::info('Tipo evento salvo com sucesso');
            
            $response = ['success' => true, 'message' => 'Campo atualizado com sucesso!'];
            
            if ($request->field === 'pf' && $request->value) {
                $posicaoFatura = PosicaoFatura::find($request->value);
                if ($posicaoFatura) {
                    $response['pf_nome'] = $posicaoFatura->nome_agrupador;
                }
            }
            
            return response()->json($response);
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar tipo evento inline: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor. Tente novamente.'
            ], 500);
        }
    }
    
    /**
     * Filtrar eventos com base nos parÃ¢metros
     */
    private function possuiFiltroConsultaEventos(Request $request): bool
    {
        return $request->filled('operadora')
            || $request->filled('evento')
            || $request->filled('descricao')
            || $request->filled('ve')
            || $request->filled('posicao')
            || $request->filled('pf')
            || $request->filled('sem_pf');
    }

    private function montarQueryFiltroEventos(Request $request)
    {
        $query = TipoEventoTel::query()->with('operadora');
        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

        if ($empresaIdUsuario && Schema::hasColumn('telecom_tipo_evento', 'id_empresa')) {
            $query->where('id_empresa', $empresaIdUsuario);
        }

        if ($request->filled('sem_pf') && $request->sem_pf) {
            $query->where(function ($q) {
                $q->whereNull('pf')
                    ->orWhere('pf', '')
                    ->orWhere('pf', '0');
            });
        }

        if ($request->filled('operadora')) {
            $query->where('id_operadora', $request->operadora);
        }

        if ($request->filled('evento')) {
            $query->where('nome_evento', 'like', '%' . $request->evento . '%');
        }

        if ($request->filled('descricao')) {
            $query->where('descricao_evento', $request->descricao);
        }

        if ($request->filled('ve')) {
            if ($request->ve == '1') {
                $query->where('ve', 1);
            } elseif ($request->ve == '2') {
                $query->where('ve', 0);
            }
        }

        $posicao = $request->filled('posicao') ? $request->posicao : $request->pf;
        if ($posicao !== null && $posicao !== '') {
            $query->where('pf', $posicao);
        }

        return $query->orderBy('nome_evento');
    }

    private function mapearEventosFiltro($eventos)
    {
        return $eventos->map(function ($evento) {
            return [
                'id' => $evento->id,
                'nome_evento' => $evento->nome_evento,
                'descricao_evento' => $evento->descricao_evento,
                'operadora' => $evento->operadora ? $evento->operadora->nome_operadora : null,
                'id_operadora' => $evento->id_operadora,
                've' => $evento->ve,
                'pf' => $evento->pf,
                'tipo' => $evento->tipo ?? null,
                'gb' => $evento->gb ?? null,
                'medida' => $evento->medida ?? null,
                'status' => $evento->status,
            ];
        })->values();
    }

    public function filtrarEventos(Request $request)
    {
        try {
            $this->clearOutputBuffer();

            if (!$this->possuiFiltroConsultaEventos($request)) {
                return response()->json([
                    'success' => true,
                    'eventos' => [],
                    'total' => 0,
                ]);
            }

            $eventos = $this->montarQueryFiltroEventos($request)->get();
            $eventosArray = $this->mapearEventosFiltro($eventos);

            return response()->json([
                'success' => true,
                'eventos' => $eventosArray,
                'total' => $eventosArray->count(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao filtrar eventos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao filtrar eventos.',
            ], 500);
        }
    }

    /**
     * Filtrar eventos - GestÃ£o ADM (consulta telecom_tipo_evento)
     */
    public function filtrarEventosADM(Request $request)
    {
        try {
            $this->clearOutputBuffer();

            if (!$this->possuiFiltroConsultaEventos($request)) {
                return response()->json([
                    'success' => true,
                    'eventos' => [],
                    'total' => 0,
                ]);
            }

            $eventos = $this->montarQueryFiltroEventos($request)->get();
            $eventosArray = $this->mapearEventosFiltro($eventos);

            return response()->json([
                'success' => true,
                'eventos' => $eventosArray,
                'total' => $eventosArray->count(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao filtrar eventos ADM: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao filtrar eventos.',
            ], 500);
        }
    }
    
    /**
     * Atualizar mÃºltiplos eventos em lote
     */
    public function atualizarMultiplosEventos(Request $request)
    {
        $this->clearOutputBuffer();
        
        \Log::info('Tentativa de atualizaÃ§Ã£o mÃºltipla de eventos', $request->all());
        
        // ValidaÃ§Ã£o bÃ¡sica
        if (!$request->has('eventos') || !is_array($request->eventos)) {
            \Log::error('Dados invÃ¡lidos: eventos nÃ£o Ã© um array');
            return response()->json([
                'success' => false,
                'message' => 'Dados invÃ¡lidos: eventos nÃ£o Ã© um array.'
            ], 400);
        }
        
        if (empty($request->eventos)) {
            \Log::error('Dados invÃ¡lidos: array de eventos vazio');
            return response()->json([
                'success' => false,
                'message' => 'Nenhum evento fornecido para atualizaÃ§Ã£o.'
            ], 400);
        }

        try {
            $atualizados = 0;
            $erros = [];
            
            foreach ($request->eventos as $index => $eventoData) {
                try {
                    \Log::info("Processando evento {$index}", $eventoData);
                    
                    // Validar dados bÃ¡sicos
                    if (!isset($eventoData['id']) || empty($eventoData['id'])) {
                        $erros[] = "Evento {$index}: ID nÃ£o fornecido";
                        continue;
                    }
                    
                    $tipoEvento = TipoEventoTel::findOrFail($eventoData['id']);
                    $alterado = false;
                    
                    // Atualizar campo VE se fornecido
                    if (isset($eventoData['ve']) && $eventoData['ve'] !== '') {
                        $veValue = null;
                        if ($eventoData['ve'] === '1') {
                            $veValue = true;
                        } elseif ($eventoData['ve'] === '2') {
                            $veValue = false;
                        }
                        $tipoEvento->ve = $veValue;
                        $alterado = true;
                        \Log::info('Campo VE atualizado', ['id' => $tipoEvento->id, 've' => $veValue]);
                    }
                    
                    // Atualizar campo PF se fornecido
                    if (isset($eventoData['pf'])) {
                        $pfValue = $eventoData['pf'] ?: null;
                        $tipoEvento->pf = $pfValue;
                        $alterado = true;
                        \Log::info('Campo PF atualizado', ['id' => $tipoEvento->id, 'pf' => $pfValue]);
                    }
                    
                    if ($alterado) {
                        $tipoEvento->save();
                        $atualizados++;
                        
                        \Log::info('Evento atualizado com sucesso', [
                            'id' => $tipoEvento->id,
                            'nome' => $tipoEvento->nome_evento,
                            've' => $tipoEvento->ve,
                            'pf' => $tipoEvento->pf
                        ]);
                    } else {
                        \Log::info('Nenhuma alteraÃ§Ã£o detectada para evento', ['id' => $tipoEvento->id]);
                    }
                    
                } catch (\Exception $e) {
                    \Log::error('Erro ao atualizar evento individual', [
                        'index' => $index,
                        'data' => $eventoData,
                        'erro' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $erros[] = "Erro ao atualizar evento ID " . ($eventoData['id'] ?? 'desconhecido') . ": " . $e->getMessage();
                }
            }
            
            if ($atualizados > 0) {
                $mensagem = "{$atualizados} eventos atualizados com sucesso!";
                if (!empty($erros)) {
                    $mensagem .= " Alguns erros ocorreram: " . implode(', ', $erros);
                }
                
                return response()->json([
                    'success' => true,
                    'message' => $mensagem,
                    'atualizados' => $atualizados,
                    'erros' => $erros
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum evento foi atualizado. Erros: ' . implode(', ', $erros)
                ], 400);
            }
            
        } catch (\Exception $e) {
            \Log::error('Erro geral na atualizaÃ§Ã£o mÃºltipla: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor. Tente novamente.'
            ], 500);
        }
    }
    public function resumoTelefonesCadastro(Request $request)
    {
        try {
            $this->clearOutputBuffer();

            $empresaIdUsuario = $this->empresaIdFiltroCadastro($request);
            $todosRegistros = $this->cadastroConsultaTodosRegistros($request);
            $resumo = $this->getResumoTelefonesCadastro($empresaIdUsuario, $todosRegistros);

            return response()->json([
                'success' => true,
                'resumo' => $resumo,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao carregar resumo de telefones: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar resumo de telefones.',
            ], 500);
        }
    }

    public function filtrarTelefones(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            
            $empresaIdUsuario = $this->empresaIdFiltroCadastro($request);
            $todosRegistros = $this->cadastroConsultaTodosRegistros($request);
            $query = $this->queryTelefonesCadastroBase($empresaIdUsuario, $todosRegistros);
            
            \Log::info('Filtrando telefones cadastrados' . ($todosRegistros ? ' (todos os registros da empresa)' : ' (limitados à importação de tratamento)') . '...');
            
            // Filtro por nÃºmero de telefone
            if ($request->filled('telefone')) {
                $query->where('t.numero_telefone', 'like', '%' . $request->telefone . '%');
            }
            
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', '=', $request->colaborador);
            }
            
            $telefones = $this->listarTelefonesCadastro($query);
            
            \Log::info('Telefones filtrados: ' . $telefones->count());

            $resumo = $this->montarResumoListaTelefones($telefones);
            
            return response()->json([
                'success' => true,
                'telefones' => $telefones,
                'total' => $telefones->count(),
                'resumo' => $resumo,
                'tipo_consulta' => 'com_importacao',
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao filtrar telefones: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao filtrar telefones.'
            ], 500);
        }
    }

    public function telefonesSemImportacao(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            @set_time_limit(120);

            $empresaIdUsuario = $this->empresaIdFiltroCadastro($request);
            $todosRegistros = $this->cadastroConsultaTodosRegistros($request);
            $querySemImportacao = $this->queryTelefonesSemImportacaoBase($empresaIdUsuario, $todosRegistros);
            if ($request->filled('telefone')) {
                $querySemImportacao->where('t.numero_telefone', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $querySemImportacao->where('t.id_colaborador', '=', $request->colaborador);
            }
            $telefones = $this->listarTelefonesCadastro($querySemImportacao);

            $resumo = ['sem_importacao' => $telefones->count()];

            return response()->json([
                'success' => true,
                'telefones' => $telefones,
                'total' => $telefones->count(),
                'resumo' => $resumo,
                'tipo_consulta' => 'sem_importacao',
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao buscar telefones sem importação: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar telefones sem faturamento.',
            ], 500);
        }
    }

    public function telefonesSemCampo(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            
            $campo = $request->input('campo');
            
            $camposNulos = ['id_colaborador', 'id_plano', 'id_cc1', 'id_cc2', 'id_cc3'];
            $filtrosStatus = [
                'status_ativo' => 1,
                'status_inativo' => 0,
            ];

            if (!in_array($campo, $camposNulos, true) && !array_key_exists($campo, $filtrosStatus)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Campo inválido para filtro.'
                ], 400);
            }
            
            \Log::info("Buscando telefones com filtro {$campo} limitados às empresas da importação de tratamento...");
            
            $empresaIdUsuario = $this->empresaIdFiltroCadastro($request);
            $todosRegistros = $this->cadastroConsultaTodosRegistros($request);
            $query = $this->queryTelefonesCadastroBase($empresaIdUsuario, $todosRegistros);

            if (array_key_exists($campo, $filtrosStatus)) {
                $query->where('t.status', $filtrosStatus[$campo]);
            } else {
                $query->whereNull('t.' . $campo);
            }

            if ($request->filled('telefone')) {
                $query->where('t.numero_telefone', 'like', '%' . $request->telefone . '%');
            }

            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', '=', $request->colaborador);
            }
            
            $telefones = $this->listarTelefonesCadastro($query);
            
            \Log::info("Telefones sem {$campo} encontrados: " . $telefones->count());

            $resumo = $this->montarResumoListaTelefones($telefones);
            
            return response()->json([
                'success' => true,
                'telefones' => $telefones,
                'total' => $telefones->count(),
                'campo' => $campo,
                'resumo' => $resumo,
                'tipo_consulta' => 'com_importacao',
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('âŒ Erro ao buscar telefones sem campo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar telefones.'
            ], 500);
        }
    }
    public function atualizarMultiplosTelefones(Request $request)
    {
        $this->clearOutputBuffer();
        
        \Log::info('Tentativa de atualizaÃ§Ã£o mÃºltipla de telefones', $request->all());
        
        // ValidaÃ§Ã£o bÃ¡sica
        if (!$request->has('telefones') || !is_array($request->telefones)) {
            \Log::error('Dados invÃ¡lidos: telefones nÃ£o Ã© um array');
            return response()->json([
                'success' => false,
                'message' => 'Dados invÃ¡lidos: telefones nÃ£o Ã© um array.'
            ], 400);
        }
        
        if (empty($request->telefones)) {
            \Log::error('Dados invÃ¡lidos: array de telefones vazio');
            return response()->json([
                'success' => false,
                'message' => 'Nenhum telefone fornecido para atualizaÃ§Ã£o.'
            ], 400);
        }

        try {
            $atualizados = 0;
            $erros = [];
            
            foreach ($request->telefones as $index => $telefoneData) {
                try {
                    \Log::info("Processando telefone {$index}", $telefoneData);
                    
                    // Validar dados bÃ¡sicos
                    if (!isset($telefoneData['id']) || empty($telefoneData['id'])) {
                        $erros[] = "Telefone {$index}: ID nÃ£o fornecido";
                        continue;
                    }
                    
                    $telefone = Telefone::findOrFail($telefoneData['id']);
                    $alterado = false;
                    
                    // Atualizar campo colaborador se fornecido
                    if (isset($telefoneData['colaborador'])) {
                        $colaboradorValue = $telefoneData['colaborador'] ?: null;
                        $telefone->id_colaborador = $colaboradorValue;
                        $alterado = true;
                        \Log::info('Campo colaborador atualizado', ['id' => $telefone->id, 'colaborador' => $colaboradorValue]);
                    }
                    
                    // Atualizar campo plano se fornecido
                    if (isset($telefoneData['plano'])) {
                        $planoValue = $telefoneData['plano'] ?: null;
                        $telefone->id_plano = $planoValue;
                        $alterado = true;
                        \Log::info('Campo plano atualizado', ['id' => $telefone->id, 'plano' => $planoValue]);
                    }
                    
                    // Atualizar campo CC1 se fornecido
                    if (isset($telefoneData['cc1'])) {
                        $cc1Value = $telefoneData['cc1'] ?: null;
                        $telefone->id_cc1 = $cc1Value;
                        $alterado = true;
                        \Log::info('Campo CC1 atualizado', ['id' => $telefone->id, 'cc1' => $cc1Value]);
                    }
                    
                    // Atualizar campo CC2 se fornecido
                    if (isset($telefoneData['cc2'])) {
                        $cc2Value = $telefoneData['cc2'] ?: null;
                        $telefone->id_cc2 = $cc2Value;
                        $alterado = true;
                        \Log::info('Campo CC2 atualizado', ['id' => $telefone->id, 'cc2' => $cc2Value]);
                    }
                    
                    // Atualizar campo CC3 se fornecido
                    if (isset($telefoneData['cc3'])) {
                        $cc3Value = $telefoneData['cc3'] ?: null;
                        $telefone->id_cc3 = $cc3Value;
                        $alterado = true;
                        \Log::info('Campo CC3 atualizado', ['id' => $telefone->id, 'cc3' => $cc3Value]);
                    }

                    // Atualizar campo contrato_oper se fornecido
                    if (array_key_exists('contrato_oper', $telefoneData)) {
                        $contratoOperValue = $telefoneData['contrato_oper'];
                        if ($contratoOperValue === '' || $contratoOperValue === null) {
                            $telefone->contrato_oper = null;
                        } else {
                            $normalizado = preg_replace('/[^\d,.\-]/', '', (string) $contratoOperValue);
                            if (str_contains($normalizado, ',')) {
                                $normalizado = str_replace('.', '', $normalizado);
                                $normalizado = str_replace(',', '.', $normalizado);
                            }
                            $telefone->contrato_oper = is_numeric($normalizado)
                                ? number_format((float) $normalizado, 2, '.', '')
                                : null;
                        }
                        $alterado = true;
                        \Log::info('Campo contrato_oper atualizado', ['id' => $telefone->id, 'contrato_oper' => $telefone->contrato_oper]);
                    }

                    if (array_key_exists('status', $telefoneData)) {
                        $telefone->status = ((int) $telefoneData['status'] === 1) ? 1 : 0;
                        $alterado = true;
                        \Log::info('Campo status atualizado', ['id' => $telefone->id, 'status' => $telefone->status]);
                    }
                    
                    if ($alterado) {
                        $telefone->save();
                        $atualizados++;
                        
                        \Log::info('Telefone atualizado com sucesso', [
                            'id' => $telefone->id,
                            'numero' => $telefone->numero_telefone,
                            'colaborador' => $telefone->id_colaborador,
                            'plano' => $telefone->id_plano
                        ]);
                    } else {
                        \Log::info('Nenhuma alteraÃ§Ã£o detectada para telefone', ['id' => $telefone->id]);
                    }
                    
                } catch (\Exception $e) {
                    \Log::error('Erro ao atualizar telefone individual', [
                        'index' => $index,
                        'data' => $telefoneData,
                        'erro' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $erros[] = "Erro ao atualizar telefone ID " . ($telefoneData['id'] ?? 'desconhecido') . ": " . $e->getMessage();
                }
            }
            
            if ($atualizados > 0) {
                $mensagem = "{$atualizados} telefones atualizados com sucesso!";
                if (!empty($erros)) {
                    $mensagem .= " Alguns erros ocorreram: " . implode(', ', $erros);
                }

                return response()->json([
                    'success' => true,
                    'message' => $mensagem,
                    'atualizados' => $atualizados,
                    'erros' => $erros,
                    'resumo' => $this->getResumoTelefonesCadastro(
                        $this->empresaIdFiltroCadastro($request),
                        $this->cadastroConsultaTodosRegistros($request)
                    ),
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum telefone foi atualizado. Erros: ' . implode(', ', $erros)
                ], 400);
            }
            
        } catch (\Exception $e) {
            \Log::error('Erro geral na atualizaÃ§Ã£o mÃºltipla de telefones: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor. Tente novamente.'
            ], 500);
        }
    }

    public function pesquisarColaboradorCadastro(Request $request)
    {
        $this->clearOutputBuffer();

        $termo = trim((string) $request->input('nome', ''));
        if (mb_strlen($termo) < 2) {
            return response()->json(['success' => true, 'colaboradores' => []]);
        }

        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        $empresaId = $empresaIdUsuario ?: ($request->filled('id_empresa') ? (int) $request->id_empresa : null);
        if ($empresaIdUsuario === -1) {
            return response()->json(['success' => true, 'colaboradores' => []]);
        }

        $query = Colaborador::query()
            ->select('id', 'nome_colaborador', 'id_empresa', 'cpf', 'status');

        $todosRegistros = $this->cadastroConsultaTodosRegistros($request);
        if (!$todosRegistros) {
            $idsEmpresasTratamento = $this->idsEmpresasImportacaoTratamento($empresaIdUsuario);
            if (empty($idsEmpresasTratamento)) {
                return response()->json(['success' => true, 'colaboradores' => []]);
            }

            if ($empresaId) {
                if (!in_array($empresaId, $idsEmpresasTratamento, true)) {
                    return response()->json(['success' => true, 'colaboradores' => []]);
                }
                $query->where('id_empresa', $empresaId);
            } else {
                $query->whereIn('id_empresa', $idsEmpresasTratamento);
            }
        } elseif ($empresaId) {
            $query->where('id_empresa', $empresaId);
        }

        $tokens = preg_split('/\s+/', $termo, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $query->where(function ($q) use ($termo, $tokens) {
            $q->where('nome_colaborador', 'like', '%' . $termo . '%');
            if (count($tokens) > 1) {
                $q->orWhere(function ($q2) use ($tokens) {
                    foreach ($tokens as $token) {
                        $q2->where('nome_colaborador', 'like', '%' . $token . '%');
                    }
                });
            }
        });

        $lista = $query->orderBy('nome_colaborador')->limit(30)->get();

        return response()->json([
            'success' => true,
            'colaboradores' => $lista->map(function ($colaborador) {
                $cpf = (string) ($colaborador->cpf ?? '');
                if ($cpf !== '' && str_starts_with($cpf, 'TEMP-')) {
                    $cpf = '';
                }

                return [
                    'id' => $colaborador->id,
                    'nome' => $colaborador->nome_colaborador,
                    'id_empresa' => $colaborador->id_empresa,
                    'cpf' => $cpf,
                    'status' => (bool) $colaborador->status,
                ];
            })->values(),
        ]);
    }

    public function incluirColaboradorCadastro(Request $request)
    {
        $this->clearOutputBuffer();

        $nome = trim((string) $request->input('nome', ''));
        if ($nome === '') {
            return response()->json([
                'success' => false,
                'message' => 'Informe o nome do colaborador.',
            ], 422);
        }

        $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
        if ($empresaIdUsuario === -1) {
            return response()->json([
                'success' => false,
                'message' => 'Usuário sem empresa vinculada.',
            ], 422);
        }

        $empresaId = $empresaIdUsuario ?: (int) $request->input('id_empresa');
        if (!$empresaId) {
            return response()->json([
                'success' => false,
                'message' => 'Informe a empresa do colaborador.',
            ], 422);
        }

        $cpf = Colaborador::removeCpfMask($request->input('cpf'));
        $cpf = $cpf !== '' ? $cpf : null;

        if ($cpf) {
            $cpfExistente = Colaborador::where('cpf', $cpf)->first();
            if ($cpfExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este CPF já está cadastrado para: ' . $cpfExistente->nome_colaborador,
                ], 422);
            }
        }

        $existente = Colaborador::where('id_empresa', $empresaId)
            ->whereRaw('LOWER(TRIM(nome_colaborador)) = ?', [mb_strtolower($nome)])
            ->first();

        if ($existente) {
            return response()->json([
                'success' => true,
                'ja_existe' => true,
                'message' => 'Este colaborador já está cadastrado.',
                'colaborador' => [
                    'id' => $existente->id,
                    'nome' => $existente->nome_colaborador,
                    'id_empresa' => $existente->id_empresa,
                ],
            ]);
        }

        $user = auth()->user();
        $loginUsuario = 'sistema@gestaoempresa.com';
        if ($user) {
            $loginUsuario = $user->email_contato ?: $user->login ?: $user->email ?: $loginUsuario;
        }

        $colaborador = Colaborador::create([
            'nome_colaborador' => $nome,
            'id_empresa' => $empresaId,
            'cpf' => $cpf,
            'status' => true,
            'login_usuario' => $loginUsuario,
        ]);

        return response()->json([
            'success' => true,
            'ja_existe' => false,
            'message' => 'Colaborador incluído com sucesso.',
            'colaborador' => [
                'id' => $colaborador->id,
                'nome' => $colaborador->nome_colaborador,
                'id_empresa' => $colaborador->id_empresa,
            ],
        ]);
    }

    /**
     * Filtrar dados da tabela telecom_tratar_importacao agrupados por operadora e conta
     */
    public function filtrarDadosProcessar(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id')
                ->where('tti.ve', '1'); // Filtrar apenas registros com ve=1

            // Aplicar filtros ANTES do groupBy
            // Filtros por Colaborador, Telefone, Conta e CC1
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }
        if ($request->filled('vencimento_inicio')) {
            try {
                $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay();
                $query->whereDate('tti.data_vencimento', '>=', $dataInicio);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_inicio invÃ¡lido em exportarRelatorioFechamentoSimplificado: ' . $request->vencimento_inicio);
            }
        }
        if ($request->filled('vencimento_fim')) {
            try {
                $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay();
                $query->whereDate('tti.data_vencimento', '<=', $dataFim);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_fim invÃ¡lido em exportarRelatorioFechamentoSimplificado: ' . $request->vencimento_fim);
            }
        }
        if ($request->filled('vencimento')) {
            try {
                $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                $query->whereDate('tti.data_vencimento', '=', $dataUnica);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento invÃ¡lido em exportarRelatorioFechamentoSimplificado: ' . $request->vencimento);
            }
        }
            if ($request->filled('cc1')) {
                $query->where('t.id_cc1', $request->cc1);
            }
            
            // Agrupar apenas por Conta
            $query->selectRaw('
                    c.nome_conta,
                    COUNT(DISTINCT tti.tel) as qtd_telefones,
                    SUM(CAST(tti.valor AS DECIMAL(10,2))) as valor_operadora,
                    SUM(CAST(tti.valor_empresa AS DECIMAL(10,2))) as valor_empresa,
                    (SUM(CAST(tti.valor_empresa AS DECIMAL(10,2))) - SUM(CAST(tti.valor AS DECIMAL(10,2)))) as receita
                ')
                ->groupBy('c.nome_conta')
                ->orderBy('c.nome_conta');

            $dados = $query->get();

            return response()->json(['success' => true, 'dados' => $dados]);
        } catch (\Exception $e) {
            \Log::error('Erro ao filtrar dados para processamento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao filtrar dados para processamento.'], 500);
        }
    }

    /**
     * Filtrar dados detalhados agrupados por telefone
     */
    public function filtrarDadosProcessarDetalhado(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id')
                ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id')
                ->where('tti.ve', '1'); // Filtrar apenas registros com ve=1

            // Aplicar filtros ANTES do groupBy
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            // Filtro por evento - deve filtrar por nome_evento correspondente ao secao
            if ($request->filled('evento')) {
                // Buscar eventos que tÃªm nome_evento correspondente ao termo digitado
                $query->whereIn('tti.secao', function($subQuery) use ($request) {
                    $subQuery->select('nome_evento')
                        ->from('telecom_tipo_eventos')
                        ->where('nome_evento', 'like', '%' . $request->evento . '%');
                });
            }
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $query->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('nome_agrupador')) {
                $query->where('pf.nome_agrupador', $request->nome_agrupador);
            }
        if ($request->filled('vencimento_inicio')) {
            try {
                $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay();
                $query->whereDate('tti.data_vencimento', '>=', $dataInicio);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_inicio invÃ¡lido em filtrarDadosProcessarDetalhado: ' . $request->vencimento_inicio);
            }
        }
        if ($request->filled('vencimento_fim')) {
            try {
                $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay();
                $query->whereDate('tti.data_vencimento', '<=', $dataFim);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_fim invÃ¡lido em filtrarDadosProcessarDetalhado: ' . $request->vencimento_fim);
            }
        }
        if ($request->filled('vencimento')) {
            try {
                $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                $query->whereDate('tti.data_vencimento', '=', $dataUnica);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento invÃ¡lido em filtrarDadosProcessarDetalhado: ' . $request->vencimento);
            }
        }
            
            // Filtro por tipo de totalizador (Contratado R$, Excedente R$, ou Totalizadores GB)
            if ($request->filled('tipo_totalizador')) {
                if ($request->tipo_totalizador === 'contratado') {
                    // Contratado R$: registros com posiÃ§Ã£o "Franquia" ou "Serv Adic"
                    $query->where(function($q) {
                        $q->where('pf.nome_agrupador', 'like', '%Franquia%')
                          ->orWhere(function($qq){
                              $qq->where('pf.nome_agrupador', 'like', '%Serv%')
                                 ->where('pf.nome_agrupador', 'like', '%Adic%');
                          });
                    });
                } elseif ($request->tipo_totalizador === 'excedente') {
                    // Excedente R$: todas as demais posiÃ§Ãµes (nÃ£o sÃ£o Franquia nem Serv Adic) E com valor > 0
                    $query->whereRaw("(pf.nome_agrupador IS NULL 
                        OR (pf.nome_agrupador NOT LIKE '%Franquia%' 
                            AND NOT (pf.nome_agrupador LIKE '%Serv%' AND pf.nome_agrupador LIKE '%Adic%')))")
                          ->whereRaw("(CASE 
                            WHEN tti.valor IS NOT NULL AND tti.valor != '' 
                            THEN CAST(REPLACE(tti.valor, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END) > 0");
                } elseif ($request->tipo_totalizador === 'contratado-gb') {
                    // Contratado GB: eventos com tipo = 'PACOTE' e que tenham gb
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'PACOTE')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'bonus-gb') {
                    // BÃ´nus GB: eventos com tipo = 'BONUS' e que tenham gb
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'BONUS')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'pctint-gb') {
                    // PCT INT GB: eventos com tipo = 'PCT INT' e que tenham gb
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'PCT INT')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'consumo-gb') {
                    // Consumo GB: registros com posiÃ§Ã£o 'Dados'
                    $query->where(function($q){
                        $q->where('pf.nome_agrupador', 'like', '%Dados%')
                          ->orWhere('pf.nome_agrupador', 'like', '%dados%');
                    });
                }
            }
            
            $duracaoExprAnalisar = "CASE WHEN tti.duracao_quantidade IS NOT NULL AND TRIM(COALESCE(tti.duracao_quantidade, '')) != '' THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, '0'), ',', '.'), ' ', '') AS DECIMAL(18,4)) ELSE 0 END";
            $condDados = $this->getCondicaoDadosPf();
            $condVoz = $this->getCondicaoVozPf();
            $dadosExprAnalisar = "ROUND(SUM(CASE WHEN {$condDados} THEN {$duracaoExprAnalisar} ELSE 0 END) / 1024, 2)";
            $vozExprAnalisar = "SUM(CASE WHEN {$condVoz} THEN {$duracaoExprAnalisar} ELSE 0 END)";

            $query->selectRaw('
                    c.nome_conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    tti.secao,
                    GROUP_CONCAT(DISTINCT pf.nome_agrupador ORDER BY pf.nome_agrupador SEPARATOR " | ") as nome_agrupador,
                    ' . $dadosExprAnalisar . ' as dados_mb,
                    ' . $vozExprAnalisar . ' as voz,
                    SUM(CASE 
                        WHEN tti.valor IS NOT NULL AND tti.valor != "" 
                        THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as valor_operadora,
                    SUM(CASE 
                        WHEN tti.duracao_quantidade IS NOT NULL AND tti.duracao_quantidade != "" 
                        THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, "0"), ",", "."), " ", "") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as quantidade,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN tti.valor_empresa IS NOT NULL AND tti.valor_empresa != "" THEN CAST(REPLACE(tti.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                        THEN tti.secao 
                        ELSE NULL 
                    END ORDER BY tti.secao SEPARATOR " | ") as secoes,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN tti.valor_empresa IS NOT NULL AND tti.valor_empresa != "" THEN CAST(REPLACE(tti.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0
                        THEN 
                            CASE 
                                WHEN tti.ve = 1 THEN "Sim"
                                WHEN tti.ve = 2 THEN "NÃ£o"
                                ELSE CAST(tti.ve AS CHAR)
                            END
                        ELSE NULL
                    END ORDER BY tti.ve SEPARATOR " | ") as ve
                ')
                ->groupBy('c.nome_conta', 'tti.tel', 'col.nome_colaborador', 'tti.secao')
                ->orderBy('c.nome_conta')
                ->orderBy('tti.tel')
                ->orderBy('tti.secao');

            $dados = $query->get();

            // Inicializar totais monetÃ¡rios (ajustados apÃ³s obter telefones filtrados)
            $totalContratadoReais = 0.0;
            $totalExcedenteReais = 0.0;

            // Telefones Ãºnicos para escopo de cÃ¡lculo
            $totalGBContratado = 0;
            
            if ($dados->count() > 0) {
                // Pegar telefones Ãºnicos
                $telefonesUnicos = $dados->pluck('telefone')->unique()->filter();
                
                if ($telefonesUnicos->count() > 0) {
                    // Totais em R$ respeitando filtros (por telefones)
                    // Contratado R$: soma campo valor para posiÃ§Ãµes "Franquia" e "Serv Adic"
                    $totalContratadoReais = (float) (\DB::table('telecom_tratar_importacao as tti')
                        ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id')
                        ->whereIn('tti.tel', $telefonesUnicos)
                        ->where(function($q) {
                            $q->where('pf.nome_agrupador', 'like', '%Franquia%')
                              ->orWhere(function($qq){
                                  $qq->where('pf.nome_agrupador', 'like', '%Serv%')
                                     ->where('pf.nome_agrupador', 'like', '%Adic%');
                              });
                        })
                        ->sum(\DB::raw("CASE 
                            WHEN tti.valor IS NOT NULL AND tti.valor != '' 
                            THEN CAST(REPLACE(tti.valor, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END")));

                    // Excedente R$: soma campo valor para todas as demais posiÃ§Ãµes (nÃ£o sÃ£o Franquia nem Serv Adic)
                    $totalExcedenteReais = (float) (\DB::table('telecom_tratar_importacao as tti')
                        ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id')
                        ->whereIn('tti.tel', $telefonesUnicos)
                        ->whereRaw("(pf.nome_agrupador IS NULL 
                            OR (pf.nome_agrupador NOT LIKE '%Franquia%' 
                                AND NOT (pf.nome_agrupador LIKE '%Serv%' AND pf.nome_agrupador LIKE '%Adic%')))")
                        ->sum(\DB::raw("CASE 
                            WHEN tti.valor IS NOT NULL AND tti.valor != '' 
                            THEN CAST(REPLACE(tti.valor, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END")));

                    // Calcular total de GB contratado (apenas eventos com tipo = 'PACOTE')
                    // Somar apenas eventos ÃšNICOS por telefone (nÃ£o multiplicar por quantidade de ocorrÃªncias)
                    $eventosUnicos = \DB::table('telecom_tratar_importacao as tti')
                        ->join('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                        ->whereIn('tti.tel', $telefonesUnicos)
                        ->where('tte.tipo', 'PACOTE')
                        ->whereNotNull('tte.gb')
                        ->where('tte.gb', '!=', '')
                        ->select('tti.tel', 'tti.secao', 'tte.gb')
                        ->distinct()
                        ->get();
                    
                    // Somar o GB de cada evento Ãºnico encontrado
                    foreach ($eventosUnicos as $evt) {
                        $totalGBContratado += (float)$evt->gb;
                    }
                }
            }

            // Calcular total de GB BÃ´nus (apenas eventos com tipo = 'BONUS')
            // Somar apenas eventos ÃšNICOS por telefone
            $totalGBBonus = 0;
            if (isset($telefonesUnicos) && $telefonesUnicos->count() > 0) {
                $eventosBonus = \DB::table('telecom_tratar_importacao as tti')
                    ->join('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                    ->whereIn('tti.tel', $telefonesUnicos)
                    ->where('tte.tipo', 'BONUS')
                    ->whereNotNull('tte.gb')
                    ->where('tte.gb', '!=', '')
                    ->select('tti.tel', 'tti.secao', 'tte.gb')
                    ->distinct()
                    ->get();

                foreach ($eventosBonus as $evt) {
                    $totalGBBonus += (float)$evt->gb;
                }
            }

            // Calcular total de GB PCT INT (apenas eventos com tipo = 'PCT INT')
            // Somar apenas eventos ÃšNICOS por telefone
            $totalGBPctInt = 0;
            if (isset($telefonesUnicos) && $telefonesUnicos->count() > 0) {
                $eventosPctInt = \DB::table('telecom_tratar_importacao as tti')
                    ->join('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                    ->whereIn('tti.tel', $telefonesUnicos)
                    ->where('tte.tipo', 'PCT INT')
                    ->whereNotNull('tte.gb')
                    ->where('tte.gb', '!=', '')
                    ->select('tti.tel', 'tti.secao', 'tte.gb')
                    ->distinct()
                    ->get();

                foreach ($eventosPctInt as $evt) {
                    $totalGBPctInt += (float)$evt->gb;
                }
            }

            // Total Consumo MB: soma da coluna Dados (MB) da lista (mesma regra por pf), para bater com TOTAL GERAL
            $totalGBConsumo = 0;
            $totalGBConsumoGB = 0;
            if ($dados->count() > 0) {
                $totalGBConsumo = round((float) $dados->sum('dados_mb'), 2);
                $totalGBConsumoGB = $totalGBConsumo > 0 ? round($totalGBConsumo / 1024, 2) : 0;
            }

            // Calcular total de DuraÃ§Ã£o (formato hora:minuto:segundo) para posiÃ§Ãµes VDI e Voz
            $totalDuracaoSegundos = 0;
            $totalDuracaoFormatada = '00:00:00';
            
            if (isset($telefonesUnicos) && $telefonesUnicos->count() > 0) {
                // Buscar todos os registros com posiÃ§Ã£o VDI ou Voz (por pf, incluindo nome_posicao_fatura para Vivo etc.)
                $registrosDuracao = \DB::table('telecom_tratar_importacao as tti')
                    ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id')
                    ->whereIn('tti.tel', $telefonesUnicos)
                    ->whereRaw($this->getCondicaoVozPf())
                    ->whereNotNull('tti.duracao_quantidade')
                    ->where('tti.duracao_quantidade', '!=', '')
                    ->select('tti.duracao_quantidade')
                    ->get();
                
                // Converter cada valor hora:minuto:segundo para segundos e somar
                foreach ($registrosDuracao as $reg) {
                    $duracao = trim($reg->duracao_quantidade);
                    
                    // Verificar se estÃ¡ no formato hora:minuto:segundo (ex: 00:30:45)
                    if (preg_match('/^(\d{1,2}):(\d{1,2}):(\d{1,2})$/', $duracao, $matches)) {
                        $horas = (int)$matches[1];
                        $minutos = (int)$matches[2];
                        $segundos = (int)$matches[3];
                        $totalDuracaoSegundos += ($horas * 3600) + ($minutos * 60) + $segundos;
                    }
                }
                
                // Converter segundos totais de volta para formato hora:minuto:segundo
                if ($totalDuracaoSegundos > 0) {
                    $horas = floor($totalDuracaoSegundos / 3600);
                    $minutos = floor(($totalDuracaoSegundos % 3600) / 60);
                    $segundos = $totalDuracaoSegundos % 60;
                    $totalDuracaoFormatada = sprintf('%02d:%02d:%02d', $horas, $minutos, $segundos);
                }
            }

            \Log::info('Dados filtrados com sucesso: ' . $dados->count() . ' registros');
            \Log::info('Total GB Contratado: ' . $totalGBContratado);
            \Log::info('Total GB BÃ´nus: ' . $totalGBBonus);
            \Log::info('Total DuraÃ§Ã£o: ' . $totalDuracaoFormatada);
            
            return response()->json([
                'success' => true, 
                'dados' => $dados,
                'total_contratado_reais' => $totalContratadoReais,
                'total_excedente_reais' => $totalExcedenteReais,
                'total_gb_contratado' => $totalGBContratado,
                'total_gb_bonus' => $totalGBBonus,
                'total_gb_pct_int' => $totalGBPctInt,
                'total_gb_consumo' => $totalGBConsumo,
                'total_gb_consumo_gb' => $totalGBConsumoGB,
                'total_duracao' => $totalDuracaoFormatada
            ]);
        } catch (\Exception $e) {
            $erroCompleto = 'Erro: ' . $e->getMessage() . 
                           ' | Linha: ' . $e->getLine() . 
                           ' | Arquivo: ' . $e->getFile();
            
            \Log::error('Erro ao filtrar dados detalhados: ' . $erroCompleto);
            \Log::error('Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false, 
                'message' => $erroCompleto,
                'detalhes' => $e->getMessage(),
                'linha' => $e->getLine(),
                'arquivo' => $e->getFile()
            ], 500);
        }
    }

    /**
     * Filtrar dados detalhados agrupados por telefone - GestÃ£o ADM (telecom_historico_contas)
     */
    public function filtrarDadosProcessarDetalhadoADM(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            // NOTA: telecom_historico_contas NÃƒO tem campo 'pf' (posiÃ§Ã£o fatura)
            // Adaptar queries para nÃ£o usar joins com telecom_posicao_fatura
            $query = \DB::table('telecom_historico_contas as thc')
                ->join('telecom_contas as c', 'thc.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'thc.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->where('thc.ve', '1'); // Filtrar apenas registros com ve=1

            // Aplicar filtros ANTES do groupBy
            if ($request->filled('telefone')) {
                $query->where('thc.tel', 'like', '%' . $request->telefone . '%');
            }
            // Filtro por evento - deve filtrar por nome_evento correspondente ao secao
            if ($request->filled('evento')) {
                // Buscar eventos que tÃªm nome_evento correspondente ao termo digitado
                $query->whereIn('thc.secao', function($subQuery) use ($request) {
                    $subQuery->select('nome_evento')
                        ->from('telecom_tipo_eventos')
                        ->where('nome_evento', 'like', '%' . $request->evento . '%');
                });
            }
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $query->where('thc.id_conta', $request->conta);
            }
        if ($request->filled('vencimento_inicio')) {
            try {
                $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay();
                $query->whereDate('thc.data_vencimento', '>=', $dataInicio);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_inicio invÃ¡lido em filtrarDadosProcessarDetalhadoADM: ' . $request->vencimento_inicio);
            }
        }
        if ($request->filled('vencimento_fim')) {
            try {
                $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay();
                $query->whereDate('thc.data_vencimento', '<=', $dataFim);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_fim invÃ¡lido em filtrarDadosProcessarDetalhadoADM: ' . $request->vencimento_fim);
            }
        }
        if ($request->filled('vencimento')) {
            try {
                $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                $query->whereDate('thc.data_vencimento', '=', $dataUnica);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento invÃ¡lido em filtrarDadosProcessarDetalhadoADM: ' . $request->vencimento);
            }
        }
            
            // Filtro por tipo de totalizador (adaptado - sem pf)
            if ($request->filled('tipo_totalizador')) {
                if ($request->tipo_totalizador === 'contratado-gb') {
                    // Contratado GB: eventos com tipo = 'PACOTE' e que tenham gb
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'PACOTE')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'bonus-gb') {
                    // BÃ´nus GB: eventos com tipo = 'BONUS' e que tenham gb
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'BONUS')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'pctint-gb') {
                    // PCT INT GB: eventos com tipo = 'PCT INT' e que tenham gb
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'PCT INT')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'consumo-gb') {
                    // Consumo GB: registros com sub_secao contendo 'Dados'
                    $query->where(function($q){
                        $q->where('thc.sub_secao', 'like', '%Dados%')
                          ->orWhere('thc.sub_secao', 'like', '%dados%');
                    });
                }
            }
            
            // Como nÃ£o hÃ¡ campo pf, usar sub_secao como alternativa para nome_agrupador
            $query->selectRaw('
                    c.nome_conta,
                    thc.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    thc.secao,
                    GROUP_CONCAT(DISTINCT thc.sub_secao ORDER BY thc.sub_secao SEPARATOR " | ") as nome_agrupador,
                    SUM(CASE 
                        WHEN thc.valor IS NOT NULL AND thc.valor != "" 
                        THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as valor_operadora,
                    SUM(CASE 
                        WHEN thc.duracao_quantidade IS NOT NULL AND thc.duracao_quantidade != "" 
                        THEN CAST(REPLACE(thc.duracao_quantidade, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as quantidade,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN thc.valor IS NOT NULL AND thc.valor != "" THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN thc.valor_empresa IS NOT NULL AND thc.valor_empresa != "" THEN CAST(REPLACE(thc.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                        THEN thc.secao 
                        ELSE NULL 
                    END ORDER BY thc.secao SEPARATOR " | ") as secoes,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN thc.valor IS NOT NULL AND thc.valor != "" THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN thc.valor_empresa IS NOT NULL AND thc.valor_empresa != "" THEN CAST(REPLACE(thc.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0
                        THEN 
                            CASE 
                                WHEN thc.ve = 1 THEN "Sim"
                                WHEN thc.ve = 2 THEN "NÃ£o"
                                ELSE CAST(thc.ve AS CHAR)
                            END
                        ELSE NULL
                    END ORDER BY thc.ve SEPARATOR " | ") as ve
                ')
                ->groupBy('c.nome_conta', 'thc.tel', 'col.nome_colaborador', 'thc.secao')
                ->orderBy('c.nome_conta')
                ->orderBy('thc.tel')
                ->orderBy('thc.secao');

            $dados = $query->get();

            // Inicializar totais
            $totalContratadoReais = 0.0;
            $totalExcedenteReais = 0.0;
            $totalGBContratado = 0;
            $totalGBBonus = 0;
            $totalGBPctInt = 0;
            $totalGBConsumo = 0;
            $totalGBConsumoGB = 0;
            $totalDuracaoSegundos = 0;
            $totalDuracaoFormatada = '00:00:00';
            
            if ($dados->count() > 0) {
                $telefonesUnicos = $dados->pluck('telefone')->unique()->filter();
                
                if ($telefonesUnicos->count() > 0) {
                    // Como nÃ£o hÃ¡ campo pf em historico_contas, usar uma lÃ³gica simplificada
                    // Contratado R$: pode ser baseado em sub_secao ou outros critÃ©rios
                    // Por enquanto, vamos somar todos os valores para excedente (jÃ¡ que nÃ£o hÃ¡ pf)
                    $totalExcedenteReais = (float) (\DB::table('telecom_historico_contas as thc')
                        ->whereIn('thc.tel', $telefonesUnicos)
                        ->sum(\DB::raw("CASE 
                            WHEN thc.valor IS NOT NULL AND thc.valor != '' 
                            THEN CAST(REPLACE(thc.valor, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END")));

                    // GB Contratado
                    $eventosUnicos = \DB::table('telecom_historico_contas as thc')
                        ->join('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                        ->whereIn('thc.tel', $telefonesUnicos)
                        ->where('tte.tipo', 'PACOTE')
                        ->whereNotNull('tte.gb')
                        ->where('tte.gb', '!=', '')
                        ->select('thc.tel', 'thc.secao', 'tte.gb')
                        ->distinct()
                        ->get();
                    
                    foreach ($eventosUnicos as $evt) {
                        $totalGBContratado += (float)$evt->gb;
                    }

                    // GB BÃ´nus
                    $eventosBonus = \DB::table('telecom_historico_contas as thc')
                        ->join('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                        ->whereIn('thc.tel', $telefonesUnicos)
                        ->where('tte.tipo', 'BONUS')
                        ->whereNotNull('tte.gb')
                        ->where('tte.gb', '!=', '')
                        ->select('thc.tel', 'thc.secao', 'tte.gb')
                        ->distinct()
                        ->get();

                    foreach ($eventosBonus as $evt) {
                        $totalGBBonus += (float)$evt->gb;
                    }

                    // GB PCT INT
                    $eventosPctInt = \DB::table('telecom_historico_contas as thc')
                        ->join('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                        ->whereIn('thc.tel', $telefonesUnicos)
                        ->where('tte.tipo', 'PCT INT')
                        ->whereNotNull('tte.gb')
                        ->where('tte.gb', '!=', '')
                        ->select('thc.tel', 'thc.secao', 'tte.gb')
                        ->distinct()
                        ->get();

                    foreach ($eventosPctInt as $evt) {
                        $totalGBPctInt += (float)$evt->gb;
                    }

                    // Consumo MB - usando sub_secao como critÃ©rio
                    $totalGBConsumo = (float) (\DB::table('telecom_historico_contas as thc')
                        ->whereIn('thc.tel', $telefonesUnicos)
                        ->where(function($q){
                            $q->where('thc.sub_secao', 'like', '%Dados%')
                              ->orWhere('thc.sub_secao', 'like', '%dados%');
                        })
                        ->sum(\DB::raw("CASE 
                            WHEN thc.duracao_quantidade IS NOT NULL AND thc.duracao_quantidade != '' 
                            THEN CAST(REPLACE(thc.duracao_quantidade, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END")));
                    
                    $totalGBConsumoGB = $totalGBConsumo > 0 ? ($totalGBConsumo / 1024) : 0;

                    // DuraÃ§Ã£o - usando sub_secao
                    $registrosDuracao = \DB::table('telecom_historico_contas as thc')
                        ->whereIn('thc.tel', $telefonesUnicos)
                        ->where(function($q){
                            $q->where('thc.sub_secao', 'like', '%VDI%')
                              ->orWhere('thc.sub_secao', 'like', '%Voz%')
                              ->orWhere('thc.sub_secao', 'like', '%vdi%')
                              ->orWhere('thc.sub_secao', 'like', '%voz%');
                        })
                        ->whereNotNull('thc.duracao_quantidade')
                        ->where('thc.duracao_quantidade', '!=', '')
                        ->select('thc.duracao_quantidade')
                        ->get();
                    
                    foreach ($registrosDuracao as $reg) {
                        $duracao = trim($reg->duracao_quantidade);
                        if (preg_match('/^(\d{1,2}):(\d{1,2}):(\d{1,2})$/', $duracao, $matches)) {
                            $horas = (int)$matches[1];
                            $minutos = (int)$matches[2];
                            $segundos = (int)$matches[3];
                            $totalDuracaoSegundos += ($horas * 3600) + ($minutos * 60) + $segundos;
                        }
                    }
                    
                    if ($totalDuracaoSegundos > 0) {
                        $horas = floor($totalDuracaoSegundos / 3600);
                        $minutos = floor(($totalDuracaoSegundos % 3600) / 60);
                        $segundos = $totalDuracaoSegundos % 60;
                        $totalDuracaoFormatada = sprintf('%02d:%02d:%02d', $horas, $minutos, $segundos);
                    }
                }
            }
            
            \Log::info('Dados ADM filtrados com sucesso: ' . $dados->count() . ' registros');
            
            return response()->json([
                'success' => true, 
                'dados' => $dados,
                'total_contratado_reais' => $totalContratadoReais,
                'total_excedente_reais' => $totalExcedenteReais,
                'total_gb_contratado' => $totalGBContratado,
                'total_gb_bonus' => $totalGBBonus,
                'total_gb_pct_int' => $totalGBPctInt,
                'total_gb_consumo' => $totalGBConsumo,
                'total_gb_consumo_gb' => $totalGBConsumoGB,
                'total_duracao' => $totalDuracaoFormatada
            ]);
        } catch (\Exception $e) {
            $erroCompleto = 'Erro: ' . $e->getMessage() . 
                           ' | Linha: ' . $e->getLine() . 
                           ' | Arquivo: ' . $e->getFile();
            
            \Log::error('Erro ao filtrar dados ADM: ' . $erroCompleto);
            \Log::error('Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false, 
                'message' => $erroCompleto
            ], 500);
        }
    }

    /**
     * Salvar ediÃ§Ã£o de registros do sub processar
     */
    public function salvarEdicaoRegistros(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            \Log::info('Salvando ediÃ§Ã£o de registros...', $request->all());
            
            $nomeConta = $request->input('nome_conta');
            $telefone = $request->input('telefone');
            $ve = $request->input('ve');
            $valorOperadora = $request->input('valor_operadora');
            $valorEmpresa = $request->input('valor_empresa');
            
            if (!$nomeConta || !$telefone) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nome da conta e telefone sÃ£o obrigatÃ³rios.'
                ], 400);
            }
            
            // Buscar ID da conta
            $conta = \DB::table('telecom_contas')->where('nome_conta', $nomeConta)->first();
            
            if (!$conta) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conta nÃ£o encontrada.'
                ], 404);
            }
            
            // Contar quantos registros existem para essa conta/telefone
            $totalRegistros = \DB::table('telecom_tratar_importacao')
                ->where('id_conta', $conta->id)
                ->where('tel', $telefone)
                ->count();
            
            if ($totalRegistros == 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum registro encontrado para atualizar.'
                ], 404);
            }
            
            // Distribuir o valor total igualmente entre os registros
            $valorPorRegistro = floatval($valorOperadora) / $totalRegistros;
            $valorEmpresaPorRegistro = floatval($valorEmpresa) / $totalRegistros;
            
            // Atualizar todos os registros usando update com valores diretos
            $quantidadeAtualizada = \DB::table('telecom_tratar_importacao')
                ->where('id_conta', $conta->id)
                ->where('tel', $telefone)
                ->update([
                    'valor' => $valorPorRegistro,
                    'valor_empresa' => $valorEmpresaPorRegistro,
                    've' => $ve,
                    'updated_at' => now()
                ]);
            
            \Log::info('Registros atualizados: ' . $quantidadeAtualizada);
            
            return response()->json([
                'success' => true,
                'message' => 'Registros atualizados com sucesso!',
                'quantidade_atualizada' => $quantidadeAtualizada
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao salvar ediÃ§Ã£o de registros: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar ediÃ§Ã£o: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Processar planos contratados usando a mesma regra do ImportacaoController
     */
    /**
     * Copia VE/PF do cadastro de eventos e zera valor_empresa
     * dos eventos que não devem ser visualizados (ve diferente de 1).
     * Linhas de plano (tipo_processamento = 1) permanecem.
     *
     * @return array{ve_atualizados:int, valor_empresa_zerados:int}
     */
    private function zerarValorEmpresaEventosNaoVisualizados(array $filtros = []): array
    {
        $query = DB::table('telecom_tratar_importacao as tti')
            ->join('telecom_tipo_evento as tte', 'tti.secao', '=', 'tte.nome_evento')
            ->where(function ($q) {
                $q->whereNull('tti.tipo_processamento')
                    ->orWhere('tti.tipo_processamento', '<>', 1);
            });

        if (!empty($filtros['id_empresa'])) {
            $query->where('tti.id_empresa', $filtros['id_empresa']);
        }
        if (!empty($filtros['telefone'])) {
            $query->where('tti.tel', 'like', '%' . $filtros['telefone'] . '%');
        }
        if (!empty($filtros['conta'])) {
            $query->where('tti.id_conta', $filtros['conta']);
        }
        if (!empty($filtros['vencimento'])) {
            $query->whereDate('tti.data_vencimento', substr((string) $filtros['vencimento'], 0, 10));
        }
        if (!empty($filtros['colaborador']) || !empty($filtros['cc1'])) {
            $query->join('telecom_telefones as t_ve', 't_ve.numero_telefone', '=', 'tti.tel');
            if (!empty($filtros['colaborador'])) {
                $query->where('t_ve.id_colaborador', $filtros['colaborador']);
            }
            if (!empty($filtros['cc1'])) {
                $query->where('t_ve.id_cc1', $filtros['cc1']);
            }
        }

        $zerados = (clone $query)
            ->whereRaw("CAST(tte.ve AS CHAR) <> '1'")
            ->distinct()
            ->count('tti.id');

        $atualizados = $query->update([
            'tti.ve' => DB::raw('CAST(tte.ve AS CHAR)'),
            'tti.pf' => DB::raw('COALESCE(tte.pf, tti.pf)'),
            'tti.valor_empresa' => DB::raw("CASE WHEN CAST(tte.ve AS CHAR) = '1' THEN tti.valor_empresa ELSE 0 END"),
            'tti.updated_at' => now(),
        ]);

        return [
            've_atualizados' => (int) $atualizados,
            'valor_empresa_zerados' => (int) $zerados,
        ];
    }

    public function processarPlanosContratados(Request $request)
    {
        $this->clearOutputBuffer();

        try {
            @set_time_limit(0);
            @ini_set('max_execution_time', '0');
            @ini_set('memory_limit', '1024M');

            \Log::info('Iniciando processamento de planos contratados (em Reais)', $request->all());

            $telefone = $request->filled('telefone') ? trim((string) $request->input('telefone')) : null;
            $colaborador = $request->filled('colaborador') ? $request->input('colaborador') : null;
            $conta = $request->filled('conta') ? $request->input('conta') : null;
            $cc1 = $request->filled('cc1') ? $request->input('cc1') : null;
            $vencimento = $request->filled('vencimento') ? $request->input('vencimento') : null;
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            // ETAPA 1: Remover planos já processados (tipo_processamento = 1) no escopo filtrado
            $temFiltroRemocao = $telefone || $colaborador || $conta || $cc1 || $vencimento || $empresaIdUsuario;

            if (!$temFiltroRemocao) {
                $quantidadeRemovida = DB::table('telecom_tratar_importacao')
                    ->where('tipo_processamento', 1)
                    ->delete();
            } else {
                $queryRemover = DB::table('telecom_tratar_importacao as tti')
                    ->where('tti.tipo_processamento', 1);

                if ($empresaIdUsuario) {
                    $queryRemover->where('tti.id_empresa', $empresaIdUsuario);
                }
                if ($telefone) {
                    $queryRemover->where('tti.tel', 'like', '%' . $telefone . '%');
                }
                if ($conta) {
                    $queryRemover->where('tti.id_conta', $conta);
                }
                if ($vencimento) {
                    $queryRemover->whereDate('tti.data_vencimento', $vencimento);
                }
                if ($colaborador || $cc1) {
                    $queryRemover->join('telecom_telefones as t_rem', 't_rem.numero_telefone', '=', 'tti.tel');
                    if ($colaborador) {
                        $queryRemover->where('t_rem.id_colaborador', $colaborador);
                    }
                    if ($cc1) {
                        $queryRemover->where('t_rem.id_cc1', $cc1);
                    }
                }

                $idsRemover = $queryRemover->pluck('tti.id');
                $quantidadeRemovida = $idsRemover->isEmpty()
                    ? 0
                    : DB::table('telecom_tratar_importacao')->whereIn('id', $idsRemover)->delete();
            }

            \Log::info('ETAPA 1 concluída - Registros removidos: ' . $quantidadeRemovida);

            // ETAPA 2: Montar combinações reais do tratamento (tel + vencimento + conta)
            // somente para telefones que têm plano cadastrado
            $eventoPorPlano = DB::table('telecom_tipo_evento')
                ->select('id_plano', DB::raw('MIN(id) as id_evento'))
                ->whereNotNull('id_plano')
                ->groupBy('id_plano');

            $queryBuilder = DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_telefones as t', 't.numero_telefone', '=', 'tti.tel')
                ->join('telecom_planos as p', 'p.id', '=', 't.id_plano')
                ->leftJoinSub($eventoPorPlano, 'ep', function ($join) {
                    $join->on('ep.id_plano', '=', 'p.id');
                })
                ->leftJoin('telecom_tipo_evento as e', 'e.id', '=', 'ep.id_evento')
                ->whereNotNull('t.id_plano')
                ->whereNotNull('tti.id_empresa')
                ->whereNotNull('tti.id_operadora')
                ->whereNotNull('tti.id_conta')
                ->whereNotNull('tti.data_vencimento');

            if ($empresaIdUsuario) {
                $queryBuilder->where('tti.id_empresa', $empresaIdUsuario);
            }
            if ($telefone) {
                $queryBuilder->where('tti.tel', 'like', '%' . $telefone . '%');
            }
            if ($colaborador) {
                $queryBuilder->where('t.id_colaborador', $colaborador);
            }
            if ($conta) {
                $queryBuilder->where('tti.id_conta', $conta);
            }
            if ($cc1) {
                $queryBuilder->where('t.id_cc1', $cc1);
            }
            if ($vencimento) {
                $queryBuilder->whereDate('tti.data_vencimento', $vencimento);
            }

            $registros = $queryBuilder
                ->select(
                    'tti.tel as numero_telefone',
                    'tti.id_empresa',
                    'tti.id_operadora',
                    'tti.id_conta',
                    'tti.data_vencimento',
                    'p.nome_plano',
                    'p.valor as valor_plano',
                    'e.nome_evento',
                    'e.ve',
                    'e.pf'
                )
                ->distinct()
                ->get();

            \Log::info('ETAPA 2 - Combinações encontradas para inserção: ' . $registros->count());

            $quantidadeInserida = 0;
            $quantidadeVeAtualizada = 0;
            $quantidadeValorEmpresaAtualizada = 0;

            if ($registros->count() > 0) {
                $user = auth()->user();
                $loginUsuario = 'Sistema';
                if ($user) {
                    $loginUsuario = $user->email
                        ?? $user->login
                        ?? $user->name
                        ?? (string) ($user->id ?? 'Sistema');
                }

                $dadosParaInserir = [];
                foreach ($registros as $registro) {
                    $idEmpresa = $registro->id_empresa ?? null;
                    $idOperadora = $registro->id_operadora ?? null;
                    $idConta = $registro->id_conta ?? null;
                    $dataVencimento = $registro->data_vencimento ?? null;

                    if (!$idEmpresa || !$idOperadora || !$idConta || !$dataVencimento) {
                        continue;
                    }

                    $valorPlano = (float) ($registro->valor_plano ?? 0);

                    $secao = $registro->nome_evento ?: ($registro->nome_plano ?: 'Plano Contratado');
                    $ve = ($registro->ve !== null && $registro->ve !== '') ? (string) $registro->ve : '1';

                    $dadosParaInserir[] = [
                        'tel' => $registro->numero_telefone,
                        'secao' => $secao,
                        'valor' => 0.00,
                        'valor_empresa' => $valorPlano,
                        'sub_secao' => 'Franquia',
                        'tipo_processamento' => 1,
                        'tipo_importacao' => 1,
                        'descricao' => 'Plano Contratado: ' . ($registro->nome_plano ?? $secao),
                        've' => $ve,
                        'pf' => $registro->pf,
                        'id_empresa' => $idEmpresa,
                        'id_operadora' => $idOperadora,
                        'id_conta' => $idConta,
                        'data_vencimento' => $dataVencimento,
                        'login_usuario' => $loginUsuario,
                        'login_alteracao' => $loginUsuario,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($dadosParaInserir)) {
                    foreach (array_chunk($dadosParaInserir, 200) as $lote) {
                        DB::table('telecom_tratar_importacao')->insert($lote);
                        $quantidadeInserida += count($lote);
                    }
                }

                \Log::info('ETAPA 2 concluída - Registros inseridos: ' . $quantidadeInserida);
            }

            $ajusteVe = $this->zerarValorEmpresaEventosNaoVisualizados([
                'telefone' => $telefone,
                'colaborador' => $colaborador,
                'conta' => $conta,
                'cc1' => $cc1,
                'vencimento' => $vencimento,
                'id_empresa' => $empresaIdUsuario,
            ]);
            $quantidadeVeAtualizada = $ajusteVe['ve_atualizados'];
            $quantidadeValorEmpresaAtualizada = $ajusteVe['valor_empresa_zerados'];

            \Log::info('ETAPA 3/4 concluídas', [
                've_atualizados' => $quantidadeVeAtualizada,
                'valor_empresa_zerados' => $quantidadeValorEmpresaAtualizada,
            ]);

            TelecomResumoAgrupadoService::atualizar(TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO);

            $mensagem = "Processamento em Reais concluído com sucesso!\n\n";
            $mensagem .= "Registros removidos (tipo_processamento=1): {$quantidadeRemovida}\n";
            $mensagem .= "Registros inseridos: {$quantidadeInserida}\n";
            $mensagem .= "Registros com VE atualizado: {$quantidadeVeAtualizada}\n";
            $mensagem .= "Registros com valor_empresa zerado (evento não visualizado): {$quantidadeValorEmpresaAtualizada}\n";

            return response()->json([
                'success' => true,
                'message' => $mensagem,
                'quantidade_removida' => $quantidadeRemovida,
                'quantidade_inserida' => $quantidadeInserida,
                'quantidade_ve_atualizada' => $quantidadeVeAtualizada,
                'quantidade_valor_empresa_atualizada' => $quantidadeValorEmpresaAtualizada,
                'etapa' => 'completa',
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao processar planos contratados: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao processar planos contratados: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Aplicar aumento de 1% sobre o campo valor e salvar em valor_empresa
     */
    public function processarPlanosPercentual(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            set_time_limit(600);
            ini_set('max_execution_time', 600);
            
            \Log::info('ðŸ”„ Iniciando processamento percentual', $request->all());
            
            // Construir query base
            $query = \DB::table('telecom_tratar_importacao as tti');
            
            // Se tiver filtro de colaborador, precisa fazer join com telecom_telefones
            if ($request->filled('colaborador')) {
                $query->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                      ->where('t.id_colaborador', $request->colaborador);
            }
            
            // Aplicar filtro de telefone se fornecido
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            
            // Contar registros que serÃ£o atualizados
            $totalRegistros = $query->count();
            
            \Log::info('ðŸ“Š Total de registros encontrados: ' . $totalRegistros);
            
            if ($totalRegistros == 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum registro encontrado com os filtros aplicados.'
                ]);
            }
            
            // Aplicar 1% sobre o campo valor e salvar em valor_empresa
            // valor_empresa = valor + (valor * 0.01) = valor * 1.01
            
            // Se tiver filtros, usar subquery para pegar os IDs
            if ($request->filled('telefone') || $request->filled('colaborador')) {
                $subQuery = \DB::table('telecom_tratar_importacao as tti_sub');
                
                if ($request->filled('colaborador')) {
                    $subQuery->leftJoin('telecom_telefones as t_sub', 'tti_sub.tel', '=', 't_sub.numero_telefone')
                             ->where('t_sub.id_colaborador', $request->colaborador);
                }
                
                if ($request->filled('telefone')) {
                    $subQuery->where('tti_sub.tel', 'like', '%' . $request->telefone . '%');
                }
                
                $idsParaAtualizar = $subQuery->pluck('tti_sub.id');
                
                \Log::info('ðŸ“‹ IDs para atualizar (com filtros): ' . $idsParaAtualizar->count());
                
                $registrosAtualizados = \DB::table('telecom_tratar_importacao')
                    ->whereIn('id', $idsParaAtualizar)
                    ->update([
                        'valor_empresa' => \DB::raw('CAST(REPLACE(valor, ",", ".") AS DECIMAL(10,2)) * 1.01'),
                        'tipo_processamento' => 2 // Marcar como processamento percentual
                    ]);
            } else {
                // Sem filtros, atualizar tudo
                \Log::info('ðŸ“‹ Atualizando TODOS os registros (sem filtros)');
                
                $registrosAtualizados = \DB::table('telecom_tratar_importacao')
                    ->update([
                        'valor_empresa' => \DB::raw('CAST(REPLACE(valor, ",", ".") AS DECIMAL(10,2)) * 1.01'),
                        'tipo_processamento' => 2 // Marcar como processamento percentual
                    ]);
            }
            
            \Log::info('âœ… Processamento percentual concluÃ­do', [
                'total_registros' => $totalRegistros,
                'registros_atualizados' => $registrosAtualizados
            ]);
            
            // Atualizar campos ve e pf com base na correspondÃªncia entre secao e nome_evento
            \Log::info('ðŸ”„ Iniciando atualizaÃ§Ã£o de ve e pf baseado em tipo_evento');
            
            // Se tiver filtros, usar subquery para atualizar apenas os registros filtrados
            if ($request->filled('telefone') || $request->filled('colaborador')) {
                $subQueryVePf = \DB::table('telecom_tratar_importacao as tti_sub')
                    ->join('telecom_tipo_evento as te', 'tti_sub.secao', '=', 'te.nome_evento');
                
                if ($request->filled('colaborador')) {
                    $subQueryVePf->leftJoin('telecom_telefones as t_sub', 'tti_sub.tel', '=', 't_sub.numero_telefone')
                                 ->where('t_sub.id_colaborador', $request->colaborador);
                }
                
                if ($request->filled('telefone')) {
                    $subQueryVePf->where('tti_sub.tel', 'like', '%' . $request->telefone . '%');
                }
                
                $idsVePf = $subQueryVePf->pluck('tti_sub.id');
                
                $registrosVePfAtualizados = \DB::statement("
                    UPDATE telecom_tratar_importacao AS tti
                    INNER JOIN telecom_tipo_evento AS te ON tti.secao = te.nome_evento
                    SET tti.ve = te.ve, tti.pf = te.pf
                    WHERE tti.id IN (" . $idsVePf->implode(',') . ")
                ");
            } else {
                // Sem filtros, atualizar todos
                $registrosVePfAtualizados = \DB::affectingStatement("
                    UPDATE telecom_tratar_importacao AS tti
                    INNER JOIN telecom_tipo_evento AS te ON tti.secao = te.nome_evento
                    SET tti.ve = te.ve, tti.pf = te.pf
                ");
            }
            
            \Log::info('Atualização de ve e pf concluída', [
                'registros_ve_pf_atualizados' => $registrosVePfAtualizados
            ]);

            TelecomResumoAgrupadoService::atualizar(TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO);

            $nomeColaborador = null;
            if ($request->filled('colaborador')) {
                $nomeColaborador = DB::table('telecom_colaboradores')
                    ->where('id', $request->colaborador)
                    ->value('nome_colaborador');
            }

            $mensagem = "Processamento percentual concluído com sucesso!\n\n";
            $mensagem .= "Registros atualizados com 1% aplicado: {$registrosAtualizados}\n";
            $mensagem .= "Registros com ve e pf atualizados: {$registrosVePfAtualizados}\n";

            return response()->json([
                'success' => true,
                'message' => $mensagem,
                'total_registros' => $totalRegistros,
                'registros_atualizados' => $registrosAtualizados,
                'registros_ve_pf_atualizados' => $registrosVePfAtualizados,
                'filtros_aplicados' => ($request->filled('telefone') || $request->filled('colaborador')),
                'filtro_telefone' => $request->telefone,
                'filtro_colaborador' => $request->colaborador,
                'nome_colaborador' => $nomeColaborador
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao processar percentual: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao processar percentual: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Processar revisÃ£o de conta - atualiza secao, ve e pf com base em telecom_tipo_evento
     */
    public function processarRevisarConta(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            set_time_limit(600);
            ini_set('max_execution_time', 600);
            
            \Log::info('ðŸ”„ Iniciando revisÃ£o de conta', $request->all());
            
            // Construir query base para identificar registros a atualizar
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_tipo_evento as tte', 'tti.secao', '=', 'tte.nome_evento');
            
            // Se tiver filtro de colaborador, precisa fazer join com telecom_telefones
            if ($request->filled('colaborador')) {
                $query->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                      ->where('t.id_colaborador', $request->colaborador);
            }
            
            // Aplicar filtro de telefone se fornecido
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            
            // Contar registros que serÃ£o atualizados
            $totalRegistros = $query->count('tti.id');
            
            \Log::info('ðŸ“Š Total de registros encontrados para revisÃ£o: ' . $totalRegistros);
            
            if ($totalRegistros == 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum registro encontrado com os filtros aplicados ou nenhuma correspondÃªncia entre secao e nome_evento.'
                ]);
            }
            
            // Se tiver filtros, usar subquery para atualizar apenas os registros filtrados
            if ($request->filled('telefone') || $request->filled('colaborador')) {
                // Construir subquery para pegar IDs
                $subQuery = \DB::table('telecom_tratar_importacao as tti_sub')
                    ->join('telecom_tipo_evento as tte_sub', 'tti_sub.secao', '=', 'tte_sub.nome_evento')
                    ->select('tti_sub.id');
                
                if ($request->filled('colaborador')) {
                    $subQuery->leftJoin('telecom_telefones as t_sub', 'tti_sub.tel', '=', 't_sub.numero_telefone')
                             ->where('t_sub.id_colaborador', $request->colaborador);
                }
                
                if ($request->filled('telefone')) {
                    $subQuery->where('tti_sub.tel', 'like', '%' . $request->telefone . '%');
                }
                
                $idsParaAtualizar = $subQuery->pluck('tti_sub.id');
                
                \Log::info('ðŸ“‹ IDs para atualizar (com filtros): ' . $idsParaAtualizar->count());
                
                if ($idsParaAtualizar->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nenhum registro encontrado com os filtros aplicados.'
                    ]);
                }
                
                // Atualizar usando SQL direto para garantir correÃ§Ã£o de todos os campos
                $idsString = $idsParaAtualizar->implode(',');
                $sql = "
                    UPDATE telecom_tratar_importacao AS tti
                    INNER JOIN telecom_tipo_evento AS tte ON tti.secao = tte.nome_evento
                    SET 
                        tti.secao = tte.nome_evento,
                        tti.ve = tte.ve,
                        tti.pf = tte.pf,
                        tti.updated_at = NOW()
                    WHERE tti.id IN (" . $idsString . ")
                ";
                
                \DB::statement($sql);
                
                $quantidadeAtualizada = count($idsParaAtualizar);
            } else {
                // Sem filtros, atualizar tudo
                \Log::info('ðŸ“‹ Atualizando TODOS os registros (sem filtros)');
                
                $sql = "
                    UPDATE telecom_tratar_importacao AS tti
                    INNER JOIN telecom_tipo_evento AS tte ON tti.secao = tte.nome_evento
                    SET 
                        tti.secao = tte.nome_evento,
                        tti.ve = tte.ve,
                        tti.pf = tte.pf,
                        tti.updated_at = NOW()
                ";
                
                \DB::statement($sql);
                
                $quantidadeAtualizada = $totalRegistros;
            }
            
            \Log::info('Revisão de conta concluída', [
                'total_registros' => $totalRegistros,
                'quantidade_atualizada' => $quantidadeAtualizada
            ]);

            TelecomResumoAgrupadoService::atualizar(TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO);

            return response()->json([
                'success' => true,
                'message' => 'Revisão de conta concluída com sucesso.',
                'quantidade_atualizada' => $quantidadeAtualizada
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao revisar conta: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao revisar conta: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remover processamento - executa operaÃ§Ãµes na ordem correta
     */
    public function removerProcessamento(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            // Aumentar limite de tempo de execuÃ§Ã£o para 10 minutos (600 segundos)
            set_time_limit(600);
            ini_set('max_execution_time', 600);
            
            // Capturar filtros
            $telefone = $request->input('telefone');
            $colaborador = $request->input('colaborador');
            
            \Log::info('ðŸ—‘ï¸ INICIANDO REMOÃ‡ÃƒO DE PROCESSAMENTO...');
            \Log::info('ðŸ” FILTROS - Telefone: ' . ($telefone ?? 'NENHUM') . ' | Colaborador: ' . ($colaborador ?? 'NENHUM'));
            
            // Construir query base para contar antes
            $queryContagem = \DB::table('telecom_tratar_importacao as tti');
            
            // Aplicar filtros se existirem
            if ($telefone) {
                $queryContagem->where('tti.tel', 'like', '%' . $telefone . '%');
            }
            if ($colaborador) {
                $queryContagem->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                              ->where('t.id_colaborador', $colaborador);
            }
            
            // Contar registros antes (com filtros aplicados)
            $totalAntes = (clone $queryContagem)->count();
            $comTipo1 = (clone $queryContagem)->where('tti.tipo_processamento', 1)->count();
            $comTipo2 = (clone $queryContagem)->where('tti.tipo_processamento', 2)->count();
            $semTipo = (clone $queryContagem)->whereNull('tti.tipo_processamento')->count();
            
            \Log::info('ðŸ“Š ANTES (com filtros) - Total: ' . $totalAntes . ' | Tipo 1: ' . $comTipo1 . ' | Tipo 2: ' . $comTipo2 . ' | NULL: ' . $semTipo);
            
            // ETAPA 1: Excluir registros com tipo_processamento = 1 (com filtros)
            if ($telefone || $colaborador) {
                // Com filtros: usar subquery para pegar IDs
                $subQueryExcluir = \DB::table('telecom_tratar_importacao as tti')
                    ->where('tti.tipo_processamento', 1);
                
                if ($telefone) {
                    $subQueryExcluir->where('tti.tel', 'like', '%' . $telefone . '%');
                }
                if ($colaborador) {
                    $subQueryExcluir->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                                    ->where('t.id_colaborador', $colaborador);
                }
                
                $idsParaExcluir = $subQueryExcluir->pluck('tti.id');
                
                if ($idsParaExcluir->isEmpty()) {
                    $quantidadeExcluida = 0;
                } else {
                    $quantidadeExcluida = \DB::table('telecom_tratar_importacao')
                        ->whereIn('id', $idsParaExcluir)
                        ->delete();
                }
            } else {
                // Sem filtros: excluir diretamente
                $quantidadeExcluida = \DB::table('telecom_tratar_importacao')
                    ->where('tipo_processamento', 1)
                    ->delete();
            }
            
            \Log::info('âœ… ETAPA 1 - Registros EXCLUÃDOS (tipo_processamento = 1 com filtros): ' . $quantidadeExcluida);
            
            // ETAPA 2: Atualizar registros restantes - valor_empresa = valor (com filtros)
            $queryAtualizar = \DB::table('telecom_tratar_importacao as tti');
            
            // Aplicar filtros para atualizaÃ§Ã£o
            if ($telefone || $colaborador) {
                // Se hÃ¡ filtros, usar subquery
                $subQuery = \DB::table('telecom_tratar_importacao as tti2');
                
                if ($telefone) {
                    $subQuery->where('tti2.tel', 'like', '%' . $telefone . '%');
                }
                if ($colaborador) {
                    $subQuery->leftJoin('telecom_telefones as t2', 'tti2.tel', '=', 't2.numero_telefone')
                             ->where('t2.id_colaborador', $colaborador);
                }
                
                $idsParaAtualizar = $subQuery->pluck('tti2.id');
                
                if ($idsParaAtualizar->isEmpty()) {
                    $affectedRows = 0;
                } else {
                    $affectedRows = \DB::table('telecom_tratar_importacao')
                        ->whereIn('id', $idsParaAtualizar)
                        ->update([
                            'valor_empresa' => \DB::raw('valor'),
                            'updated_at' => \DB::raw('NOW()')
                        ]);
                }
            } else {
                // Sem filtros, atualizar todos
                $affectedRows = \DB::table('telecom_tratar_importacao')
                    ->update([
                        'valor_empresa' => \DB::raw('valor'),
                        'updated_at' => \DB::raw('NOW()')
                    ]);
            }
            
            \Log::info('âœ… ETAPA 2 - Registros ATUALIZADOS (valor_empresa = valor com filtros): ' . $affectedRows);
            
            // ETAPA 3: Limpar campo tipo_processamento (setar como NULL) nos registros afetados
            if ($telefone || $colaborador) {
                // Com filtros: limpar apenas registros filtrados
                $subQueryLimpar = \DB::table('telecom_tratar_importacao as tti2');
                
                if ($telefone) {
                    $subQueryLimpar->where('tti2.tel', 'like', '%' . $telefone . '%');
                }
                if ($colaborador) {
                    $subQueryLimpar->leftJoin('telecom_telefones as t2', 'tti2.tel', '=', 't2.numero_telefone')
                                   ->where('t2.id_colaborador', $colaborador);
                }
                
                $idsParaLimpar = $subQueryLimpar->pluck('tti2.id');
                
                if ($idsParaLimpar->isEmpty()) {
                    $quantidadeLimpa = 0;
                } else {
                    $quantidadeLimpa = \DB::table('telecom_tratar_importacao')
                        ->whereIn('id', $idsParaLimpar)
                        ->update(['tipo_processamento' => null]);
                }
            } else {
                // Sem filtros: limpar todos
                $quantidadeLimpa = \DB::table('telecom_tratar_importacao')
                    ->update(['tipo_processamento' => null]);
            }
            
            \Log::info('âœ… ETAPA 3 - Campo tipo_processamento LIMPO (NULL): ' . $quantidadeLimpa);

            TelecomResumoAgrupadoService::atualizar(TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO);
            
            // Verificar quantos registros existem agora
            $totalDepois = \DB::table('telecom_tratar_importacao')->count();
            \Log::info('ðŸ“Š DEPOIS - Total de registros na tabela: ' . $totalDepois);
            
            // Verificar quantos registros tÃªm valor_empresa = valor (apenas nos filtrados)
            $queryConfirmacao = \DB::table('telecom_tratar_importacao as tti')
                ->whereRaw('tti.valor_empresa = tti.valor');
            
            if ($telefone) {
                $queryConfirmacao->where('tti.tel', 'like', '%' . $telefone . '%');
            }
            if ($colaborador) {
                $queryConfirmacao->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                                 ->where('t.id_colaborador', $colaborador);
            }
            
            $registrosConfirmados = $queryConfirmacao->count();
            \Log::info('âœ… Registros confirmados com valor_empresa = valor (com filtros): ' . $registrosConfirmados);
            
            // Buscar nome do colaborador se filtro aplicado
            $nomeColaborador = null;
            if ($colaborador) {
                $nomeColaborador = \DB::table('telecom_colaboradores')
                    ->where('id', $colaborador)
                    ->value('nome_colaborador');
            }
            
            // Construir mensagem detalhada
            $mensagemFiltros = '';
            $detalheFiltros = '';
            
            if ($telefone || $colaborador) {
                $mensagemFiltros = ' com filtros aplicados';
                $detalheFiltros = "\n\nFILTROS APLICADOS:\n";
                
                if ($telefone && $colaborador) {
                    $detalheFiltros .= "â€¢ Telefone: " . $telefone . "\n";
                    $detalheFiltros .= "â€¢ Colaborador: " . $nomeColaborador;
                } elseif ($telefone) {
                    $detalheFiltros .= "â€¢ Apenas telefone: " . $telefone;
                } elseif ($colaborador) {
                    $detalheFiltros .= "â€¢ Apenas colaborador: " . $nomeColaborador;
                }
            } else {
                $mensagemFiltros = ' em TODOS os registros';
                $detalheFiltros = "\n\nFILTRO: Nenhum (aplicado em TODOS os registros)";
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Processamento removido com sucesso' . $mensagemFiltros . '! ' . 
                            ($quantidadeExcluida > 0 ? $quantidadeExcluida . ' registro(s) com tipo 1 excluÃ­do(s). ' : '') .
                            $affectedRows . ' registro(s) atualizados (valor_empresa = valor). ' .
                            $quantidadeLimpa . ' registro(s) com tipo_processamento limpo.',
                'quantidade_excluida' => $quantidadeExcluida,
                'quantidade_atualizada' => $affectedRows,
                'quantidade_limpa' => $quantidadeLimpa,
                'total_registros' => $totalDepois,
                'registros_confirmados' => $registrosConfirmados,
                'filtros_aplicados' => ($telefone || $colaborador) ? true : false,
                'filtro_telefone' => $telefone,
                'filtro_colaborador' => $colaborador,
                'nome_colaborador' => $nomeColaborador,
                'detalhe_filtros' => $detalheFiltros
            ]);
            
        } catch (\Exception $e) {
            \Log::error('âŒ Erro ao remover processamento: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao remover processamento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Filtrar dados para exibir planos inseridos (agrupados por telefone)
     */
    public function filtrarPlanosInseridos(Request $request)
    {
        $this->clearOutputBuffer();
        
        try {
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as c', 't.id_colaborador', '=', 'c.id')
                ->leftJoin('telecom_planos as p', 't.id_plano', '=', 'p.id')
                ->selectRaw('
                    tti.tel as telefone,
                    COALESCE(c.nome_colaborador, "NÃ£o informado") as nome_colaborador,
                    COALESCE(p.nome_plano, tti.secao, "NÃ£o informado") as nome_plano,
                    tti.valor_empresa
                ')
                ->where('tti.tipo_processamento', '1');

            // Aplicar filtros se fornecidos
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('operadora')) {
                $query->where('tti.id_operadora', $request->operadora);
            }
        if ($request->filled('vencimento_inicio')) {
            try {
                $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay();
                $query->whereDate('tti.data_vencimento', '>=', $dataInicio);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_inicio invÃ¡lido em templateRelatorioFechamento: ' . $request->vencimento_inicio);
            }
        }
        if ($request->filled('vencimento_fim')) {
            try {
                $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay();
                $query->whereDate('tti.data_vencimento', '<=', $dataFim);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento_fim invÃ¡lido em templateRelatorioFechamento: ' . $request->vencimento_fim);
            }
        }
        if ($request->filled('vencimento')) {
            try {
                $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                $query->whereDate('tti.data_vencimento', '=', $dataUnica);
            } catch (\Exception $e) {
                \Log::warning('Filtro vencimento invÃ¡lido em templateRelatorioFechamento: ' . $request->vencimento);
            }
        }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }

            $query->orderBy('tti.tel');
            $dados = $query->get();
            
            \Log::info('Planos inseridos encontrados: ' . $dados->count());

            return response()->json(['success' => true, 'dados' => $dados]);
        } catch (\Exception $e) {
            \Log::error('Erro ao filtrar planos inseridos: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao filtrar planos inseridos.'], 500);
        }
    }

    /**
     * Filtrar dados para exibir conta resumida (campos atuais)
     */
    public function filtrarContaResumida(Request $request)
    {
        try {
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_operadoras as o', 'tti.id_operadora', '=', 'o.id')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->where('tti.ve', '1') // Filtrar apenas registros com ve=1
                ->selectRaw('
                    o.nome_operadora,
                    c.nome_conta,
                    COUNT(DISTINCT tti.tel) as qtd_telefones,
                    SUM(CAST(tti.valor AS DECIMAL(10,2))) as valor_operadora,
                    SUM(CAST(tti.valor_empresa AS DECIMAL(10,2))) as valor_empresa,
                    (SUM(CAST(tti.valor_empresa AS DECIMAL(10,2))) - SUM(CAST(tti.valor AS DECIMAL(10,2)))) as receita
                ')
                ->groupBy('o.nome_operadora', 'c.nome_conta')
                ->orderBy('o.nome_operadora')
                ->orderBy('c.nome_conta');

            // Aplicar filtros se fornecidos
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('operadora')) {
                $query->where('tti.id_operadora', $request->operadora);
            }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }

            $dados = $query->get();

            return response()->json(['success' => true, 'dados' => $dados]);
        } catch (\Exception $e) {
            \Log::error('Erro ao filtrar conta resumida: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao filtrar conta resumida.'], 500);
        }
    }

    /**
     * Exportar arquivo de integraÃ§Ã£o (formato txt delimitado por ;)
     */
    public function exportarIntegracao(Request $request)
    {
        try {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            $usarHistorico = $request->input('origem') === 'relatorios';
            $alias = $usarHistorico ? 'thc' : 'tti';
            $tabela = $usarHistorico ? 'telecom_historico_contas as thc' : 'telecom_tratar_importacao as tti';

            $query = DB::table($tabela)
                ->leftJoin('telecom_telefones as tel', "{$alias}.tel", '=', 'tel.numero_telefone')
                ->where("{$alias}.ve", '1');

            if ($request->filled('telefone')) {
                $query->where("{$alias}.tel", 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('conta')) {
                $query->where("{$alias}.id_conta", $request->conta);
            }
            if ($request->filled('colaborador')) {
                $query->where('tel.id_colaborador', $request->colaborador);
            }
            if ($request->filled('cc1')) {
                $query->where('tel.id_cc1', $request->cc1);
            }

            $registros = $query
                ->select("{$alias}.*")
                ->orderBy("{$alias}.created_at", 'desc')
                ->get();

            $nomeArquivo = $request->input('nome_arquivo');
            if ($nomeArquivo) {
                $nomeArquivo = preg_replace('/[<>:"\\\\\|?*]/', '_', $nomeArquivo);
                $filename = $nomeArquivo . '.txt';
            } else {
                $filename = 'integracao_telecom_' . date('Y-m-d_H-i-s') . '.txt';
            }

            $valorTotal = 0.0;
            foreach ($registros as $registro) {
                $valorTotal += $this->normalizarValorNumerico($registro->valor_empresa ?? null);
            }
            $valorTotalFormatado = $this->formatarValorComVirgula($valorTotal);

            $primeiroRegistroQuery = DB::table($tabela)
                ->select("{$alias}.data_vencimento", "{$alias}.id_empresa")
                ->whereNotNull("{$alias}.data_vencimento")
                ->orderBy("{$alias}.data_vencimento")
                ->limit(1);

            if ($request->filled('conta')) {
                $primeiroRegistroQuery->where("{$alias}.id_conta", $request->conta);
            }

            $primeiroRegistro = $primeiroRegistroQuery->first();

            $dataVencimento = '17/07/2025';
            if ($primeiroRegistro && $primeiroRegistro->data_vencimento) {
                $dataVencimento = date('d/m/Y', strtotime($primeiroRegistro->data_vencimento));
            }

            $razaoSocial = 'ASSOCIACAO ATLETICA BANCO DO BRASIL';
            if ($primeiroRegistro && $primeiroRegistro->id_empresa) {
                $empresa = DB::table('telecom_empresas')
                    ->select('razao_social')
                    ->where('id', $primeiroRegistro->id_empresa)
                    ->first();

                if ($empresa && $empresa->razao_social) {
                    // Remove acentos e caracteres especiais para evitar problemas de codificaÃ§Ã£o
                    $razaoSocial = $this->removerAcentos($empresa->razao_social);
                }
            }

            $conteudo = '';
            $conteudo .= $this->removerAcentos($razaoSocial) . ";;;;;;;;;;;;;\n";
            $conteudo .= "R. PAUL A. HARRYS, 350  - CINQUENTENARIO     ;;;;;;;;;;;;;\n";
            $conteudo .= "95012-430 RS CAXIAS DO SUL;;;;;;;;;;;;;\n";
            $conteudo .= "No Cliente: 210555185;;;;;;;;;;;;;\n";
            $conteudo .= ";;;;;;;;;;;;;\n";
            $conteudo .= "Periodo de Referencia:;;;;;;;;;;;;;\n";
            $conteudo .= "Data de Vencimento: " . $dataVencimento . ";;;;;;;;;;;;;\n";
            $conteudo .= ";;;;;;;;;;;;;\n";
            $conteudo .= "Valor: " . $valorTotalFormatado . ";;;;;;;;;;;;;\n";
            $conteudo .= ";;;;;;;;;;;;;\n";
            $conteudo .= "Identificacao para debito automatico: 892128411;;;;;;;;;;;;;\n";
            $conteudo .= ";;;;;;;;;;;;;\n";
            $conteudo .= "Tel;Secao;Data;Hora;Origem(UF)-Destino;Numero;Duracao/Quantidade;Tarifa;Valor;Valor Cobrado;Nome;CC;Matricula;Sub-Secao\n";

            foreach ($registros as $registro) {
                $linha = implode(';', [
                    $this->formatarTelefone($registro->tel ?? ''),
                    $registro->secao ?? '',
                    $registro->data ?? '',
                    $registro->hora ?? '',
                    $registro->origem_destino ?? '',
                    $registro->numero ?? '',
                    $registro->duracao_quantidade ?? '',
                    $registro->tarifa ?? '',
                    $this->formatarValorComVirgula($registro->valor ?? ''),
                    $this->formatarValorComVirgula($registro->valor_empresa ?? ''),
                    $registro->nome ?? '',
                    $registro->cc ?? '',
                    $registro->matricula ?? '',
                    $registro->sub_secao ?? ''
                ]);

                $conteudo .= $linha . "\n";
            }

            return response($conteudo, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao exportar arquivo de integraÃ§Ã£o: ' . $e->getMessage());
            \Log::error($e);
            return redirect()->back()->with('error', 'Erro ao exportar arquivo de integraÃ§Ã£o: ' . $e->getMessage());
        }
    }

    /**
     * Exportar relatÃ³rio Consumo em Excel: mesmo formato e regras de soma do formulÃ¡rio Analisar
     * (planilhas Resumo e Detalhado, colunas Conta/Telefone/Colaborador/PosiÃ§Ã£o/Evento/VE/Qtd-DuraÃ§Ã£o/Valor, SUBTOTAL)
     */
    public function exportarConsumo(Request $request)
    {
        try {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            set_time_limit(600);
            ini_set('memory_limit', '1024M');

            $applyFilters = function ($q) use ($request) {
                $q->where('tti.ve', '1');
                if ($request->filled('telefone')) {
                    $q->where('tti.tel', 'like', '%' . $request->telefone . '%');
                }
                if ($request->filled('colaborador')) {
                    $q->where('t.id_colaborador', $request->colaborador);
                }
                if ($request->filled('conta')) {
                    $q->where('tti.id_conta', $request->conta);
                }
                if ($request->filled('cc1')) {
                    $q->where('t.id_cc1', $request->cc1);
                }
                if ($request->filled('vencimento_inicio')) {
                    try {
                        $q->whereDate('tti.data_vencimento', '>=', Carbon::parse($request->vencimento_inicio)->startOfDay());
                    } catch (\Exception $e) {
                        \Log::warning('Filtro vencimento_inicio invÃ¡lido em exportarConsumo: ' . $request->vencimento_inicio);
                    }
                }
                if ($request->filled('vencimento_fim')) {
                    try {
                        $q->whereDate('tti.data_vencimento', '<=', Carbon::parse($request->vencimento_fim)->endOfDay());
                    } catch (\Exception $e) {
                        \Log::warning('Filtro vencimento_fim invÃ¡lido em exportarConsumo: ' . $request->vencimento_fim);
                    }
                }
            };

            $queryDetalhado = DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id')
                ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id');
            $applyFilters($queryDetalhado);

            $duracaoExpr = "CASE WHEN tti.duracao_quantidade IS NOT NULL AND TRIM(COALESCE(tti.duracao_quantidade, '')) != '' THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, '0'), ',', '.'), ' ', '') AS DECIMAL(18,4)) ELSE 0 END";
            $dadosExpr = "ROUND(SUM(CASE WHEN (pf.nome_agrupador LIKE '%dados%' OR pf.nome_agrupador LIKE '%Dados%') THEN {$duracaoExpr} ELSE 0 END) / 1024, 2)";
            $vozExpr = "SUM(CASE WHEN (pf.nome_agrupador LIKE '%voz%' OR pf.nome_agrupador LIKE '%Voz%' OR pf.nome_agrupador LIKE '%chamada%') THEN {$duracaoExpr} ELSE 0 END)";
            $posicaoDescExpr = Schema::hasColumn('telecom_posicao_fatura', 'nome_posicao_fatura')
                ? 'COALESCE(NULLIF(TRIM(pf.nome_posicao_fatura), ""), pf.nome_agrupador)'
                : 'pf.nome_agrupador';

            $queryDetalhado->selectRaw('
                    c.nome_conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    tti.secao,
                    GROUP_CONCAT(DISTINCT ' . $posicaoDescExpr . ' ORDER BY ' . $posicaoDescExpr . ' SEPARATOR " | ") as nome_agrupador,
                    ' . $dadosExpr . ' as dados_mb,
                    ' . $vozExpr . ' as voz,
                    SUM(CASE WHEN tti.duracao_quantidade IS NOT NULL AND tti.duracao_quantidade != "" THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, "0"), ",", "."), " ", "") AS DECIMAL(10,2)) ELSE 0 END) as quantidade,
                    SUM(CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) as valor_operadora,
                    GROUP_CONCAT(DISTINCT CASE WHEN (CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 OR (CASE WHEN tti.valor_empresa IS NOT NULL AND tti.valor_empresa != "" THEN CAST(REPLACE(tti.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 THEN CASE WHEN tti.ve = 1 THEN "Sim" WHEN tti.ve = 2 THEN "NÃ£o" ELSE CAST(tti.ve AS CHAR) END ELSE NULL END ORDER BY tti.ve SEPARATOR " | ") as ve
                ')
                ->groupBy('c.nome_conta', 'tti.tel', 'col.nome_colaborador', 'tti.secao')
                ->orderBy('c.nome_conta')->orderBy('tti.tel')->orderBy('tti.secao');
            $dados = $queryDetalhado->get();

            $queryResumo = DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as tel', 'tti.tel', '=', 'tel.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 'tel.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_cc as cc1', 'tel.id_cc1', '=', 'cc1.id')
                ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id');
            $applyFilters($queryResumo);

            $queryResumo->selectRaw('
                    c.nome_conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    ROUND(SUM(CASE WHEN ' . $condDadosProc . ' THEN ' . $duracaoExpr . ' ELSE 0 END) / 1024, 2) as dados_mb,
                    SUM(CASE WHEN ' . $condVozProc . ' THEN ' . $duracaoExpr . ' ELSE 0 END) as voz,
                    SUM(CASE WHEN tti.duracao_quantidade IS NOT NULL AND tti.duracao_quantidade != "" THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, "0"), ",", "."), " ", "") AS DECIMAL(10,2)) ELSE 0 END) as quantidade,
                    SUM(CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) as valor_operadora
                ')
                ->groupBy('c.nome_conta', 'tti.tel', 'col.nome_colaborador')
                ->orderBy('c.nome_conta')->orderBy('tti.tel');
            $dadosResumo = $queryResumo->get();

            if ($dados->isEmpty() && $dadosResumo->isEmpty()) {
                return redirect()->back()->with('error', 'Nenhum dado encontrado para exportar com os filtros aplicados.');
            }

            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            $fmtNum = '#.##0,00';

            $totalizadorStyle = [
                'font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => '000000']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C0C0C0']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ],
            ];

            $spreadsheet = new Spreadsheet();

            $sheetResumo = $spreadsheet->getActiveSheet();
            $sheetResumo->setTitle('Resumo');
            $sheetResumo->setCellValue('A1', 'RESUMO POR CONTA, TELEFONE E COLABORADOR');
            $sheetResumo->mergeCells('A1:G1');
            $sheetResumo->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheetResumo->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('366092');
            $sheetResumo->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheetResumo->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheetResumo->setCellValue('A2', 'TOTAIS:');
            $sheetResumo->getStyle('A2:G2')->applyFromArray($totalizadorStyle);
            $sheetResumo->setCellValue('A3', 'Conta');
            $sheetResumo->setCellValue('B3', 'Telefone');
            $sheetResumo->setCellValue('C3', 'Colaborador');
            $sheetResumo->setCellValue('D3', 'Dados (MB)');
            $sheetResumo->setCellValue('E3', 'Voz');
            $sheetResumo->setCellValue('F3', 'Qtd/DuraÃ§Ã£o');
            $sheetResumo->setCellValue('G3', 'Valor Operadora');
            $sheetResumo->getStyle('A3:G3')->getFont()->setBold(true)->setSize(10);
            $sheetResumo->getStyle('A3:G3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6E6FA');
            $sheetResumo->getStyle('A3:G3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowResumo = 4;
            foreach ($dadosResumo as $item) {
                $colab = $item->colaborador ?? 'Sem Colaborador';
                if ($colab === 'N/A' || $colab === '') {
                    $colab = 'Sem Colaborador';
                }
                $sheetResumo->setCellValue('A' . $rowResumo, $ensureUTF8($item->nome_conta ?? 'N/A'));
                $sheetResumo->setCellValue('B' . $rowResumo, $ensureUTF8($item->telefone ?? ''));
                $sheetResumo->setCellValue('C' . $rowResumo, $ensureUTF8($colab));
                $sheetResumo->setCellValue('D' . $rowResumo, (float)($item->dados_mb ?? 0));
                $sheetResumo->setCellValue('E' . $rowResumo, (float)($item->voz ?? 0));
                $sheetResumo->setCellValue('F' . $rowResumo, (float)($item->quantidade ?? 0));
                $sheetResumo->setCellValue('G' . $rowResumo, (float)($item->valor_operadora ?? 0));
                $sheetResumo->getStyle('D' . $rowResumo)->getNumberFormat()->setFormatCode($fmtNum);
                $sheetResumo->getStyle('E' . $rowResumo)->getNumberFormat()->setFormatCode($fmtNum);
                $sheetResumo->getStyle('F' . $rowResumo)->getNumberFormat()->setFormatCode($fmtNum);
                $sheetResumo->getStyle('G' . $rowResumo)->getNumberFormat()->setFormatCode($fmtNum);
                $rowResumo++;
            }
            if ($rowResumo > 4) {
                $ult = $rowResumo - 1;
                $sheetResumo->setCellValue('D2', '=SUBTOTAL(9,D4:D' . $ult . ')');
                $sheetResumo->setCellValue('E2', '=SUBTOTAL(9,E4:E' . $ult . ')');
                $sheetResumo->setCellValue('F2', '=SUBTOTAL(9,F4:F' . $ult . ')');
                $sheetResumo->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ult . ')');
                $sheetResumo->getStyle('D2:G2')->getNumberFormat()->setFormatCode($fmtNum);
            }
            foreach (range('A', 'G') as $col) {
                $sheetResumo->getColumnDimension($col)->setAutoSize(true);
            }
            $sheetResumo->setAutoFilter('A3:G3');

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('Detalhado');
            $spreadsheet->setActiveSheetIndex(1);
            $sheet->setCellValue('A1', 'LISTA DE ANÃLISE - CONSUMO (MESMO FORMATO DO FORMULÃRIO)');
            $sheet->mergeCells('A1:J1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('366092');
            $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue('A2', 'TOTAIS:');
            $sheet->getStyle('A2:J2')->applyFromArray($totalizadorStyle);
            $sheet->setCellValue('A3', 'Conta');
            $sheet->setCellValue('B3', 'Telefone');
            $sheet->setCellValue('C3', 'Colaborador');
            $sheet->setCellValue('D3', 'PosiÃ§Ã£o');
            $sheet->setCellValue('E3', 'Evento');
            $sheet->setCellValue('F3', 'VE');
            $sheet->setCellValue('G3', 'Dados (MB)');
            $sheet->setCellValue('H3', 'Voz');
            $sheet->setCellValue('I3', 'Qtd/DuraÃ§Ã£o');
            $sheet->setCellValue('J3', 'Valor Operadora');
            $sheet->getStyle('A3:J3')->getFont()->setBold(true)->setSize(10);
            $sheet->getStyle('A3:J3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6E6FA');
            $sheet->getStyle('A3:J3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $row = 4;
            foreach ($dados as $item) {
                $colab = $item->colaborador ?? 'Sem Colaborador';
                if ($colab === 'N/A' || $colab === '') {
                    $colab = 'Sem Colaborador';
                }
                $ve = '-';
                if (!empty($item->ve)) {
                    $veStr = is_string($item->ve) ? trim($item->ve) : '';
                    if (stripos($veStr, 'Sim') !== false || stripos($veStr, '1') !== false) {
                        $ve = 'Sim';
                    } elseif (stripos($veStr, 'NÃ£o') !== false || stripos($veStr, '2') !== false) {
                        $ve = 'NÃ£o';
                    } else {
                        $ve = $veStr ?: '-';
                    }
                }
                $sheet->setCellValue('A' . $row, $ensureUTF8($item->nome_conta ?? 'N/A'));
                $sheet->setCellValue('B' . $row, $ensureUTF8($item->telefone ?? ''));
                $sheet->setCellValue('C' . $row, $ensureUTF8($colab));
                $sheet->setCellValue('D' . $row, $ensureUTF8($item->nome_agrupador ?? ''));
                $sheet->setCellValue('E' . $row, $ensureUTF8($item->secao ?? ''));
                $sheet->setCellValue('F' . $row, $ensureUTF8($ve));
                $sheet->setCellValue('G' . $row, (float)($item->dados_mb ?? 0));
                $sheet->setCellValue('H' . $row, (float)($item->voz ?? 0));
                $sheet->setCellValue('I' . $row, (float)($item->quantidade ?? 0));
                $sheet->setCellValue('J' . $row, (float)($item->valor_operadora ?? 0));
                $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode($fmtNum);
                $sheet->getStyle('H' . $row)->getNumberFormat()->setFormatCode($fmtNum);
                $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode($fmtNum);
                $sheet->getStyle('J' . $row)->getNumberFormat()->setFormatCode($fmtNum);
                $row++;
            }
            if ($row > 4) {
                $ult = $row - 1;
                $sheet->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ult . ')');
                $sheet->setCellValue('H2', '=SUBTOTAL(9,H4:H' . $ult . ')');
                $sheet->setCellValue('I2', '=SUBTOTAL(9,I4:I' . $ult . ')');
                $sheet->setCellValue('J2', '=SUBTOTAL(9,J4:J' . $ult . ')');
                $sheet->getStyle('G2:J2')->getNumberFormat()->setFormatCode($fmtNum);
            }
            foreach (range('A', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheet->setAutoFilter('A3:J3');

            $nomeArquivo = $request->input('nome_arquivo');
            $filename = ($nomeArquivo ? preg_replace('/[<>:"\\\\\|?*]/', '_', $nomeArquivo) : 'Consumo_' . date('Y-m-d_H-i-s')) . '.xlsx';
            $writer = new Xlsx($spreadsheet);
            $tempFile = tempnam(sys_get_temp_dir(), 'consumo_');
            $writer->save($tempFile);
            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error('Erro ao exportar Consumo: ' . $e->getMessage());
            \Log::error($e);
            return redirect()->back()->with('error', 'Erro ao exportar relatÃ³rio Consumo: ' . $e->getMessage());
        }
    }

    /**
     * Importar vÃ­nculos de arquivo Excel
     */
    public function importarVinculos(Request $request)
    {
        try {
            \Log::info('=== IMPORTANDO VÃNCULOS ===');
            
            $request->validate([
                'arquivo' => 'required|file|mimes:xlsx,xls',
                'id_empresa' => 'required|integer'
            ]);

            $arquivo = $request->file('arquivo');
            $idEmpresa = $request->input('id_empresa');
            
            \Log::info('ID Empresa selecionada: ' . $idEmpresa);
            
            // ETAPA 1: Limpar tabela telecom_vinculos antes de inserir
            \Log::info('ETAPA 1: Limpando tabela telecom_vinculos...');
            \DB::table('telecom_vinculos')->truncate();
            \Log::info('Tabela limpa com sucesso.');
            
            // Processar arquivo Excel
            $dados = \Excel::toArray([], $arquivo);
            
            if (empty($dados) || empty($dados[0])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Arquivo vazio ou invÃ¡lido.'
                ], 400);
            }
            
            $linhas = $dados[0];
            $registrosImportados = 0;
            $colaboradoresInseridos = 0;
            
            // Pular a primeira linha se for cabeÃ§alho
            $primeiraLinha = $linhas[0];
            $temCabecalho = false;
            
            if (isset($primeiraLinha[0]) && 
                (stripos($primeiraLinha[0], 'telefone') !== false || 
                 stripos($primeiraLinha[0], 'tel') !== false)) {
                $temCabecalho = true;
                array_shift($linhas);
                \Log::info('CabeÃ§alho detectado e ignorado.');
            }
            
            \Log::info('ETAPA 2: Processando ' . count($linhas) . ' linhas...');
            
            // ETAPA 2: Processar cada linha
            foreach ($linhas as $index => $linha) {
                if (empty($linha[0])) {
                    continue; // Pular linhas vazias
                }
                
                // Ler campos do Excel na ordem: Telefone, Colaborador, Empresa, Plano, Valor, CC1, CC2, CC3
                $telefone = $linha[0] ?? null;
                $colaborador = $linha[1] ?? null;
                $empresa = $linha[2] ?? null; // Nome da empresa (serÃ¡ descartado, usamos o id_empresa da listbox)
                $plano = $linha[3] ?? null;
                $valor = $linha[4] ?? null;
                $cc1 = $linha[5] ?? null;
                $cc2 = $linha[6] ?? null;
                $cc3 = $linha[7] ?? null;
                
                \Log::info("Linha {$index}: Tel={$telefone}, Colab={$colaborador}, Plano={$plano}, Valor={$valor}");
                
                // Inserir na tabela telecom_vinculos
                \DB::table('telecom_vinculos')->insert([
                    'telefone' => $telefone,
                    'colaborador' => $colaborador,
                    'id_empresa' => (string)$idEmpresa, // Converter para string
                    'plano' => $plano,
                    'valor' => $valor,
                    'cc1' => $cc1,
                    'cc2' => $cc2,
                    'cc3' => $cc3,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                $registrosImportados++;
                
                // ETAPA 3: Verificar se o colaborador existe na tabela telecom_colaboradores
                if (!empty($colaborador)) {
                    $existeColaborador = \DB::table('telecom_colaboradores')
                        ->where('nome_colaborador', $colaborador)
                        ->where('id_empresa', $idEmpresa)
                        ->exists();
                    
                    if (!$existeColaborador) {
                        // Inserir novo colaborador
                        \DB::table('telecom_colaboradores')->insert([
                            'nome_colaborador' => $colaborador,
                            'id_empresa' => $idEmpresa,
                            'status' => 1,
                            'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                        $colaboradoresInseridos++;
                        \Log::info("Colaborador '{$colaborador}' inserido na empresa {$idEmpresa}");
                    }
                }
            }
            
            \Log::info('VÃ­nculos importados: ' . $registrosImportados . ' registros');
            \Log::info('Colaboradores novos inseridos: ' . $colaboradoresInseridos);
            
            return response()->json([
                'success' => true,
                'message' => 'VÃ­nculos importados com sucesso!',
                'quantidade' => $registrosImportados,
                'colaboradores_inseridos' => $colaboradoresInseridos
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao importar vÃ­nculos: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao importar vÃ­nculos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Baixar arquivo modelo de vÃ­nculos em CSV (exporta dados da tabela telecom_telefones)
     */
    public function baixarModeloVinculos()
    {
        try {
            \Log::info('=== INICIANDO DOWNLOAD DO MODELO DE VÃNCULOS EM CSV ===');
            
            // Buscar dados da tabela telecom_telefones
            $telefones = \DB::table('telecom_telefones as t')
                ->leftJoin('telecom_colaboradores as c', 't.id_colaborador', '=', 'c.id')
                ->leftJoin('telecom_empresas as e', 't.id_empresa', '=', 'e.id')
                ->leftJoin('telecom_operadoras as o', 't.id_operadora', '=', 'o.id')
                ->leftJoin('telecom_contas as ct', 't.id_conta', '=', 'ct.id')
                ->select(
                    't.numero_telefone as telefone',
                    'c.nome_colaborador as colaborador',
                    'e.nome_fantasia as empresa',
                    'o.nome_operadora as operadora',
                    'ct.nome_conta as conta',
                    't.c1',
                    't.c2',
                    't.c3'
                )
                ->get();
            
            \Log::info('Telefones encontrados para exportaÃ§Ã£o: ' . $telefones->count());
            
            if ($telefones->count() == 0) {
                \Log::warning('Nenhum telefone encontrado para exportaÃ§Ã£o');
            }
            
            $filename = 'modelo_telefones_' . date('Y-m-d_H-i-s') . '.csv';
            
            $headers = [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ];
            
            $callback = function() use ($telefones) {
                $file = fopen('php://output', 'w');
                
                // Adicionar BOM para UTF-8
                fwrite($file, "\xEF\xBB\xBF");
                
                // CabeÃ§alho (sem aspas)
                fwrite($file, "Telefone;Colaborador;Empresa;Operadora;Conta;C1;C2;C3\n");
                
                // Dados (sem aspas)
                foreach ($telefones as $telefone) {
                    $linha = implode(';', [
                        $telefone->telefone ?? '',
                        $telefone->colaborador ?? '',
                        $telefone->empresa ?? '',
                        $telefone->operadora ?? '',
                        $telefone->conta ?? '',
                        $telefone->c1 ?? '',
                        $telefone->c2 ?? '',
                        $telefone->c3 ?? ''
                    ]);
                    
                    fwrite($file, $linha . "\n");
                }
                
                fclose($file);
            };
            
            \Log::info('Gerando arquivo CSV: ' . $filename);
            \Log::info('Iniciando stream do arquivo...');
            
            $response = response()->stream($callback, 200, $headers);
            
            \Log::info('=== DOWNLOAD DO MODELO CONCLUÃDO ===');
            
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('=== ERRO AO BAIXAR MODELO DE VÃNCULOS ===');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Arquivo: ' . $e->getFile());
            \Log::error('Linha: ' . $e->getLine());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Erro ao baixar modelo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Exportar modelo de importaÃ§Ã£o em Excel - apenas cabeÃ§alhos
     * Campos: Telefone, Colaborador, Empresa, Plano, Valor, CC1, CC2, CC3
     */
    public function exportarModeloImportacao()
    {
        try {
            \Log::info('=== EXPORTANDO MODELO DE IMPORTAÃ‡ÃƒO (EXCEL) - APENAS CABEÃ‡ALHOS ===');
            
            // Criar spreadsheet usando PhpSpreadsheet
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Definir cabeÃ§alhos na ordem solicitada
            $headers = ['Telefone', 'Colaborador', 'Empresa', 'Plano', 'Valor', 'CC1', 'CC2', 'CC3'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);
                $sheet->getStyle($col . '1')->getFont()->setBold(true);
                $sheet->getStyle($col . '1')->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('4472C4'); // Azul
                $sheet->getStyle($col . '1')->getFont()->getColor()->setRGB('FFFFFF'); // Fonte branca
                $col++;
            }
            
            // Auto-ajustar largura das colunas
            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Gerar arquivo
            $filename = 'modelo_importacao_vinculos.xlsx';
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            
            // Stream do arquivo
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            
            $writer->save('php://output');
            
            \Log::info('=== EXPORTAÃ‡ÃƒO DO MODELO CONCLUÃDA ===');
            exit;
            
        } catch (\Exception $e) {
            \Log::error('=== ERRO AO EXPORTAR MODELO DE IMPORTAÃ‡ÃƒO ===');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Erro ao exportar modelo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Salvar colaboradores - insere se nÃ£o existir ou atualiza CPF se existir
     */
    /**
     * Salvar mÃºltiplos colaboradores (um nome por linha) com verificaÃ§Ã£o de duplicidade
     */
    public function salvarColaboradoresMultiplos(Request $request)
    {
        try {
            \Log::info('=== SALVANDO MÃšLTIPLOS COLABORADORES ===');
            
            $id_empresa = $request->input('id_empresa');
            $nomes = $request->input('nomes', []);
            $status = $request->input('status', 1);
            
            \Log::info('Empresa: ' . $id_empresa);
            \Log::info('Total de nomes: ' . count($nomes));
            \Log::info('Nomes recebidos: ' . json_encode($nomes));
            
            if (empty($id_empresa)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa Ã© obrigatÃ³ria'
                ], 400);
            }
            
            if (empty($nomes) || !is_array($nomes)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum colaborador informado'
                ], 400);
            }
            
            $inseridos = 0;
            $ja_existiam = 0;
            
            foreach ($nomes as $nome) {
                $nome = trim($nome);
                
                if (empty($nome)) {
                    continue;
                }
                
                \Log::info("Processando nome: {$nome}");
                
                // Verificar se jÃ¡ existe
                $existe = \DB::table('telecom_colaboradores')
                    ->where('nome_colaborador', $nome)
                    ->where('id_empresa', $id_empresa)
                    ->exists();
                
                if ($existe) {
                    \Log::info("Colaborador '{$nome}' jÃ¡ existe na empresa {$id_empresa}");
                    $ja_existiam++;
                } else {
                    // Inserir novo colaborador
                    \Log::info("Inserindo colaborador '{$nome}' na empresa {$id_empresa}");
                    \DB::table('telecom_colaboradores')->insert([
                        'nome_colaborador' => $nome,
                        'id_empresa' => $id_empresa,
                        'status' => $status,
                        'login_usuario' => auth()->user()->email,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $inseridos++;
                }
            }
            
            \Log::info("Resultado: Inseridos={$inseridos}, JÃ¡ existiam={$ja_existiam}");
            
            return response()->json([
                'success' => true,
                'inseridos' => $inseridos,
                'ja_existiam' => $ja_existiam,
                'message' => "Inseridos: {$inseridos}, JÃ¡ existiam: {$ja_existiam}"
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao salvar colaboradores mÃºltiplos: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao cadastrar colaboradores: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function salvarColaboradores(Request $request)
    {
        try {
            \Log::info('=== INICIANDO SALVAMENTO DE COLABORADORES ===');
            
            $id_empresa = $request->input('id_empresa');
            $nome_colaborador = $request->input('nome_colaborador');
            $status = $request->input('status', 1);
            
            \Log::info('Empresa: ' . $id_empresa);
            \Log::info('Status: ' . $status);
            \Log::info('Texto recebido: ' . $nome_colaborador);
            
            if (empty($id_empresa)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa Ã© obrigatÃ³ria'
                ], 400);
            }
            
            if (empty($nome_colaborador)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nome do colaborador Ã© obrigatÃ³rio'
                ], 400);
            }
            
            $linhas = explode("\n", $nome_colaborador);
            $inseridos = 0;
            $atualizados = 0;
            
            \Log::info('Total de linhas para processar: ' . count($linhas));
            
            foreach ($linhas as $index => $linha) {
                $linha = trim($linha);
                
                \Log::info("Processando linha {$index}: {$linha}");
                
                if (empty($linha)) {
                    \Log::info("Linha {$index} vazia, pulando...");
                    continue;
                }
                
                // Verificar se tem CPF (formato: Nome;CPF)
                $nome = $linha;
                $cpf = null;
                
                if (strpos($linha, ';') !== false) {
                    $partes = explode(';', $linha);
                    $nome = trim($partes[0]);
                    $cpf = isset($partes[1]) ? trim($partes[1]) : null;
                    \Log::info("Nome: {$nome}, CPF: {$cpf}");
                } else {
                    \Log::info("Nome: {$nome}, sem CPF");
                }
                
                if (empty($nome)) {
                    \Log::info("Nome vazio, pulando...");
                    continue;
                }
                
                // Verificar se o colaborador jÃ¡ existe (buscar por nome)
                \Log::info("Verificando se colaborador '{$nome}' jÃ¡ existe na empresa {$id_empresa}...");
                $colaboradorExistente = \DB::table('telecom_colaboradores')
                    ->where('nome_colaborador', $nome)
                    ->where('id_empresa', $id_empresa)
                    ->first();
                
                \Log::info("Colaborador existente: " . ($colaboradorExistente ? 'SIM (ID: ' . $colaboradorExistente->id . ')' : 'NÃƒO'));
                
                if ($colaboradorExistente) {
                    // Atualizar CPF se fornecido
                    if ($cpf) {
                        \Log::info("Atualizando CPF do colaborador ID {$colaboradorExistente->id}...");
                        $resultado = \DB::table('telecom_colaboradores')
                            ->where('id', $colaboradorExistente->id)
                            ->update([
                                'cpf' => $cpf,
                                'updated_at' => now()
                            ]);
                        \Log::info("Resultado do UPDATE: " . ($resultado ? 'Sucesso' : 'Falha'));
                        $atualizados++;
                        \Log::info("âœ… Colaborador atualizado: {$nome} - CPF: {$cpf}");
                    } else {
                        \Log::info("Colaborador jÃ¡ existe mas nÃ£o tem CPF para atualizar");
                    }
                } else {
                    // Inserir novo colaborador (sem centro de custo)
                    \Log::info("Inserindo novo colaborador...");
                    \Log::info("Dados: nome={$nome}, cpf={$cpf}, empresa={$id_empresa}, status={$status}");
                    
                    $resultado = \DB::table('telecom_colaboradores')->insert([
                        'nome_colaborador' => $nome,
                        'cpf' => $cpf,
                        'id_empresa' => $id_empresa,
                        'status' => $status,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    
                    \Log::info("Resultado do INSERT: " . ($resultado ? 'Sucesso' : 'Falha'));
                    $inseridos++;
                    \Log::info("âœ… Colaborador inserido: {$nome}" . ($cpf ? " - CPF: {$cpf}" : ""));
                }
            }
            
            \Log::info("OperaÃ§Ã£o concluÃ­da - Inseridos: {$inseridos}, Atualizados: {$atualizados}");
            
            return response()->json([
                'success' => true,
                'inseridos' => $inseridos,
                'atualizados' => $atualizados,
                'message' => "Inseridos: {$inseridos}, Atualizados: {$atualizados}"
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao salvar colaboradores: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar colaboradores: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Prepara sessão MySQL/PHP para transferências grandes em lotes.
     */
    private function prepararSessaoTransferenciaTelecom(): void
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '1024M');

        try {
            DB::statement('SET SESSION innodb_lock_wait_timeout = 300');
            DB::statement('SET SESSION wait_timeout = 28800');
            DB::statement('SET SESSION net_read_timeout = 600');
            DB::statement('SET SESSION net_write_timeout = 600');
        } catch (\Throwable $e) {
            \Log::warning('Não foi possível ajustar timeouts MySQL: ' . $e->getMessage());
        }
    }

    /**
     * Monta WHERE seguro a partir dos filtros de transferência.
     */
    private function montarWhereTransferenciaTelecom(Request $request, bool $exigirEmpresaOperadora = false): array
    {
        $conds = ['1=1'];
        $idEmpresa = $request->input('id_empresa');
        $idOperadora = $request->input('id_operadora');
        $idConta = $request->input('id_conta');
        $dataVencimento = $request->input('data_vencimento');

        if ($exigirEmpresaOperadora) {
            if ($idEmpresa === null || $idEmpresa === '' || !is_numeric($idEmpresa)) {
                throw new \InvalidArgumentException('ID da empresa inválido para transferência.');
            }
            if ($idOperadora === null || $idOperadora === '' || !is_numeric($idOperadora)) {
                throw new \InvalidArgumentException('ID da operadora inválido para transferência.');
            }
            if ($dataVencimento === null || trim((string) $dataVencimento) === '') {
                throw new \InvalidArgumentException('Data de vencimento inválida para transferência.');
            }
        }

        if ($idEmpresa !== null && $idEmpresa !== '' && is_numeric($idEmpresa)) {
            $conds[] = 'id_empresa = ' . (int) $idEmpresa;
        }
        if ($idOperadora !== null && $idOperadora !== '' && is_numeric($idOperadora)) {
            $conds[] = 'id_operadora = ' . (int) $idOperadora;
        }
        if ($idConta !== null && $idConta !== '' && is_numeric($idConta) && (int) $idConta > 0) {
            $conds[] = 'id_conta = ' . (int) $idConta;
        }
        if ($dataVencimento !== null && trim((string) $dataVencimento) !== '') {
            $data = addslashes(trim((string) $dataVencimento));
            $conds[] = "data_vencimento = '{$data}'";
        }

        return [
            'where' => implode(' AND ', $conds),
            'id_empresa' => $idEmpresa,
            'id_operadora' => $idOperadora,
            'id_conta' => $idConta,
            'data_vencimento' => $dataVencimento,
        ];
    }

    /**
     * Monta INSERT...SELECT só com colunas comuns, preenchendo diferenças
     * (ve, origem_destino, pf, id_colaborador) conforme a tabela de destino.
     */
    private function inserirLoteTransferenciaTelecom(string $origem, string $destino, $ids): void
    {
        $listaIds = collect($ids)->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->implode(',');
        if ($listaIds === '') {
            return;
        }

        DB::statement($this->sqlInsertSelectTransferenciaTelecom($origem, $destino, $listaIds));
    }

    private function sqlInsertSelectTransferenciaTelecom(string $origem, string $destino, string $listaIds): string
    {
        static $cache = [];
        $chave = $origem . '>' . $destino;
        if (!isset($cache[$chave])) {
            $colsOrigem = array_flip(Schema::getColumnListing($origem));
            $destinoHistorico = str_contains($destino, 'historico_contas');
            $insertCols = [];
            $selectExprs = [];

            foreach (Schema::getColumnListing($destino) as $col) {
                if ($col === 'id') {
                    continue;
                }

                $campo = '`' . str_replace('`', '', $col) . '`';
                $insertCols[] = $campo;
                $existeNaOrigem = isset($colsOrigem[$col]);

                if ($col === 'updated_at') {
                    $selectExprs[] = 'NOW()';
                    continue;
                }

                if ($col === 've') {
                    if ($destinoHistorico) {
                        $selectExprs[] = $existeNaOrigem
                            ? "LEFT(COALESCE(NULLIF(TRIM(`ve`), ''), '1'), 10)"
                            : "'1'";
                    } else {
                        $selectExprs[] = $existeNaOrigem ? '`ve`' : 'NULL';
                    }
                    continue;
                }

                if ($col === 'tipo_processamento' && $destinoHistorico && $existeNaOrigem) {
                    $selectExprs[] = 'LEFT(`tipo_processamento`, 10)';
                    continue;
                }

                $selectExprs[] = $existeNaOrigem ? $campo : 'NULL';
            }

            $cache[$chave] = [
                'cols' => implode(', ', $insertCols),
                'select' => implode(', ', $selectExprs),
            ];
        }

        $origemSegura = str_replace('`', '', $origem);
        $destinoSeguro = str_replace('`', '', $destino);

        return "INSERT INTO `{$destinoSeguro}` ({$cache[$chave]['cols']}) SELECT {$cache[$chave]['select']} FROM `{$origemSegura}` WHERE id IN ({$listaIds})";
    }

    /**
     * Transfere registros em lotes (evita timeout/lock em volumes grandes).
     * Cada lote faz INSERT + DELETE na mesma transação curta.
     */
    private function transferirTelecomEmLotes(string $direcao, string $whereClause, int $tamanhoLote = 2000): array
    {
        if (!in_array($direcao, ['para_historico', 'para_tratamento'], true)) {
            throw new \InvalidArgumentException('Direção de transferência inválida.');
        }

        $origem = $direcao === 'para_historico' ? 'telecom_tratar_importacao' : 'telecom_historico_contas';
        $destino = $direcao === 'para_historico' ? 'telecom_historico_contas' : 'telecom_tratar_importacao';

        $totalOrigem = (int) DB::table($origem)->whereRaw($whereClause)->count();
        \Log::info("Transferência {$direcao}: {$totalOrigem} registros com WHERE {$whereClause}");

        if ($totalOrigem === 0) {
            return [
                'quantidade_transferida' => 0,
                'quantidade_removida' => 0,
                'total_origem' => 0,
                'lotes' => 0,
            ];
        }

        $transferidos = 0;
        $removidos = 0;
        $lotes = 0;

        while (true) {
            $ids = DB::table($origem)
                ->whereRaw($whereClause)
                ->orderBy('id')
                ->limit($tamanhoLote)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $lotes++;

            DB::beginTransaction();
            try {
                $this->inserirLoteTransferenciaTelecom($origem, $destino, $ids);

                $qtdLote = DB::table($origem)->whereIn('id', $ids)->delete();
                DB::commit();

                $transferidos += $qtdLote;
                $removidos += $qtdLote;

                if ($lotes % 5 === 0 || $qtdLote < $tamanhoLote) {
                    \Log::info("Lote {$lotes}: +{$qtdLote} (acumulado {$transferidos}/{$totalOrigem})");
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        return [
            'quantidade_transferida' => $transferidos,
            'quantidade_removida' => $removidos,
            'total_origem' => $totalOrigem,
            'lotes' => $lotes,
        ];
    }

    /**
     * Transferir todos os registros de telecom_tratar_importacao para telecom_historico_contas
     */
    public function transferirHistorico(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $this->prepararSessaoTransferenciaTelecom();

            \Log::info('=== INICIANDO TRANSFERÊNCIA EM LOTES PARA HISTÓRICO ===');
            $inicio = microtime(true);

            $resultado = $this->transferirTelecomEmLotes('para_historico', '1=1');

            TelecomResumoAgrupadoService::atualizar();

            $tempoDecorrido = round(microtime(true) - $inicio, 2);
            $qtd = $resultado['quantidade_transferida'];

            \Log::info('=== TRANSFERÊNCIA CONCLUÍDA ===', $resultado + ['tempo' => $tempoDecorrido]);

            return response()->json([
                'success' => true,
                'message' => 'Transferência concluída com sucesso!',
                'quantidade_transferida' => $qtd,
                'quantidade_removida' => $resultado['quantidade_removida'],
                'lotes' => $resultado['lotes'],
                'tempo_segundos' => $tempoDecorrido,
                'velocidade' => $qtd > 0 && $tempoDecorrido > 0 ? round($qtd / $tempoDecorrido, 2) : 0,
            ]);
        } catch (\Exception $e) {
            \Log::error('=== ERRO AO TRANSFERIR PARA HISTÓRICO ===');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir para histórico: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Transferir registros de telecom_historico_contas para telecom_tratar_importacao
     */
    public function transferirTratamento(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $this->prepararSessaoTransferenciaTelecom();

            \Log::info('=== INICIANDO TRANSFERÊNCIA EM LOTES DO HISTÓRICO PARA TRATAMENTO ===');
            $inicio = microtime(true);

            $filtros = $this->montarWhereTransferenciaTelecom($request, false);
            $resultado = $this->transferirTelecomEmLotes('para_tratamento', $filtros['where']);

            TelecomResumoAgrupadoService::atualizar();

            $tempoDecorrido = round(microtime(true) - $inicio, 2);
            $qtd = $resultado['quantidade_transferida'];

            \Log::info('=== TRANSFERÊNCIA DO HISTÓRICO CONCLUÍDA ===', $resultado + ['tempo' => $tempoDecorrido]);

            return response()->json([
                'success' => true,
                'message' => 'Transferência concluída com sucesso!',
                'quantidade_transferida' => $qtd,
                'quantidade_removida' => $resultado['quantidade_removida'],
                'lotes' => $resultado['lotes'],
                'tempo_segundos' => $tempoDecorrido,
                'velocidade' => $qtd > 0 && $tempoDecorrido > 0 ? round($qtd / $tempoDecorrido, 2) : 0,
            ]);
        } catch (\Exception $e) {
            \Log::error('=== ERRO AO TRANSFERIR HISTÓRICO PARA TRATAMENTO ===');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir histórico para tratamento: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Listar registros agrupados da tabela telecom_tratar_importacao
     */
    public function listarTratamento()
    {
        try {
            $this->clearOutputBuffer();
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            $registros = TelecomResumoAgrupadoService::listar(
                TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                array_filter(['id_empresa' => $empresaIdUsuario])
            )->map(function ($registro) {
                $qtd = $registro->qtd_telefones ?? $registro->qtd_telefones ?? 0;
                $registro->qtd_telefones = $qtd;
                $registro->qtd_telefones = $qtd;
                if (!empty($registro->data_vencimento)) {
                    $registro->data_vencimento = substr((string) $registro->data_vencimento, 0, 10);
                }
                return $registro;
            })->values();

            return response()->json(['success' => true, 'dados' => $registros], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar tratamento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao listar registros'], 500);
        }
    }

    public function listarTratamentoPorTelefone(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            $filtros = [];
            if ($empresaIdUsuario) {
                $filtros['id_empresa'] = $empresaIdUsuario;
            } elseif ($request->filled('id_empresa')) {
                $filtros['id_empresa'] = $request->id_empresa;
            }
            if ($request->filled('id_operadora')) {
                $filtros['id_operadora'] = $request->id_operadora;
            }
            if ($request->filled('data_vencimento')) {
                $filtros['data_vencimento'] = $request->data_vencimento;
            }

            $registros = TelecomResumoAgrupadoService::listarPorTelefone(
                TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                $filtros
            );

            return response()->json(['success' => true, 'dados' => $registros], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar tratamento por telefone: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao listar registros por telefone'], 500);
        }
    }

    public function listarTratamentoPorEvento(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            $filtros = [];
            if ($empresaIdUsuario) {
                $filtros['id_empresa'] = $empresaIdUsuario;
            } elseif ($request->filled('id_empresa')) {
                $filtros['id_empresa'] = $request->id_empresa;
            }
            if ($request->filled('id_operadora')) {
                $filtros['id_operadora'] = $request->id_operadora;
            }
            if ($request->filled('id_conta')) {
                $filtros['id_conta'] = $request->id_conta;
            }
            if ($request->filled('data_vencimento')) {
                $filtros['data_vencimento'] = $request->data_vencimento;
            }
            if ($request->filled('telefone')) {
                $filtros['telefone'] = $request->telefone;
            }

            $registros = TelecomResumoAgrupadoService::listarPorEvento(
                TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                $filtros
            );

            return response()->json(['success' => true, 'dados' => $registros], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar tratamento por evento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao listar eventos'], 500);
        }
    }

    public function atualizarVeEvento(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $ve = (int) $request->input('ve');
            if (!in_array($ve, [1, 2], true)) {
                return response()->json(['success' => false, 'message' => 'Opção de faturamento inválida.'], 422);
            }
            if (!$request->filled('telefone') || !$request->filled('evento') || !$request->filled('data_vencimento')) {
                return response()->json(['success' => false, 'message' => 'Telefone, evento e vencimento são obrigatórios.'], 422);
            }

            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
            $query = \DB::table('telecom_tratar_importacao')
                ->where('tel', $request->telefone)
                ->where('secao', $request->evento)
                ->whereDate('data_vencimento', $request->data_vencimento);

            if ($empresaIdUsuario) {
                $query->where('id_empresa', $empresaIdUsuario);
            } elseif ($request->filled('id_empresa')) {
                $query->where('id_empresa', $request->id_empresa);
            }
            if ($request->filled('id_operadora')) {
                $query->where('id_operadora', $request->id_operadora);
            }
            if ($request->filled('id_conta')) {
                $query->where('id_conta', $request->id_conta);
            }

            $quantidade = $query->update(['ve' => $ve]);

            $idEmpresa = $empresaIdUsuario ?: $request->id_empresa;
            if ($idEmpresa && $request->filled('id_operadora') && $request->filled('data_vencimento')) {
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $request->id_operadora,
                    $request->data_vencimento
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Faturamento atualizado.',
                'quantidade_atualizada' => $quantidade,
                've' => $ve,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar VE do evento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao atualizar faturamento.'], 500);
        }
    }

    public function excluirEventoTratamento(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            if (!$request->filled('telefone') || !$request->filled('evento') || !$request->filled('data_vencimento')) {
                return response()->json(['success' => false, 'message' => 'Telefone, evento e vencimento são obrigatórios.'], 422);
            }

            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
            $query = \DB::table('telecom_tratar_importacao')
                ->where('tel', $request->telefone)
                ->where('secao', $request->evento)
                ->whereDate('data_vencimento', $request->data_vencimento);

            if ($empresaIdUsuario) {
                $query->where('id_empresa', $empresaIdUsuario);
            } elseif ($request->filled('id_empresa')) {
                $query->where('id_empresa', $request->id_empresa);
            }
            if ($request->filled('id_operadora')) {
                $query->where('id_operadora', $request->id_operadora);
            }
            if ($request->filled('id_conta')) {
                $query->where('id_conta', $request->id_conta);
            }

            $quantidade = $query->delete();

            $idEmpresa = $empresaIdUsuario ?: $request->id_empresa;
            if ($idEmpresa && $request->filled('id_operadora') && $request->filled('data_vencimento')) {
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $request->id_operadora,
                    $request->data_vencimento
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Registro excluído.',
                'quantidade_removida' => $quantidade,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao excluir evento de tratamento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao excluir o registro.'], 500);
        }
    }

    /**
     * Listar registros agrupados da tabela telecom_historico_contas (Gestão ADM)
     */
    public function listarTratamentoADM()
    {
        try {
            $this->clearOutputBuffer();
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            $registros = TelecomResumoAgrupadoService::listar(
                TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
                array_filter(['id_empresa' => $empresaIdUsuario])
            );

            return response()->json(['success' => true, 'dados' => $registros], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar tratamento ADM: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao listar registros'], 500);
        }
    }

    /**
     * Listar registros agrupados da tabela telecom_historico_contas
     */
    public function listarHistorico(Request $request)
    {
        try {
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            $filtros = [];
            if ($empresaIdUsuario) {
                $filtros['id_empresa'] = $empresaIdUsuario;
            }
            if ($request->filled('id_empresa')) {
                $filtros['id_empresa'] = $request->id_empresa;
            }
            if ($request->filled('data_vencimento')) {
                $filtros['data_vencimento'] = $request->data_vencimento;
            }
            if ($request->filled('id_conta')) {
                $filtros['id_conta'] = $request->id_conta;
            }

            $registros = TelecomResumoAgrupadoService::listarPorVencimento(
                TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
                $filtros
            );

            return response()->json(['success' => true, 'dados' => $registros]);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar histórico: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao listar registros'], 500);
        }
    }

    /**
     * Listar registros agrupados da tabela telecom_historico_contas_backup
     */
    public function listarHistoricoBackup(Request $request)
    {
        try {
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();

            $filtros = [];
            if ($empresaIdUsuario) {
                $filtros['id_empresa'] = $empresaIdUsuario;
            }
            if ($request->filled('id_empresa')) {
                $filtros['id_empresa'] = $request->id_empresa;
            }
            if ($request->filled('data_vencimento')) {
                $filtros['data_vencimento'] = $request->data_vencimento;
            }
            if ($request->filled('id_conta')) {
                $filtros['id_conta'] = $request->id_conta;
            }

            $registros = TelecomResumoAgrupadoService::listarPorVencimento(
                TelecomResumoAgrupadoService::ORIGEM_BACKUP,
                $filtros
            );

            $idEmpresaFiltro = isset($filtros['id_empresa']) ? (int) $filtros['id_empresa'] : null;
            $vencimentos = TelecomResumoAgrupadoService::vencimentosDisponiveis(
                $idEmpresaFiltro,
                TelecomResumoAgrupadoService::ORIGEM_BACKUP
            );

            return response()->json([
                'success' => true,
                'dados' => $registros,
                'vencimentos' => $vencimentos,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar backup do histórico: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro ao listar registros do backup'], 500);
        }
    }

    /**
     * Move registros do backup para telecom_historico_contas.
     */
    public function retornarBackupParaHistorico(Request $request)
    {
        return $this->executarAcaoBackup($request, 'historico');
    }

    /**
     * Move registros do backup para telecom_tratar_importacao.
     */
    public function retornarBackupParaTratamento(Request $request)
    {
        return $this->executarAcaoBackup($request, 'tratamento');
    }

    /**
     * Exclui registros da tabela telecom_historico_contas_backup.
     */
    public function excluirBackup(Request $request)
    {
        return $this->executarAcaoBackup($request, 'excluir');
    }

    /**
     * Move registros de telecom_historico_contas para telecom_historico_contas_backup.
     */
    public function moverHistoricoParaBackup(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $this->prepararSessaoTransferenciaTelecom();

            if (!Schema::hasTable('telecom_historico_contas_backup')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tabela telecom_historico_contas_backup não encontrada.',
                ], 404);
            }

            if ($request->filled('data_vencimento')) {
                $request->merge([
                    'data_vencimento' => substr(trim((string) $request->input('data_vencimento')), 0, 10),
                ]);
            }

            $filtros = $this->montarWhereTransferenciaTelecom($request, true);
            if (!empty($filtros['data_vencimento'])) {
                $data = addslashes(substr(trim((string) $filtros['data_vencimento']), 0, 10));
                $filtros['where'] = preg_replace(
                    "/data_vencimento = '[^']+'/",
                    "DATE(data_vencimento) = '{$data}'",
                    $filtros['where']
                );
            }

            $inicio = microtime(true);
            $resultado = $this->transferirHistoricoParaBackupEmLotes($filtros['where']);
            $this->atualizarResumoAposBackup($filtros, 'historico');
            $tempoDecorrido = round(microtime(true) - $inicio, 2);

            return response()->json([
                'success' => true,
                'message' => 'Registros movidos para o backup.',
                'quantidade_transferida' => $resultado['quantidade_transferida'] ?? 0,
                'quantidade_removida' => $resultado['quantidade_removida'] ?? 0,
                'lotes' => $resultado['lotes'] ?? 0,
                'tempo_segundos' => $tempoDecorrido,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            \Log::error('Erro ao mover histórico para backup: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao mover registros para o backup: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function executarAcaoBackup(Request $request, string $acao)
    {
        try {
            $this->clearOutputBuffer();
            $this->prepararSessaoTransferenciaTelecom();

            if (!Schema::hasTable('telecom_historico_contas_backup')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tabela telecom_historico_contas_backup não encontrada.',
                ], 404);
            }

            if ($request->filled('data_vencimento')) {
                $request->merge([
                    'data_vencimento' => substr(trim((string) $request->input('data_vencimento')), 0, 10),
                ]);
            }

            $filtros = $this->montarWhereTransferenciaTelecom($request, true);
            if (!empty($filtros['data_vencimento'])) {
                $data = addslashes(substr(trim((string) $filtros['data_vencimento']), 0, 10));
                $filtros['where'] = preg_replace(
                    "/data_vencimento = '[^']+'/",
                    "DATE(data_vencimento) = '{$data}'",
                    $filtros['where']
                );
            }
            $inicio = microtime(true);

            if ($acao === 'excluir') {
                $resultado = $this->excluirBackupEmLotes($filtros['where']);
            } else {
                $destino = $acao === 'historico' ? 'telecom_historico_contas' : 'telecom_tratar_importacao';
                $resultado = $this->transferirBackupEmLotes($destino, $filtros['where']);
                $this->atualizarResumoAposBackup($filtros, $acao);
            }

            $tempoDecorrido = round(microtime(true) - $inicio, 2);
            $qtd = $acao === 'excluir'
                ? ($resultado['quantidade_removida'] ?? 0)
                : ($resultado['quantidade_transferida'] ?? 0);

            $mensagens = [
                'historico' => 'Registros retornados para o histórico de contas.',
                'tratamento' => 'Registros retornados para tratamento.',
                'excluir' => 'Registros excluídos do backup.',
            ];

            return response()->json([
                'success' => true,
                'message' => $mensagens[$acao] ?? 'Operação concluída.',
                'quantidade_transferida' => $resultado['quantidade_transferida'] ?? 0,
                'quantidade_removida' => $resultado['quantidade_removida'] ?? 0,
                'lotes' => $resultado['lotes'] ?? 0,
                'tempo_segundos' => $tempoDecorrido,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            \Log::error('Erro na ação de backup (' . $acao . '): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao executar a ação no backup: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function atualizarResumoAposBackup(array $filtros, string $acao): void
    {
        $origemResumo = $acao === 'historico'
            ? TelecomResumoAgrupadoService::ORIGEM_HISTORICO
            : TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO;

        $idEmpresa = $filtros['id_empresa'];
        $idOperadora = $filtros['id_operadora'];
        $idConta = $filtros['id_conta'];
        $dataVencimento = $filtros['data_vencimento'];

        if ($idConta !== null && $idConta !== '' && is_numeric($idConta) && (int) $idConta > 0) {
            TelecomResumoAgrupadoService::atualizarGrupo(
                $origemResumo,
                $idEmpresa,
                $idOperadora,
                $idConta,
                $dataVencimento
            );
            return;
        }

        TelecomResumoAgrupadoService::atualizarPorVencimento(
            $origemResumo,
            $idEmpresa,
            $idOperadora,
            $dataVencimento
        );
    }

    private function transferirBackupEmLotes(string $destino, string $whereClause, int $tamanhoLote = 2000): array
    {
        $origem = 'telecom_historico_contas_backup';
        if (!in_array($destino, ['telecom_historico_contas', 'telecom_tratar_importacao'], true)) {
            throw new \InvalidArgumentException('Destino inválido para o backup.');
        }

        $totalOrigem = (int) DB::table($origem)->whereRaw($whereClause)->count();
        if ($totalOrigem === 0) {
            return [
                'quantidade_transferida' => 0,
                'quantidade_removida' => 0,
                'total_origem' => 0,
                'lotes' => 0,
            ];
        }

        $transferidos = 0;
        $lotes = 0;

        while (true) {
            $ids = DB::table($origem)
                ->whereRaw($whereClause)
                ->orderBy('id')
                ->limit($tamanhoLote)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $lotes++;

            DB::beginTransaction();
            try {
                $this->inserirLoteTransferenciaTelecom($origem, $destino, $ids);

                $qtdLote = DB::table($origem)->whereIn('id', $ids)->delete();
                DB::commit();
                $transferidos += $qtdLote;
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        return [
            'quantidade_transferida' => $transferidos,
            'quantidade_removida' => $transferidos,
            'total_origem' => $totalOrigem,
            'lotes' => $lotes,
        ];
    }

    private function transferirHistoricoParaBackupEmLotes(string $whereClause, int $tamanhoLote = 2000): array
    {
        $origem = 'telecom_historico_contas';
        $totalOrigem = (int) DB::table($origem)->whereRaw($whereClause)->count();
        if ($totalOrigem === 0) {
            return [
                'quantidade_transferida' => 0,
                'quantidade_removida' => 0,
                'total_origem' => 0,
                'lotes' => 0,
            ];
        }

        $transferidos = 0;
        $lotes = 0;

        while (true) {
            $ids = DB::table($origem)
                ->whereRaw($whereClause)
                ->orderBy('id')
                ->limit($tamanhoLote)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $lotes++;

            DB::beginTransaction();
            try {
                $this->inserirLoteTransferenciaTelecom($origem, 'telecom_historico_contas_backup', $ids);

                $qtdLote = DB::table($origem)->whereIn('id', $ids)->delete();
                DB::commit();
                $transferidos += $qtdLote;
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        return [
            'quantidade_transferida' => $transferidos,
            'quantidade_removida' => $transferidos,
            'total_origem' => $totalOrigem,
            'lotes' => $lotes,
        ];
    }

    private function excluirBackupEmLotes(string $whereClause, int $tamanhoLote = 2000): array
    {
        $origem = 'telecom_historico_contas_backup';
        $totalOrigem = (int) DB::table($origem)->whereRaw($whereClause)->count();
        if ($totalOrigem === 0) {
            return [
                'quantidade_transferida' => 0,
                'quantidade_removida' => 0,
                'total_origem' => 0,
                'lotes' => 0,
            ];
        }

        $removidos = 0;
        $lotes = 0;

        while (true) {
            $ids = DB::table($origem)
                ->whereRaw($whereClause)
                ->orderBy('id')
                ->limit($tamanhoLote)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $lotes++;
            $removidos += DB::table($origem)->whereIn('id', $ids)->delete();
        }

        return [
            'quantidade_transferida' => 0,
            'quantidade_removida' => $removidos,
            'total_origem' => $totalOrigem,
            'lotes' => $lotes,
        ];
    }
    public function listarEventosCobranca(Request $request)
    {
        try {
            \Log::info('ðŸ“‹ Listando eventos disponÃ­veis para cobranÃ§a...');
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
            
            // Buscar eventos distintos da tabela
            $eventos = \DB::table('telecom_tratar_importacao')
                ->select('secao')
                ->whereNotNull('secao')
                ->where('secao', '!=', '')
                ->when($empresaIdUsuario, fn($query) => $query->where('id_empresa', $empresaIdUsuario))
                ->distinct()
                ->orderBy('secao', 'asc')
                ->get();
            
            \Log::info('âœ… Total de eventos distintos: ' . $eventos->count());
            
            return response()->json([
                'success' => true,
                'eventos' => $eventos
            ]);
            
        } catch (\Exception $e) {
            \Log::error('âŒ Erro ao listar eventos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar eventos.'
            ], 500);
        }
    }
    
    /**
     * Listar posiÃ§Ãµes PF (PosiÃ§Ã£o Fatura) distintas disponÃ­veis para filtro
     */
    public function listarPosicoesCobranca(Request $request)
    {
        try {
            \Log::info('ðŸ“‹ Listando posiÃ§Ãµes PF disponÃ­veis para cobranÃ§a...');
            
            // Buscar posiÃ§Ãµes PF distintas da tabela
            $posicoes = \DB::table('telecom_tratar_importacao')
                ->select('pf')
                ->whereNotNull('pf')
                ->where('pf', '!=', '')
                ->distinct()
                ->orderBy('pf', 'asc')
                ->get();
            
            \Log::info('âœ… Total de posiÃ§Ãµes PF distintas: ' . $posicoes->count());
            
            return response()->json([
                'success' => true,
                'posicoes' => $posicoes
            ]);
            
        } catch (\Exception $e) {
            \Log::error('âŒ Erro ao listar posiÃ§Ãµes PF: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar posiÃ§Ãµes PF.'
            ], 500);
        }
    }
    
    /**
     * Listar valores VE distintos disponÃ­veis para filtro
     */
    public function listarVeCobranca(Request $request)
    {
        try {
            \Log::info('ðŸ“‹ Listando valores VE disponÃ­veis para cobranÃ§a...');
            
            // Buscar valores VE distintos da tabela
            $valoresVe = \DB::table('telecom_tratar_importacao')
                ->select('ve')
                ->whereNotNull('ve')
                ->distinct()
                ->orderBy('ve', 'asc')
                ->get();
            
            \Log::info('âœ… Total de valores VE distintos: ' . $valoresVe->count());
            
            return response()->json([
                'success' => true,
                'valores_ve' => $valoresVe
            ]);
            
        } catch (\Exception $e) {
            \Log::error('âŒ Erro ao listar valores VE: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar valores VE.'
            ], 500);
        }
    }
    
    /**
     * Listar registros de cobranÃ§a por telefone
     */
    public function listarCobranca(Request $request)
    {
        try {
            $telefone = $request->input('telefone');
            
            \Log::info('ðŸ” [COBRANÃ‡A] Iniciando busca de registros');
            \Log::info('ðŸ“ž [COBRANÃ‡A] Telefone recebido: ' . ($telefone ?? 'NULL'));
            \Log::info('ðŸ“Š [COBRANÃ‡A] Todos os parÃ¢metros: ' . json_encode($request->all()));
            
            if (!$telefone) {
                \Log::warning('âš ï¸ [COBRANÃ‡A] Telefone nÃ£o informado');
                return response()->json([
                    'success' => false,
                    'message' => 'Informe um telefone para buscar os registros.'
                ], 400);
            }
            
            \Log::info('âœ… [COBRANÃ‡A] Executando query na tabela telecom_tratar_importacao...');
            
            // Buscar registros diretamente da tabela telecom_tratar_importacao
            $registros = \DB::table('telecom_tratar_importacao')
                ->select('id', 'tel', 'secao', 'data', 'hora', 'quantidade', 'valor', 'valor_empresa', 've')
                ->where('tel', 'LIKE', '%' . $telefone . '%')
                ->orderBy('id', 'desc')
                ->limit(500)
                ->get();
            
            \Log::info('âœ… [COBRANÃ‡A] Query executada com sucesso');
            \Log::info('âœ… [COBRANÃ‡A] Total de registros encontrados: ' . $registros->count());
            
            // Converter para array para garantir JSON vÃ¡lido
            $dados = $registros->map(function($item) {
                return [
                    'id' => $item->id,
                    'tel' => $item->tel,
                    'secao' => $item->secao,
                    'data' => $item->data,
                    'hora' => $item->hora,
                    'quantidade' => $item->quantidade,
                    'valor' => $item->valor,
                    'valor_empresa' => $item->valor_empresa,
                    've' => $item->ve
                ];
            })->toArray();
            
            \Log::info('âœ… [COBRANÃ‡A] Retornando resposta JSON');
            
            return response()->json([
                'success' => true,
                'dados' => $dados,
                'total' => count($dados)
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            \Log::error('âŒ [COBRANÃ‡A] Erro ao listar registros: ' . $e->getMessage());
            \Log::error('âŒ [COBRANÃ‡A] Linha do erro: ' . $e->getLine());
            \Log::error('âŒ [COBRANÃ‡A] Arquivo: ' . $e->getFile());
            \Log::error('âŒ [COBRANÃ‡A] Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar registros: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Salvar alteraÃ§Ãµes em registro de cobranÃ§a
     */
    public function salvarCobranca(Request $request)
    {
        try {
            $id = $request->input('id');
            $valorEmpresa = $request->input('valor_empresa');
            $ve = $request->input('ve');
            
            \Log::info('ðŸ’¾ [COBRANÃ‡A] Salvando registro ID: ' . $id, [
                'valor_empresa' => $valorEmpresa,
                've' => $ve
            ]);
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID do registro nÃ£o informado.'
                ], 400);
            }
            
            // Atualizar apenas valor_empresa e ve
            $updated = \DB::table('telecom_tratar_importacao')
                ->where('id', $id)
                ->update([
                    'valor_empresa' => $valorEmpresa,
                    've' => $ve
                ]);
            
            if ($updated) {
                \Log::info('âœ… [COBRANÃ‡A] Registro atualizado com sucesso');
                return response()->json([
                    'success' => true,
                    'message' => 'Registro salvo com sucesso!'
                ]);
            } else {
                \Log::warning('âš ï¸ [COBRANÃ‡A] Nenhum registro foi atualizado');
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhuma alteraÃ§Ã£o foi realizada.'
                ], 400);
            }
            
        } catch (\Exception $e) {
            \Log::error('âŒ [COBRANÃ‡A] Erro ao salvar: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar registro.'
            ], 500);
        }
    }
    
    /**
     * Excluir registro de cobranÃ§a
     */
    public function excluirCobranca(Request $request)
    {
        try {
            $id = $request->input('id');
            
            \Log::info('ðŸ—‘ï¸ [COBRANÃ‡A] Excluindo registro ID: ' . $id);
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID do registro nÃ£o informado.'
                ], 400);
            }
            
            // Excluir registro da tabela telecom_tratar_importacao
            $deleted = \DB::table('telecom_tratar_importacao')
                ->where('id', $id)
                ->delete();
            
            if ($deleted) {
                \Log::info('âœ… [COBRANÃ‡A] Registro excluÃ­do com sucesso');
                return response()->json([
                    'success' => true,
                    'message' => 'Registro excluÃ­do com sucesso!'
                ]);
            } else {
                \Log::warning('âš ï¸ [COBRANÃ‡A] Nenhum registro foi excluÃ­do');
                return response()->json([
                    'success' => false,
                    'message' => 'Registro nÃ£o encontrado.'
                ], 404);
            }
            
        } catch (\Exception $e) {
            \Log::error('âŒ [COBRANÃ‡A] Erro ao excluir: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir registro.'
            ], 500);
        }
    }

    
    /**
     * Exportar relatÃ³rio de fechamento (lista detalhada) para Excel
     */
    public function exportarRelatorioFechamento(Request $request)
    {
        // Verificar se Ã© solicitaÃ§Ã£o EXPLÃCITA de template RFECH (apenas se template='rfech' ou 'relfech' for enviado)
        // TEMPLATE RFECH: Use este template sempre que precisar gerar arquivo Excel com o mesmo cÃ³digo e layout
        // Para usar: passe template='rfech' ou template='relfech' no request
        $templateRequest = $request->input('template', 'relfech');
        $templateRequestLower = strtolower(trim((string) $templateRequest));

        // Relatório de Fechamento (botão Gerar e Fech Unimed 1) usa o mesmo template RelFech
        if ($templateRequestLower === '' || $templateRequestLower === 'relfech' || $templateRequestLower === 'rfech') {
            \Log::info('Solicitação de template RFECH detectada');
            return $this->templateRelatorioFechamento($request);
        }
        
        try {
            // ConfiguraÃ§Ãµes ULTRA otimizadas para performance
            set_time_limit(600); // 10 minutos
            ini_set('memory_limit', '1024M'); // 1GB
            ini_set('max_execution_time', '600');
            ini_set('max_input_time', '600');
            
            \Log::info('Exportando relatÃ³rio de fechamento (versÃ£o otimizada)', $request->all());
            
            // Limpar output buffer
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            
            $usarHistorico = $request->has('usar_historico')
                ? $request->boolean('usar_historico')
                : true;
            $baseQuery = $this->construirQueryBaseFechamento($request, $usarHistorico);
            $query = $baseQuery['query'];
            $alias = $baseQuery['alias'];
            $pfDisponivel = $baseQuery['pf_disponivel'];
            $subSecaoDisponivel = $baseQuery['sub_secao_disponivel'];
            $valorExpr = $baseQuery['valor_expr'];
            $valorEmpresaExpr = $baseQuery['valor_empresa_expr'];
            $duracaoExpr = $baseQuery['duracao_expr'];

            $franquiaExpr = $this->montarExpressaoCategoria('franquia', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $servAdicExpr = $this->montarExpressaoCategoria('serv adic', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $multaExpr = $this->montarExpressaoCategoria('multa', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $aparelhosExpr = $this->montarExpressaoCategoria('aparelhos', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $vozExpr = $this->montarExpressaoCategoria('voz', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $dadosExpr = $this->montarExpressaoCategoria('dados', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $smsExpr = $this->montarExpressaoCategoria('sms', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $outrosExpr = $this->montarExpressaoCategoria('outros', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $vdiExpr = $this->montarExpressaoCategoria('vdi', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $utilDadosExprRaw = $this->montarExpressaoCategoria('dados', $pfDisponivel, $duracaoExpr, $alias, $subSecaoDisponivel);
            $utilDadosExpr = "ROUND(({$utilDadosExprRaw}) / 1024, 2)";
            $totalOperExpr = "SUM({$valorExpr})";
            $receitaExpr = "SUM({$valorEmpresaExpr} - {$valorExpr})";
            $totalEmpresaExpr = "SUM({$valorEmpresaExpr})";
            $consumoExpr = "({$vozExpr} + {$dadosExpr} + {$smsExpr})";
            $diferencaExpr = "(COALESCE(t.contrato_oper, 0) - ({$franquiaExpr} + {$servAdicExpr}))";

            $observacoesExpr = "CASE 
                        WHEN {$multaExpr} > 0 THEN 'Multa'
                        WHEN {$consumoExpr} > 0 THEN 'Consumo Excedente'
                        WHEN {$vdiExpr} > 0 THEN 'CobranÃ§a Internacional'
                        WHEN {$outrosExpr} > 0 THEN 'Outros'
                        WHEN {$aparelhosExpr} > 0 THEN 'Aparelho'
                        WHEN ({$franquiaExpr} + {$servAdicExpr}) > COALESCE(t.contrato_oper, 0) THEN 'Franquia Divergente'
                        ELSE 'OK'
                    END";

            $selectCampos = [
                "{$alias}.data_vencimento as vencimento",
                "c.nome_conta as conta",
                "{$alias}.tel as telefone",
                "COALESCE(col.nome_colaborador, 'N/A') as colaborador",
                "COALESCE(cc1.nome_cc, 'N/A') as cc1",
                "COALESCE(cc2.nome_cc, 'N/A') as cc2",
                "COALESCE(t.contrato_oper, 0) as contratado_oper",
                "{$utilDadosExpr} as consumo_mb",
                "{$franquiaExpr} as franquia",
                "{$servAdicExpr} as serv_adic",
                "{$multaExpr} as multa",
                "{$aparelhosExpr} as aparelhos",
                "{$vozExpr} as voz",
                "{$dadosExpr} as dados",
                "{$smsExpr} as sms",
                "{$outrosExpr} as outros",
                "{$vdiExpr} as vdi",
                "{$totalOperExpr} as total_oper",
                "{$receitaExpr} as receita",
                "{$totalEmpresaExpr} as total_empresa",
                "{$diferencaExpr} as diferenca",
                "{$observacoesExpr} as observacoes",
            ];

            $query->selectRaw(implode(",\n", $selectCampos))
                ->groupBy("{$alias}.data_vencimento", "{$alias}.tel", 'c.nome_conta', 'col.nome_colaborador', 'cc1.nome_cc', 'cc2.nome_cc', 't.contrato_oper')
                ->orderBy("{$alias}.data_vencimento", 'asc')
                ->orderBy('c.nome_conta', 'asc')
                ->orderBy("{$alias}.tel", 'asc')
                ->orderBy('col.nome_colaborador', 'asc')
                ->limit(10000); // Aumentado o limite para mais dados
            
            // Executar consulta com timeout
            $startTime = microtime(true);
            $dados = $query->get();
            $executionTime = microtime(true) - $startTime;
            
            // Log de performance
            \Log::info('Consulta executada em ' . round($executionTime, 2) . ' segundos');
            \Log::info('Registros encontrados: ' . $dados->count());
            
            if ($dados->isEmpty()) {
                return redirect()->back()->with('error', 'Nenhum dado encontrado para exportar.');
            }
            
            // Se a consulta demorou muito, usar mÃ©todo simplificado
            if ($executionTime > 30 && !$usarHistorico) {
                \Log::warning('Consulta lenta detectada (' . round($executionTime, 2) . 's), usando mÃ©todo simplificado');
                return $this->exportarRelatorioFechamentoSimplificado($request);
            }
            
            // Configurar locale para portuguÃªs brasileiro e UTF-8
            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            
            // Usar mÃ©todo privado para corrigir UTF-8
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Criar Excel completo - MODELO RELFECH
            $spreadsheet = new Spreadsheet();
            
            // PLANILHA 1: CAPA (Primeira aba)
            $capaSheet = $spreadsheet->getActiveSheet();
            $capaSheet->setTitle('Capa');
            
            // Criar planilha Capa simplificada
            $this->criarPlanilhaCapaSimplificada($capaSheet, $dados, $request);
            
            // PLANILHA 2: RESUMO TELEFONES
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('Resumo Telefones');
            
            // Adicionar botÃ£o de retorno para Capa (linha 1, coluna A)
            $this->adicionarBotaoRetornoCapa($sheet);
            
            // TÃ­tulo principal (linha 1) - MODELO RELFECH - voltar como era antes
            $sheet->setCellValue('A1', 'RELFECH - RELATÃ“RIO DE FECHAMENTO');
            $sheet->mergeCells('A1:T1');
            
            // Estilo do tÃ­tulo - fundo azul marinho e fonte branca em negrito
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheet->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Totalizadores (linha 2) - MODELO RELFECH
            $ultimaLinha = $dados->count() + 3;
            $sheet->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ultimaLinha . ')'); // Consumo MB
            $sheet->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ultimaLinha . ')'); // Consumo MB
            $sheet->setCellValue('H2', '=SUBTOTAL(9,H4:H' . $ultimaLinha . ')'); // Franquia
            $sheet->setCellValue('I2', '=SUBTOTAL(9,I4:I' . $ultimaLinha . ')'); // Serv Adic
            $sheet->setCellValue('J2', '=SUBTOTAL(9,J4:J' . $ultimaLinha . ')'); // Multa
            $sheet->setCellValue('K2', '=SUBTOTAL(9,K4:K' . $ultimaLinha . ')'); // Aparelho
            $sheet->setCellValue('L2', '=SUBTOTAL(9,L4:L' . $ultimaLinha . ')'); // Consumo
            $sheet->setCellValue('M2', '=SUBTOTAL(9,M4:M' . $ultimaLinha . ')'); // Uso Exterior
            $sheet->setCellValue('N2', '=SUBTOTAL(9,N4:N' . $ultimaLinha . ')'); // Outros
            $sheet->setCellValue('O2', '=SUBTOTAL(9,O4:O' . $ultimaLinha . ')'); // Valor Operadora
            $sheet->setCellValue('P2', '=SUBTOTAL(9,P4:P' . $ultimaLinha . ')'); // Receita/Taxa ADM
            $sheet->setCellValue('Q2', '=SUBTOTAL(9,Q4:Q' . $ultimaLinha . ')'); // Valor Empresa
            $sheet->setCellValue('R2', '=SUBTOTAL(9,R4:R' . $ultimaLinha . ')'); // Contrato Oper
            $sheet->setCellValue('S2', '=SUBTOTAL(9,S4:S' . $ultimaLinha . ')'); // DiferenÃ§a
            $sheet->setCellValue('T2', ''); // ObservaÃ§Ã£o - sem soma
            
            // CabeÃ§alhos (linha 3) - MODELO RELFECH - ajustado para comeÃ§ar na linha 3
            $sheet->setCellValue('A3', 'QTD');
            $sheet->setCellValue('B3', 'Conta');
            $sheet->setCellValue('C3', 'Telefone');
            $sheet->setCellValue('D3', 'CC1/Singular');
            $sheet->setCellValue('E3', 'CC2/CC');
            $sheet->setCellValue('F3', 'Colaborador/Portador');
            $sheet->setCellValue('G3', 'Consumo MB');
            $sheet->setCellValue('H3', 'Franquia');
            $sheet->setCellValue('I3', 'Serv. Adic.');
            $sheet->setCellValue('J3', 'Multa');
            $sheet->setCellValue('K3', 'Aparelho');
            $sheet->setCellValue('L3', 'Consumo');
            $sheet->setCellValue('M3', 'Uso Exterior');
            $sheet->setCellValue('N3', 'Outros');
            $sheet->setCellValue('O3', 'Valor Operadora');
            $sheet->setCellValue('P3', 'Receita/Taxa ADM');
            $sheet->setCellValue('Q3', 'Valor Empresa');
            $sheet->setCellValue('R3', 'Contrato Oper');
            $sheet->setCellValue('S3', 'DiferenÃ§a');
            $sheet->setCellValue('T3', 'ObservaÃ§Ã£o');
            
            // Estilo dos cabeÃ§alhos das colunas - fonte tamanho 10
            $sheet->getStyle('A3:T3')->getFont()->setBold(true)->setSize(10);
            $sheet->getStyle('A3:T3')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA'); // Fundo roxo claro
            $sheet->getStyle('A3:T3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Inserir dados (linha 4 em diante) - MODELO RELFECH - ajustado para comeÃ§ar na linha 4
            $row = 4;
            foreach ($dados as $item) {
                $sheet->setCellValue('A' . $row, $row - 3); // ID sequencial
                $sheet->setCellValue('B' . $row, $ensureUTF8($item->conta ?? 'N/A'));
                $sheet->setCellValue('C' . $row, $ensureUTF8($item->telefone ?? ''));
                $sheet->setCellValue('D' . $row, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheet->setCellValue('E' . $row, $ensureUTF8($item->cc2 ?? 'N/A'));
                
                // Traduzir colaborador
                $colaborador = $item->colaborador ?? 'N/A';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheet->setCellValue('F' . $row, $ensureUTF8($colaborador));
                
                $sheet->setCellValue('G' . $row, (float)$item->consumo_mb);
                $sheet->setCellValue('H' . $row, (float)$item->franquia);
                $sheet->setCellValue('I' . $row, (float)$item->serv_adic);
                $sheet->setCellValue('J' . $row, (float)$item->multa);
                $sheet->setCellValue('K' . $row, (float)$item->aparelhos);
                $sheet->setCellValue('L' . $row, (float)($item->voz + $item->dados + $item->sms)); // Consumo total
                $sheet->setCellValue('M' . $row, (float)$item->vdi); // Uso Exterior
                $sheet->setCellValue('N' . $row, (float)$item->outros);
                $sheet->setCellValue('O' . $row, (float)$item->total_oper);
                $sheet->setCellValue('P' . $row, (float)$item->receita);
                $sheet->setCellValue('Q' . $row, (float)$item->total_empresa);
                $sheet->setCellValue('R' . $row, (float)$item->contratado_oper);
                $sheet->setCellValue('S' . $row, (float)$item->diferenca);
                $sheet->setCellValue('T' . $row, $ensureUTF8($item->observacoes ?? ''));
                $row++;
            }
            
            // Estilo dos registros - fonte tamanho 8
            $sheet->getStyle('A4:T' . ($row - 1))->getFont()->setSize(8);
            
            // Auto-ajustar largura das colunas
            foreach (range('A', 'T') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Atualizar totalizadores com intervalo correto - MODELO RELFECH
            if ($row > 4) {
                $ultimaLinha = $row - 1;
                $sheet->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ultimaLinha . ')'); // Utiliz Dados (MB)
                $sheet->setCellValue('H2', '=SUBTOTAL(9,H4:H' . $ultimaLinha . ')');
                $sheet->setCellValue('I2', '=SUBTOTAL(9,I4:I' . $ultimaLinha . ')');
                $sheet->setCellValue('J2', '=SUBTOTAL(9,J4:J' . $ultimaLinha . ')');
                $sheet->setCellValue('K2', '=SUBTOTAL(9,K4:K' . $ultimaLinha . ')');
                $sheet->setCellValue('L2', '=SUBTOTAL(9,L4:L' . $ultimaLinha . ')');
                $sheet->setCellValue('M2', '=SUBTOTAL(9,M4:M' . $ultimaLinha . ')');
                $sheet->setCellValue('N2', '=SUBTOTAL(9,N4:N' . $ultimaLinha . ')');
                $sheet->setCellValue('O2', '=SUBTOTAL(9,O4:O' . $ultimaLinha . ')');
                $sheet->setCellValue('P2', '=SUBTOTAL(9,P4:P' . $ultimaLinha . ')');
                $sheet->setCellValue('Q2', '=SUBTOTAL(9,Q4:Q' . $ultimaLinha . ')');
                $sheet->setCellValue('R2', '=SUBTOTAL(9,R4:R' . $ultimaLinha . ')');
                $sheet->setCellValue('S2', '=SUBTOTAL(9,S4:S' . $ultimaLinha . ')');
                $sheet->setCellValue('T2', '');
            }
            
            // Aplicar filtros automÃ¡ticos - MODELO RELFECH
            $sheet->setAutoFilter('A3:T3');
            
            // Estilos e formataÃ§Ã£o
            $headerStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '366092']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ];
            
            $totalizadorStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '000000']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C0C0C0']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ],
                    'bottom' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];
            
            $dadosStyle = [
                'font' => [
                    'size' => 8
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ]
            ];
            
            // Aplicar estilos - MODELO RELFECH
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            $sheet->getStyle('A3:T3')->applyFromArray($headerStyle);
            $sheet->getStyle('G2:S2')->applyFromArray($totalizadorStyle);
            $sheet->getStyle('A4:T' . ($row - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros - MODELO RELFECH
            $sheet->getStyle('G4:S' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('G2:S2')->getNumberFormat()->setFormatCode('#,##0.00');
            
            // Auto-ajustar larguras das colunas - MODELO RELFECH
            foreach (range('A', 'T') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // ========== PLANILHA 3: TOTALIZADOR POR CC1 ==========
            $sheetCC1 = $spreadsheet->createSheet();
            $sheetCC1->setTitle('Totalizador CC1');
            
            // Adicionar botÃ£o de retorno para Capa
            $this->adicionarBotaoRetornoCapa($sheetCC1);
            
            // Criar nova query para agrupar por CC1 e somar valor_empresa
            $queryCC1Base = $this->construirQueryBaseFechamento($request, $usarHistorico);
            $queryCC1 = $queryCC1Base['query'];
            $aliasCC1 = $queryCC1Base['alias'];
            $valorEmpresaExprCC1 = $queryCC1Base['valor_empresa_expr'];
            
            $valorExprCC1 = $queryCC1Base['valor_expr'];
            
            $queryCC1->selectRaw('
                    COALESCE(cc1.nome_cc, "N/A") as cc1,
                    COUNT(DISTINCT ' . $aliasCC1 . '.tel) as qtd_telefones,
                    SUM(' . $valorExprCC1 . ') as total_valor_operadora,
                    SUM(' . $valorEmpresaExprCC1 . ') as total_valor_empresa
                ')
                ->groupBy('cc1.nome_cc')
                ->orderBy('cc1.nome_cc', 'asc');
            
            $dadosCC1 = $queryCC1->get();
            
            // TÃ­tulo da planilha (coluna B a D, coluna A reservada para botÃ£o de retorno)
            $sheetCC1->setCellValue('B1', 'TOTALIZADOR POR SINGULAR');
            $sheetCC1->mergeCells('B1:D1');
            $sheetCC1->getStyle('B1')->getFont()->setBold(true)->setSize(14);
            $sheetCC1->getStyle('B1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos (linha 3)
            $sheetCC1->setCellValue('B3', 'Singular');
            $sheetCC1->setCellValue('C3', 'Qtd Telefones');
            $sheetCC1->setCellValue('D3', 'Total Operadora');
            $sheetCC1->setCellValue('E3', 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos
            $sheetCC1->getStyle('B3:E3')->getFont()->setBold(true)->setSize(10);
            $sheetCC1->getStyle('B3:E3')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetCC1->getStyle('B3:E3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Inserir dados comeÃ§ando na linha 5, coluna B
            $rowCC1 = 5;
            $totalGeral = 0;
            foreach ($dadosCC1 as $item) {
                $sheetCC1->setCellValue('B' . $rowCC1, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheetCC1->setCellValue('C' . $rowCC1, (int)$item->qtd_telefones);
                $sheetCC1->setCellValue('D' . $rowCC1, (float)$item->total_valor_operadora);
                $sheetCC1->setCellValue('E' . $rowCC1, (float)$item->total_valor_empresa);
                $totalGeral += (float)$item->total_valor_empresa;
                $rowCC1++;
            }
            
            // Linha de total geral
            $rowTotal = $rowCC1;
            $sheetCC1->setCellValue('B' . $rowTotal, 'TOTAL GERAL');
            $sheetCC1->setCellValue('C' . $rowTotal, '=SUM(C5:C' . ($rowCC1 - 1) . ')');
            $sheetCC1->setCellValue('D' . $rowTotal, '=SUM(D5:D' . ($rowCC1 - 1) . ')');
            $sheetCC1->setCellValue('E' . $rowTotal, '=SUM(E5:E' . ($rowCC1 - 1) . ')');
            
            // Estilo da linha de total
            $sheetCC1->getStyle('B' . $rowTotal . ':E' . $rowTotal)->getFont()->setBold(true);
            $sheetCC1->getStyle('B' . $rowTotal . ':E' . $rowTotal)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados
            $sheetCC1->getStyle('B5:E' . ($rowCC1 - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros
            $sheetCC1->getStyle('D5:E' . $rowTotal)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetCC1->getStyle('C5:C' . $rowTotal)->getNumberFormat()->setFormatCode('#,##0');
            
            // Auto-ajustar larguras
            $sheetCC1->getColumnDimension('B')->setAutoSize(true);
            $sheetCC1->getColumnDimension('C')->setAutoSize(true);
            $sheetCC1->getColumnDimension('D')->setAutoSize(true);
            $sheetCC1->getColumnDimension('E')->setAutoSize(true);
            
            // Bordas
            $sheetCC1->getStyle('B3:E' . $rowTotal)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // ========== TABELA CC2 - 3 linhas apÃ³s a Ãºltima linha da tabela CC1 ==========
            $rowCC2Start = $rowTotal + 3;
            
            // Criar query para agrupar por CC2 e somar valor_empresa
            $queryCC2Base = $this->construirQueryBaseFechamento($request, $usarHistorico);
            $queryCC2 = $queryCC2Base['query'];
            $aliasCC2 = $queryCC2Base['alias'];
            $valorExprCC2 = $queryCC2Base['valor_expr'];
            $valorEmpresaExprCC2 = $queryCC2Base['valor_empresa_expr'];
            
            $queryCC2->selectRaw('
                    COALESCE(cc2.nome_cc, "N/A") as cc2,
                    COUNT(DISTINCT ' . $aliasCC2 . '.tel) as qtd_telefones,
                    SUM(' . $valorExprCC2 . ') as total_valor_operadora,
                    SUM(' . $valorEmpresaExprCC2 . ') as total_valor_empresa
                ')
                ->groupBy('cc2.nome_cc')
                ->orderBy('cc2.nome_cc', 'asc');
            
            $dadosCC2 = $queryCC2->get();
            
            // TÃ­tulo da tabela CC2
            $sheetCC1->setCellValue('B' . $rowCC2Start, 'TOTALIZADOR POR CENTRO DE CUSTO');
            $sheetCC1->mergeCells('B' . $rowCC2Start . ':E' . $rowCC2Start);
            $sheetCC1->getStyle('B' . $rowCC2Start)->getFont()->setBold(true)->setSize(14);
            $sheetCC1->getStyle('B' . $rowCC2Start)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos CC2 (2 linhas apÃ³s o tÃ­tulo)
            $rowCC2Header = $rowCC2Start + 2;
            $sheetCC1->setCellValue('B' . $rowCC2Header, 'Centro de Custo');
            $sheetCC1->setCellValue('C' . $rowCC2Header, 'Qtd Telefones');
            $sheetCC1->setCellValue('D' . $rowCC2Header, 'Total Operadora');
            $sheetCC1->setCellValue('E' . $rowCC2Header, 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos CC2
            $sheetCC1->getStyle('B' . $rowCC2Header . ':E' . $rowCC2Header)->getFont()->setBold(true)->setSize(10);
            $sheetCC1->getStyle('B' . $rowCC2Header . ':E' . $rowCC2Header)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetCC1->getStyle('B' . $rowCC2Header . ':E' . $rowCC2Header)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Inserir dados CC2 comeÃ§ando 2 linhas apÃ³s os cabeÃ§alhos
            $rowCC2 = $rowCC2Header + 2;
            foreach ($dadosCC2 as $item) {
                $sheetCC1->setCellValue('B' . $rowCC2, $ensureUTF8($item->cc2 ?? 'N/A'));
                $sheetCC1->setCellValue('C' . $rowCC2, (int)$item->qtd_telefones);
                $sheetCC1->setCellValue('D' . $rowCC2, (float)$item->total_valor_operadora);
                $sheetCC1->setCellValue('E' . $rowCC2, (float)$item->total_valor_empresa);
                $rowCC2++;
            }
            
            // Linha de total geral CC2
            $rowTotalCC2 = $rowCC2;
            $sheetCC1->setCellValue('B' . $rowTotalCC2, 'TOTAL GERAL');
            $sheetCC1->setCellValue('C' . $rowTotalCC2, '=SUM(C' . ($rowCC2Header + 2) . ':C' . ($rowCC2 - 1) . ')');
            $sheetCC1->setCellValue('D' . $rowTotalCC2, '=SUM(D' . ($rowCC2Header + 2) . ':D' . ($rowCC2 - 1) . ')');
            $sheetCC1->setCellValue('E' . $rowTotalCC2, '=SUM(E' . ($rowCC2Header + 2) . ':E' . ($rowCC2 - 1) . ')');
            
            // Estilo da linha de total CC2
            $sheetCC1->getStyle('B' . $rowTotalCC2 . ':E' . $rowTotalCC2)->getFont()->setBold(true);
            $sheetCC1->getStyle('B' . $rowTotalCC2 . ':E' . $rowTotalCC2)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados CC2
            $sheetCC1->getStyle('B' . ($rowCC2Header + 2) . ':E' . ($rowCC2 - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros CC2
            $sheetCC1->getStyle('D' . ($rowCC2Header + 2) . ':E' . $rowTotalCC2)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetCC1->getStyle('C' . ($rowCC2Header + 2) . ':C' . $rowTotalCC2)->getNumberFormat()->setFormatCode('#,##0');
            
            // Bordas CC2
            $sheetCC1->getStyle('B' . $rowCC2Header . ':E' . $rowTotalCC2)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // ========== TABELA POR CONTA - 3 LINHAS APÃ“S A TABELA CC2 ==========
            $rowContaStart = $rowTotalCC2 + 3;
            
            // Criar query para agrupar por conta e somar valor_empresa
            $queryContaBase = $this->construirQueryBaseFechamento($request, $usarHistorico);
            $queryConta = $queryContaBase['query'];
            $aliasConta = $queryContaBase['alias'];
            $valorExprConta = $queryContaBase['valor_expr'];
            $valorEmpresaExprConta = $queryContaBase['valor_empresa_expr'];
            
            $queryConta->selectRaw('
                    COALESCE(c.nome_conta, "N/A") as conta,
                    COUNT(DISTINCT ' . $aliasConta . '.tel) as qtd_telefones,
                    SUM(' . $valorExprConta . ') as total_valor_operadora,
                    SUM(' . $valorEmpresaExprConta . ') as total_valor_empresa
                ')
                ->groupBy('c.nome_conta')
                ->orderBy('c.nome_conta', 'asc');
            
            $dadosConta = $queryConta->get();
            
            // TÃ­tulo da tabela Conta
            $sheetCC1->setCellValue('B' . $rowContaStart, 'TOTALIZADOR POR CONTA');
            $sheetCC1->mergeCells('B' . $rowContaStart . ':E' . $rowContaStart);
            $sheetCC1->getStyle('B' . $rowContaStart)->getFont()->setBold(true)->setSize(14);
            $sheetCC1->getStyle('B' . $rowContaStart)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos Conta (2 linhas apÃ³s o tÃ­tulo)
            $rowContaHeader = $rowContaStart + 2;
            $sheetCC1->setCellValue('B' . $rowContaHeader, 'Conta');
            $sheetCC1->setCellValue('C' . $rowContaHeader, 'Qtd Telefones');
            $sheetCC1->setCellValue('D' . $rowContaHeader, 'Total Operadora');
            $sheetCC1->setCellValue('E' . $rowContaHeader, 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos Conta
            $sheetCC1->getStyle('B' . $rowContaHeader . ':E' . $rowContaHeader)->getFont()->setBold(true)->setSize(10);
            $sheetCC1->getStyle('B' . $rowContaHeader . ':E' . $rowContaHeader)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetCC1->getStyle('B' . $rowContaHeader . ':E' . $rowContaHeader)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Inserir dados Conta comeÃ§ando 2 linhas apÃ³s os cabeÃ§alhos
            $rowConta = $rowContaHeader + 2;
            foreach ($dadosConta as $item) {
                $sheetCC1->setCellValue('B' . $rowConta, $ensureUTF8($item->conta ?? 'N/A'));
                $sheetCC1->setCellValue('C' . $rowConta, (int)$item->qtd_telefones);
                $sheetCC1->setCellValue('D' . $rowConta, (float)$item->total_valor_operadora);
                $sheetCC1->setCellValue('E' . $rowConta, (float)$item->total_valor_empresa);
                $rowConta++;
            }
            
            // Linha de total geral Conta
            $rowTotalConta = $rowConta;
            $sheetCC1->setCellValue('B' . $rowTotalConta, 'TOTAL GERAL');
            $sheetCC1->setCellValue('C' . $rowTotalConta, '=SUM(C' . ($rowContaHeader + 2) . ':C' . ($rowConta - 1) . ')');
            $sheetCC1->setCellValue('D' . $rowTotalConta, '=SUM(D' . ($rowContaHeader + 2) . ':D' . ($rowConta - 1) . ')');
            $sheetCC1->setCellValue('E' . $rowTotalConta, '=SUM(E' . ($rowContaHeader + 2) . ':E' . ($rowConta - 1) . ')');
            
            // Estilo da linha de total Conta
            $sheetCC1->getStyle('B' . $rowTotalConta . ':E' . $rowTotalConta)->getFont()->setBold(true);
            $sheetCC1->getStyle('B' . $rowTotalConta . ':E' . $rowTotalConta)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados Conta
            $sheetCC1->getStyle('B' . ($rowContaHeader + 2) . ':E' . ($rowConta - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros Conta
            $sheetCC1->getStyle('D' . ($rowContaHeader + 2) . ':E' . $rowTotalConta)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetCC1->getStyle('C' . ($rowContaHeader + 2) . ':C' . $rowTotalConta)->getNumberFormat()->setFormatCode('#,##0');
            
            // Bordas Conta
            $sheetCC1->getStyle('B' . $rowContaHeader . ':E' . $rowTotalConta)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // ========== TABELA POR PORTADOR (COLUNA G) - MESMO LAYOUT ==========
            // Criar query para agrupar por colaborador e somar valor_empresa
            $queryPortadorBase = $this->construirQueryBaseFechamento($request, $usarHistorico);
            $queryPortador = $queryPortadorBase['query'];
            $aliasPortador = $queryPortadorBase['alias'];
            $valorExprPortador = $queryPortadorBase['valor_expr'];
            $valorEmpresaExprPortador = $queryPortadorBase['valor_empresa_expr'];
            
            $queryPortador->selectRaw('
                    COALESCE(col.nome_colaborador, "N/A") as portador,
                    COUNT(DISTINCT ' . $aliasPortador . '.tel) as qtd_telefones,
                    SUM(' . $valorExprPortador . ') as total_valor_operadora,
                    SUM(' . $valorEmpresaExprPortador . ') as total_valor_empresa
                ')
                ->groupBy('col.nome_colaborador')
                ->orderBy('col.nome_colaborador', 'asc');
            
            $dadosPortador = $queryPortador->get();
            
            // TÃ­tulo da tabela Portador (coluna G, linha 1)
            $sheetCC1->setCellValue('G1', 'TOTALIZADOR POR PORTADOR');
            $sheetCC1->mergeCells('G1:J1');
            $sheetCC1->getStyle('G1')->getFont()->setBold(true)->setSize(14);
            $sheetCC1->getStyle('G1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos Portador (coluna G, linha 3)
            $sheetCC1->setCellValue('G3', 'Portador');
            $sheetCC1->setCellValue('H3', 'Qtd Telefones');
            $sheetCC1->setCellValue('I3', 'Total Operadora');
            $sheetCC1->setCellValue('J3', 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos Portador
            $sheetCC1->getStyle('G3:J3')->getFont()->setBold(true)->setSize(10);
            $sheetCC1->getStyle('G3:J3')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetCC1->getStyle('G3:J3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Inserir dados Portador comeÃ§ando na linha 5, coluna G
            $rowPortador = 5;
            foreach ($dadosPortador as $item) {
                $portador = $item->portador ?? 'N/A';
                if ($portador === 'N/A' || $portador === '') {
                    $portador = 'Sem Portador';
                }
                $sheetCC1->setCellValue('G' . $rowPortador, $ensureUTF8($portador));
                $sheetCC1->setCellValue('H' . $rowPortador, (int)$item->qtd_telefones);
                $sheetCC1->setCellValue('I' . $rowPortador, (float)$item->total_valor_operadora);
                $sheetCC1->setCellValue('J' . $rowPortador, (float)$item->total_valor_empresa);
                $rowPortador++;
            }
            
            // Linha de total geral Portador
            $rowTotalPortador = $rowPortador;
            $sheetCC1->setCellValue('G' . $rowTotalPortador, 'TOTAL GERAL');
            $sheetCC1->setCellValue('H' . $rowTotalPortador, '=SUM(H5:H' . ($rowPortador - 1) . ')');
            $sheetCC1->setCellValue('I' . $rowTotalPortador, '=SUM(I5:I' . ($rowPortador - 1) . ')');
            $sheetCC1->setCellValue('J' . $rowTotalPortador, '=SUM(J5:J' . ($rowPortador - 1) . ')');
            
            // Estilo da linha de total Portador
            $sheetCC1->getStyle('G' . $rowTotalPortador . ':J' . $rowTotalPortador)->getFont()->setBold(true);
            $sheetCC1->getStyle('G' . $rowTotalPortador . ':J' . $rowTotalPortador)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados Portador
            $sheetCC1->getStyle('G5:J' . ($rowPortador - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros Portador
            $sheetCC1->getStyle('I5:J' . $rowTotalPortador)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetCC1->getStyle('H5:H' . $rowTotalPortador)->getNumberFormat()->setFormatCode('#,##0');
            
            // Auto-ajustar larguras Portador
            $sheetCC1->getColumnDimension('G')->setAutoSize(true);
            $sheetCC1->getColumnDimension('H')->setAutoSize(true);
            $sheetCC1->getColumnDimension('I')->setAutoSize(true);
            $sheetCC1->getColumnDimension('J')->setAutoSize(true);
            
            // Bordas Portador
            $sheetCC1->getStyle('G3:J' . $rowTotalPortador)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // Reordenar planilhas: Capa (0), Totalizador CC1 (1), Resumo Telefones (2)
            // Encontrar Ã­ndices das planilhas
            $capaIndex = null;
            $totalizadorIndex = null;
            $resumoIndex = null;
            
            foreach ($spreadsheet->getSheetNames() as $index => $name) {
                if ($name === 'Capa') $capaIndex = $index;
                if ($name === 'Totalizador CC1') $totalizadorIndex = $index;
                if ($name === 'Resumo Telefones') $resumoIndex = $index;
            }
            
            // Se encontrou todas as planilhas, reordenar
            if ($capaIndex !== null && $totalizadorIndex !== null && $resumoIndex !== null) {
                // Remover planilha de totalizadores da posiÃ§Ã£o atual
                $sheetTotalizador = $spreadsheet->getSheet($totalizadorIndex);
                $spreadsheet->removeSheetByIndex($totalizadorIndex);
                
                // Adicionar apÃ³s a Capa (Ã­ndice 1)
                $spreadsheet->addSheet($sheetTotalizador, 1);
            }
            
            // Adicionar botÃµes com hiperlinks na planilha Capa
            $capaSheet = $spreadsheet->getSheetByName('Capa');
            if ($capaSheet) {
                $this->adicionarBotoesHiperlinksCapa($spreadsheet, $capaSheet);
            }
            
            // Buscar nome da empresa e vencimento para nome do arquivo
            $nomeEmpresa = 'Empresa';
            $vencimento = '';
            
            if (!empty($dados) && isset($dados[0])) {
                // Buscar nome da empresa
                if (isset($dados[0]->conta)) {
                    $empresaInfo = \DB::table('telecom_contas as c')
                        ->join('telecom_empresas as e', 'c.id_empresa', '=', 'e.id')
                        ->where('c.nome_conta', $dados[0]->conta)
                        ->select('e.nome_fantasia', 'e.razao_social')
                        ->first();
                    
                    if ($empresaInfo) {
                        $nomeEmpresa = $empresaInfo->nome_fantasia ?: $empresaInfo->razao_social ?: 'Empresa';
                        $nomeEmpresa = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomeEmpresa);
                    }
                }
                
                // Buscar vencimento
                if (isset($dados[0]->vencimento)) {
                    try {
                        $vencimento = date('Y-m-d', strtotime($dados[0]->vencimento));
                    } catch (\Exception $e) {
                        $vencimento = '';
                    }
                }
            }
            
            // Nome do arquivo: Fech_nome da empresa_vencimento_data da geraÃ§Ã£o
            $dataGeracao = date('Y-m-d_H-i-s');
            $nomeArquivo = 'Fech_' . $nomeEmpresa;
            if ($vencimento) {
                $nomeArquivo .= '_' . $vencimento;
            }
            $nomeArquivo .= '_' . $dataGeracao;
            
            $writer = new Xlsx($spreadsheet);
            
            // Limpar output buffer antes do download
            $this->clearOutputBuffer();
            
            // Desabilitar exibiÃ§Ã£o de erros durante o download
            $oldErrorReporting = error_reporting(0);
            ini_set('display_errors', 0);
            
            $response = response()->streamDownload(function() use ($writer) {
                // Limpar qualquer output anterior
                if (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                $writer->save('php://output');
            }, $nomeArquivo . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'must-revalidate',
                'Pragma' => 'public',
            ]);
            
            // Restaurar error reporting
            error_reporting($oldErrorReporting);
            ini_set('display_errors', 1);
            
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('Erro ao exportar relatÃ³rio de fechamento: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao exportar relatÃ³rio: ' . $e->getMessage());
        }
    }

    /**
     * Exportar resumo de fechamento - versÃ£o simplificada com agrupamentos
     */
    public function exportarResumoFechamento(Request $request)
    {
        try {
            // ConfiguraÃ§Ãµes otimizadas
            set_time_limit(600);
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '600');
            
            \Log::info('Exportando resumo de fechamento', $request->all());
            
            // Log especÃ­fico para filtros de data de vencimento
            if ($request->filled('vencimento_inicio')) {
                \Log::info('Filtro vencimento_inicio recebido: ' . $request->vencimento_inicio);
            }
            if ($request->filled('vencimento_fim')) {
                \Log::info('Filtro vencimento_fim recebido: ' . $request->vencimento_fim);
            }
            
            // Verificar se os filtros de vencimento foram informados
            $temFiltroVencimento = $request->filled('vencimento_inicio') || $request->filled('vencimento_fim');
            if ($temFiltroVencimento) {
                \Log::info('Filtros de vencimento serÃ£o aplicados em todas as queries da exportaÃ§Ã£o');
            }
            
            // Limpar output buffer
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            
            $usarHistorico = $request->boolean('usar_historico');
            
            // Log informativo sobre a origem dos dados
            $tabelaOrigem = $usarHistorico ? 'telecom_historico_contas' : 'telecom_tratar_importacao';
            $campoVencimento = $usarHistorico ? 'thc.data_vencimento' : 'tti.data_vencimento';
            \Log::info("ðŸ“Š ExportaÃ§Ã£o iniciada - Tabela: {$tabelaOrigem}, Campo vencimento: {$campoVencimento}");
            
            if ($request->filled('vencimento_inicio') || $request->filled('vencimento_fim')) {
                $periodo = '';
                if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                    $periodo = "de {$request->vencimento_inicio} atÃ© {$request->vencimento_fim}";
                } elseif ($request->filled('vencimento_inicio')) {
                    $periodo = "a partir de {$request->vencimento_inicio}";
                } elseif ($request->filled('vencimento_fim')) {
                    $periodo = "atÃ© {$request->vencimento_fim}";
                }
                \Log::info("ðŸ“… Filtro de vencimento aplicado: {$periodo} no campo {$campoVencimento}");
            } else {
                \Log::warning("âš ï¸ ATENÃ‡ÃƒO: Nenhum filtro de vencimento informado - exportando TODOS os registros de {$tabelaOrigem}");
            }
            
            // construirQueryBaseFechamento jÃ¡ aplica os filtros de vencimento (vencimento_inicio e vencimento_fim)
            // Todas as queries que usam clone $baseQueryData['query'] herdam automaticamente esses filtros
            $baseQueryData = $this->construirQueryBaseFechamento($request, $usarHistorico);
            /** @var \Illuminate\Database\Query\Builder $query */
            $query = clone $baseQueryData['query'];
            $alias = $baseQueryData['alias'];
            $pfDisponivel = $baseQueryData['pf_disponivel'];
            $subSecaoDisponivel = $baseQueryData['sub_secao_disponivel'];
            $valorExpr = $baseQueryData['valor_expr'];
            $valorEmpresaExpr = $baseQueryData['valor_empresa_expr'];

            $franquiaExpr = $this->montarExpressaoCategoria('franquia', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $servAdicExpr = $this->montarExpressaoCategoria('serv adic', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $multaExpr = $this->montarExpressaoCategoria('multa', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $aparelhosExpr = $this->montarExpressaoCategoria('aparelhos', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $vozExpr = $this->montarExpressaoCategoria('voz', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $dadosExpr = $this->montarExpressaoCategoria('dados', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $smsExpr = $this->montarExpressaoCategoria('sms', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $outrosExpr = $this->montarExpressaoCategoria('outros', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $vdiExpr = $this->montarExpressaoCategoria('vdi', $pfDisponivel, $valorExpr, $alias, $subSecaoDisponivel);
            $totalOperExpr = "SUM({$valorExpr})";
            $consumoExpr = "({$vozExpr} + {$dadosExpr} + {$smsExpr})";
            
            // Configurar locale para portuguÃªs brasileiro e UTF-8
            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Criar Excel
            $spreadsheet = new Spreadsheet();
            
            // ========== PLANILHA 1: RESUMO FECHAMENTO (Duas tabelas lado a lado) ==========
            $sheetResumo = $spreadsheet->getActiveSheet();
            $sheetResumo->setTitle('Resumo Fechamento');
            
            // Adicionar botÃ£o de retorno para Capa (linha 1, coluna A)
            $this->adicionarBotaoRetornoCapa($sheetResumo);
            
            // TÃ­tulo principal - mesclado das linhas 1 a 3, colunas A a M - voltar como era antes
            $sheetResumo->setCellValue('A1', 'RESUMO DE FECHAMENTO');
            $sheetResumo->mergeCells('A1:M3');
            $sheetResumo->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetResumo->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080');
            $sheetResumo->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            
            // Linha 4 em branco (espaÃ§o entre tÃ­tulo e tabelas)
            
            // ========== TABELA 1: Agrupamento por Vencimento, Empresa e Conta ==========
            // CabeÃ§alhos da primeira tabela (comeÃ§ando na linha 5, apÃ³s o tÃ­tulo)
            $sheetResumo->setCellValue('A5', 'Vencimento');
            $sheetResumo->setCellValue('B5', 'Empresa');
            $sheetResumo->setCellValue('C5', 'Conta');
            $sheetResumo->setCellValue('D5', 'Valor Total Operadora');
            
            // Estilo dos cabeÃ§alhos da primeira tabela
            $sheetResumo->getStyle('A5:D5')->getFont()->setBold(true)->setSize(10);
            $sheetResumo->getStyle('A5:D5')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetResumo->getStyle('A5:D5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Agrupamento por Vencimento, Empresa e Conta
            $queryContas = clone $baseQueryData['query'];
            $dadosContas = $queryContas->selectRaw('
                    ' . $alias . '.data_vencimento as vencimento,
                    COALESCE(e.nome_fantasia, e.razao_social, "N/A") as empresa,
                    c.nome_conta as conta,
                    ' . $totalOperExpr . ' as total_oper
                ')
                ->leftJoin('telecom_empresas as e', "{$alias}.id_empresa", '=', 'e.id')
                ->groupBy($alias . '.data_vencimento', "{$alias}.id_empresa", 'e.nome_fantasia', 'e.razao_social', 'c.nome_conta')
                ->orderBy($alias . '.data_vencimento', 'asc')
                ->orderBy('e.nome_fantasia', 'asc')
                ->orderBy('c.nome_conta', 'asc')
                ->get();
            
            // Inserir dados da primeira tabela
            $row = 6;
            foreach ($dadosContas as $item) {
                $vencimento = $item->vencimento ? date('d/m/Y', strtotime($item->vencimento)) : 'N/A';
                $sheetResumo->setCellValue('A' . $row, $vencimento);
                $sheetResumo->setCellValue('B' . $row, $ensureUTF8($item->empresa ?? 'N/A'));
                $sheetResumo->setCellValue('C' . $row, $ensureUTF8($item->conta ?? 'N/A'));
                $sheetResumo->setCellValue('D' . $row, (float)$item->total_oper);
                $row++;
            }
            
            // Calcular totalizadores da primeira tabela (respeitando filtros)
            $queryTotalContas = clone $baseQueryData['query'];
            $totalContasResult = $queryTotalContas->selectRaw($totalOperExpr . ' as total_oper')->first();
            $totalContas = $totalContasResult ? (float)($totalContasResult->total_oper ?? 0) : 0;
            
            // FormataÃ§Ã£o da primeira tabela
            $ultimaLinhaTabela1 = $row - 1;
            $sheetResumo->getStyle('D6:D' . $ultimaLinhaTabela1)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetResumo->getStyle('A6:D' . $ultimaLinhaTabela1)->getFont()->setSize(8);
            $sheetResumo->setAutoFilter('A5:D5');
            
            // Adicionar linha de totalizadores da primeira tabela
            if ($row > 6) {
                $rowTotal = $row;
                $sheetResumo->setCellValue('A' . $rowTotal, 'TOTAL GERAL');
                $sheetResumo->setCellValue('B' . $rowTotal, '');
                $sheetResumo->setCellValue('C' . $rowTotal, '');
                $sheetResumo->setCellValue('D' . $rowTotal, $totalContas);
                $sheetResumo->getStyle('A' . $rowTotal . ':D' . $rowTotal)->getFont()->setBold(true);
                $sheetResumo->getStyle('A' . $rowTotal . ':D' . $rowTotal)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E6E6FA');
                $sheetResumo->getStyle('D' . $rowTotal)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // ========== TABELA 2: Agrupamento por Vencimento e CC1 (ao lado - coluna F) ==========
            // EspaÃ§o vazio na coluna E para separar as tabelas
            // CabeÃ§alhos da segunda tabela (comeÃ§ando na coluna F, linha 5)
            $sheetResumo->setCellValue('F5', 'Vencimento');
            $sheetResumo->setCellValue('G5', 'CC1/Singular');
            $sheetResumo->setCellValue('H5', 'Total Operadora');
            
            // Estilo dos cabeÃ§alhos da segunda tabela
            $sheetResumo->getStyle('F5:H5')->getFont()->setBold(true)->setSize(10);
            $sheetResumo->getStyle('F5:H5')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetResumo->getStyle('F5:H5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Agrupamento por Vencimento e CC1
            $queryCC1 = clone $baseQueryData['query'];
            $dadosCC1 = $queryCC1->selectRaw('
                    ' . $alias . '.data_vencimento as vencimento,
                    COALESCE(cc1.nome_cc, "N/A") as cc1,
                    ' . $totalOperExpr . ' as total_oper
                ')
                ->groupBy($alias . '.data_vencimento', 'cc1.nome_cc')
                ->orderBy($alias . '.data_vencimento', 'asc')
                ->orderBy('cc1.nome_cc', 'asc')
                ->get();
            
            // Inserir dados da segunda tabela
            $rowCC1 = 6;
            foreach ($dadosCC1 as $item) {
                $vencimento = $item->vencimento ? date('d/m/Y', strtotime($item->vencimento)) : 'N/A';
                $sheetResumo->setCellValue('F' . $rowCC1, $vencimento);
                $sheetResumo->setCellValue('G' . $rowCC1, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheetResumo->setCellValue('H' . $rowCC1, (float)$item->total_oper);
                $rowCC1++;
            }
            
            // Calcular totalizadores da segunda tabela (respeitando filtros)
            $queryTotalCC1 = clone $baseQueryData['query'];
            $totalCC1Result = $queryTotalCC1->selectRaw($totalOperExpr . ' as total_oper')->first();
            $totalCC1 = $totalCC1Result ? (float)($totalCC1Result->total_oper ?? 0) : 0;
            
            // FormataÃ§Ã£o da segunda tabela
            $ultimaLinhaTabela2 = $rowCC1 - 1;
            $sheetResumo->getStyle('H6:H' . $ultimaLinhaTabela2)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetResumo->getStyle('F6:H' . $ultimaLinhaTabela2)->getFont()->setSize(8);
            $sheetResumo->setAutoFilter('F5:H5');
            
            // Adicionar linha de totalizadores da segunda tabela
            if ($rowCC1 > 6) {
                $rowTotalCC1 = $rowCC1;
                $sheetResumo->setCellValue('F' . $rowTotalCC1, 'TOTAL GERAL');
                $sheetResumo->setCellValue('G' . $rowTotalCC1, '');
                $sheetResumo->setCellValue('H' . $rowTotalCC1, $totalCC1);
                $sheetResumo->getStyle('F' . $rowTotalCC1 . ':H' . $rowTotalCC1)->getFont()->setBold(true);
                $sheetResumo->getStyle('F' . $rowTotalCC1 . ':H' . $rowTotalCC1)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E6E6FA');
                $sheetResumo->getStyle('H' . $rowTotalCC1)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // ========== TABELA 3: Agrupamento por Vencimento e Colaborador (colunas J-M) ==========
            $sheetResumo->setCellValue('J5', 'Vencimento');
            $sheetResumo->setCellValue('K5', 'Colaborador/Portador');
            $sheetResumo->setCellValue('L5', 'Qtd/DuraÃ§Ã£o');
            $sheetResumo->setCellValue('M5', 'Valor Operadora');
            
            $sheetResumo->getStyle('J5:M5')->getFont()->setBold(true)->setSize(10);
            $sheetResumo->getStyle('J5:M5')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetResumo->getStyle('J5:M5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Calcular Qtd/DuraÃ§Ã£o (soma total de duracao_quantidade)
            $quantidadeExprResumo = "SUM(CASE 
                WHEN {$alias}.duracao_quantidade IS NOT NULL AND {$alias}.duracao_quantidade != '' 
                THEN CAST(REPLACE({$alias}.duracao_quantidade, ',', '.') AS DECIMAL(10,2)) 
                ELSE 0 
            END)";
            
            $queryColaboradorResumo = clone $baseQueryData['query'];
            $dadosColaboradorResumo = $queryColaboradorResumo->selectRaw('
                    ' . $alias . '.data_vencimento as vencimento,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    ' . $quantidadeExprResumo . ' as quantidade,
                    ' . $totalOperExpr . ' as total_oper
                ')
                ->groupBy($alias . '.data_vencimento', 'col.nome_colaborador')
                ->orderBy($alias . '.data_vencimento', 'asc')
                ->orderBy('col.nome_colaborador', 'asc')
                ->get();
            
            $rowColaboradorResumo = 6;
            foreach ($dadosColaboradorResumo as $item) {
                $vencimento = $item->vencimento ? date('d/m/Y', strtotime($item->vencimento)) : 'N/A';
                $sheetResumo->setCellValue('J' . $rowColaboradorResumo, $vencimento);
                $sheetResumo->setCellValue('K' . $rowColaboradorResumo, $ensureUTF8($item->colaborador ?? 'Sem Colaborador'));
                $sheetResumo->setCellValue('L' . $rowColaboradorResumo, (float)($item->quantidade ?? 0));
                $sheetResumo->setCellValue('M' . $rowColaboradorResumo, (float)$item->total_oper);
                $rowColaboradorResumo++;
            }
            // Calcular totalizadores da tabela de colaboradores (respeitando filtros)
            $queryTotalColaborador = clone $baseQueryData['query'];
            $totalColaboradorResult = $queryTotalColaborador->selectRaw($totalOperExpr . ' as total_oper')->first();
            $totalColaborador = $totalColaboradorResult ? (float)($totalColaboradorResult->total_oper ?? 0) : 0;
            
            // Calcular total de Qtd/DuraÃ§Ã£o
            $queryTotalQuantidade = clone $baseQueryData['query'];
            $totalQuantidadeResult = $queryTotalQuantidade->selectRaw($quantidadeExprResumo . ' as total_quantidade')->first();
            $totalQuantidade = $totalQuantidadeResult ? (float)($totalQuantidadeResult->total_quantidade ?? 0) : 0;
            
            $ultimaLinhaColaboradorResumo = max(5, $rowColaboradorResumo - 1);
            $sheetResumo->setAutoFilter('J5:M' . $ultimaLinhaColaboradorResumo);
            if ($rowColaboradorResumo > 6) {
                $sheetResumo->getStyle('L6:M' . $ultimaLinhaColaboradorResumo)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheetResumo->getStyle('J6:M' . $ultimaLinhaColaboradorResumo)->getFont()->setSize(8);
                
                // Adicionar linha de totalizadores da tabela de colaboradores
                $rowTotalColaborador = $rowColaboradorResumo;
                $sheetResumo->setCellValue('J' . $rowTotalColaborador, 'TOTAL GERAL');
                $sheetResumo->setCellValue('K' . $rowTotalColaborador, '');
                $sheetResumo->setCellValue('L' . $rowTotalColaborador, $totalQuantidade);
                $sheetResumo->setCellValue('M' . $rowTotalColaborador, $totalColaborador);
                $sheetResumo->getStyle('J' . $rowTotalColaborador . ':M' . $rowTotalColaborador)->getFont()->setBold(true);
                $sheetResumo->getStyle('J' . $rowTotalColaborador . ':M' . $rowTotalColaborador)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E6E6FA');
                $sheetResumo->getStyle('L' . $rowTotalColaborador . ':M' . $rowTotalColaborador)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // ========== TABELA 4: Agrupamento por Vencimento e Telefone (abaixo das demais) ==========
            // Calcular linha inicial baseada na maior linha das tabelas anteriores
            $rowTelefonesHeader = max($row, $rowCC1, $rowColaboradorResumo) + 3;
            $sheetResumo->setCellValue('A' . $rowTelefonesHeader, 'Vencimento');
            $sheetResumo->setCellValue('B' . $rowTelefonesHeader, 'Telefone');
            $sheetResumo->setCellValue('C' . $rowTelefonesHeader, 'Qtd/DuraÃ§Ã£o');
            $sheetResumo->setCellValue('D' . $rowTelefonesHeader, 'Valor Operadora');
            
            $sheetResumo->getStyle('A' . $rowTelefonesHeader . ':D' . $rowTelefonesHeader)->getFont()->setBold(true)->setSize(10);
            $sheetResumo->getStyle('A' . $rowTelefonesHeader . ':D' . $rowTelefonesHeader)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetResumo->getStyle('A' . $rowTelefonesHeader . ':D' . $rowTelefonesHeader)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Calcular Qtd/DuraÃ§Ã£o (soma total de duracao_quantidade)
            $quantidadeExprTelefones = "SUM(CASE 
                WHEN {$alias}.duracao_quantidade IS NOT NULL AND {$alias}.duracao_quantidade != '' 
                THEN CAST(REPLACE({$alias}.duracao_quantidade, ',', '.') AS DECIMAL(10,2)) 
                ELSE 0 
            END)";
            
            $queryTelefonesResumo = clone $baseQueryData['query'];
            $dadosTelefonesResumo = $queryTelefonesResumo->selectRaw('
                    ' . $alias . '.data_vencimento as vencimento,
                    ' . $alias . '.tel as telefone,
                    ' . $quantidadeExprTelefones . ' as quantidade,
                    ' . $totalOperExpr . ' as total_oper
                ')
                ->groupBy($alias . '.data_vencimento', $alias . '.tel')
                ->orderBy($alias . '.data_vencimento', 'asc')
                ->orderBy($alias . '.tel', 'asc')
                ->get();
            
            $rowTelefones = $rowTelefonesHeader + 1;
            foreach ($dadosTelefonesResumo as $item) {
                $vencimento = $item->vencimento ? date('d/m/Y', strtotime($item->vencimento)) : 'N/A';
                $sheetResumo->setCellValue('A' . $rowTelefones, $vencimento);
                $sheetResumo->setCellValue('B' . $rowTelefones, $ensureUTF8($item->telefone ?? ''));
                $sheetResumo->setCellValue('C' . $rowTelefones, (float)($item->quantidade ?? 0));
                $sheetResumo->setCellValue('D' . $rowTelefones, (float)$item->total_oper);
                $rowTelefones++;
            }
            
            // Calcular totalizadores da tabela de telefones (respeitando filtros)
            $queryTotalTelefones = clone $baseQueryData['query'];
            $totalTelefonesResult = $queryTotalTelefones->selectRaw($totalOperExpr . ' as total_oper')->first();
            $totalTelefones = $totalTelefonesResult ? (float)($totalTelefonesResult->total_oper ?? 0) : 0;
            
            // Calcular total de Qtd/DuraÃ§Ã£o
            $queryTotalQuantidadeTelefones = clone $baseQueryData['query'];
            $totalQuantidadeTelefonesResult = $queryTotalQuantidadeTelefones->selectRaw($quantidadeExprTelefones . ' as total_quantidade')->first();
            $totalQuantidadeTelefones = $totalQuantidadeTelefonesResult ? (float)($totalQuantidadeTelefonesResult->total_quantidade ?? 0) : 0;
            
            $ultimaLinhaTelefones = max($rowTelefonesHeader, $rowTelefones - 1);
            $sheetResumo->setAutoFilter('A' . $rowTelefonesHeader . ':D' . $ultimaLinhaTelefones);
            if ($rowTelefones > $rowTelefonesHeader + 1) {
                $sheetResumo->getStyle('C' . ($rowTelefonesHeader + 1) . ':D' . $ultimaLinhaTelefones)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheetResumo->getStyle('A' . ($rowTelefonesHeader + 1) . ':D' . $ultimaLinhaTelefones)->getFont()->setSize(8);
                
                // Adicionar linha de totalizadores da tabela de telefones
                $rowTotalTelefones = $rowTelefones;
                $sheetResumo->setCellValue('A' . $rowTotalTelefones, 'TOTAL GERAL');
                $sheetResumo->setCellValue('B' . $rowTotalTelefones, '');
                $sheetResumo->setCellValue('C' . $rowTotalTelefones, $totalQuantidadeTelefones);
                $sheetResumo->setCellValue('D' . $rowTotalTelefones, $totalTelefones);
                $sheetResumo->getStyle('A' . $rowTotalTelefones . ':D' . $rowTotalTelefones)->getFont()->setBold(true);
                $sheetResumo->getStyle('A' . $rowTotalTelefones . ':D' . $rowTotalTelefones)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E6E6FA');
                $sheetResumo->getStyle('C' . $rowTotalTelefones . ':D' . $rowTotalTelefones)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // Auto-ajustar larguras das colunas da planilha Resumo
            // Aplicar autoSize apÃ³s todos os dados serem inseridos para garantir ajuste correto
            foreach (range('A', 'D') as $col) {
                $sheetResumo->getColumnDimension($col)->setAutoSize(true);
            }
            // TambÃ©m ajustar colunas E a M (outras tabelas)
            foreach (range('E', 'M') as $col) {
                $sheetResumo->getColumnDimension($col)->setAutoSize(true);
            }
            
            // ========== PLANILHA 2: RESUMO POR TELEFONE ==========
            $sheetTelefone = $spreadsheet->createSheet();
            $sheetTelefone->setTitle('Resumo por Telefone');
            
            // Adicionar botÃ£o de retorno para Capa (linha 1, coluna A)
            $this->adicionarBotaoRetornoCapa($sheetTelefone);
            
            // TÃ­tulo principal - mesclado das linhas 1 a 3, colunas A a Q - voltar como era antes
            $sheetTelefone->setCellValue('A1', 'RESUMO DE FECHAMENTO - POR TELEFONE');
            $sheetTelefone->mergeCells('A1:Q3');
            $sheetTelefone->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetTelefone->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080');
            $sheetTelefone->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            
            // Linha 4 em branco (espaÃ§o entre tÃ­tulo e tabelas)
            
            // CabeÃ§alhos (comeÃ§ando na linha 5, apÃ³s o tÃ­tulo)
            // Nota: Os totalizadores serÃ£o adicionados apÃ³s inserir os dados para calcular a Ãºltima linha corretamente
            $sheetTelefone->setCellValue('A5', 'QTD');
            $sheetTelefone->setCellValue('B5', 'Vencimento');
            $sheetTelefone->setCellValue('C5', 'Empresa');
            $sheetTelefone->setCellValue('D5', 'Conta');
            $sheetTelefone->setCellValue('E5', 'Telefone');
            $sheetTelefone->setCellValue('F5', 'CC1/Singular');
            $sheetTelefone->setCellValue('G5', 'CC2/CC');
            $sheetTelefone->setCellValue('H5', 'Colaborador/Portador');
            $sheetTelefone->setCellValue('I5', 'Franquia');
            $sheetTelefone->setCellValue('J5', 'Serv. Adic.');
            $sheetTelefone->setCellValue('K5', 'Multa');
            $sheetTelefone->setCellValue('L5', 'Aparelho');
            $sheetTelefone->setCellValue('M5', 'Consumo');
            $sheetTelefone->setCellValue('N5', 'Uso Exterior');
            $sheetTelefone->setCellValue('O5', 'Outros');
            $sheetTelefone->setCellValue('P5', 'Valor Operadora');
            $sheetTelefone->setCellValue('Q5', 'Qtd/DuraÃ§Ã£o');
            
            // Estilo dos cabeÃ§alhos
            $sheetTelefone->getStyle('A5:Q5')->getFont()->setBold(true)->setSize(10);
            $sheetTelefone->getStyle('A5:Q5')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetTelefone->getStyle('A5:Q5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Consulta detalhada por telefone
            $queryDetalhado = clone $baseQueryData['query'];
            $quantidadeExpr = "SUM(CASE 
                WHEN {$alias}.duracao_quantidade IS NOT NULL AND {$alias}.duracao_quantidade != '' 
                THEN CAST(REPLACE({$alias}.duracao_quantidade, ',', '.') AS DECIMAL(10,2)) 
                ELSE 0 
            END)";
            
            $dadosDetalhado = $queryDetalhado->selectRaw('
                    ' . $alias . '.data_vencimento as vencimento,
                    COALESCE(e.nome_fantasia, e.razao_social, "N/A") as empresa,
                    c.nome_conta as conta,
                    ' . $alias . '.tel as telefone,
                    COALESCE(col.nome_colaborador, "N/A") as colaborador,
                    COALESCE(cc1.nome_cc, "N/A") as cc1,
                    COALESCE(cc2.nome_cc, "N/A") as cc2,
                    ' . $franquiaExpr . ' as franquia,
                    ' . $servAdicExpr . ' as serv_adic,
                    ' . $multaExpr . ' as multa,
                    ' . $aparelhosExpr . ' as aparelhos,
                    ' . $consumoExpr . ' as consumo,
                    ' . $vdiExpr . ' as uso_exterior,
                    ' . $outrosExpr . ' as outros,
                    ' . $totalOperExpr . ' as total_oper,
                    ' . $quantidadeExpr . ' as quantidade
                ')
                ->leftJoin('telecom_empresas as e', "{$alias}.id_empresa", '=', 'e.id')
                ->groupBy($alias . '.data_vencimento', "{$alias}.id_empresa", 'e.nome_fantasia', 'e.razao_social', $alias . '.tel', 'c.nome_conta', 'col.nome_colaborador', 'cc1.nome_cc', 'cc2.nome_cc')
                ->orderBy($alias . '.data_vencimento')
                ->orderBy('c.nome_conta')
                ->orderBy($alias . '.tel')
                ->get();
            
            // Inserir dados detalhados
            $rowTel = 6;
            $seq = 1;
            foreach ($dadosDetalhado as $item) {
                $vencimento = $item->vencimento ? date('d/m/Y', strtotime($item->vencimento)) : 'N/A';
                
                $sheetTelefone->setCellValue('A' . $rowTel, $seq);
                $sheetTelefone->setCellValue('B' . $rowTel, $vencimento);
                $sheetTelefone->setCellValue('C' . $rowTel, $ensureUTF8($item->empresa ?? 'N/A'));
                $sheetTelefone->setCellValue('D' . $rowTel, $ensureUTF8($item->conta ?? 'N/A'));
                $sheetTelefone->setCellValue('E' . $rowTel, $ensureUTF8($item->telefone ?? ''));
                $sheetTelefone->setCellValue('F' . $rowTel, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheetTelefone->setCellValue('G' . $rowTel, $ensureUTF8($item->cc2 ?? 'N/A'));
                
                $colaborador = $item->colaborador ?? 'N/A';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheetTelefone->setCellValue('H' . $rowTel, $ensureUTF8($colaborador));
                
                $sheetTelefone->setCellValue('I' . $rowTel, (float)$item->franquia);
                $sheetTelefone->setCellValue('J' . $rowTel, (float)$item->serv_adic);
                $sheetTelefone->setCellValue('K' . $rowTel, (float)$item->multa);
                $sheetTelefone->setCellValue('L' . $rowTel, (float)$item->aparelhos);
                $sheetTelefone->setCellValue('M' . $rowTel, (float)$item->consumo);
                $sheetTelefone->setCellValue('N' . $rowTel, (float)$item->uso_exterior);
                $sheetTelefone->setCellValue('O' . $rowTel, (float)$item->outros);
                $sheetTelefone->setCellValue('P' . $rowTel, (float)$item->total_oper);
                $sheetTelefone->setCellValue('Q' . $rowTel, (float)($item->quantidade ?? 0));
                
                $rowTel++;
                $seq++;
            }
            
            // FormataÃ§Ã£o da planilha Resumo por Telefone
            $sheetTelefone->getStyle('I6:Q' . ($rowTel - 1))->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetTelefone->getStyle('A6:Q' . ($rowTel - 1))->getFont()->setSize(8);
            
            // Adicionar totalizadores com SUBTOTAL (mesma regra do relatÃ³rio de fechamento)
            // SUBTOTAL(9, ...) soma apenas linhas visÃ­veis (respeita filtros)
            $ultimaLinhaTelefone = $rowTel - 1;
            if ($ultimaLinhaTelefone >= 6) {
                // Linha de totalizadores (linha 4, antes dos cabeÃ§alhos)
                $sheetTelefone->setCellValue('A4', 'TOTAIS:');
                $sheetTelefone->setCellValue('I4', '=SUBTOTAL(9,I6:I' . $ultimaLinhaTelefone . ')'); // Franquia
                $sheetTelefone->setCellValue('J4', '=SUBTOTAL(9,J6:J' . $ultimaLinhaTelefone . ')'); // Serv. Adic.
                $sheetTelefone->setCellValue('K4', '=SUBTOTAL(9,K6:K' . $ultimaLinhaTelefone . ')'); // Multa
                $sheetTelefone->setCellValue('L4', '=SUBTOTAL(9,L6:L' . $ultimaLinhaTelefone . ')'); // Aparelho
                $sheetTelefone->setCellValue('M4', '=SUBTOTAL(9,M6:M' . $ultimaLinhaTelefone . ')'); // Consumo
                $sheetTelefone->setCellValue('N4', '=SUBTOTAL(9,N6:N' . $ultimaLinhaTelefone . ')'); // Uso Exterior
                $sheetTelefone->setCellValue('O4', '=SUBTOTAL(9,O6:O' . $ultimaLinhaTelefone . ')'); // Outros
                $sheetTelefone->setCellValue('P4', '=SUBTOTAL(9,P6:P' . $ultimaLinhaTelefone . ')'); // Valor Operadora
                $sheetTelefone->setCellValue('Q4', '=SUBTOTAL(9,Q6:Q' . $ultimaLinhaTelefone . ')'); // Qtd/DuraÃ§Ã£o
                
                // Estilo dos totalizadores
                $sheetTelefone->getStyle('A4:Q4')->getFont()->setBold(true)->setSize(10);
                $sheetTelefone->getStyle('A4:Q4')->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('C0C0C0'); // Fundo cinza
                $sheetTelefone->getStyle('A4:Q4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheetTelefone->getStyle('I4:Q4')->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // Auto-ajustar larguras das colunas da planilha Resumo por Telefone
            // Aplicar autoSize apÃ³s todos os dados serem inseridos para garantir ajuste correto
            foreach (range('A', 'Q') as $col) {
                $sheetTelefone->getColumnDimension($col)->setAutoSize(true);
            }
            
            $sheetTelefone->setAutoFilter('A5:Q5');
            
            // ========== PLANILHA 3: DETALHADO DADOS (COM EVENTO) ==========
            // Buscar dados da tabela telecom_historico_contas
            $sheetDetalhadoAnalisar = $spreadsheet->createSheet();
            $sheetDetalhadoAnalisar->setTitle('Detalhado Dados');
            
            // Estilo para linha 2 (totalizadores)
            $totalizadorStyleAnalisar = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '000000']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C0C0C0']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ],
                    'bottom' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];
            
            // TÃ­tulo principal
            $sheetDetalhadoAnalisar->setCellValue('A1', 'LISTA DE ANÃLISE - TELECOM');
            $sheetDetalhadoAnalisar->mergeCells('A1:K1');
            $sheetDetalhadoAnalisar->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheetDetalhadoAnalisar->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('366092');
            $sheetDetalhadoAnalisar->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheetDetalhadoAnalisar->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Linha 2: Totalizadores com SUBTOTAL
            $sheetDetalhadoAnalisar->setCellValue('A2', 'TOTAIS:');
            $sheetDetalhadoAnalisar->getStyle('A2:K2')->applyFromArray($totalizadorStyleAnalisar);
            
            // CabeÃ§alhos
            $sheetDetalhadoAnalisar->setCellValue('A3', 'Vencimento');
            $sheetDetalhadoAnalisar->setCellValue('B3', 'Conta');
            $sheetDetalhadoAnalisar->setCellValue('C3', 'Telefone');
            $sheetDetalhadoAnalisar->setCellValue('D3', 'Colaborador');
            $sheetDetalhadoAnalisar->setCellValue('E3', 'PosiÃ§Ã£o');
            $sheetDetalhadoAnalisar->setCellValue('F3', 'Evento');
            $sheetDetalhadoAnalisar->setCellValue('G3', 'VE');
            $sheetDetalhadoAnalisar->setCellValue('H3', 'Medida');
            $sheetDetalhadoAnalisar->setCellValue('I3', 'Contratado');
            $sheetDetalhadoAnalisar->setCellValue('J3', 'Qtd/DuraÃ§Ã£o');
            $sheetDetalhadoAnalisar->setCellValue('K3', 'Valor Operadora');
            
            // Estilo dos cabeÃ§alhos
            $sheetDetalhadoAnalisar->getStyle('A3:K3')->getFont()->setBold(true)->setSize(10);
            $sheetDetalhadoAnalisar->getStyle('A3:K3')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetDetalhadoAnalisar->getStyle('A3:K3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Query para detalhado usando telecom_historico_contas (COM evento)
            $queryDetalhadoAnalisar = \DB::table('telecom_historico_contas as thc')
                ->join('telecom_contas as c', 'thc.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'thc.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_tipo_evento as te', 'thc.secao', '=', 'te.nome_evento');
            
            // Verificar se pf estÃ¡ disponÃ­vel na tabela histÃ³rico
            $pfDisponivelHistorico = Schema::hasColumn('telecom_historico_contas', 'pf');
            if ($pfDisponivelHistorico) {
                $queryDetalhadoAnalisar->leftJoin('telecom_posicao_fatura as pf', 'thc.pf', '=', 'pf.id');
            }
            
            // Aplicar filtros da empresa
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $queryDetalhadoAnalisar->where('thc.id_empresa', $empresaId);
            }
            
            // Aplicar filtros do request
            if ($request->filled('telefone')) {
                $queryDetalhadoAnalisar->where('thc.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryDetalhadoAnalisar->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryDetalhadoAnalisar->where('thc.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $queryDetalhadoAnalisar->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('cc2')) {
                $queryDetalhadoAnalisar->where('t.id_cc2', $request->cc2);
            }
            // Filtro por seÃ§Ã£o
            if ($request->filled('secao')) {
                $queryDetalhadoAnalisar->where('thc.secao', $request->secao);
            }
            // Filtro por sub_secao (posiÃ§Ã£o)
            if ($request->filled('sub_secao')) {
                $queryDetalhadoAnalisar->where('thc.sub_secao', $request->sub_secao);
            }
            if ($request->filled('posicao')) {
                $queryDetalhadoAnalisar->where('thc.sub_secao', $request->posicao);
            }
            // Filtro por data de vencimento (inicial e final) - OBRIGATÃ“RIO para telecom_historico_contas
            // Este filtro Ã© aplicado no campo data_vencimento da tabela telecom_historico_contas
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryDetalhadoAnalisar->whereBetween('thc.data_vencimento', [$dataInicio, $dataFim]);
                    \Log::info("âœ… Filtro vencimento aplicado em Detalhado Dados (between): thc.data_vencimento BETWEEN {$dataInicio} AND {$dataFim}");
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento em Detalhado Dados: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $queryDetalhadoAnalisar->where('thc.data_vencimento', '>=', $dataInicio);
                    \Log::info("âœ… Filtro vencimento_inicio aplicado em Detalhado Dados: thc.data_vencimento >= {$dataInicio}");
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento_inicio em Detalhado Dados: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryDetalhadoAnalisar->where('thc.data_vencimento', '<=', $dataFim);
                    \Log::info("âœ… Filtro vencimento_fim aplicado em Detalhado Dados: thc.data_vencimento <= {$dataFim}");
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento_fim em Detalhado Dados: ' . $e->getMessage());
                }
            } else {
                \Log::warning('âš ï¸ Nenhum filtro de vencimento informado para Detalhado Dados - exportando todos os registros');
            }
            
            // Ajustar nome_agrupador conforme disponibilidade de pf
            $nomeAgrupadorExpr = '';
            if ($pfDisponivelHistorico) {
                $nomeAgrupadorExpr = 'GROUP_CONCAT(DISTINCT pf.nome_agrupador ORDER BY pf.nome_agrupador SEPARATOR " | ")';
            } else {
                $nomeAgrupadorExpr = 'GROUP_CONCAT(DISTINCT thc.sub_secao ORDER BY thc.sub_secao SEPARATOR " | ")';
            }
            
            // Verificar se campos mb, bgb, gb e medida existem na tabela telecom_tipo_evento
            $mbDisponivel = Schema::hasColumn('telecom_tipo_evento', 'mb');
            $bgbDisponivel = Schema::hasColumn('telecom_tipo_evento', 'bgb');
            $gbDisponivel = Schema::hasColumn('telecom_tipo_evento', 'gb');
            $medidaDisponivel = Schema::hasColumn('telecom_tipo_evento', 'medida');
            
            // Montar expressÃ£o para mb (ou bgb se mb nÃ£o existir)
            $mbExpr = '';
            if ($mbDisponivel) {
                $mbExpr = 'GROUP_CONCAT(DISTINCT CASE 
                    WHEN te.mb IS NOT NULL AND te.mb != "" THEN CONCAT("MB: ", te.mb)
                    ELSE NULL
                END SEPARATOR " | ") as mb_valor';
            } elseif ($bgbDisponivel) {
                $mbExpr = 'GROUP_CONCAT(DISTINCT CASE 
                    WHEN te.bgb IS NOT NULL AND te.bgb != "" THEN CONCAT("MB: ", te.bgb)
                    ELSE NULL
                END SEPARATOR " | ") as mb_valor';
            } else {
                $mbExpr = 'NULL as mb_valor';
            }
            
            // Montar expressÃ£o para gb
            $gbExpr = '';
            if ($gbDisponivel) {
                $gbExpr = 'GROUP_CONCAT(DISTINCT CASE 
                    WHEN te.gb IS NOT NULL AND te.gb != "" THEN CONCAT("GB: ", te.gb)
                    ELSE NULL
                END SEPARATOR " | ") as gb_valor';
            } else {
                $gbExpr = 'NULL as gb_valor';
            }
            
            // Montar expressÃ£o para medida (mostrar o valor do campo medida)
            $medidaExpr = '';
            if ($medidaDisponivel) {
                $medidaExpr = 'MAX(te.medida) as medida_valor';
            } else {
                $medidaExpr = 'NULL as medida_valor';
            }
            
            // Montar expressÃ£o para contratado (mostrar apenas o valor de gb)
            $contratadoExpr = '';
            if ($gbDisponivel) {
                $contratadoExpr = 'MAX(te.gb) as contratado_valor';
            } else {
                $contratadoExpr = 'NULL as contratado_valor';
            }
            
            // Montar expressÃ£o para calcular soma total de contratado (considerando medida)
            // Se medida = "gb", multiplica gb por 1024, senÃ£o soma gb diretamente
            // Soma todos os registros encontrados
            $contratadoSomaExpr = '';
            if ($gbDisponivel && $medidaDisponivel) {
                $contratadoSomaExpr = 'SUM(CASE 
                    WHEN te.gb IS NOT NULL AND te.gb != "" THEN 
                        CASE 
                            WHEN LOWER(COALESCE(te.medida, "")) = "gb" THEN CAST(REPLACE(te.gb, ",", ".") AS DECIMAL(10,2)) * 1024
                            WHEN LOWER(COALESCE(te.medida, "")) = "mb" THEN CAST(REPLACE(te.gb, ",", ".") AS DECIMAL(10,2))
                            ELSE CAST(REPLACE(te.gb, ",", ".") AS DECIMAL(10,2))
                        END
                    ELSE 0 
                END) as contratado_soma';
            } elseif ($gbDisponivel) {
                // Sem campo medida, assume que gb precisa multiplicar por 1024
                $contratadoSomaExpr = 'SUM(CASE 
                    WHEN te.gb IS NOT NULL AND te.gb != "" 
                    THEN CAST(REPLACE(te.gb, ",", ".") AS DECIMAL(10,2)) * 1024
                    ELSE 0 
                END) as contratado_soma';
            } else {
                $contratadoSomaExpr = '0 as contratado_soma';
            }
            
            $dadosDetalhadoAnalisar = $queryDetalhadoAnalisar->selectRaw('
                    thc.data_vencimento,
                    c.nome_conta,
                    thc.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    thc.secao,
                    ' . $nomeAgrupadorExpr . ' as nome_agrupador,
                    SUM(CASE 
                        WHEN thc.valor IS NOT NULL AND thc.valor != "" 
                        THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as valor_operadora,
                    SUM(CASE 
                        WHEN thc.duracao_quantidade IS NOT NULL AND thc.duracao_quantidade != "" 
                        THEN CAST(REPLACE(thc.duracao_quantidade, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as quantidade,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN thc.valor IS NOT NULL AND thc.valor != "" THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN thc.valor_empresa IS NOT NULL AND thc.valor_empresa != "" THEN CAST(REPLACE(thc.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                        THEN 
                            CASE 
                                WHEN thc.ve = 1 THEN "Sim"
                                WHEN thc.ve = 2 THEN "NÃ£o"
                                ELSE CAST(thc.ve AS CHAR)
                            END
                        ELSE NULL
                    END ORDER BY thc.ve SEPARATOR " | ") as ve,
                    ' . $medidaExpr . ',
                    ' . $contratadoExpr . ',
                    ' . $contratadoSomaExpr . '
                ')
                ->groupBy('thc.data_vencimento', 'c.nome_conta', 'thc.tel', 'col.nome_colaborador', 'thc.secao')
                ->orderBy('thc.data_vencimento', 'asc')
                ->orderBy('c.nome_conta')
                ->orderBy('thc.tel')
                ->orderBy('thc.secao')
                ->get();
            
            // Inserir dados
            $rowDetalhadoAnalisar = 4;
            foreach ($dadosDetalhadoAnalisar as $item) {
                // Vencimento (coluna A)
                $vencimento = $item->data_vencimento ? date('d/m/Y', strtotime($item->data_vencimento)) : 'N/A';
                $sheetDetalhadoAnalisar->setCellValue('A' . $rowDetalhadoAnalisar, $vencimento);
                
                // Conta (coluna B)
                $sheetDetalhadoAnalisar->setCellValue('B' . $rowDetalhadoAnalisar, $ensureUTF8($item->nome_conta ?? 'N/A'));
                
                // Telefone (coluna C)
                $sheetDetalhadoAnalisar->setCellValue('C' . $rowDetalhadoAnalisar, $ensureUTF8($item->telefone ?? ''));
                
                // Colaborador (coluna D)
                $colaborador = $item->colaborador ?? 'Sem Colaborador';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheetDetalhadoAnalisar->setCellValue('D' . $rowDetalhadoAnalisar, $ensureUTF8($colaborador));
                
                // PosiÃ§Ã£o (coluna E)
                $sheetDetalhadoAnalisar->setCellValue('E' . $rowDetalhadoAnalisar, $ensureUTF8($item->nome_agrupador ?? ''));
                
                // Evento (coluna F)
                $sheetDetalhadoAnalisar->setCellValue('F' . $rowDetalhadoAnalisar, $ensureUTF8($item->secao ?? ''));
                
                // Traduzir VE (coluna G)
                $ve = '';
                if (!empty($item->ve)) {
                    $veStr = is_string($item->ve) ? trim($item->ve) : '';
                    if (stripos($veStr, 'Sim') !== false || stripos($veStr, '1') !== false) {
                        $ve = 'Sim';
                    } elseif (stripos($veStr, 'NÃ£o') !== false || stripos($veStr, '2') !== false) {
                        $ve = 'NÃ£o';
                    } else {
                        $ve = $veStr ?: '-';
                    }
                } else {
                    $ve = '-';
                }
                $sheetDetalhadoAnalisar->setCellValue('G' . $rowDetalhadoAnalisar, $ensureUTF8($ve));
                
                // Campo Medida (coluna H)
                $medida = !empty($item->medida_valor) ? $item->medida_valor : '-';
                $sheetDetalhadoAnalisar->setCellValue('H' . $rowDetalhadoAnalisar, $ensureUTF8($medida));
                
                // Campo Contratado (coluna I)
                $contratado = !empty($item->contratado_valor) ? $item->contratado_valor : '-';
                $sheetDetalhadoAnalisar->setCellValue('I' . $rowDetalhadoAnalisar, $ensureUTF8($contratado));
                
                // Coluna auxiliar oculta (L) para cÃ¡lculo do totalizador com SUBTOTAL
                // Calcular valor convertido: se medida = "gb", multiplica por 1024, senÃ£o usa valor direto
                $contratadoNumero = 0;
                if (!empty($item->contratado_valor) && $item->contratado_valor !== '-') {
                    $valorGb = (float)str_replace(',', '.', $item->contratado_valor);
                    $medidaLower = strtolower($medida);
                    if ($medidaLower === 'gb') {
                        $contratadoNumero = $valorGb * 1024;
                    } else {
                        $contratadoNumero = $valorGb;
                    }
                }
                $sheetDetalhadoAnalisar->setCellValue('L' . $rowDetalhadoAnalisar, $contratadoNumero);
                $sheetDetalhadoAnalisar->getStyle('L' . $rowDetalhadoAnalisar)->getNumberFormat()->setFormatCode('#,##0.00');
                
                // Qtd/DuraÃ§Ã£o (coluna J)
                $sheetDetalhadoAnalisar->setCellValue('J' . $rowDetalhadoAnalisar, (float)($item->quantidade ?? 0));
                
                // Valor Operadora (coluna K)
                $sheetDetalhadoAnalisar->setCellValue('K' . $rowDetalhadoAnalisar, (float)($item->valor_operadora ?? 0));
                
                // FormataÃ§Ã£o numÃ©rica apenas para Qtd/DuraÃ§Ã£o (J) e Valor Operadora (K)
                $sheetDetalhadoAnalisar->getStyle('J' . $rowDetalhadoAnalisar)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheetDetalhadoAnalisar->getStyle('K' . $rowDetalhadoAnalisar)->getNumberFormat()->setFormatCode('#,##0.00');
                $rowDetalhadoAnalisar++;
            }
            
            // Atualizar totalizadores na linha 2
            if ($rowDetalhadoAnalisar > 4) {
                $ultimaLinhaDetalhadoAnalisar = $rowDetalhadoAnalisar - 1;
                // Totalizador para Contratado usando SUBTOTAL na coluna auxiliar L
                $sheetDetalhadoAnalisar->setCellValue('I2', '=SUBTOTAL(9,L4:L' . $ultimaLinhaDetalhadoAnalisar . ')');
                // Totalizadores para Qtd/DuraÃ§Ã£o e Valor Operadora (SUBTOTAL)
                $sheetDetalhadoAnalisar->setCellValue('J2', '=SUBTOTAL(9,J4:J' . $ultimaLinhaDetalhadoAnalisar . ')');
                $sheetDetalhadoAnalisar->setCellValue('K2', '=SUBTOTAL(9,K4:K' . $ultimaLinhaDetalhadoAnalisar . ')');
                $sheetDetalhadoAnalisar->getStyle('I2:K2')->getNumberFormat()->setFormatCode('#,##0.00');
                
                // Ocultar coluna auxiliar L
                $sheetDetalhadoAnalisar->getColumnDimension('L')->setVisible(false);
            }
            
            // Auto-ajustar largura das colunas
            foreach (range('A', 'K') as $col) {
                $sheetDetalhadoAnalisar->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Aplicar filtros automÃ¡ticos
            $sheetDetalhadoAnalisar->setAutoFilter('A3:K3');
            
            // Log final confirmando que todas as planilhas foram geradas com os filtros aplicados
            $totalPlanilhas = $spreadsheet->getSheetCount();
            \Log::info("âœ… ExportaÃ§Ã£o concluÃ­da - {$totalPlanilhas} planilhas geradas:");
            \Log::info("   - Planilha 1: Resumo Fechamento (filtros aplicados via baseQueryData)");
            \Log::info("   - Planilha 2: Resumo por Telefone (filtros aplicados via baseQueryData)");
            \Log::info("   - Planilha 3: Detalhado Dados (filtros aplicados manualmente em thc.data_vencimento)");
            
            // Definir planilha Resumo como ativa
            $spreadsheet->setActiveSheetIndex(0);
            
            // ForÃ§ar cÃ¡lculo das larguras das colunas antes de salvar
            // Isso garante que as colunas sejam auto-ajustadas ao abrir o Excel
            // Reaplicar autoSize em todas as planilhas para garantir que funcione
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $highestColumn = $sheet->getHighestColumn();
                $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
                
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    $sheet->getColumnDimension($colLetter)->setAutoSize(true);
                }
            }
            
            // Download
            $nomeArquivo = $request->input('nome_arquivo', 'Resumo_Fechamento');
            $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomeArquivo);
            
            $writer = new Xlsx($spreadsheet);
            
            // Limpar output buffer antes do download
            $this->clearOutputBuffer();
            
            // Desabilitar exibiÃ§Ã£o de erros durante o download
            $oldErrorReporting = error_reporting(0);
            ini_set('display_errors', 0);
            
            $response = response()->streamDownload(function() use ($writer) {
                // Limpar qualquer output anterior
                if (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                $writer->save('php://output');
            }, $nomeArquivo . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'must-revalidate',
                'Pragma' => 'public',
            ]);
            
            // Restaurar error reporting
            error_reporting($oldErrorReporting);
            ini_set('display_errors', 1);
            
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('Erro ao exportar resumo de fechamento: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao exportar resumo: ' . $e->getMessage());
        }
    }

    /**
     * MÃ©todo simplificado para relatÃ³rio de fechamento (fallback)
     */
    private function exportarRelatorioFechamentoSimplificado(Request $request)
    {
        try {
            \Log::info('Usando mÃ©todo simplificado para relatÃ³rio de fechamento');
            
            // Configurar locale para portuguÃªs brasileiro e UTF-8
            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            
            // Usar mÃ©todo privado para corrigir UTF-8
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Consulta SIMPLIFICADA - Apenas dados bÃ¡sicos
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id')
                ->leftJoin('telecom_cc as cc2', 't.id_cc2', '=', 'cc2.id');
            
            // Aplicar filtros
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('operadora')) {
                $query->where('tti.id_operadora', $request->operadora);
            }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }
            
            // Consulta bÃ¡sica sem agrupamentos complexos
            $query->selectRaw('
                    tti.data_vencimento as vencimento,
                    c.nome_conta as conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "N/A") as colaborador,
                    COALESCE(cc1.nome_cc, "N/A") as cc1,
                    COALESCE(cc2.nome_cc, "N/A") as cc2,
                    COALESCE(t.contrato_oper, 0) as contratado_oper,
                    SUM(
                        CASE 
                            WHEN pf.nome_agrupador = "dados" THEN 
                                CASE 
                                    WHEN tti.duracao_quantidade IS NOT NULL AND tti.duracao_quantidade != "" 
                                        THEN CAST(REPLACE(tti.duracao_quantidade, ",", ".") AS DECIMAL(18,6))
                                    ELSE 0
                                END
                            ELSE 0
                        END
                    ) / 1024 as consumo_mb,
                    SUM(tti.valor) as total_oper,
                    SUM(tti.valor_empresa - tti.valor) as receita,
                    SUM(tti.valor_empresa) as total_empresa,
                    (COALESCE(t.contrato_oper, 0) - (SUM(CASE WHEN pf.nome_agrupador = "franquia" THEN tti.valor ELSE 0 END) + SUM(CASE WHEN pf.nome_agrupador = "serv adic" THEN tti.valor ELSE 0 END))) as diferenca,
                    "Dados bÃ¡sicos" as observacoes
                ')
                ->groupBy('tti.data_vencimento', 'tti.tel', 'c.nome_conta', 'col.nome_colaborador', 'cc1.nome_cc', 'cc2.nome_cc', 't.contrato_oper')
                ->orderBy('tti.data_vencimento', 'asc')
                ->orderBy('c.nome_conta', 'asc')
                ->orderBy('tti.tel', 'asc')
                ->limit(5000);
            
            $dados = $query->get();
            
            if ($dados->isEmpty()) {
                return redirect()->back()->with('error', 'Nenhum dado encontrado para exportar.');
            }
            
            // Criar Excel simplificado
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('RelFech - Simplificado');
            
            // TÃ­tulo
            $sheet->setCellValue('A1', 'RELFECH - RELATÃ“RIO SIMPLIFICADO');
            $sheet->mergeCells('A1:K1');
            
            // CabeÃ§alhos simplificados
            $sheet->setCellValue('A3', 'QTD');
            $sheet->setCellValue('B3', 'Conta');
            $sheet->setCellValue('C3', 'Telefone');
            $sheet->setCellValue('D3', 'CC1/Singular');
            $sheet->setCellValue('E3', 'CC2/CC');
            $sheet->setCellValue('F3', 'Colaborador/Portador');
            $sheet->setCellValue('G3', 'Valor Operadora');
            $sheet->setCellValue('H3', 'Receita/Taxa ADM');
            $sheet->setCellValue('I3', 'Valor Empresa');
            $sheet->setCellValue('J3', 'Contrato Oper');
            $sheet->setCellValue('K3', 'DiferenÃ§a');
            
            // Inserir dados
            $row = 4;
            foreach ($dados as $item) {
                $sheet->setCellValue('A' . $row, $row - 3);
                $sheet->setCellValue('B' . $row, $ensureUTF8($item->conta ?? 'N/A'));
                $sheet->setCellValue('C' . $row, $ensureUTF8($item->telefone ?? ''));
                $sheet->setCellValue('D' . $row, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheet->setCellValue('E' . $row, $ensureUTF8($item->cc2 ?? 'N/A'));
                
                // Traduzir colaborador
                $colaborador = $item->colaborador ?? 'N/A';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheet->setCellValue('F' . $row, $ensureUTF8($colaborador));
                $sheet->setCellValue('G' . $row, (float)$item->total_oper);
                $sheet->setCellValue('H' . $row, (float)$item->receita);
                $sheet->setCellValue('I' . $row, (float)$item->total_empresa);
                $sheet->setCellValue('J' . $row, (float)$item->contratado_oper);
                $sheet->setCellValue('K' . $row, (float)$item->diferenca);
                $row++;
            }
            
            // Aplicar filtros e estilos bÃ¡sicos
            $sheet->setAutoFilter('A3:K3');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle('A3:K3')->getFont()->setBold(true);
            $sheet->getStyle('G4:K' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');
            
            // Auto-ajustar colunas
            foreach (range('A', 'K') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Agrupar colunas G a K (Valor Operadora atÃ© DiferenÃ§a)
            $sheet->getColumnDimension('G')->setOutlineLevel(1);
            $sheet->getColumnDimension('H')->setOutlineLevel(1);
            $sheet->getColumnDimension('I')->setOutlineLevel(1);
            $sheet->getColumnDimension('J')->setOutlineLevel(1);
            $sheet->getColumnDimension('K')->setOutlineLevel(1);
            
            // Download
            $nomeArquivo = $request->input('nome_arquivo', 'RelFech_Simplificado');
            $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomeArquivo);
            
            $writer = new Xlsx($spreadsheet);
            
            // Limpar output buffer antes do download
            $this->clearOutputBuffer();
            
            // Desabilitar exibiÃ§Ã£o de erros durante o download
            $oldErrorReporting = error_reporting(0);
            ini_set('display_errors', 0);
            
            $response = response()->streamDownload(function() use ($writer) {
                // Limpar qualquer output anterior
                if (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                $writer->save('php://output');
            }, $nomeArquivo . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'must-revalidate',
                'Pragma' => 'public',
            ]);
            
            // Restaurar error reporting
            error_reporting($oldErrorReporting);
            ini_set('display_errors', 1);
            
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('Erro no mÃ©todo simplificado: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao exportar relatÃ³rio simplificado: ' . $e->getMessage());
        }
    }

    /**
     * TEMPLATE RFECH - Modelo padrÃ£o para relatÃ³rios de fechamento
     * 
     * IMPORTANTE: Este Ã© o template oficial "rfech" para geraÃ§Ã£o de arquivos Excel.
     * 
     * Sempre que for necessÃ¡rio criar uma geraÃ§Ã£o de arquivo Excel com o mesmo cÃ³digo e layout,
     * deve-se solicitar que a geraÃ§Ã£o seja baseada no template "rfech".
     * 
     * CaracterÃ­sticas do Template RFECH:
     * - Planilhas: Capa, Totalizadores, Resumo Telefones, Resumo Detalhado
     * - Estilos padronizados: TÃ­tulos azul marinho (#000080) com fonte branca
     * - CabeÃ§alhos: Fundo azul (#366092) com fonte branca
     * - Autoajuste de largura em todas as colunas
     * - BotÃµes de navegaÃ§Ã£o entre planilhas
     * - Totalizadores com fÃ³rmulas SUBTOTAL
     * 
     * Para usar este template, passe o parÃ¢metro: template='rfech' ou template='relfech'
     */
    public function templateRelatorioFechamento(Request $request)
    {
        try {
            \Log::info('Gerando template RFECH - Modelo padrÃ£o para relatÃ³rios de fechamento', $request->all());
            
            // ConfiguraÃ§Ãµes otimizadas para template
            set_time_limit(600);
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '600');
            
            // Configurar locale para portuguÃªs brasileiro e UTF-8
            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            
            // Usar mÃ©todo privado para corrigir UTF-8
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Limpar output buffer
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            
            // Consulta OTIMIZADA para template RFECH
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id')
                ->leftJoin('telecom_cc as cc2', 't.id_cc2', '=', 'cc2.id')
                ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id');
            
            // Aplicar filtro de empresa (se nÃ£o for master/parceiro)
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $query->where('tti.id_empresa', $empresaId);
            }
            
            // Aplicar filtros do template
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $query->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('operadora')) {
                $query->where('tti.id_operadora', $request->operadora);
            }
            
            // Aplicar filtros de vencimento
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $query->whereBetween('tti.data_vencimento', [$dataInicio, $dataFim]);
                    \Log::info("âœ… Filtro vencimento aplicado (between) em templateRelatorioFechamento: tti.data_vencimento BETWEEN {$dataInicio} AND {$dataFim}");
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento (between) em templateRelatorioFechamento: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $query->where('tti.data_vencimento', '>=', $dataInicio);
                    \Log::info("âœ… Filtro vencimento_inicio aplicado em templateRelatorioFechamento: tti.data_vencimento >= {$dataInicio}");
                } catch (\Exception $e) {
                    \Log::error('âŒ Data de vencimento inicial invÃ¡lida informada: ' . $request->vencimento_inicio . ' - Erro: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $query->where('tti.data_vencimento', '<=', $dataFim);
                    \Log::info("âœ… Filtro vencimento_fim aplicado em templateRelatorioFechamento: tti.data_vencimento <= {$dataFim}");
                } catch (\Exception $e) {
                    \Log::error('âŒ Data de vencimento final invÃ¡lida informada: ' . $request->vencimento_fim . ' - Erro: ' . $e->getMessage());
                }
            }
            if ($request->filled('vencimento')) {
                try {
                    $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                    $query->whereDate('tti.data_vencimento', '=', $dataUnica);
                } catch (\Exception $e) {
                    \Log::warning('Data de vencimento invÃ¡lida informada: ' . $request->vencimento);
                }
            }
            
            // Consulta TEMPLATE RELFECH com estrutura padrÃ£o
            $query->selectRaw('
                    tti.data_vencimento as vencimento,
                    c.nome_conta as conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "N/A") as colaborador,
                    COALESCE(cc1.nome_cc, "N/A") as cc1,
                    COALESCE(cc2.nome_cc, "N/A") as cc2,
                    COALESCE(t.contrato_oper, 0) as contratado_oper,
                    ROUND(SUM(CASE WHEN pf.nome_agrupador = "dados" THEN COALESCE(tti.duracao_quantidade, 0) ELSE 0 END) / 1024, 2) as consumo_mb,
                    SUM(CASE WHEN pf.nome_agrupador = "franquia" THEN tti.valor ELSE 0 END) as franquia,
                    SUM(CASE WHEN pf.nome_agrupador = "serv adic" THEN tti.valor ELSE 0 END) as serv_adic,
                    SUM(CASE WHEN pf.nome_agrupador = "multa" THEN tti.valor ELSE 0 END) as multa,
                    SUM(CASE WHEN pf.nome_agrupador = "aparelhos" THEN tti.valor ELSE 0 END) as aparelhos,
                    SUM(CASE WHEN pf.nome_agrupador = "voz" THEN tti.valor ELSE 0 END) as voz,
                    SUM(CASE WHEN pf.nome_agrupador = "dados" THEN tti.valor ELSE 0 END) as dados,
                    SUM(CASE WHEN pf.nome_agrupador = "sms" THEN tti.valor ELSE 0 END) as sms,
                    SUM(CASE WHEN pf.nome_agrupador = "outros" THEN tti.valor ELSE 0 END) as outros,
                    SUM(CASE WHEN pf.nome_agrupador = "vdi" THEN tti.valor ELSE 0 END) as vdi,
                    SUM(tti.valor) as total_oper,
                    SUM(tti.valor_empresa - tti.valor) as receita,
                    SUM(tti.valor_empresa) as total_empresa,
                    (COALESCE(t.contrato_oper, 0) - (SUM(CASE WHEN pf.nome_agrupador = "franquia" THEN tti.valor ELSE 0 END) + SUM(CASE WHEN pf.nome_agrupador = "serv adic" THEN tti.valor ELSE 0 END))) as diferenca,
                    CASE 
                        WHEN SUM(CASE WHEN pf.nome_agrupador = "multa" THEN tti.valor ELSE 0 END) > 0 THEN "Multa"
                        WHEN SUM(CASE WHEN pf.nome_agrupador IN ("voz", "dados", "sms") THEN tti.valor ELSE 0 END) > 0 THEN "Consumo Excedente"
                        WHEN SUM(CASE WHEN pf.nome_agrupador = "vdi" THEN tti.valor ELSE 0 END) > 0 THEN "CobranÃ§a Internacional"
                        WHEN SUM(CASE WHEN pf.nome_agrupador = "outros" THEN tti.valor ELSE 0 END) > 0 THEN "Outros"
                        WHEN SUM(CASE WHEN pf.nome_agrupador = "aparelhos" THEN tti.valor ELSE 0 END) > 0 THEN "Aparelho"
                        WHEN (SUM(CASE WHEN pf.nome_agrupador = "franquia" THEN tti.valor ELSE 0 END) + SUM(CASE WHEN pf.nome_agrupador = "serv adic" THEN tti.valor ELSE 0 END)) > COALESCE(t.contrato_oper, 0) THEN "Franquia Divergente"
                        ELSE "OK"
                    END as observacoes
                ')
                ->groupBy('tti.data_vencimento', 'tti.tel', 'c.nome_conta', 'col.nome_colaborador', 'cc1.nome_cc', 'cc2.nome_cc', 't.contrato_oper')
                ->orderBy('tti.data_vencimento', 'asc')
                ->orderBy('c.nome_conta', 'asc')
                ->orderBy('tti.tel', 'asc')
                ->orderBy('col.nome_colaborador', 'asc')
                ->limit(15000); // Limite aumentado para template
            
            // Executar consulta com monitoramento
            $startTime = microtime(true);
            $dados = $query->get();
            $executionTime = microtime(true) - $startTime;
            
            \Log::info('Template RelFech - Consulta executada em ' . round($executionTime, 2) . ' segundos');
            \Log::info('Template RelFech - Registros encontrados: ' . $dados->count());
            
            if ($dados->isEmpty()) {
                \Log::warning('Template RelFech - Nenhum dado encontrado com os filtros aplicados');
                // Retornar resposta JSON para o frontend poder tratar
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nenhum dado encontrado para o template RelFech com os filtros aplicados.'
                    ], 404);
                }
                return redirect()->back()->with('error', 'Nenhum dado encontrado para o template RelFech.');
            }
            
            // Criar Excel TEMPLATE RELFECH com nova estrutura de abas
            $spreadsheet = new Spreadsheet();
            
            // PLANILHA 1: CAPA (Primeira aba)
            $capaSheet = $spreadsheet->getActiveSheet();
            $capaSheet->setTitle('Capa');
            
            // Criar planilha Capa com informaÃ§Ãµes da empresa e tabela simplificada
            $this->criarPlanilhaCapaSimplificada($capaSheet, $dados, $request);
            
            // PLANILHA 2: RESUMO TELEFONES (Segunda aba)
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('Resumo Telefones');
            
            // Adicionar botÃ£o de retorno para Capa (linha 1, coluna A)
            $this->adicionarBotaoRetornoCapa($sheet);
            
            // TÃ­tulo principal - RESUMO TELEFONES - linha 2 (mesclado de A atÃ© T)
            $sheet->setCellValue('A2', 'RESUMO TELEFONES - RELATÃ“RIO DE FECHAMENTO');
            $sheet->mergeCells('A2:T2');
            
            // Totalizadores (Subtotais) - TEMPLATE RELFECH - linha 3
            $ultimaLinha = $dados->count() + 5; // Ajustar para comeÃ§ar na linha 5
            $sheet->setCellValue('G3', '=SUBTOTAL(9,G5:G' . $ultimaLinha . ')'); // Consumo MB
            $sheet->setCellValue('H3', '=SUBTOTAL(9,H5:H' . $ultimaLinha . ')'); // Franquia
            $sheet->setCellValue('I3', '=SUBTOTAL(9,I5:I' . $ultimaLinha . ')'); // Serv Adic
            $sheet->setCellValue('J3', '=SUBTOTAL(9,J5:J' . $ultimaLinha . ')'); // Multa
            $sheet->setCellValue('K3', '=SUBTOTAL(9,K5:K' . $ultimaLinha . ')'); // Aparelho
            $sheet->setCellValue('L3', '=SUBTOTAL(9,L5:L' . $ultimaLinha . ')'); // Consumo
            $sheet->setCellValue('M3', '=SUBTOTAL(9,M5:M' . $ultimaLinha . ')'); // Uso Exterior
            $sheet->setCellValue('N3', '=SUBTOTAL(9,N5:N' . $ultimaLinha . ')'); // Outros
            $sheet->setCellValue('O3', '=SUBTOTAL(9,O5:O' . $ultimaLinha . ')'); // Valor Operadora
            $sheet->setCellValue('P3', '=SUBTOTAL(9,P5:P' . $ultimaLinha . ')'); // Receita/Taxa ADM
            $sheet->setCellValue('Q3', '=SUBTOTAL(9,Q5:Q' . $ultimaLinha . ')'); // Valor Empresa
            $sheet->setCellValue('R3', '=SUBTOTAL(9,R5:R' . $ultimaLinha . ')'); // Contrato Oper
            $sheet->setCellValue('S3', '=SUBTOTAL(9,S5:S' . $ultimaLinha . ')'); // DiferenÃ§a
            $sheet->setCellValue('T3', ''); // ObservaÃ§Ã£o - sem soma
            
            // CabeÃ§alhos - TEMPLATE RELFECH - comeÃ§ar na linha 4 (apÃ³s tÃ­tulo e totalizadores)
            $sheet->setCellValue('A4', 'Vencimento');
            $sheet->setCellValue('B4', 'Conta');
            $sheet->setCellValue('C4', 'Telefone');
            $sheet->setCellValue('D4', 'CC1/Singular');
            $sheet->setCellValue('E4', 'CC2/CC');
            $sheet->setCellValue('F4', 'Colaborador/Portador');
            $sheet->setCellValue('G4', 'Consumo MB');
            $sheet->setCellValue('H4', 'Franquia');
            $sheet->setCellValue('I4', 'Serv. Adic.');
            $sheet->setCellValue('J4', 'Multa');
            $sheet->setCellValue('K4', 'Aparelho');
            $sheet->setCellValue('L4', 'Consumo');
            $sheet->setCellValue('M4', 'Uso Internet');
            $sheet->setCellValue('N4', 'Outros');
            $sheet->setCellValue('O4', 'Valor Operadora');
            $sheet->setCellValue('P4', 'Receita/Taxa ADM');
            $sheet->setCellValue('Q4', 'Valor Empresa');
            $sheet->setCellValue('R4', 'Contrato Oper');
            $sheet->setCellValue('S4', 'DiferenÃ§a');
            $sheet->setCellValue('T4', 'ObservaÃ§Ã£o');
            
            // Estilo dos cabeÃ§alhos das colunas - fonte tamanho 10
            $sheet->getStyle('A4:T4')->getFont()->setBold(true)->setSize(10);
            $sheet->getStyle('A4:T4')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA'); // Fundo roxo claro
            $sheet->getStyle('A4:T4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Inserir dados - TEMPLATE RELFECH - comeÃ§ar na linha 5
            $row = 5;
            foreach ($dados as $item) {
                $vencimento = $item->vencimento ? date('d/m/Y', strtotime($item->vencimento)) : 'N/A';
                $sheet->setCellValue('A' . $row, $vencimento); // Vencimento
                $sheet->setCellValue('B' . $row, $ensureUTF8($item->conta ?? 'N/A'));
                $sheet->setCellValue('C' . $row, $ensureUTF8($item->telefone ?? ''));
                $sheet->setCellValue('D' . $row, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheet->setCellValue('E' . $row, $ensureUTF8($item->cc2 ?? 'N/A'));
                
                // Traduzir colaborador
                $colaborador = $item->colaborador ?? 'N/A';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheet->setCellValue('F' . $row, $ensureUTF8($colaborador));
                $sheet->setCellValue('G' . $row, (float)($item->consumo_mb ?? 0));
                $sheet->setCellValue('H' . $row, (float)$item->franquia);
                $sheet->setCellValue('I' . $row, (float)$item->serv_adic);
                $sheet->setCellValue('J' . $row, (float)$item->multa);
                $sheet->setCellValue('K' . $row, (float)$item->aparelhos);
                $sheet->setCellValue('L' . $row, (float)($item->voz + $item->dados + $item->sms)); // Consumo total
                $sheet->setCellValue('M' . $row, (float)$item->vdi); // Uso Exterior
                $sheet->setCellValue('N' . $row, (float)$item->outros);
                $sheet->setCellValue('O' . $row, (float)$item->total_oper);
                $sheet->setCellValue('P' . $row, (float)$item->receita);
                $sheet->setCellValue('Q' . $row, (float)$item->total_empresa);
                $sheet->setCellValue('R' . $row, (float)$item->contratado_oper);
                $sheet->setCellValue('S' . $row, (float)$item->diferenca);
                $sheet->setCellValue('T' . $row, $ensureUTF8($item->observacoes ?? ''));
                $row++;
            }
            
            // Atualizar totalizadores (Subtotais) na linha 3
            if ($row > 5) {
                $ultimaLinha = $row - 1;
                $sheet->setCellValue('G3', '=SUBTOTAL(9,G5:G' . $ultimaLinha . ')');
                $sheet->setCellValue('H3', '=SUBTOTAL(9,H5:H' . $ultimaLinha . ')');
                $sheet->setCellValue('I3', '=SUBTOTAL(9,I5:I' . $ultimaLinha . ')');
                $sheet->setCellValue('J3', '=SUBTOTAL(9,J5:J' . $ultimaLinha . ')');
                $sheet->setCellValue('K3', '=SUBTOTAL(9,K5:K' . $ultimaLinha . ')');
                $sheet->setCellValue('L3', '=SUBTOTAL(9,L5:L' . $ultimaLinha . ')');
                $sheet->setCellValue('M3', '=SUBTOTAL(9,M5:M' . $ultimaLinha . ')');
                $sheet->setCellValue('N3', '=SUBTOTAL(9,N5:N' . $ultimaLinha . ')');
                $sheet->setCellValue('O3', '=SUBTOTAL(9,O5:O' . $ultimaLinha . ')');
                $sheet->setCellValue('P3', '=SUBTOTAL(9,P5:P' . $ultimaLinha . ')');
                $sheet->setCellValue('Q3', '=SUBTOTAL(9,Q5:Q' . $ultimaLinha . ')');
                $sheet->setCellValue('R3', '=SUBTOTAL(9,R5:R' . $ultimaLinha . ')');
                $sheet->setCellValue('S3', '=SUBTOTAL(9,S5:S' . $ultimaLinha . ')');
                $sheet->setCellValue('T3', '');
            }
            
            // Aplicar filtros automÃ¡ticos - TEMPLATE RELFECH
            $sheet->setAutoFilter('A4:T4');
            
            // Estilos TEMPLATE RELFECH
            $headerStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '366092']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ];
            
            $totalizadorStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '000000']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C0C0C0']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ],
                    'bottom' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];
            
            $dadosStyle = [
                'font' => [
                    'size' => 8
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ]
            ];
            
            // Aplicar estilos TEMPLATE RELFECH - tÃ­tulo na linha 2 (fonte branca em negrito)
            $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheet->getStyle('A2')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            $sheet->getStyle('A4:T4')->applyFromArray($headerStyle);
            $sheet->getStyle('G3:S3')->applyFromArray($totalizadorStyle); // Totalizadores (Subtotais) na linha 3 (colunas G-S)
            $sheet->getStyle('A5:T' . ($row - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros TEMPLATE RELFECH (Franquia atÃ© DiferenÃ§a)
            $sheet->getStyle('G5:S' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0.00'); // Dados
            $sheet->getStyle('G3:S3')->getNumberFormat()->setFormatCode('#,##0.00'); // Totalizadores (Subtotais) na linha 3
            
            // Auto-ajustar larguras das colunas TEMPLATE RELFECH
            foreach (range('A', 'T') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Agrupar colunas G a N (Consumo MB atÃ© Outros)
            $sheet->getColumnDimension('G')->setOutlineLevel(1); // Consumo MB
            $sheet->getColumnDimension('H')->setOutlineLevel(1); // Franquia
            $sheet->getColumnDimension('I')->setOutlineLevel(1); // Serv Adic
            $sheet->getColumnDimension('J')->setOutlineLevel(1); // Multa
            $sheet->getColumnDimension('K')->setOutlineLevel(1); // Aparelho
            $sheet->getColumnDimension('L')->setOutlineLevel(1); // Consumo
            $sheet->getColumnDimension('M')->setOutlineLevel(1); // Uso Internet
            $sheet->getColumnDimension('N')->setOutlineLevel(1); // Outros
            
            // PLANILHA 3: RESUMO DETALHADO
            $sheetDetalhado = $spreadsheet->createSheet();
            $sheetDetalhado->setTitle('Resumo Detalhado');
            
            // Adicionar botÃ£o de retorno para Capa
            $this->adicionarBotaoRetornoCapa($sheetDetalhado);
            
            // Usar mÃ©todo privado para corrigir UTF-8
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Buscar dados detalhados com a mesma lÃ³gica do filtro
            $queryDetalhado = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as tel', 'tti.tel', '=', 'tel.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 'tel.id_colaborador', '=', 'col.id');
            
            // Aplicar filtro de empresa (se nÃ£o for master/parceiro)
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $queryDetalhado->where('tti.id_empresa', $empresaId);
            }
            
            // Aplicar mesmos filtros
            if ($request->filled('telefone')) {
                $queryDetalhado->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('operadora')) {
                $queryDetalhado->where('tti.id_operadora', $request->operadora);
            }
            if ($request->filled('conta')) {
                $queryDetalhado->where('tti.id_conta', $request->conta);
            }
            
            // Aplicar filtros de vencimento na query detalhada
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryDetalhado->whereBetween('tti.data_vencimento', [$dataInicio, $dataFim]);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento (between) na query detalhada: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $queryDetalhado->where('tti.data_vencimento', '>=', $dataInicio);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_inicio na query detalhada: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryDetalhado->where('tti.data_vencimento', '<=', $dataFim);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_fim na query detalhada: ' . $e->getMessage());
                }
            }
            if ($request->filled('vencimento')) {
                try {
                    $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                    $queryDetalhado->whereDate('tti.data_vencimento', '=', $dataUnica);
                } catch (\Exception $e) {
                    \Log::warning('Data de vencimento invÃ¡lida informada na query detalhada: ' . $request->vencimento);
                }
            }
            
            $queryDetalhado->selectRaw('
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN CAST(tti.valor AS DECIMAL(10,2)) > 0 OR CAST(tti.valor_empresa AS DECIMAL(10,2)) > 0 
                        THEN tti.secao END 
                        ORDER BY tti.secao SEPARATOR " | "
                    ) as secoes,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN CAST(tti.valor AS DECIMAL(10,2)) > 0 OR CAST(tti.valor_empresa AS DECIMAL(10,2)) > 0 THEN
                            CASE 
                                WHEN tti.ve = 1 THEN "Sim"
                                WHEN tti.ve = 2 THEN "NÃ£o"
                                ELSE CAST(tti.ve AS CHAR)
                            END
                    END ORDER BY tti.ve SEPARATOR " | ") as ve,
                    SUM(CAST(tti.valor AS DECIMAL(10,2))) as valor_operadora,
                    SUM(CASE WHEN CAST(tti.ve AS CHAR) = "1" THEN CAST(tti.valor_empresa AS DECIMAL(10,2)) ELSE 0 END) as valor_empresa
                ')
                ->groupBy('tti.tel', 'col.nome_colaborador')
                ->orderBy('tti.tel');
            
            $dadosDetalhado = $queryDetalhado->get();
            
            // TÃ­tulo da planilha Resumo Detalhado - linha 2 (mesmo estilo do Resumo Telefones)
            $sheetDetalhado->setCellValue('A2', 'RESUMO DETALHADO - RELATÃ“RIO DE FECHAMENTO');
            $sheetDetalhado->mergeCells('A2:F2');
            $sheetDetalhado->getStyle('A2')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetDetalhado->getStyle('A2')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho (igual ao Resumo Telefones)
            $sheetDetalhado->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Subtotais (Totalizadores) - linha 3 (igual ao Resumo Telefones)
            $ultimaLinhaDetalhado = $dadosDetalhado->count() + 5;
            $sheetDetalhado->setCellValue('E3', '=SUBTOTAL(9,E5:E' . $ultimaLinhaDetalhado . ')'); // Valor Oper
            $sheetDetalhado->setCellValue('F3', '=SUBTOTAL(9,F5:F' . $ultimaLinhaDetalhado . ')'); // Valor Empr
            
            // Aplicar estilo aos subtotais (igual ao Resumo Telefones)
            $sheetDetalhado->getStyle('E3:F3')->applyFromArray($totalizadorStyle);
            $sheetDetalhado->getStyle('E3:F3')->getNumberFormat()->setFormatCode('#,##0.00');
            
            // CabeÃ§alhos - comeÃ§ar na linha 4 (apÃ³s tÃ­tulo e subtotais)
            $sheetDetalhado->setCellValue('A4', 'Telefone');
            $sheetDetalhado->setCellValue('B4', 'Colaborador');
            $sheetDetalhado->setCellValue('C4', 'Evento');
            $sheetDetalhado->setCellValue('D4', 'VE');
            $sheetDetalhado->setCellValue('E4', 'Valor Oper');
            $sheetDetalhado->setCellValue('F4', 'Valor Empr');
            // Estilo dos cabeÃ§alhos
            $sheetDetalhado->getStyle('A4:F4')->applyFromArray($headerStyle);
            
            // Inserir dados - comeÃ§ar na linha 5
            $rowDetalhado = 5;
            foreach ($dadosDetalhado as $item) {
                $sheetDetalhado->setCellValue('A' . $rowDetalhado, $ensureUTF8($item->telefone ?? ''));
                $sheetDetalhado->setCellValue('B' . $rowDetalhado, $ensureUTF8($item->colaborador ?? 'Sem Colaborador'));
                $sheetDetalhado->setCellValue('C' . $rowDetalhado, $ensureUTF8($item->secoes ?? '-'));
                $sheetDetalhado->setCellValue('D' . $rowDetalhado, $ensureUTF8($item->ve ?? '-'));
                $sheetDetalhado->setCellValue('E' . $rowDetalhado, (float)$item->valor_operadora);
                $sheetDetalhado->setCellValue('F' . $rowDetalhado, (float)$item->valor_empresa);
                $rowDetalhado++;
            }
            
            // Atualizar subtotais na linha 3 (apÃ³s inserir dados)
            if ($rowDetalhado > 5) {
                $ultimaLinhaDetalhado = $rowDetalhado - 1;
                $sheetDetalhado->setCellValue('E3', '=SUBTOTAL(9,E5:E' . $ultimaLinhaDetalhado . ')'); // Valor Oper
                $sheetDetalhado->setCellValue('F3', '=SUBTOTAL(9,F5:F' . $ultimaLinhaDetalhado . ')'); // Valor Empr
            }
            
            // Estilo dos dados - comeÃ§ar na linha 5
            $sheetDetalhado->getStyle('A5:F' . ($rowDetalhado - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros - comeÃ§ar na linha 5
            $sheetDetalhado->getStyle('E5:F' . ($rowDetalhado - 1))->getNumberFormat()->setFormatCode('#,##0.00');
            
            // Auto-ajustar larguras
            foreach (range('A', 'F') as $col) {
                $sheetDetalhado->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Filtros automÃ¡ticos na linha 4 (cabeÃ§alhos)
            $sheetDetalhado->setAutoFilter('A4:F4');
            
            // ========== PLANILHA 4: TOTALIZADORES POR CC1 ==========
            $sheetTotalizadores = $spreadsheet->createSheet();
            $sheetTotalizadores->setTitle('Totalizadores');
            
            // Adicionar botÃ£o de retorno para Capa
            $this->adicionarBotaoRetornoCapa($sheetTotalizadores);
            
            // Criar query para agrupar por CC1 e somar valor_empresa
            $queryCC1 = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_cc as cc1', 't.id_cc1', '=', 'cc1.id');
            
            // Aplicar filtro de empresa (se nÃ£o for master/parceiro)
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $queryCC1->where('tti.id_empresa', $empresaId);
            }
            
            // Aplicar mesmos filtros do template
            if ($request->filled('telefone')) {
                $queryCC1->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryCC1->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryCC1->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $queryCC1->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('operadora')) {
                $queryCC1->where('tti.id_operadora', $request->operadora);
            }
            
            // Aplicar filtros de vencimento
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryCC1->whereBetween('tti.data_vencimento', [$dataInicio, $dataFim]);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento na query CC1: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $queryCC1->where('tti.data_vencimento', '>=', $dataInicio);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_inicio na query CC1: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryCC1->where('tti.data_vencimento', '<=', $dataFim);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_fim na query CC1: ' . $e->getMessage());
                }
            }
            if ($request->filled('vencimento')) {
                try {
                    $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                    $queryCC1->whereDate('tti.data_vencimento', '=', $dataUnica);
                } catch (\Exception $e) {
                    \Log::warning('Data de vencimento invÃ¡lida informada na query CC1: ' . $request->vencimento);
                }
            }
            
            $queryCC1->selectRaw('
                    COALESCE(cc1.nome_cc, "N/A") as cc1,
                    COUNT(DISTINCT tti.tel) as qtd_telefones,
                    SUM(CAST(tti.valor AS DECIMAL(18,6))) as total_valor_operadora,
                    SUM(CASE WHEN CAST(tti.ve AS CHAR) = "1" THEN CAST(tti.valor_empresa AS DECIMAL(18,6)) ELSE 0 END) as total_valor_empresa
                ')
                ->groupBy('cc1.nome_cc')
                ->orderBy('cc1.nome_cc', 'asc');
            
            $dadosCC1 = $queryCC1->get();
            
            // TÃ­tulo da planilha (coluna B a D, coluna A reservada para botÃ£o de retorno) - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->setCellValue('B1', 'TOTALIZADORES POR SINGULAR');
            $sheetTotalizadores->mergeCells('B1:D1');
            $sheetTotalizadores->getStyle('B1')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetTotalizadores->getStyle('B1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho (igual ao Resumo Telefones)
            $sheetTotalizadores->getStyle('B1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos (linha 3)
            $sheetTotalizadores->setCellValue('B3', 'Singular');
            $sheetTotalizadores->setCellValue('C3', 'Qtd Telefones');
            $sheetTotalizadores->setCellValue('D3', 'Total Operadora');
            $sheetTotalizadores->setCellValue('E3', 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->getStyle('B3:E3')->applyFromArray($headerStyle);
            
            // Inserir dados comeÃ§ando na linha 5, coluna B
            $rowCC1 = 5;
            foreach ($dadosCC1 as $item) {
                $sheetTotalizadores->setCellValue('B' . $rowCC1, $ensureUTF8($item->cc1 ?? 'N/A'));
                $sheetTotalizadores->setCellValue('C' . $rowCC1, (int)$item->qtd_telefones);
                $sheetTotalizadores->setCellValue('D' . $rowCC1, (float)$item->total_valor_operadora);
                $sheetTotalizadores->setCellValue('E' . $rowCC1, (float)$item->total_valor_empresa);
                $rowCC1++;
            }
            
            // Linha de total geral
            $rowTotal = $rowCC1;
            $sheetTotalizadores->setCellValue('B' . $rowTotal, 'TOTAL GERAL');
            $sheetTotalizadores->setCellValue('C' . $rowTotal, '=SUM(C5:C' . ($rowCC1 - 1) . ')');
            $sheetTotalizadores->setCellValue('D' . $rowTotal, '=SUM(D5:D' . ($rowCC1 - 1) . ')');
            $sheetTotalizadores->setCellValue('E' . $rowTotal, '=SUM(E5:E' . ($rowCC1 - 1) . ')');
            
            // Estilo da linha de total
            $sheetTotalizadores->getStyle('B' . $rowTotal . ':E' . $rowTotal)->getFont()->setBold(true);
            $sheetTotalizadores->getStyle('B' . $rowTotal . ':E' . $rowTotal)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados
            $sheetTotalizadores->getStyle('B5:E' . ($rowCC1 - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros
            $sheetTotalizadores->getStyle('D5:E' . $rowTotal)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetTotalizadores->getStyle('C5:C' . $rowTotal)->getNumberFormat()->setFormatCode('#,##0');
            
            // Auto-ajustar larguras de todas as colunas (A atÃ© Z para garantir todas)
            foreach (range('A', 'Z') as $col) {
                $sheetTotalizadores->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Bordas
            $sheetTotalizadores->getStyle('B3:E' . $rowTotal)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // ========== TABELA CC2 - 3 linhas apÃ³s a Ãºltima linha da tabela CC1 ==========
            $rowCC2Start = $rowTotal + 3;
            
            // Criar query para agrupar por CC2 e somar valor_empresa
            $queryCC2 = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_cc as cc2', 't.id_cc2', '=', 'cc2.id');
            
            // Aplicar filtro de empresa (se nÃ£o for master/parceiro)
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $queryCC2->where('tti.id_empresa', $empresaId);
            }
            
            // Aplicar mesmos filtros do template
            if ($request->filled('telefone')) {
                $queryCC2->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryCC2->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryCC2->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $queryCC2->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('operadora')) {
                $queryCC2->where('tti.id_operadora', $request->operadora);
            }
            
            // Aplicar filtros de vencimento
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryCC2->whereBetween('tti.data_vencimento', [$dataInicio, $dataFim]);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento na query CC2: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $queryCC2->where('tti.data_vencimento', '>=', $dataInicio);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_inicio na query CC2: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryCC2->where('tti.data_vencimento', '<=', $dataFim);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_fim na query CC2: ' . $e->getMessage());
                }
            }
            if ($request->filled('vencimento')) {
                try {
                    $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                    $queryCC2->whereDate('tti.data_vencimento', '=', $dataUnica);
                } catch (\Exception $e) {
                    \Log::warning('Data de vencimento invÃ¡lida informada na query CC2: ' . $request->vencimento);
                }
            }
            
            $queryCC2->selectRaw('
                    COALESCE(cc2.nome_cc, "N/A") as cc2,
                    COUNT(DISTINCT tti.tel) as qtd_telefones,
                    SUM(CAST(tti.valor AS DECIMAL(18,6))) as total_valor_operadora,
                    SUM(CASE WHEN CAST(tti.ve AS CHAR) = "1" THEN CAST(tti.valor_empresa AS DECIMAL(18,6)) ELSE 0 END) as total_valor_empresa
                ')
                ->groupBy('cc2.nome_cc')
                ->orderBy('cc2.nome_cc', 'asc');
            
            $dadosCC2 = $queryCC2->get();
            
            // TÃ­tulo da tabela CC2 - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->setCellValue('B' . $rowCC2Start, 'TOTALIZADORES POR CENTRO DE CUSTO');
            $sheetTotalizadores->mergeCells('B' . $rowCC2Start . ':E' . $rowCC2Start);
            $sheetTotalizadores->getStyle('B' . $rowCC2Start)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetTotalizadores->getStyle('B' . $rowCC2Start)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho (igual ao Resumo Telefones)
            $sheetTotalizadores->getStyle('B' . $rowCC2Start)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos CC2 (2 linhas apÃ³s o tÃ­tulo)
            $rowCC2Header = $rowCC2Start + 2;
            $sheetTotalizadores->setCellValue('B' . $rowCC2Header, 'Centro de Custo');
            $sheetTotalizadores->setCellValue('C' . $rowCC2Header, 'Qtd Telefones');
            $sheetTotalizadores->setCellValue('D' . $rowCC2Header, 'Total Operadora');
            $sheetTotalizadores->setCellValue('E' . $rowCC2Header, 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos CC2 - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->getStyle('B' . $rowCC2Header . ':E' . $rowCC2Header)->applyFromArray($headerStyle);
            
            // Inserir dados CC2 comeÃ§ando 2 linhas apÃ³s os cabeÃ§alhos
            $rowCC2 = $rowCC2Header + 2;
            foreach ($dadosCC2 as $item) {
                $sheetTotalizadores->setCellValue('B' . $rowCC2, $ensureUTF8($item->cc2 ?? 'N/A'));
                $sheetTotalizadores->setCellValue('C' . $rowCC2, (int)$item->qtd_telefones);
                $sheetTotalizadores->setCellValue('D' . $rowCC2, (float)$item->total_valor_operadora);
                $sheetTotalizadores->setCellValue('E' . $rowCC2, (float)$item->total_valor_empresa);
                $rowCC2++;
            }
            
            // Linha de total geral CC2
            $rowTotalCC2 = $rowCC2;
            $sheetTotalizadores->setCellValue('B' . $rowTotalCC2, 'TOTAL GERAL');
            $sheetTotalizadores->setCellValue('C' . $rowTotalCC2, '=SUM(C' . ($rowCC2Header + 2) . ':C' . ($rowCC2 - 1) . ')');
            $sheetTotalizadores->setCellValue('D' . $rowTotalCC2, '=SUM(D' . ($rowCC2Header + 2) . ':D' . ($rowCC2 - 1) . ')');
            $sheetTotalizadores->setCellValue('E' . $rowTotalCC2, '=SUM(E' . ($rowCC2Header + 2) . ':E' . ($rowCC2 - 1) . ')');
            
            // Estilo da linha de total CC2
            $sheetTotalizadores->getStyle('B' . $rowTotalCC2 . ':E' . $rowTotalCC2)->getFont()->setBold(true);
            $sheetTotalizadores->getStyle('B' . $rowTotalCC2 . ':E' . $rowTotalCC2)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados CC2
            $sheetTotalizadores->getStyle('B' . ($rowCC2Header + 2) . ':E' . ($rowCC2 - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros CC2
            $sheetTotalizadores->getStyle('D' . ($rowCC2Header + 2) . ':E' . $rowTotalCC2)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetTotalizadores->getStyle('C' . ($rowCC2Header + 2) . ':C' . $rowTotalCC2)->getNumberFormat()->setFormatCode('#,##0');
            
            // Bordas CC2
            $sheetTotalizadores->getStyle('B' . $rowCC2Header . ':E' . $rowTotalCC2)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // ========== TABELA POR CONTA - 3 LINHAS APÃ“S A TABELA CC2 ==========
            $rowContaStart = $rowTotalCC2 + 3;
            
            // Criar query para agrupar por conta e somar valor_empresa
            $queryConta = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone');
            
            // Aplicar filtro de empresa (se nÃ£o for master/parceiro)
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $queryConta->where('tti.id_empresa', $empresaId);
            }
            
            // Aplicar mesmos filtros do template
            if ($request->filled('telefone')) {
                $queryConta->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryConta->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryConta->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $queryConta->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('operadora')) {
                $queryConta->where('tti.id_operadora', $request->operadora);
            }
            
            // Aplicar filtros de vencimento
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryConta->whereBetween('tti.data_vencimento', [$dataInicio, $dataFim]);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento na query Conta: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $queryConta->where('tti.data_vencimento', '>=', $dataInicio);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_inicio na query Conta: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryConta->where('tti.data_vencimento', '<=', $dataFim);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_fim na query Conta: ' . $e->getMessage());
                }
            }
            if ($request->filled('vencimento')) {
                try {
                    $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                    $queryConta->whereDate('tti.data_vencimento', '=', $dataUnica);
                } catch (\Exception $e) {
                    \Log::warning('Data de vencimento invÃ¡lida informada na query Conta: ' . $request->vencimento);
                }
            }
            
            $queryConta->selectRaw('
                    COALESCE(c.nome_conta, "N/A") as conta,
                    COUNT(DISTINCT tti.tel) as qtd_telefones,
                    SUM(CAST(tti.valor AS DECIMAL(18,6))) as total_valor_operadora,
                    SUM(CASE WHEN CAST(tti.ve AS CHAR) = "1" THEN CAST(tti.valor_empresa AS DECIMAL(18,6)) ELSE 0 END) as total_valor_empresa
                ')
                ->groupBy('c.nome_conta')
                ->orderBy('c.nome_conta', 'asc');
            
            $dadosConta = $queryConta->get();
            
            // TÃ­tulo da tabela Conta - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->setCellValue('B' . $rowContaStart, 'TOTALIZADOR POR CONTA');
            $sheetTotalizadores->mergeCells('B' . $rowContaStart . ':E' . $rowContaStart);
            $sheetTotalizadores->getStyle('B' . $rowContaStart)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetTotalizadores->getStyle('B' . $rowContaStart)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho (igual ao Resumo Telefones)
            $sheetTotalizadores->getStyle('B' . $rowContaStart)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos Conta (2 linhas apÃ³s o tÃ­tulo)
            $rowContaHeader = $rowContaStart + 2;
            $sheetTotalizadores->setCellValue('B' . $rowContaHeader, 'Conta');
            $sheetTotalizadores->setCellValue('C' . $rowContaHeader, 'Qtd Telefones');
            $sheetTotalizadores->setCellValue('D' . $rowContaHeader, 'Total Operadora');
            $sheetTotalizadores->setCellValue('E' . $rowContaHeader, 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos Conta - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->getStyle('B' . $rowContaHeader . ':E' . $rowContaHeader)->applyFromArray($headerStyle);
            
            // Inserir dados Conta comeÃ§ando 2 linhas apÃ³s os cabeÃ§alhos
            $rowConta = $rowContaHeader + 2;
            foreach ($dadosConta as $item) {
                $sheetTotalizadores->setCellValue('B' . $rowConta, $ensureUTF8($item->conta ?? 'N/A'));
                $sheetTotalizadores->setCellValue('C' . $rowConta, (int)$item->qtd_telefones);
                $sheetTotalizadores->setCellValue('D' . $rowConta, (float)$item->total_valor_operadora);
                $sheetTotalizadores->setCellValue('E' . $rowConta, (float)$item->total_valor_empresa);
                $rowConta++;
            }
            
            // Linha de total geral Conta
            $rowTotalConta = $rowConta;
            $sheetTotalizadores->setCellValue('B' . $rowTotalConta, 'TOTAL GERAL');
            $sheetTotalizadores->setCellValue('C' . $rowTotalConta, '=SUM(C' . ($rowContaHeader + 2) . ':C' . ($rowConta - 1) . ')');
            $sheetTotalizadores->setCellValue('D' . $rowTotalConta, '=SUM(D' . ($rowContaHeader + 2) . ':D' . ($rowConta - 1) . ')');
            $sheetTotalizadores->setCellValue('E' . $rowTotalConta, '=SUM(E' . ($rowContaHeader + 2) . ':E' . ($rowConta - 1) . ')');
            
            // Estilo da linha de total Conta
            $sheetTotalizadores->getStyle('B' . $rowTotalConta . ':E' . $rowTotalConta)->getFont()->setBold(true);
            $sheetTotalizadores->getStyle('B' . $rowTotalConta . ':E' . $rowTotalConta)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados Conta
            $sheetTotalizadores->getStyle('B' . ($rowContaHeader + 2) . ':E' . ($rowConta - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros Conta
            $sheetTotalizadores->getStyle('D' . ($rowContaHeader + 2) . ':E' . $rowTotalConta)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetTotalizadores->getStyle('C' . ($rowContaHeader + 2) . ':C' . $rowTotalConta)->getNumberFormat()->setFormatCode('#,##0');
            
            // Bordas Conta
            $sheetTotalizadores->getStyle('B' . $rowContaHeader . ':E' . $rowTotalConta)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // ========== TABELA POR PORTADOR (COLUNA G) - MESMO LAYOUT ==========
            // Criar query para agrupar por colaborador e somar valor_empresa
            $queryPortador = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id');
            
            // Aplicar filtro de empresa (se nÃ£o for master/parceiro)
            if ($empresaId = $this->getEmpresaIdDoUsuarioEmpresa()) {
                $queryPortador->where('tti.id_empresa', $empresaId);
            }
            
            // Aplicar mesmos filtros do template
            if ($request->filled('telefone')) {
                $queryPortador->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryPortador->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryPortador->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('cc1')) {
                $queryPortador->where('t.id_cc1', $request->cc1);
            }
            if ($request->filled('operadora')) {
                $queryPortador->where('tti.id_operadora', $request->operadora);
            }
            
            // Aplicar filtros de vencimento
            if ($request->filled('vencimento_inicio') && $request->filled('vencimento_fim')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryPortador->whereBetween('tti.data_vencimento', [$dataInicio, $dataFim]);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro de vencimento na query Portador: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_inicio')) {
                try {
                    $dataInicio = Carbon::parse($request->vencimento_inicio)->startOfDay()->format('Y-m-d');
                    $queryPortador->where('tti.data_vencimento', '>=', $dataInicio);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_inicio na query Portador: ' . $e->getMessage());
                }
            } elseif ($request->filled('vencimento_fim')) {
                try {
                    $dataFim = Carbon::parse($request->vencimento_fim)->endOfDay()->format('Y-m-d');
                    $queryPortador->where('tti.data_vencimento', '<=', $dataFim);
                } catch (\Exception $e) {
                    \Log::error('âŒ Erro ao aplicar filtro vencimento_fim na query Portador: ' . $e->getMessage());
                }
            }
            if ($request->filled('vencimento')) {
                try {
                    $dataUnica = Carbon::parse($request->vencimento)->startOfDay();
                    $queryPortador->whereDate('tti.data_vencimento', '=', $dataUnica);
                } catch (\Exception $e) {
                    \Log::warning('Data de vencimento invÃ¡lida informada na query Portador: ' . $request->vencimento);
                }
            }
            
            $queryPortador->selectRaw('
                    COALESCE(col.nome_colaborador, "N/A") as portador,
                    COUNT(DISTINCT tti.tel) as qtd_telefones,
                    SUM(CAST(tti.valor AS DECIMAL(18,6))) as total_valor_operadora,
                    SUM(CASE WHEN CAST(tti.ve AS CHAR) = "1" THEN CAST(tti.valor_empresa AS DECIMAL(18,6)) ELSE 0 END) as total_valor_empresa
                ')
                ->groupBy('col.nome_colaborador')
                ->orderBy('col.nome_colaborador', 'asc');
            
            $dadosPortador = $queryPortador->get();
            
            // TÃ­tulo da tabela Portador (coluna G, linha 1) - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->setCellValue('G1', 'TOTALIZADOR POR PORTADOR');
            $sheetTotalizadores->mergeCells('G1:J1');
            $sheetTotalizadores->getStyle('G1')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetTotalizadores->getStyle('G1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho (igual ao Resumo Telefones)
            $sheetTotalizadores->getStyle('G1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // CabeÃ§alhos Portador (coluna G, linha 3)
            $sheetTotalizadores->setCellValue('G3', 'Portador');
            $sheetTotalizadores->setCellValue('H3', 'Qtd Telefones');
            $sheetTotalizadores->setCellValue('I3', 'Total Operadora');
            $sheetTotalizadores->setCellValue('J3', 'Total Valor Empresa');
            
            // Estilo dos cabeÃ§alhos Portador - mesmo estilo do Resumo Telefones
            $sheetTotalizadores->getStyle('G3:J3')->applyFromArray($headerStyle);
            
            // Inserir dados Portador comeÃ§ando na linha 5, coluna G
            $rowPortador = 5;
            foreach ($dadosPortador as $item) {
                $portador = $item->portador ?? 'N/A';
                if ($portador === 'N/A' || $portador === '') {
                    $portador = 'Sem Portador';
                }
                $sheetTotalizadores->setCellValue('G' . $rowPortador, $ensureUTF8($portador));
                $sheetTotalizadores->setCellValue('H' . $rowPortador, (int)$item->qtd_telefones);
                $sheetTotalizadores->setCellValue('I' . $rowPortador, (float)$item->total_valor_operadora);
                $sheetTotalizadores->setCellValue('J' . $rowPortador, (float)$item->total_valor_empresa);
                $rowPortador++;
            }
            
            // Linha de total geral Portador
            $rowTotalPortador = $rowPortador;
            $sheetTotalizadores->setCellValue('G' . $rowTotalPortador, 'TOTAL GERAL');
            $sheetTotalizadores->setCellValue('H' . $rowTotalPortador, '=SUM(H5:H' . ($rowPortador - 1) . ')');
            $sheetTotalizadores->setCellValue('I' . $rowTotalPortador, '=SUM(I5:I' . ($rowPortador - 1) . ')');
            $sheetTotalizadores->setCellValue('J' . $rowTotalPortador, '=SUM(J5:J' . ($rowPortador - 1) . ')');
            
            // Estilo da linha de total Portador
            $sheetTotalizadores->getStyle('G' . $rowTotalPortador . ':J' . $rowTotalPortador)->getFont()->setBold(true);
            $sheetTotalizadores->getStyle('G' . $rowTotalPortador . ':J' . $rowTotalPortador)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('C0C0C0');
            
            // Estilo dos dados Portador
            $sheetTotalizadores->getStyle('G5:J' . ($rowPortador - 1))->applyFromArray($dadosStyle);
            
            // FormataÃ§Ã£o de nÃºmeros Portador
            $sheetTotalizadores->getStyle('I5:J' . $rowTotalPortador)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheetTotalizadores->getStyle('H5:H' . $rowTotalPortador)->getNumberFormat()->setFormatCode('#,##0');
            
            // Bordas Portador
            $sheetTotalizadores->getStyle('G3:J' . $rowTotalPortador)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ]);
            
            // Reordenar planilhas: Capa (0), Totalizadores (1), Resumo Telefones (2), Resumo Detalhado (3)
            // Encontrar Ã­ndices das planilhas
            $capaIndex = null;
            $totalizadoresIndex = null;
            $resumoIndex = null;
            $detalhadoIndex = null;
            
            foreach ($spreadsheet->getSheetNames() as $index => $name) {
                if ($name === 'Capa') $capaIndex = $index;
                if ($name === 'Totalizadores') $totalizadoresIndex = $index;
                if ($name === 'Resumo Telefones') $resumoIndex = $index;
                if ($name === 'Resumo Detalhado') $detalhadoIndex = $index;
            }
            
            // Se encontrou todas as planilhas, reordenar
            if ($capaIndex !== null && $totalizadoresIndex !== null) {
                // Remover planilha de totalizadores da posiÃ§Ã£o atual
                $sheetTotalizadoresReorder = $spreadsheet->getSheet($totalizadoresIndex);
                $spreadsheet->removeSheetByIndex($totalizadoresIndex);
                
                // Adicionar apÃ³s a Capa (Ã­ndice 1)
                $spreadsheet->addSheet($sheetTotalizadoresReorder, 1);
            }
            
            // Adicionar botÃµes com hiperlinks na planilha Capa
            $capaSheet = $spreadsheet->getSheetByName('Capa');
            if ($capaSheet) {
                $this->adicionarBotoesHiperlinksCapa($spreadsheet, $capaSheet);
            }
            
            // Buscar nome da empresa e vencimento para nome do arquivo
            $nomeEmpresa = 'Empresa';
            $vencimento = '';
            
            if (!empty($dados) && isset($dados[0])) {
                // Buscar nome da empresa
                if (isset($dados[0]->conta)) {
                    $empresaInfo = \DB::table('telecom_contas as c')
                        ->join('telecom_empresas as e', 'c.id_empresa', '=', 'e.id')
                        ->where('c.nome_conta', $dados[0]->conta)
                        ->select('e.nome_fantasia', 'e.razao_social')
                        ->first();
                    
                    if ($empresaInfo) {
                        $nomeEmpresa = $empresaInfo->nome_fantasia ?: $empresaInfo->razao_social ?: 'Empresa';
                        $nomeEmpresa = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomeEmpresa);
                    }
                }
                
                // Buscar vencimento
                if (isset($dados[0]->vencimento)) {
                    try {
                        $vencimento = date('Y-m-d', strtotime($dados[0]->vencimento));
                    } catch (\Exception $e) {
                        $vencimento = '';
                    }
                }
            }
            
            // Nome do arquivo: Fech_nome da empresa_vencimento_data da geraÃ§Ã£o
            $dataGeracao = date('Y-m-d_H-i-s');
            $nomeArquivo = 'Fech_' . $nomeEmpresa;
            if ($vencimento) {
                $nomeArquivo .= '_' . $vencimento;
            }
            $nomeArquivo .= '_' . $dataGeracao;
            $filename = $nomeArquivo . '.xlsx';
            
            $writer = new Xlsx($spreadsheet);
            
            \Log::info('Template RelFech gerado com sucesso: ' . $filename);
            
            // Garantir que o output buffer estÃ¡ limpo
            $this->clearOutputBuffer();
            
            // Desabilitar exibiÃ§Ã£o de erros durante o download
            $oldErrorReporting = error_reporting(0);
            ini_set('display_errors', 0);
            
            // Retornar download com headers corretos
            $response = response()->streamDownload(function() use ($writer) {
                // Limpar qualquer output anterior
                if (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . addslashes($filename) . '"',
                'Cache-Control' => 'must-revalidate',
                'Pragma' => 'public',
            ]);
            
            // Restaurar error reporting
            error_reporting($oldErrorReporting);
            ini_set('display_errors', 1);
            
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('Erro ao gerar template RelFech: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao gerar template RelFech: ' . $e->getMessage());
        }
    }

    /**
     * Criar planilha Capa com informaÃ§Ãµes da empresa e totais
     */
    private function criarPlanilhaCapa($sheet, $dados, $request)
    {
        try {
            // Buscar informaÃ§Ãµes da empresa (primeira conta encontrada)
            $primeiraConta = $dados->first();
            $empresaInfo = \DB::table('telecom_contas as c')
                ->join('telecom_empresas as e', 'c.id_empresa', '=', 'e.id')
                ->where('c.nome_conta', $primeiraConta->conta ?? '')
                ->select('e.razao_social', 'e.nome_fantasia', 'c.nome_conta')
                ->first();

            // Calcular totais por conta
            $totaisPorConta = $dados->groupBy('conta')->map(function($grupo) {
                return [
                    'total_operadora' => $grupo->sum('total_oper'),
                    'receita' => $grupo->sum('receita'),
                    'total_empresa' => $grupo->sum('total_empresa'),
                    'franquia' => $grupo->sum('franquia'),
                    'serv_adic' => $grupo->sum('serv_adic'),
                    'multa' => $grupo->sum('multa'),
                    'aparelhos' => $grupo->sum('aparelhos'),
                    'consumo' => $grupo->sum(function($item) { return $item->voz + $item->dados + $item->sms; }),
                    'uso_internet' => $grupo->sum('dados'),
                    'uso_internacional' => $grupo->sum('vdi'),
                    'outros' => $grupo->sum('outros')
                ];
            });

            // Calcular totais gerais
            $totaisGerais = [
                'total_operadora' => $dados->sum('total_oper'),
                'receita' => $dados->sum('receita'),
                'total_empresa' => $dados->sum('total_empresa'),
                'franquia' => $dados->sum('franquia'),
                'serv_adic' => $dados->sum('serv_adic'),
                'multa' => $dados->sum('multa'),
                'aparelhos' => $dados->sum('aparelhos'),
                'consumo' => $dados->sum(function($item) { return $item->voz + $item->dados + $item->sms; }),
                'uso_internet' => $dados->sum('dados'),
                'uso_internacional' => $dados->sum('vdi'),
                'outros' => $dados->sum('outros')
            ];

            // Configurar fundo branco para toda a planilha
            $sheet->getStyle('A1:Z100')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FFFFFF');

            // TÃTULO PRINCIPAL
            $sheet->setCellValue('A1', 'RELATÃ“RIO DE FECHAMENTO TELECOM');
            $sheet->mergeCells('A1:F1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // INFORMAÃ‡Ã•ES DA EMPRESA
            $sheet->setCellValue('A3', 'EMPRESA:');
            $sheet->setCellValue('B3', $empresaInfo->razao_social ?? 'N/A');
            $sheet->mergeCells('B3:F3');
            $sheet->getStyle('A3')->getFont()->setBold(true);
            $sheet->getStyle('B3')->getFont()->setBold(true);

            $sheet->setCellValue('A4', 'NOME FANTASIA:');
            $sheet->setCellValue('B4', $empresaInfo->nome_fantasia ?? 'N/A');
            $sheet->mergeCells('B4:F4');
            $sheet->getStyle('A4')->getFont()->setBold(true);
            $sheet->getStyle('B4')->getFont()->setBold(true);

            // DATAS
            $sheet->setCellValue('A6', 'DATA DE VENCIMENTO:');
            $sheet->setCellValue('B6', $primeiraConta->vencimento ?? 'N/A');
            $sheet->getStyle('A6')->getFont()->setBold(true);
            $sheet->getStyle('B6')->getFont()->setBold(true);

            $sheet->setCellValue('A7', 'DATA DE GERAÃ‡ÃƒO:');
            $sheet->setCellValue('B7', date('d/m/Y H:i:s'));
            $sheet->getStyle('A7')->getFont()->setBold(true);
            $sheet->getStyle('B7')->getFont()->setBold(true);

            // TOTAIS POR CONTA
            $sheet->setCellValue('A9', 'TOTAIS POR CONTA');
            $sheet->mergeCells('A9:F9');
            $sheet->getStyle('A9')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A9')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // CabeÃ§alhos da tabela de totais por conta
            $sheet->setCellValue('A11', 'CONTA');
            $sheet->setCellValue('B11', 'TOTAL OPERADORA');
            $sheet->setCellValue('C11', 'RECEITA');
            $sheet->setCellValue('D11', 'TOTAL EMPRESA');
            $sheet->setCellValue('E11', 'FRANQUIA');
            $sheet->setCellValue('F11', 'SERV. ADIC.');
            $sheet->setCellValue('G11', 'MULTA');
            $sheet->setCellValue('H11', 'APARELHOS');
            $sheet->setCellValue('I11', 'CONSUMO');
            $sheet->setCellValue('J11', 'USO INTERNET');
            $sheet->setCellValue('K11', 'OUTROS');

            // Aplicar estilo aos cabeÃ§alhos
            $sheet->getStyle('A11:K11')->getFont()->setBold(true);
            $sheet->getStyle('A11:K11')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');

            // Inserir dados por conta
            $row = 12;
            foreach ($totaisPorConta as $conta => $totais) {
                $sheet->setCellValue('A' . $row, $conta);
                $sheet->setCellValue('B' . $row, (float)$totais['total_operadora']);
                $sheet->setCellValue('C' . $row, (float)$totais['receita']);
                $sheet->setCellValue('D' . $row, (float)$totais['total_empresa']);
                $sheet->setCellValue('E' . $row, (float)$totais['franquia']);
                $sheet->setCellValue('F' . $row, (float)$totais['serv_adic']);
                $sheet->setCellValue('G' . $row, (float)$totais['multa']);
                $sheet->setCellValue('H' . $row, (float)$totais['aparelhos']);
                $sheet->setCellValue('I' . $row, (float)$totais['consumo']);
                $sheet->setCellValue('J' . $row, (float)$totais['uso_internet']);
                $sheet->setCellValue('K' . $row, (float)$totais['outros']);
                $row++;
            }

            // Linha de totais gerais
            $row++;
            $sheet->setCellValue('A' . $row, 'TOTAL GERAL');
            $sheet->setCellValue('B' . $row, (float)$totaisGerais['total_operadora']);
            $sheet->setCellValue('C' . $row, (float)$totaisGerais['receita']);
            $sheet->setCellValue('D' . $row, (float)$totaisGerais['total_empresa']);
            $sheet->setCellValue('E' . $row, (float)$totaisGerais['franquia']);
            $sheet->setCellValue('F' . $row, (float)$totaisGerais['serv_adic']);
            $sheet->setCellValue('G' . $row, (float)$totaisGerais['multa']);
            $sheet->setCellValue('H' . $row, (float)$totaisGerais['aparelhos']);
            $sheet->setCellValue('I' . $row, (float)$totaisGerais['consumo']);
            $sheet->setCellValue('J' . $row, (float)$totaisGerais['uso_internet']);
            $sheet->setCellValue('K' . $row, (float)$totaisGerais['outros']);

            // Aplicar estilo Ã  linha de totais gerais
            $sheet->getStyle('A' . $row . ':K' . $row)->getFont()->setBold(true);
            $sheet->getStyle('A' . $row . ':K' . $row)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('D3D3D3');

            // FormataÃ§Ã£o de nÃºmeros
            $sheet->getStyle('B12:K' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

            // Bordas na tabela
            $sheet->getStyle('A11:K' . $row)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            // Auto-ajustar larguras das colunas
            foreach (range('A', 'K') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // RESUMO EXECUTIVO
            $row += 3;
            $sheet->setCellValue('A' . $row, 'RESUMO EXECUTIVO');
            $sheet->mergeCells('A' . $row . ':F' . $row);
            $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $row += 2;
            $sheet->setCellValue('A' . $row, 'â€¢ Total de Registros: ' . $dados->count());
            $sheet->setCellValue('A' . ($row + 1), 'â€¢ Total Operadora: R$ ' . number_format($totaisGerais['total_operadora'], 2, ',', '.'));
            $sheet->setCellValue('A' . ($row + 2), 'â€¢ Receita/Taxa ADM: R$ ' . number_format($totaisGerais['receita'], 2, ',', '.'));
            $sheet->setCellValue('A' . ($row + 3), 'â€¢ Total Empresa: R$ ' . number_format($totaisGerais['total_empresa'], 2, ',', '.'));
            $sheet->setCellValue('A' . ($row + 4), 'â€¢ Total de Contas: ' . $totaisPorConta->count());

            // Aplicar estilo ao resumo executivo
            $sheet->getStyle('A' . $row . ':A' . ($row + 4))->getFont()->setBold(true);

            \Log::info('Planilha Capa criada com sucesso');

        } catch (\Exception $e) {
            \Log::error('Erro ao criar planilha Capa: ' . $e->getMessage());
        }
    }

    /**
     * Criar nova planilha Capa com totalizadores por vencimento e conta
     */
    private function criarPlanilhaCapaNova($sheet, $dados, $request)
    {
        try {
            // Buscar informaÃ§Ãµes da empresa (primeira conta encontrada)
            $primeiraConta = $dados->first();
            $empresaInfo = \DB::table('telecom_contas as c')
                ->join('telecom_empresas as e', 'c.id_empresa', '=', 'e.id')
                ->where('c.nome_conta', $primeiraConta->conta ?? '')
                ->select('e.razao_social', 'e.nome_fantasia', 'c.nome_conta')
                ->first();

            // Agrupar dados por vencimento e conta
            $dadosAgrupados = $dados->groupBy(['vencimento', 'conta'])->map(function($grupoVencimento) {
                return $grupoVencimento->map(function($grupoConta) {
                    return [
                        'total_operadora' => $grupoConta->sum('total_oper'),
                        'receita' => $grupoConta->sum('receita'),
                        'total_empresa' => $grupoConta->sum('total_empresa'),
                        'franquia' => $grupoConta->sum('franquia'),
                        'serv_adic' => $grupoConta->sum('serv_adic'),
                        'multa' => $grupoConta->sum('multa'),
                        'aparelhos' => $grupoConta->sum('aparelhos'),
                        'consumo' => $grupoConta->sum(function($item) { return $item->voz + $item->dados + $item->sms; }),
                        'uso_internet' => $grupoConta->sum('dados'),
                        'uso_internacional' => $grupoConta->sum('vdi'),
                        'outros' => $grupoConta->sum('outros'),
                        'qtd_telefones' => $grupoConta->count()
                    ];
                });
            });

            // Calcular totais gerais
            $totaisGerais = [
                'total_operadora' => $dados->sum('total_oper'),
                'receita' => $dados->sum('receita'),
                'total_empresa' => $dados->sum('total_empresa'),
                'franquia' => $dados->sum('franquia'),
                'serv_adic' => $dados->sum('serv_adic'),
                'multa' => $dados->sum('multa'),
                'aparelhos' => $dados->sum('aparelhos'),
                'consumo' => $dados->sum(function($item) { return $item->voz + $item->dados + $item->sms; }),
                'uso_internet' => $dados->sum('dados'),
                'uso_internacional' => $dados->sum('vdi'),
                'outros' => $dados->sum('outros'),
                'qtd_telefones' => $dados->count()
            ];

            // Configurar fundo branco para toda a planilha
            $sheet->getStyle('A1:Z100')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FFFFFF');

            // TÃTULO PRINCIPAL
            $sheet->setCellValue('A1', 'RELATÃ“RIO DE FECHAMENTO TELECOM');
            $sheet->mergeCells('A1:L1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // INFORMAÃ‡Ã•ES DA EMPRESA
            $sheet->setCellValue('A3', 'EMPRESA:');
            $sheet->setCellValue('B3', $empresaInfo->razao_social ?? 'N/A');
            $sheet->mergeCells('B3:L3');
            $sheet->getStyle('A3')->getFont()->setBold(true);
            $sheet->getStyle('B3')->getFont()->setBold(true);

            $sheet->setCellValue('A4', 'NOME FANTASIA:');
            $sheet->setCellValue('B4', $empresaInfo->nome_fantasia ?? 'N/A');
            $sheet->mergeCells('B4:L4');
            $sheet->getStyle('A4')->getFont()->setBold(true);
            $sheet->getStyle('B4')->getFont()->setBold(true);

            // DATAS
            $sheet->setCellValue('A6', 'DATA DE VENCIMENTO DOS REGISTROS:');
            $sheet->setCellValue('B6', $primeiraConta->vencimento ?? 'N/A');
            $sheet->getStyle('A6')->getFont()->setBold(true);
            $sheet->getStyle('B6')->getFont()->setBold(true);

            $sheet->setCellValue('A7', 'DATA DE GERAÃ‡ÃƒO:');
            $sheet->setCellValue('B7', date('d/m/Y H:i:s'));
            $sheet->getStyle('A7')->getFont()->setBold(true);
            $sheet->getStyle('B7')->getFont()->setBold(true);

            // TOTAIS POR VENCIMENTO E CONTA
            $sheet->setCellValue('A9', 'TOTAIS POR VENCIMENTO E CONTA');
            $sheet->mergeCells('A9:L9');
            $sheet->getStyle('A9')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A9')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // CabeÃ§alhos da tabela
            $sheet->setCellValue('A11', 'VENCIMENTO');
            $sheet->setCellValue('B11', 'CONTA');
            $sheet->setCellValue('C11', 'QTD TELEFONES');
            $sheet->setCellValue('D11', 'TOTAL OPERADORA');
            $sheet->setCellValue('E11', 'RECEITA');
            $sheet->setCellValue('F11', 'TOTAL EMPRESA');
            $sheet->setCellValue('G11', 'FRANQUIA');
            $sheet->setCellValue('H11', 'SERV. ADIC.');
            $sheet->setCellValue('I11', 'MULTA');
            $sheet->setCellValue('J11', 'APARELHOS');
            $sheet->setCellValue('K11', 'CONSUMO');
            $sheet->setCellValue('L11', 'USO INTERNET');
            $sheet->setCellValue('M11', 'USO INTERNACIONAL');
            $sheet->setCellValue('N11', 'OUTROS');

            // Aplicar estilo aos cabeÃ§alhos
            $sheet->getStyle('A11:N11')->getFont()->setBold(true);
            $sheet->getStyle('A11:N11')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');

            // Inserir dados agrupados por vencimento e conta
            $row = 12;
            foreach ($dadosAgrupados as $vencimento => $contas) {
                foreach ($contas as $conta => $totais) {
                    $sheet->setCellValue('A' . $row, $vencimento);
                    $sheet->setCellValue('B' . $row, $conta);
                    $sheet->setCellValue('C' . $row, $totais['qtd_telefones']);
                    $sheet->setCellValue('D' . $row, (float)$totais['total_operadora']);
                    $sheet->setCellValue('E' . $row, (float)$totais['receita']);
                    $sheet->setCellValue('F' . $row, (float)$totais['total_empresa']);
                    $sheet->setCellValue('G' . $row, (float)$totais['franquia']);
                    $sheet->setCellValue('H' . $row, (float)$totais['serv_adic']);
                    $sheet->setCellValue('I' . $row, (float)$totais['multa']);
                    $sheet->setCellValue('J' . $row, (float)$totais['aparelhos']);
                    $sheet->setCellValue('K' . $row, (float)$totais['consumo']);
                    $sheet->setCellValue('L' . $row, (float)$totais['uso_internet']);
                    $sheet->setCellValue('M' . $row, (float)$totais['uso_internacional']);
                    $sheet->setCellValue('N' . $row, (float)$totais['outros']);
                    $row++;
                }
            }

            // Linha de totais gerais
            $row++;
            $sheet->setCellValue('A' . $row, 'TOTAL GERAL');
            $sheet->setCellValue('B' . $row, '');
            $sheet->setCellValue('C' . $row, $totaisGerais['qtd_telefones']);
            $sheet->setCellValue('D' . $row, (float)$totaisGerais['total_operadora']);
            $sheet->setCellValue('E' . $row, (float)$totaisGerais['receita']);
            $sheet->setCellValue('F' . $row, (float)$totaisGerais['total_empresa']);
            $sheet->setCellValue('G' . $row, (float)$totaisGerais['franquia']);
            $sheet->setCellValue('H' . $row, (float)$totaisGerais['serv_adic']);
            $sheet->setCellValue('I' . $row, (float)$totaisGerais['multa']);
            $sheet->setCellValue('J' . $row, (float)$totaisGerais['aparelhos']);
            $sheet->setCellValue('K' . $row, (float)$totaisGerais['consumo']);
            $sheet->setCellValue('L' . $row, (float)$totaisGerais['uso_internet']);
            $sheet->setCellValue('M' . $row, (float)$totaisGerais['uso_internacional']);
            $sheet->setCellValue('N' . $row, (float)$totaisGerais['outros']);

            // Aplicar estilo Ã  linha de totais gerais
            $sheet->getStyle('A' . $row . ':N' . $row)->getFont()->setBold(true);
            $sheet->getStyle('A' . $row . ':N' . $row)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('D3D3D3');

            // FormataÃ§Ã£o de nÃºmeros
            $sheet->getStyle('D12:N' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

            // Bordas na tabela
            $sheet->getStyle('A11:N' . $row)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            // Auto-ajustar larguras das colunas
            foreach (range('A', 'N') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // RESUMO EXECUTIVO
            $row += 3;
            $sheet->setCellValue('A' . $row, 'RESUMO EXECUTIVO');
            $sheet->mergeCells('A' . $row . ':N' . $row);
            $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $row += 2;
            $sheet->setCellValue('A' . $row, 'â€¢ Total de Registros: ' . $dados->count());
            $sheet->setCellValue('A' . ($row + 1), 'â€¢ Total Operadora: R$ ' . number_format($totaisGerais['total_operadora'], 2, ',', '.'));
            $sheet->setCellValue('A' . ($row + 2), 'â€¢ Receita/Taxa ADM: R$ ' . number_format($totaisGerais['receita'], 2, ',', '.'));
            $sheet->setCellValue('A' . ($row + 3), 'â€¢ Total Empresa: R$ ' . number_format($totaisGerais['total_empresa'], 2, ',', '.'));
            $sheet->setCellValue('A' . ($row + 4), 'â€¢ Total de Vencimentos: ' . $dadosAgrupados->count());
            $sheet->setCellValue('A' . ($row + 5), 'â€¢ Total de Contas: ' . $dados->groupBy('conta')->count());

            // Aplicar estilo ao resumo executivo
            $sheet->getStyle('A' . $row . ':A' . ($row + 5))->getFont()->setBold(true);

            \Log::info('Nova planilha Capa criada com sucesso');

        } catch (\Exception $e) {
            \Log::error('Erro ao criar nova planilha Capa: ' . $e->getMessage());
        }
    }

    /**
     * Criar planilha Capa simplificada com informaÃ§Ãµes da empresa e tabela bÃ¡sica
     */
    private function criarPlanilhaCapaSimplificada($sheet, $dados, $request)
    {
        try {
            // Buscar informaÃ§Ãµes da empresa (primeira conta encontrada)
            $primeiraConta = $dados->first();
            $empresaInfo = \DB::table('telecom_contas as c')
                ->join('telecom_empresas as e', 'c.id_empresa', '=', 'e.id')
                ->where('c.nome_conta', $primeiraConta->conta ?? '')
                ->select('e.razao_social', 'e.nome_fantasia', 'c.nome_conta')
                ->first();

            // Agrupar dados por vencimento e conta para tabela simplificada
            $dadosAgrupados = $dados->groupBy(['vencimento', 'conta'])->map(function($grupoVencimento) {
                return $grupoVencimento->map(function($grupoConta) {
                    return [
                        'qtd_linhas' => $grupoConta->count(),
                        'valor_operadora' => $grupoConta->sum('total_oper'),
                        'receita_taxa' => $grupoConta->sum('receita'),
                        'valor_a_pagar' => $grupoConta->sum('total_empresa')
                    ];
                });
            });

            // Calcular totais gerais
            $totaisGerais = [
                'qtd_linhas' => $dados->count(),
                'valor_operadora' => $dados->sum('total_oper'),
                'receita_taxa' => $dados->sum('receita'),
                'valor_a_pagar' => $dados->sum('total_empresa')
            ];

            // Configurar fundo branco para toda a planilha
            $sheet->getStyle('A1:Z100')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FFFFFF');

            // Aplicar fundo cinza claro/prateado na coluna A, linhas 1 a 20
            // Os botÃµes manterÃ£o suas cores especÃ­ficas (aplicadas depois)
            $sheet->getStyle('A1:A20')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('D3D3D3'); // Cinza claro/prateado

            // TÃTULO PRINCIPAL (comeÃ§ando na coluna C) - mesmo estilo do Resumo Telefones
            $sheet->setCellValue('C1', 'RELATÃ“RIO DE FECHAMENTO TELECOM');
            $sheet->mergeCells('C1:H1');
            $sheet->getStyle('C1')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheet->getStyle('C1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('000080'); // Azul marinho (igual ao Resumo Telefones)
            $sheet->getStyle('C1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // INFORMAÃ‡Ã•ES DA EMPRESA (comeÃ§ando na coluna C)
            $sheet->setCellValue('C3', 'EMPRESA:');
            $sheet->setCellValue('D3', $empresaInfo->razao_social ?? 'N/A');
            $sheet->mergeCells('D3:H3');
            $sheet->getStyle('C3')->getFont()->setBold(true);
            $sheet->getStyle('D3')->getFont()->setBold(true);

            // DATAS (comeÃ§ando na coluna C)
            $sheet->setCellValue('C5', 'DATA DE VENCIMENTO:');
            $sheet->setCellValue('D5', $primeiraConta->vencimento ?? 'N/A');
            $sheet->getStyle('C5')->getFont()->setBold(true);
            $sheet->getStyle('D5')->getFont()->setBold(true);

            $sheet->setCellValue('C6', 'DATA DE GERAÃ‡ÃƒO:');
            $sheet->setCellValue('D6', date('d/m/Y H:i:s'));
            $sheet->getStyle('C6')->getFont()->setBold(true);
            $sheet->getStyle('D6')->getFont()->setBold(true);

            // TABELA SIMPLIFICADA (comeÃ§ando na coluna C)
            $sheet->setCellValue('C8', 'RESUMO POR VENCIMENTO E CONTA');
            $sheet->mergeCells('C8:H8');
            $sheet->getStyle('C8')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('C8')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // CabeÃ§alhos da tabela (comeÃ§ando na coluna C)
            $sheet->setCellValue('C10', 'VENCIMENTO');
            $sheet->setCellValue('D10', 'CONTA');
            $sheet->setCellValue('E10', 'QTD DE LINHAS');
            $sheet->setCellValue('F10', 'VALOR OPERADORA');
            $sheet->setCellValue('G10', 'RECEITA TAXA');
            $sheet->setCellValue('H10', 'VALOR A PAGAR');

            // Aplicar estilo aos cabeÃ§alhos - mesmo estilo do Resumo Telefones
            $headerStyleCapa = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '366092']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '808080']
                    ]
                ]
            ];
            $sheet->getStyle('C10:H10')->applyFromArray($headerStyleCapa);

            // Inserir dados agrupados por vencimento e conta (comeÃ§ando na coluna C)
            $row = 11;
            foreach ($dadosAgrupados as $vencimento => $contas) {
                foreach ($contas as $conta => $totais) {
                    $sheet->setCellValue('C' . $row, $vencimento);
                    $sheet->setCellValue('D' . $row, $conta);
                    $sheet->setCellValue('E' . $row, (int)$totais['qtd_linhas']);
                    $sheet->setCellValue('F' . $row, (float)$totais['valor_operadora']);
                    $sheet->setCellValue('G' . $row, (float)$totais['receita_taxa']);
                    $sheet->setCellValue('H' . $row, (float)$totais['valor_a_pagar']);
                    $row++;
                }
            }

            // Linha de totais gerais (comeÃ§ando na coluna C)
            $row++;
            $sheet->setCellValue('C' . $row, 'TOTAL GERAL');
            $sheet->setCellValue('D' . $row, '');
            $sheet->setCellValue('E' . $row, (int)$totaisGerais['qtd_linhas']);
            $sheet->setCellValue('F' . $row, (float)$totaisGerais['valor_operadora']);
            $sheet->setCellValue('G' . $row, (float)$totaisGerais['receita_taxa']);
            $sheet->setCellValue('H' . $row, (float)$totaisGerais['valor_a_pagar']);

            // Aplicar estilo Ã  linha de totais gerais
            $sheet->getStyle('C' . $row . ':H' . $row)->getFont()->setBold(true);
            $sheet->getStyle('C' . $row . ':H' . $row)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('D3D3D3');

            // FormataÃ§Ã£o de nÃºmeros
            $sheet->getStyle('E11:E' . $row)->getNumberFormat()->setFormatCode('#,##0'); // Qtd de linhas (inteiro)
            $sheet->getStyle('F11:H' . $row)->getNumberFormat()->setFormatCode('#,##0.00'); // Valores monetÃ¡rios

            // Bordas na tabela
            $sheet->getStyle('C10:H' . $row)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            // Auto-ajustar larguras de todas as colunas (A atÃ© Z para garantir todas)
            foreach (range('A', 'Z') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Os botÃµes com hiperlinks serÃ£o adicionados depois que todas as planilhas forem criadas

            \Log::info('Planilha Capa simplificada criada com sucesso');

        } catch (\Exception $e) {
            \Log::error('Erro ao criar planilha Capa simplificada: ' . $e->getMessage());
        }
    }

    /**
     * Adicionar botÃµes com hiperlinks para outras planilhas na planilha Capa
     */
    private function adicionarBotoesHiperlinksCapa($spreadsheet, $sheetCapa)
    {
        try {
            // Obter todas as planilhas exceto a Capa
            $planilhas = [];
            foreach ($spreadsheet->getSheetNames() as $nome) {
                if ($nome !== 'Capa') {
                    $planilhas[] = $nome;
                }
            }
            
            if (empty($planilhas)) {
                return; // NÃ£o hÃ¡ outras planilhas
            }
            
            // Criar botÃµes (hiperlinks) na coluna A a partir da linha 5, um por linha
            // Os botÃµes ocupam apenas a coluna A, a coluna B fica vazia
            $row = 5;
            
            foreach ($planilhas as $index => $nomePlanilha) {
                // Criar hiperlink para outra planilha (apenas coluna A)
                $cell = $sheetCapa->getCell('A' . $row);
                $cell->setValue($nomePlanilha);
                
                // Criar hiperlink interno para a planilha (escapar aspas simples no nome)
                $nomePlanilhaEscapado = str_replace("'", "''", $nomePlanilha);
                $hyperlink = new \PhpOffice\PhpSpreadsheet\Cell\Hyperlink("#'" . $nomePlanilhaEscapado . "'!A1", $nomePlanilha);
                $cell->setHyperlink($hyperlink);
                // NÃ£o mesclar - apenas coluna A
                
                // Estilo do botÃ£o (apenas coluna A)
                $sheetCapa->getStyle('A' . $row)->getFont()
                    ->setBold(true)
                    ->setSize(10)
                    ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
                
                $sheetCapa->getStyle('A' . $row)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('4472C4'); // Azul
                
                $sheetCapa->getStyle('A' . $row)->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
                
                $sheetCapa->getStyle('A' . $row)->getBorders()->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                    ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('000000'));
                
                // Definir largura da coluna A do botÃ£o
                $sheetCapa->getColumnDimension('A')->setWidth(15);
                
                // Pular uma linha para o prÃ³ximo botÃ£o
            $row += 2;
            }
            
            \Log::info('BotÃµes com hiperlinks adicionados Ã  planilha Capa');
            
        } catch (\Exception $e) {
            \Log::error('Erro ao adicionar botÃµes com hiperlinks na Capa: ' . $e->getMessage());
        }
    }

    /**
     * Adicionar botÃ£o de retorno para Capa em uma planilha
     */
    private function adicionarBotaoRetornoCapa($sheet, $nomePlanilha = 'Capa')
    {
        try {
            // BotÃ£o pequeno na coluna A, linha 1 (apenas coluna A)
            $cell = $sheet->getCell('A1');
            $cell->setValue('â† Capa');
            
            // Criar hiperlink para a planilha Capa (escapar aspas simples no nome)
            $nomePlanilhaEscapado = str_replace("'", "''", $nomePlanilha);
            $hyperlink = new \PhpOffice\PhpSpreadsheet\Cell\Hyperlink("#'" . $nomePlanilhaEscapado . "'!A1", 'â† Capa');
            $cell->setHyperlink($hyperlink);
            
            // NÃ£o mesclar - apenas coluna A
            
            // Estilo do botÃ£o pequeno (apenas coluna A)
            $sheet->getStyle('A1')->getFont()
                ->setBold(true)
                ->setSize(8)
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            
            $sheet->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('70AD47'); // Verde
            
            $sheet->getStyle('A1')->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            
            $sheet->getStyle('A1')->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('000000'));
            
            // Definir largura da coluna A do botÃ£o
            $sheet->getColumnDimension('A')->setWidth(10);

        } catch (\Exception $e) {
            \Log::error('Erro ao adicionar botÃ£o de retorno para Capa: ' . $e->getMessage());
        }
    }

    /**
     * Transferir linha/grupo de telecom_tratar_importacao para telecom_historico_contas
     */
    public function transferirLinhaHistorico(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $this->prepararSessaoTransferenciaTelecom();

            \Log::info('=== TRANSFERIR LINHA PARA HISTÓRICO (LOTES) ===');
            $inicio = microtime(true);

            $filtros = $this->montarWhereTransferenciaTelecom($request, true);
            $resultado = $this->transferirTelecomEmLotes('para_historico', $filtros['where']);

            $idEmpresa = $filtros['id_empresa'];
            $idOperadora = $filtros['id_operadora'];
            $idConta = $filtros['id_conta'];
            $dataVencimento = $filtros['data_vencimento'];

            if ($idConta !== null && $idConta !== '' && is_numeric($idConta) && (int) $idConta > 0) {
                TelecomResumoAgrupadoService::atualizarGrupo(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $idConta,
                    $dataVencimento
                );
                TelecomResumoAgrupadoService::atualizarGrupo(
                    TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
                    $idEmpresa,
                    $idOperadora,
                    $idConta,
                    $dataVencimento
                );
            } else {
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $dataVencimento
                );
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
                    $idEmpresa,
                    $idOperadora,
                    $dataVencimento
                );
            }

            $tempoDecorrido = round(microtime(true) - $inicio, 2);
            $qtd = $resultado['quantidade_transferida'];

            \Log::info('=== TRANSFERÊNCIA CONCLUÍDA ===', $resultado + ['tempo' => $tempoDecorrido]);

            return response()->json([
                'success' => true,
                'message' => 'Transferência concluída com sucesso!',
                'quantidade_transferida' => $qtd,
                'quantidade_removida' => $resultado['quantidade_removida'],
                'lotes' => $resultado['lotes'],
                'tempo_segundos' => $tempoDecorrido,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            \Log::error('=== ERRO AO TRANSFERIR LINHA PARA HISTÓRICO ===');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir linha: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Transferir linha/grupo de telecom_historico_contas para telecom_tratar_importacao
     */
    public function transferirLinhaTratamento(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            $this->prepararSessaoTransferenciaTelecom();

            \Log::info('=== RETORNAR LINHA PARA TRATAMENTO (LOTES) ===');
            $inicio = microtime(true);

            $filtros = $this->montarWhereTransferenciaTelecom($request, true);
            $resultado = $this->transferirTelecomEmLotes('para_tratamento', $filtros['where']);

            $idEmpresa = $filtros['id_empresa'];
            $idOperadora = $filtros['id_operadora'];
            $idConta = $filtros['id_conta'];
            $dataVencimento = $filtros['data_vencimento'];

            if ($idConta !== null && $idConta !== '' && is_numeric($idConta) && (int) $idConta > 0) {
                TelecomResumoAgrupadoService::atualizarGrupo(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $idConta,
                    $dataVencimento
                );
                TelecomResumoAgrupadoService::atualizarGrupo(
                    TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
                    $idEmpresa,
                    $idOperadora,
                    $idConta,
                    $dataVencimento
                );
            } else {
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $dataVencimento
                );
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
                    $idEmpresa,
                    $idOperadora,
                    $dataVencimento
                );
            }

            $tempoDecorrido = round(microtime(true) - $inicio, 2);
            $qtd = $resultado['quantidade_transferida'];

            \Log::info('=== RETORNO CONCLUÍDO ===', $resultado + ['tempo' => $tempoDecorrido]);

            return response()->json([
                'success' => true,
                'message' => 'Retorno concluído com sucesso!',
                'quantidade_transferida' => $qtd,
                'quantidade_removida' => $resultado['quantidade_removida'],
                'lotes' => $resultado['lotes'],
                'tempo_segundos' => $tempoDecorrido,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            \Log::error('=== ERRO AO RETORNAR LINHA PARA TRATAMENTO ===');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao retornar linha: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Editar evento da tabela telecom_tipo_evento
     */
    public function editarEvento(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            
            $validator = Validator::make($request->all(), [
                'id' => 'required|integer',
                'nome_evento' => 'required|string|max:255',
                'descricao_evento' => 'nullable|string',
                'tipo' => 'nullable|string|max:255',
                'gb' => 'nullable|string|max:255',
                've' => 'nullable|integer|in:1,2',
                'pf' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro de validaÃ§Ã£o: ' . $validator->errors()->first()
                ], 422);
            }

            $evento = \DB::table('telecom_tipo_evento')->where('id', $request->id)->first();

            if (!$evento) {
                return response()->json([
                    'success' => false,
                    'message' => 'Evento nÃ£o encontrado'
                ], 404);
            }

            // Garantir que status sempre tenha um valor vÃ¡lido (0 ou 1)
            $status = $request->has('status') && $request->status !== '' && $request->status !== null 
                ? $request->status 
                : $evento->status;
            
            \DB::table('telecom_tipo_evento')
                ->where('id', $request->id)
                ->update([
                    'nome_evento' => $request->nome_evento,
                    'descricao_evento' => $request->descricao_evento,
                    'tipo' => $request->tipo,
                    'gb' => $request->gb,
                    've' => $request->ve,
                    'pf' => $request->pf,
                    'status' => $status,
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Evento editado com sucesso!'
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao editar evento: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao editar evento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportar Excel Analisar - GestÃ£o ADM (usa telecom_historico_contas)
     */
    public function exportarExcelAnalisarADM(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            set_time_limit(600);
            ini_set('memory_limit', '1024M');
            \Log::info('Exportando lista de analisar ADM para Excel', $request->all());
            
            $query = \DB::table('telecom_historico_contas as thc')
                ->join('telecom_contas as c', 'thc.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'thc.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id');

            if ($request->filled('telefone')) {
                $query->where('thc.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $query->where('thc.id_conta', $request->conta);
            }
            
            if ($request->filled('tipo_totalizador')) {
                if ($request->tipo_totalizador === 'contratado-gb') {
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'PACOTE')->whereNotNull('tte.gb')->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'bonus-gb') {
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'BONUS')->whereNotNull('tte.gb')->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'pctint-gb') {
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'PCT INT')->whereNotNull('tte.gb')->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'consumo-gb') {
                    $query->where(function($q){
                        $q->where('thc.sub_secao', 'like', '%Dados%')->orWhere('thc.sub_secao', 'like', '%dados%');
                    });
                }
            }
            
            $query->selectRaw('c.nome_conta, thc.tel as telefone, COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador, thc.secao, GROUP_CONCAT(DISTINCT thc.sub_secao ORDER BY thc.sub_secao SEPARATOR " | ") as nome_agrupador, SUM(CASE WHEN thc.valor IS NOT NULL AND thc.valor != "" THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) as valor_operadora, SUM(CASE WHEN thc.duracao_quantidade IS NOT NULL AND thc.duracao_quantidade != "" THEN CAST(REPLACE(thc.duracao_quantidade, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) as quantidade, GROUP_CONCAT(DISTINCT CASE WHEN (CASE WHEN thc.valor IS NOT NULL AND thc.valor != "" THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 OR (CASE WHEN thc.valor_empresa IS NOT NULL AND thc.valor_empresa != "" THEN CAST(REPLACE(thc.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 THEN thc.secao ELSE NULL END ORDER BY thc.secao SEPARATOR " | ") as secoes, GROUP_CONCAT(DISTINCT CASE WHEN (CASE WHEN thc.valor IS NOT NULL AND thc.valor != "" THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 OR (CASE WHEN thc.valor_empresa IS NOT NULL AND thc.valor_empresa != "" THEN CAST(REPLACE(thc.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 THEN CASE WHEN thc.ve = 1 THEN "Sim" WHEN thc.ve = 2 THEN "NÃ£o" ELSE CAST(thc.ve AS CHAR) END ELSE NULL END ORDER BY thc.ve SEPARATOR " | ") as ve')
                ->groupBy('c.nome_conta', 'thc.tel', 'col.nome_colaborador', 'thc.secao')
                ->orderBy('c.nome_conta')->orderBy('thc.tel')->orderBy('thc.secao');
            
            $dados = $query->get();
            if ($dados->isEmpty()) {
                return redirect()->back()->with('error', 'Nenhum dado encontrado para exportar.');
            }
            
            // Query para primeira planilha: agrupado por Conta, Telefone e Colaborador (SEM evento)
            $queryResumoADM = \DB::table('telecom_historico_contas as thc')
                ->join('telecom_contas as c', 'thc.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'thc.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id');

            // Aplicar os mesmos filtros
            if ($request->filled('telefone')) {
                $queryResumoADM->where('thc.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryResumoADM->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryResumoADM->where('thc.id_conta', $request->conta);
            }
            
            // Filtro por tipo de totalizador (mesmos da query detalhada)
            if ($request->filled('tipo_totalizador')) {
                if ($request->tipo_totalizador === 'contratado-gb') {
                    $queryResumoADM->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'PACOTE')->whereNotNull('tte.gb')->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'bonus-gb') {
                    $queryResumoADM->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'BONUS')->whereNotNull('tte.gb')->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'pctint-gb') {
                    $queryResumoADM->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'thc.secao')
                          ->where('tte.tipo', 'PCT INT')->whereNotNull('tte.gb')->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'consumo-gb') {
                    $queryResumoADM->where(function($q){
                        $q->where('thc.sub_secao', 'like', '%Dados%')->orWhere('thc.sub_secao', 'like', '%dados%');
                    });
                }
            }
            
            // Agrupar SEM evento (apenas Conta, Telefone, Colaborador)
            $dadosResumoADM = $queryResumoADM->selectRaw('
                    c.nome_conta,
                    thc.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    SUM(CASE 
                        WHEN thc.valor IS NOT NULL AND thc.valor != "" 
                        THEN CAST(REPLACE(thc.valor, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as valor_operadora,
                    SUM(CASE 
                        WHEN thc.duracao_quantidade IS NOT NULL AND thc.duracao_quantidade != "" 
                        THEN CAST(REPLACE(thc.duracao_quantidade, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as quantidade
                ')
                ->groupBy('c.nome_conta', 'thc.tel', 'col.nome_colaborador')
                ->orderBy('c.nome_conta')
                ->orderBy('thc.tel')
                ->get();
            
            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            
            $spreadsheet = new Spreadsheet();
            $spreadsheet->getProperties()->setCreator('Sistema Telecom')->setTitle('Lista de AnÃ¡lise ADM - Telecom')->setDescription('Lista de anÃ¡lise de registros telecom histÃ³rico em portuguÃªs brasileiro')->setSubject('Telecom - AnÃ¡lise ADM');
            
            // ========== PRIMEIRA PLANILHA: RESUMO (SEM EVENTO) ==========
            $sheetResumoADM = $spreadsheet->getActiveSheet();
            $sheetResumoADM->setTitle('Resumo');
            
            // TÃ­tulo principal
            $sheetResumoADM->setCellValue('A1', 'RESUMO POR CONTA, TELEFONE E COLABORADOR');
            $sheetResumoADM->mergeCells('A1:E1');
            $sheetResumoADM->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheetResumoADM->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('366092');
            $sheetResumoADM->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheetResumoADM->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            
            // Linha 2: Totalizadores com SUBTOTAL
            $sheetResumoADM->setCellValue('A2', 'TOTAIS:');
            $sheetResumoADM->setCellValue('B2', '');
            $sheetResumoADM->setCellValue('C2', '');
            // D2 e E2 serÃ£o preenchidos apÃ³s inserir os dados (com SUBTOTAL)
            
            // Estilo para linha 2 (totalizadores) - MODELO RELFECH
            $totalizadorStyleADM = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '000000']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C0C0C0']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ],
                    'bottom' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];
            
            // Aplicar estilo inicial na linha 2
            $sheetResumoADM->getStyle('A2:E2')->applyFromArray($totalizadorStyleADM);
            
            // CabeÃ§alhos da primeira planilha
            $sheetResumoADM->setCellValue('A3', 'Conta');
            $sheetResumoADM->setCellValue('B3', 'Telefone');
            $sheetResumoADM->setCellValue('C3', 'Colaborador');
            $sheetResumoADM->setCellValue('D3', 'Qtd/DuraÃ§Ã£o');
            $sheetResumoADM->setCellValue('E3', 'Valor Operadora');
            
            // Estilo dos cabeÃ§alhos
            $sheetResumoADM->getStyle('A3:E3')->getFont()->setBold(true);
            $sheetResumoADM->getStyle('A3:E3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
            $sheetResumoADM->getStyle('A3:E3')->getFont()->getColor()->setRGB('FFFFFF');
            
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Inserir dados na primeira planilha
            $rowResumoADM = 4;
            foreach ($dadosResumoADM as $item) {
                $sheetResumoADM->setCellValue('A' . $rowResumoADM, $ensureUTF8($item->nome_conta ?? 'N/A'));
                $sheetResumoADM->setCellValue('B' . $rowResumoADM, $ensureUTF8($item->telefone ?? ''));
                $colaborador = $item->colaborador ?? 'Sem Colaborador';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheetResumoADM->setCellValue('C' . $rowResumoADM, $ensureUTF8($colaborador));
                $quantidade = $item->quantidade ?? 0;
                $sheetResumoADM->setCellValue('D' . $rowResumoADM, $quantidade);
                $valor = $item->valor_operadora ?? 0;
                $sheetResumoADM->setCellValue('E' . $rowResumoADM, $valor);
                $sheetResumoADM->getStyle('E' . $rowResumoADM)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheetResumoADM->getStyle('D' . $rowResumoADM)->getNumberFormat()->setFormatCode('#,##0.00');
                $rowResumoADM++;
            }
            
            // Atualizar totalizadores na linha 2 com SUBTOTAL (apÃ³s inserir dados)
            if ($rowResumoADM > 4) {
                $ultimaLinhaResumoADM = $rowResumoADM - 1;
                $sheetResumoADM->setCellValue('D2', '=SUBTOTAL(9,D4:D' . $ultimaLinhaResumoADM . ')');
                $sheetResumoADM->setCellValue('E2', '=SUBTOTAL(9,E4:E' . $ultimaLinhaResumoADM . ')');
                $sheetResumoADM->getStyle('D2:E2')->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // Auto-ajustar largura das colunas
            foreach (range('A', 'E') as $col) {
                $sheetResumoADM->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Aplicar filtros automÃ¡ticos - MODELO RELFECH
            $sheetResumoADM->setAutoFilter('A3:E3');
            
            // ========== SEGUNDA PLANILHA: DETALHADO (COM EVENTO) ==========
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('Detalhado');
            $spreadsheet->setActiveSheetIndex(1);
            $sheet->setCellValue('A1', 'LISTA DE ANÃLISE ADM - TELECOM (HISTÃ“RICO)');
            $sheet->mergeCells('A1:H1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            
            // Linha 2: Totalizadores com SUBTOTAL (modelo relatÃ³rio de fechamento)
            $sheet->setCellValue('A2', 'TOTAIS:');
            $sheet->setCellValue('B2', '');
            $sheet->setCellValue('C2', '');
            $sheet->setCellValue('D2', '');
            $sheet->setCellValue('E2', '');
            $sheet->setCellValue('F2', '');
            // G2 e H2 serÃ£o preenchidos apÃ³s inserir os dados (com SUBTOTAL)
            
            // Estilo para linha 2 (totalizadores) - MODELO RELFECH
            $totalizadorStyleADM = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '000000']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C0C0C0']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ],
                    'bottom' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];
            
            // Aplicar estilo inicial na linha 2 (serÃ¡ atualizado apÃ³s inserir dados)
            $sheet->getStyle('A2:H2')->applyFromArray($totalizadorStyleADM);
            
            $sheet->setCellValue('A3', 'Conta');
            $sheet->setCellValue('B3', 'Telefone');
            $sheet->setCellValue('C3', 'Colaborador');
            $sheet->setCellValue('D3', 'PosiÃ§Ã£o');
            $sheet->setCellValue('E3', 'Evento');
            $sheet->setCellValue('F3', 'VE');
            $sheet->setCellValue('G3', 'Qtd/DuraÃ§Ã£o');
            $sheet->setCellValue('H3', 'Valor Operadora');
            
            $sheet->getStyle('A3:H3')->getFont()->setBold(true);
            $sheet->getStyle('A3:H3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
            $sheet->getStyle('A3:H3')->getFont()->getColor()->setRGB('FFFFFF');
            
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            $row = 4;
            foreach ($dados as $item) {
                $sheet->setCellValue('A' . $row, $ensureUTF8($item->nome_conta ?? 'N/A'));
                $sheet->setCellValue('B' . $row, $ensureUTF8($item->telefone ?? ''));
                $colaborador = $item->colaborador ?? 'Sem Colaborador';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheet->setCellValue('C' . $row, $ensureUTF8($colaborador));
                $sheet->setCellValue('D' . $row, $ensureUTF8($item->nome_agrupador ?? ''));
                $sheet->setCellValue('E' . $row, $ensureUTF8($item->secao ?? ''));
                
                $ve = '';
                if (!empty($item->ve)) {
                    $veStr = is_string($item->ve) ? trim($item->ve) : '';
                    if (stripos($veStr, 'Sim') !== false || stripos($veStr, 'Yes') !== false || stripos($veStr, '1') !== false || $item->ve == 1 || $item->ve == '1') {
                        $ve = 'Sim';
                    } elseif (stripos($veStr, 'NÃ£o') !== false || stripos($veStr, 'No') !== false || stripos($veStr, '2') !== false || $item->ve == 2 || $item->ve == '2') {
                        $ve = 'NÃ£o';
                    } else {
                        if (strpos($veStr, '|') !== false) {
                            $veArray = explode('|', $veStr);
                            $primeiroVe = trim($veArray[0]);
                            if (stripos($primeiroVe, 'Sim') !== false || $primeiroVe == '1') {
                                $ve = 'Sim';
                            } elseif (stripos($primeiroVe, 'NÃ£o') !== false || $primeiroVe == '2') {
                                $ve = 'NÃ£o';
                            } else {
                                $ve = $veStr;
                            }
                        } else {
                            $ve = $veStr;
                        }
                    }
                } else {
                    $ve = '-';
                }
                $sheet->setCellValue('F' . $row, $ensureUTF8($ve));
                $quantidade = $item->quantidade ?? 0;
                $sheet->setCellValue('G' . $row, $quantidade);
                $valor = $item->valor_operadora ?? 0;
                $sheet->setCellValue('H' . $row, $valor);
                $sheet->getStyle('H' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                $row++;
            }
            
            // Atualizar totalizadores na linha 2 com SUBTOTAL (apÃ³s inserir dados)
            if ($row > 4) {
                $ultimaLinha = $row - 1;
                // G2: Qtd/DuraÃ§Ã£o - SUBTOTAL(9, ...) soma valores numÃ©ricos respeitando filtros
                $sheet->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ultimaLinha . ')');
                // H2: Valor Operadora - SUBTOTAL(9, ...) soma valores numÃ©ricos respeitando filtros
                $sheet->setCellValue('H2', '=SUBTOTAL(9,H4:H' . $ultimaLinha . ')');
                
                // Aplicar estilo aos totalizadores
                $sheet->getStyle('A2:H2')->applyFromArray($totalizadorStyleADM);
                // FormataÃ§Ã£o numÃ©rica para os totalizadores
                $sheet->getStyle('G2:H2')->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Aplicar filtros automÃ¡ticos - MODELO RELFECH
            $sheet->setAutoFilter('A3:H3');
            $nomeArquivo = 'lista_analisar_adm_' . date('Y-m-d_H-i-s');
            $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomeArquivo);
            
            $writer = new Xlsx($spreadsheet);
            $response = response()->streamDownload(function() use ($writer) {
                $writer->save('php://output');
            }, $nomeArquivo . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet; charset=UTF-8',
            ]);
            
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet; charset=UTF-8');
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('Erro ao exportar Excel analisar ADM: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Erro ao exportar: ' . $e->getMessage());
        }
    }
    
    /**
     * FunÃ§Ã£o helper para corrigir UTF-8 e caracteres corrompidos
     */
    private function corrigirUTF8($value)
    {
        if (is_null($value) || $value === '') {
            return '';
        }
        
        // Converter para string se nÃ£o for
        if (!is_string($value)) {
            $value = (string)$value;
        }
        
        // Remover BOM se presente
        if (substr($value, 0, 3) === "\xEF\xBB\xBF") {
            $value = substr($value, 3);
        }
        
        // Verificar se jÃ¡ estÃ¡ em UTF-8 vÃ¡lido e sem caracteres corrompidos
        if (mb_check_encoding($value, 'UTF-8') && strpos($value, '?') === false) {
            // Se jÃ¡ estÃ¡ correto, retornar
            return $value;
        }
        
        // CorreÃ§Ã£o especÃ­fica para "??es" que deveria ser "Ã§Ãµes" (ANTES das outras correÃ§Ãµes)
        // Ex: Liga??es -> LigaÃ§Ãµes, Conex??es -> ConexÃµes
        // PadrÃ£o: letra + ?? + es -> letra + Ã§ + Ãµ + es
        $value = preg_replace_callback('/([a-zA-Z])\?\?([eE][sS])/', function($matches) {
            $letra = $matches[1];
            $es = $matches[2];
            // Detectar se Ã© maiÃºsculo ou minÃºsculo
            $isUpper = strtoupper($es) === $es;
            return $letra . ($isUpper ? 'Ã‡Ã•' : 'Ã§Ãµ') . ($isUpper ? 'ES' : 'es');
        }, $value);
        $value = preg_replace_callback('/([a-zA-Z])\?\?([eE][sS])(\s|$)/', function($matches) {
            $letra = $matches[1];
            $es = $matches[2];
            $espaco = isset($matches[3]) ? $matches[3] : '';
            // Detectar se Ã© maiÃºsculo ou minÃºsculo
            $isUpper = strtoupper($es) === $es;
            return $letra . ($isUpper ? 'Ã‡Ã•' : 'Ã§Ãµ') . ($isUpper ? 'ES' : 'es') . $espaco;
        }, $value);
        
        // CorreÃ§Ãµes especÃ­ficas para caracteres corrompidos comuns em portuguÃªs
        $correcoes = [
            // B?nus, B?NUS, b?nus -> BÃ´nus, BÃ”NUS, bÃ´nus
            '/([Bb])\?([nN][uU][sS])/' => '$1Ã´n$2',
            // B?nus de -> BÃ´nus de
            '/([Bb])\?([nN][uU][sS]\s+[dD][eE])/' => '$1Ã´n$2',
            // Outros padrÃµes comuns de corrupÃ§Ã£o em portuguÃªs
            '/([aA])\?([oO])/' => '$1Ã£$2',  // a?o -> Ã£o
            '/([eE])\?([tT])/' => '$1Ãª$2',  // e?t -> Ãªt
            '/([oO])\?([nN])/' => '$1Ãµ$2',  // o?n -> Ãµn
            '/([cC])\?([aA])/' => '$1Ã§$2',  // c?a -> Ã§a
            '/([uU])\?([nN])/' => '$1Ãº$2',  // u?n -> Ãºn
            '/([iI])\?([oO])/' => '$1Ã§$2',  // i?o -> Ã§o
            // PadrÃµes adicionais para caracteres especiais
            '/([aA])\?([aA])/' => '$1Ã¡$2',  // a?a -> Ã¡a
            '/([eE])\?([eE])/' => '$1Ã©$2',  // e?e -> Ã©e
            '/([iI])\?([iI])/' => '$1Ã­$2',  // i?i -> Ã­i
            '/([oO])\?([oO])/' => '$1Ã³$2',  // o?o -> Ã³o
            '/([uU])\?([uU])/' => '$1Ãº$2',  // u?u -> Ãºu
        ];
        
        foreach ($correcoes as $pattern => $replacement) {
            $value = preg_replace($pattern, $replacement, $value);
        }
        
        // Tentar mÃºltiplas estratÃ©gias de conversÃ£o de encoding
        $encodings = ['ISO-8859-1', 'Windows-1252', 'CP1252', 'UTF-8'];
        $bestValue = $value;
        $bestScore = 0;
        
        foreach ($encodings as $from) {
            try {
                $converted = @mb_convert_encoding($value, 'UTF-8', $from);
                
                if ($converted !== false && mb_check_encoding($converted, 'UTF-8')) {
                    // Contar quantos caracteres especiais portugueses estÃ£o presentes
                    $score = preg_match_all('/[Ã¡Ã Ã¢Ã£Ã©ÃªÃ­Ã³Ã´ÃµÃºÃ§ÃÃ€Ã‚ÃƒÃ‰ÃŠÃÃ“Ã”Ã•ÃšÃ‡]/u', $converted);
                    
                    // Bonus se nÃ£o tiver caracteres de interrogaÃ§Ã£o
                    if (strpos($converted, '?') === false) {
                        $score += 10;
                    }
                    
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestValue = $converted;
                    }
                }
            } catch (\Exception $e) {
                // Continuar tentando outros encodings
                continue;
            }
        }
        
        $value = $bestValue;
        
        // Se ainda nÃ£o estÃ¡ em UTF-8 vÃ¡lido, tentar reconstruÃ§Ã£o
        if (!mb_check_encoding($value, 'UTF-8')) {
            // Tentar usar iconv com fallback
            $value = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            if ($value === false) {
                // Ãšltimo recurso: tentar mÃºltiplas conversÃµes
                foreach (['ISO-8859-1', 'Windows-1252', 'CP1252'] as $from) {
                    $temp = @mb_convert_encoding($value, 'UTF-8', $from);
                    if ($temp !== false && mb_check_encoding($temp, 'UTF-8')) {
                        $value = $temp;
                        break;
                    }
                }
            }
        }
        
        // Garantir que estÃ¡ em UTF-8 vÃ¡lido
        if (!mb_check_encoding($value, 'UTF-8')) {
            // ForÃ§ar conversÃ£o removendo caracteres invÃ¡lidos
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        
        // Limpar qualquer caractere de controle invÃ¡lido restante
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
        
        return $value;
    }
    
    /**
     * Evolução gráfica da tabela de tratamento (telecom_tratar_importacao).
     */
    public function evolucaoGrafica(Request $request)
    {
        $this->clearOutputBuffer();

        return response()->json(
            TelecomEvolucaoGraficaService::consultar(
                $request,
                'telecom_tratar_importacao',
                $this->getEmpresaIdDoUsuarioEmpresa()
            )
        );
    }

    /**
     * Exportar lista de analisar para Excel
     */
    public function exportarExcelAnalisar(Request $request)
    {
        try {
            $this->clearOutputBuffer();
            
            // ConfiguraÃ§Ãµes para performance
            set_time_limit(600);
            ini_set('memory_limit', '1024M');
            
            \Log::info('Exportando lista de analisar para Excel', $request->all());
            
            // Usar a mesma query do filtrarDadosProcessarDetalhado (com dados_mb e voz)
            $query = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as t', 'tti.tel', '=', 't.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 't.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id')
                ->where('tti.ve', '1');

            // Aplicar filtros
            if ($request->filled('telefone')) {
                $query->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $query->where('t.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $query->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('nome_agrupador')) {
                $query->where('pf.nome_agrupador', $request->nome_agrupador);
            }
            
            // Filtro por tipo de totalizador
            if ($request->filled('tipo_totalizador')) {
                if ($request->tipo_totalizador === 'contratado') {
                    $query->where(function($q) {
                        $q->where('pf.nome_agrupador', 'like', '%Franquia%')
                          ->orWhere(function($qq){
                              $qq->where('pf.nome_agrupador', 'like', '%Serv%')
                                 ->where('pf.nome_agrupador', 'like', '%Adic%');
                          });
                    });
                } elseif ($request->tipo_totalizador === 'excedente') {
                    $query->whereRaw("(pf.nome_agrupador IS NULL 
                        OR (pf.nome_agrupador NOT LIKE '%Franquia%' 
                            AND NOT (pf.nome_agrupador LIKE '%Serv%' AND pf.nome_agrupador LIKE '%Adic%')))")
                          ->whereRaw("(CASE 
                            WHEN tti.valor IS NOT NULL AND tti.valor != '' 
                            THEN CAST(REPLACE(tti.valor, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END) > 0");
                } elseif ($request->tipo_totalizador === 'contratado-gb') {
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'PACOTE')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'bonus-gb') {
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'BONUS')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'pctint-gb') {
                    $query->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'PCT INT')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'consumo-gb') {
                    $query->where(function($q){
                        $q->where('pf.nome_agrupador', 'like', '%Dados%')
                          ->orWhere('pf.nome_agrupador', 'like', '%dados%');
                    });
                }
            }
            
            $duracaoExprExcel = "CASE WHEN tti.duracao_quantidade IS NOT NULL AND TRIM(COALESCE(tti.duracao_quantidade, '')) != '' THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, '0'), ',', '.'), ' ', '') AS DECIMAL(18,4)) ELSE 0 END";
            $condDadosExcel = $this->getCondicaoDadosPf();
            $condVozExcel = $this->getCondicaoVozPf();
            $dadosExprExcel = "ROUND(SUM(CASE WHEN {$condDadosExcel} THEN {$duracaoExprExcel} ELSE 0 END) / 1024, 2)";
            // Voz em segundos (por pf), formato HH:MM:SS quando aplicÃ¡vel
            $vozExprExcel = "SUM(CASE WHEN {$condVozExcel} AND tti.duracao_quantidade REGEXP '^[0-9]{1,2}:[0-9]{1,2}:[0-9]{1,2}$' THEN TIME_TO_SEC(tti.duracao_quantidade) WHEN {$condVozExcel} THEN {$duracaoExprExcel} ELSE 0 END)";

            $query->selectRaw('
                    c.nome_conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    tti.secao,
                    GROUP_CONCAT(DISTINCT pf.nome_agrupador ORDER BY pf.nome_agrupador SEPARATOR " | ") as nome_agrupador,
                    ' . $dadosExprExcel . ' as dados_mb,
                    ' . $vozExprExcel . ' as voz,
                    SUM(CASE 
                        WHEN tti.valor IS NOT NULL AND tti.valor != "" 
                        THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as valor_operadora,
                    SUM(CASE 
                        WHEN tti.duracao_quantidade IS NOT NULL AND tti.duracao_quantidade != "" 
                        THEN CAST(REPLACE(REPLACE(COALESCE(tti.duracao_quantidade, "0"), ",", "."), " ", "") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as quantidade,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN tti.valor_empresa IS NOT NULL AND tti.valor_empresa != "" THEN CAST(REPLACE(tti.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                        THEN tti.secao 
                        ELSE NULL 
                    END ORDER BY tti.secao SEPARATOR " | ") as secoes,
                    GROUP_CONCAT(DISTINCT CASE 
                        WHEN (CASE WHEN tti.valor IS NOT NULL AND tti.valor != "" THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0 
                             OR (CASE WHEN tti.valor_empresa IS NOT NULL AND tti.valor_empresa != "" THEN CAST(REPLACE(tti.valor_empresa, ",", ".") AS DECIMAL(10,2)) ELSE 0 END) > 0
                        THEN 
                            CASE 
                                WHEN tti.ve = 1 THEN "Sim"
                                WHEN tti.ve = 2 THEN "NÃ£o"
                                ELSE CAST(tti.ve AS CHAR)
                            END
                        ELSE NULL
                    END ORDER BY tti.ve SEPARATOR " | ") as ve
                ')
                ->groupBy('c.nome_conta', 'tti.tel', 'col.nome_colaborador', 'tti.secao')
                ->orderBy('c.nome_conta')
                ->orderBy('tti.tel')
                ->orderBy('tti.secao');

            $dados = $query->get();
            
            if ($dados->isEmpty()) {
                return redirect()->back()->with('error', 'Nenhum dado encontrado para exportar.');
            }
            
            // Query para primeira planilha: agrupado por Conta, Telefone e Colaborador (SEM evento)
            $queryResumo = \DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->leftJoin('telecom_telefones as tel', 'tti.tel', '=', 'tel.numero_telefone')
                ->leftJoin('telecom_colaboradores as col', 'tel.id_colaborador', '=', 'col.id')
                ->leftJoin('telecom_posicao_fatura as pf', 'tti.pf', '=', 'pf.id');

            // Aplicar os mesmos filtros
            if ($request->filled('telefone')) {
                $queryResumo->where('tti.tel', 'like', '%' . $request->telefone . '%');
            }
            if ($request->filled('colaborador')) {
                $queryResumo->where('tel.id_colaborador', $request->colaborador);
            }
            if ($request->filled('conta')) {
                $queryResumo->where('tti.id_conta', $request->conta);
            }
            if ($request->filled('nome_agrupador')) {
                $queryResumo->where('pf.nome_agrupador', $request->nome_agrupador);
            }
            
            // Filtro por tipo de totalizador (mesmos da query detalhada)
            if ($request->filled('tipo_totalizador')) {
                if ($request->tipo_totalizador === 'contratado') {
                    $queryResumo->where(function($q) {
                        $q->where('pf.nome_agrupador', 'like', '%Franquia%')
                          ->orWhere(function($qq){
                              $qq->where('pf.nome_agrupador', 'like', '%Serv%')
                                 ->where('pf.nome_agrupador', 'like', '%Adic%');
                          });
                    });
                } elseif ($request->tipo_totalizador === 'excedente') {
                    $queryResumo->whereRaw("(pf.nome_agrupador IS NULL 
                        OR (pf.nome_agrupador NOT LIKE '%Franquia%' 
                            AND NOT (pf.nome_agrupador LIKE '%Serv%' AND pf.nome_agrupador LIKE '%Adic%')))")
                          ->whereRaw("(CASE 
                            WHEN tti.valor IS NOT NULL AND tti.valor != '' 
                            THEN CAST(REPLACE(tti.valor, ',', '.') AS DECIMAL(10,2)) 
                            ELSE 0 END) > 0");
                } elseif ($request->tipo_totalizador === 'contratado-gb') {
                    $queryResumo->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'PACOTE')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'bonus-gb') {
                    $queryResumo->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'BONUS')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'pctint-gb') {
                    $queryResumo->leftJoin('telecom_tipo_evento as tte', 'tte.nome_evento', '=', 'tti.secao')
                          ->where('tte.tipo', 'PCT INT')
                          ->whereNotNull('tte.gb')
                          ->where('tte.gb', '!=', '');
                } elseif ($request->tipo_totalizador === 'consumo-gb') {
                    $queryResumo->where(function($q){
                        $q->where('pf.nome_agrupador', 'like', '%Dados%')
                          ->orWhere('pf.nome_agrupador', 'like', '%dados%');
                    });
                }
            }
            
            // Agrupar SEM evento (apenas Conta, Telefone, Colaborador)
            $dadosResumo = $queryResumo->selectRaw('
                    c.nome_conta,
                    tti.tel as telefone,
                    COALESCE(col.nome_colaborador, "Sem Colaborador") as colaborador,
                    SUM(CASE 
                        WHEN tti.valor IS NOT NULL AND tti.valor != "" 
                        THEN CAST(REPLACE(tti.valor, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as valor_operadora,
                    SUM(CASE 
                        WHEN tti.duracao_quantidade IS NOT NULL AND tti.duracao_quantidade != "" 
                        THEN CAST(REPLACE(tti.duracao_quantidade, ",", ".") AS DECIMAL(10,2)) 
                        ELSE 0 
                    END) as quantidade
                ')
                ->groupBy('c.nome_conta', 'tti.tel', 'col.nome_colaborador')
                ->orderBy('c.nome_conta')
                ->orderBy('tti.tel')
                ->get();
            
            // Configurar locale para portuguÃªs brasileiro e UTF-8
            setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
            mb_internal_encoding('UTF-8');
            
            // Criar Excel com configuraÃ§Ã£o UTF-8
            $spreadsheet = new Spreadsheet();
            
            // Definir propriedades do documento
            $spreadsheet->getProperties()
                ->setCreator('Sistema Telecom')
                ->setTitle('Lista de AnÃ¡lise - Telecom')
                ->setDescription('Lista de anÃ¡lise de registros telecom em portuguÃªs brasileiro')
                ->setSubject('Telecom - AnÃ¡lise');
            
            // ========== PRIMEIRA PLANILHA: RESUMO (SEM EVENTO) ==========
            $sheetResumo = $spreadsheet->getActiveSheet();
            $sheetResumo->setTitle('Resumo');
            
            // TÃ­tulo principal
            $sheetResumo->setCellValue('A1', 'RESUMO POR CONTA, TELEFONE E COLABORADOR');
            $sheetResumo->mergeCells('A1:E1');
            $sheetResumo->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheetResumo->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('366092');
            $sheetResumo->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheetResumo->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Linha 2: Totalizadores com SUBTOTAL
            $sheetResumo->setCellValue('A2', 'TOTAIS:');
            $sheetResumo->setCellValue('B2', '');
            $sheetResumo->setCellValue('C2', '');
            // D2 e E2 serÃ£o preenchidos apÃ³s inserir os dados (com SUBTOTAL)
            
            // Estilo para linha 2 (totalizadores) - MODELO RELFECH
            $totalizadorStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '000000']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C0C0C0']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ],
                    'bottom' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];
            
            // Aplicar estilo inicial na linha 2
            $sheetResumo->getStyle('A2:E2')->applyFromArray($totalizadorStyle);
            
            // CabeÃ§alhos da primeira planilha
            $sheetResumo->setCellValue('A3', 'Conta');
            $sheetResumo->setCellValue('B3', 'Telefone');
            $sheetResumo->setCellValue('C3', 'Colaborador');
            $sheetResumo->setCellValue('D3', 'Qtd/DuraÃ§Ã£o');
            $sheetResumo->setCellValue('E3', 'Valor Operadora');
            
            // Estilo dos cabeÃ§alhos
            $sheetResumo->getStyle('A3:E3')->getFont()->setBold(true)->setSize(10);
            $sheetResumo->getStyle('A3:E3')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheetResumo->getStyle('A3:E3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Usar mÃ©todo privado para corrigir UTF-8
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Inserir dados na primeira planilha
            $rowResumo = 4;
            foreach ($dadosResumo as $item) {
                $sheetResumo->setCellValue('A' . $rowResumo, $ensureUTF8($item->nome_conta ?? 'N/A'));
                $sheetResumo->setCellValue('B' . $rowResumo, $ensureUTF8($item->telefone ?? ''));
                
                $colaborador = $item->colaborador ?? 'Sem Colaborador';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheetResumo->setCellValue('C' . $rowResumo, $ensureUTF8($colaborador));
                
                $quantidade = $item->quantidade ?? 0;
                $sheetResumo->setCellValue('D' . $rowResumo, $quantidade);
                
                $valor = $item->valor_operadora ?? 0;
                $sheetResumo->setCellValue('E' . $rowResumo, $valor);
                
                $sheetResumo->getStyle('E' . $rowResumo)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheetResumo->getStyle('D' . $rowResumo)->getNumberFormat()->setFormatCode('#,##0.00');
                $rowResumo++;
            }
            
            // Atualizar totalizadores na linha 2 com SUBTOTAL (apÃ³s inserir dados)
            if ($rowResumo > 4) {
                $ultimaLinhaResumo = $rowResumo - 1;
                $sheetResumo->setCellValue('D2', '=SUBTOTAL(9,D4:D' . $ultimaLinhaResumo . ')');
                $sheetResumo->setCellValue('E2', '=SUBTOTAL(9,E4:E' . $ultimaLinhaResumo . ')');
                $sheetResumo->getStyle('D2:E2')->getNumberFormat()->setFormatCode('#,##0.00');
            }
            
            // Auto-ajustar largura das colunas
            foreach (range('A', 'E') as $col) {
                $sheetResumo->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Aplicar filtros automÃ¡ticos - MODELO RELFECH
            $sheetResumo->setAutoFilter('A3:E3');
            
            // ========== SEGUNDA PLANILHA: DETALHADO (COM EVENTO) ==========
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('Detalhado');
            $spreadsheet->setActiveSheetIndex(1);
            
            // TÃ­tulo principal
            $sheet->setCellValue('A1', 'LISTA DE ANÃLISE - TELECOM');
            $sheet->mergeCells('A1:J1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('366092');
            $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Linha 2: Totalizadores com SUBTOTAL
            $sheet->setCellValue('A2', 'TOTAIS:');
            $sheet->setCellValue('B2', '');
            $sheet->setCellValue('C2', '');
            $sheet->setCellValue('D2', '');
            $sheet->setCellValue('E2', '');
            $sheet->setCellValue('F2', '');
            
            $totalizadorStyle = [
                'font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => '000000']],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C0C0C0']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ],
            ];
            $sheet->getStyle('A2:J2')->applyFromArray($totalizadorStyle);
            
            // CabeÃ§alhos
            $sheet->setCellValue('A3', 'Conta');
            $sheet->setCellValue('B3', 'Telefone');
            $sheet->setCellValue('C3', 'Colaborador');
            $sheet->setCellValue('D3', 'PosiÃ§Ã£o');
            $sheet->setCellValue('E3', 'Evento');
            $sheet->setCellValue('F3', 'VE');
            $sheet->setCellValue('G3', 'Dados (MB)');
            $sheet->setCellValue('H3', 'Voz');
            $sheet->setCellValue('I3', 'Qtd/DuraÃ§Ã£o');
            $sheet->setCellValue('J3', 'Valor Operadora');
            $sheet->getStyle('A3:J3')->getFont()->setBold(true)->setSize(10);
            $sheet->getStyle('A3:J3')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E6E6FA');
            $sheet->getStyle('A3:J3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            // Usar mÃ©todo privado para corrigir UTF-8
            $ensureUTF8 = [$this, 'corrigirUTF8'];
            
            // Inserir dados
            $row = 4;
            foreach ($dados as $item) {
                // Garantir UTF-8 em todos os campos de texto
                $sheet->setCellValue('A' . $row, $ensureUTF8($item->nome_conta ?? 'N/A'));
                $sheet->setCellValue('B' . $row, $ensureUTF8($item->telefone ?? ''));
                
                // Traduzir colaborador
                $colaborador = $item->colaborador ?? 'Sem Colaborador';
                if ($colaborador === 'N/A' || $colaborador === '') {
                    $colaborador = 'Sem Colaborador';
                }
                $sheet->setCellValue('C' . $row, $ensureUTF8($colaborador));
                
                $sheet->setCellValue('D' . $row, $ensureUTF8($item->nome_agrupador ?? ''));
                $sheet->setCellValue('E' . $row, $ensureUTF8($item->secao ?? ''));
                
                // Traduzir VE para portuguÃªs brasileiro
                $ve = '';
                if (!empty($item->ve)) {
                    $veStr = is_string($item->ve) ? trim($item->ve) : '';
                    if (stripos($veStr, 'Sim') !== false || stripos($veStr, 'Yes') !== false || stripos($veStr, '1') !== false || $item->ve == 1 || $item->ve == '1') {
                        $ve = 'Sim';
                    } elseif (stripos($veStr, 'NÃ£o') !== false || stripos($veStr, 'No') !== false || stripos($veStr, '2') !== false || $item->ve == 2 || $item->ve == '2') {
                        $ve = 'NÃ£o';
                    } else {
                        // Se vier separado por |, pegar o primeiro valor vÃ¡lido
                        if (strpos($veStr, '|') !== false) {
                            $veArray = explode('|', $veStr);
                            $primeiroVe = trim($veArray[0]);
                            if (stripos($primeiroVe, 'Sim') !== false || $primeiroVe == '1') {
                                $ve = 'Sim';
                            } elseif (stripos($primeiroVe, 'NÃ£o') !== false || $primeiroVe == '2') {
                                $ve = 'NÃ£o';
                            } else {
                                $ve = $veStr;
                            }
                        } else {
                            $ve = $veStr;
                        }
                    }
                } else {
                    $ve = '-';
                }
                $sheet->setCellValue('F' . $row, $ensureUTF8($ve));

                // Dados em MB (mesma regra do total: MB convertidos para MB/GB na tela)
                $dadosMb = (float)($item->dados_mb ?? 0);
                $sheet->setCellValue('G' . $row, $dadosMb);

                // Voz em segundos -> converter para tempo Excel (dias) para exibir como HH:MM:SS
                $vozSegundos = (float)($item->voz ?? 0);
                if ($vozSegundos > 0) {
                    $excelTime = $vozSegundos / 86400; // 86400 segundos em um dia
                    $sheet->setCellValue('H' . $row, $excelTime);
                } else {
                    $sheet->setCellValue('H' . $row, 0);
                }

                $sheet->setCellValue('I' . $row, (float)($item->quantidade ?? 0));
                $sheet->setCellValue('J' . $row, (float)($item->valor_operadora ?? 0));

                // FormataÃ§Ãµes: Dados em MB (decimal) e Voz em HH:MM:SS
                $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#.##0,00');
                $sheet->getStyle('H' . $row)->getNumberFormat()->setFormatCode('[h]:mm:ss');
                $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#.##0,00');
                $sheet->getStyle('J' . $row)->getNumberFormat()->setFormatCode('#.##0,00');
                $row++;
            }
            
            if ($row > 4) {
                $ultimaLinha = $row - 1;
                $sheet->setCellValue('G2', '=SUBTOTAL(9,G4:G' . $ultimaLinha . ')');
                $sheet->setCellValue('H2', '=SUBTOTAL(9,H4:H' . $ultimaLinha . ')');
                $sheet->setCellValue('I2', '=SUBTOTAL(9,I4:I' . $ultimaLinha . ')');
                $sheet->setCellValue('J2', '=SUBTOTAL(9,J4:J' . $ultimaLinha . ')');

                // FormataÃ§Ã£o dos totais: Dados em MB (decimal) e Voz em HH:MM:SS
                $sheet->getStyle('G2')->getNumberFormat()->setFormatCode('#.##0,00');
                $sheet->getStyle('H2')->getNumberFormat()->setFormatCode('[h]:mm:ss');
                $sheet->getStyle('I2')->getNumberFormat()->setFormatCode('#.##0,00');
                $sheet->getStyle('J2')->getNumberFormat()->setFormatCode('#.##0,00');
            }
            
            foreach (range('A', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheet->setAutoFilter('A3:J3');
            
            // Configurar encoding UTF-8 para o writer
            $writer = new Xlsx($spreadsheet);
            
            // Criar nome do arquivo com encoding correto
            $nomeArquivo = 'lista_analisar_' . date('Y-m-d_H-i-s');
            $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomeArquivo);
            
            // Configurar headers para UTF-8 antes do download
            $response = response()->streamDownload(function() use ($writer) {
                $writer->save('php://output');
            }, $nomeArquivo . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet; charset=UTF-8',
            ]);
            
            // Adicionar header para garantir UTF-8
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet; charset=UTF-8');
            
            return $response;
            
        } catch (\Exception $e) {
            \Log::error('Erro ao exportar Excel analisar: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Erro ao exportar: ' . $e->getMessage());
        }
    }

    public function buscarEventosAutocomplete(Request $request)
    {
        try {
            $termo = trim((string) $request->input('termo', ''));
            $query = DB::table('telecom_tipo_evento')
                ->select('nome_evento')
                ->whereNotNull('nome_evento')
                ->where('nome_evento', '!=', '');

            if ($termo !== '') {
                $query->where('nome_evento', 'like', '%' . $termo . '%');
            }

            $eventos = $query->distinct()
                ->orderBy('nome_evento')
                ->limit(80)
                ->pluck('nome_evento')
                ->values();

            return response()->json([
                'success' => true,
                'eventos' => $eventos,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao buscar eventos para autocomplete: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'eventos' => [],
            ], 500);
        }
    }

    public function buscarVencimentosDisponiveis(Request $request)
    {
        try {
            $empresaIdUsuario = $this->getEmpresaIdDoUsuarioEmpresa();
            $idEmpresa = $empresaIdUsuario ?: ($request->filled('id_empresa') ? (int) $request->id_empresa : null);

            $origem = $request->get('origem') === 'backup'
                ? TelecomResumoAgrupadoService::ORIGEM_BACKUP
                : TelecomResumoAgrupadoService::ORIGEM_HISTORICO;
            $vencimentos = TelecomResumoAgrupadoService::vencimentosDisponiveis($idEmpresa, $origem);

            return response()->json([
                'success' => true,
                'vencimentos' => $vencimentos,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao buscar vencimentos disponíveis: ' . $e->getMessage());
            return response()->json(['success' => false, 'vencimentos' => []], 500);
        }
    }

    public function exportarRelatorioAgrupadoTelefone(Request $request)
    {
        return response()->json(['success' => false, 'message' => 'Funcionalidade em preparação.'], 501);
    }
}
