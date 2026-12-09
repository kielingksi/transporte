<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Core\Permissions\AccessLevel;
use App\Modules\Administrativo\Models\CentroCustoTel;
use App\Shared\Models\Colaborador;
use App\Modules\Administrativo\Models\Conta;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\Plano;
use App\Modules\Administrativo\Services\TelecomEvolucaoGraficaService;
use App\Modules\Administrativo\Services\TelecomResumoAgrupadoService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function entrada(Request $request)
    {
        $user = auth()->user();
        if (!session()->has('acesso_em')) {
            session(['acesso_em' => now()]);
        }

        $acessoEm = Carbon::parse(session('acesso_em'))
            ->timezone('America/Sao_Paulo')
            ->format('d/m/Y H:i:s');

        $nomeUsuario = trim((string) ($user->nome_colaborador ?? $user->name ?? '')) ?: 'Usuário';
        $cpfCadastrado = $user instanceof Colaborador
            ? $user->formatted_cpf
            : Colaborador::formatCpf((string) ($user->cpf ?? ''));
        $loginUsuario = trim((string) $cpfCadastrado) ?: '—';
        $perfilUsuario = $user->access_level_name
            ?? (function_exists('perfilDoUsuario') ? perfilDoUsuario($user) : ($user->perfil ?? '—'));

        if (method_exists($user, 'loadMissing')) {
            $user->loadMissing('empresa');
        }
        $empresaUsuario = $user->empresa ?? null;
        $nomeEmpresaUsuario = $empresaUsuario
            ? trim((string) ($empresaUsuario->nome_fantasia ?: ($empresaUsuario->razao_social ?? '')))
            : '';
        $nomeEmpresaUsuario = $nomeEmpresaUsuario !== '' ? $nomeEmpresaUsuario : '—';

        $mesEntrada = $this->mesReferenciaEntrada($request);
        $totaisMesEntrada = $this->totaisPrevisaoDoMes($mesEntrada);
        $mesEntradaValor = $mesEntrada->format('Y-m');
        $mesEntradaRotulo = $this->rotuloMesEntrada($mesEntrada);
        $mesEntradaAnterior = $mesEntrada->copy()->subMonth()->format('Y-m');
        $mesEntradaSeguinte = $mesEntrada->copy()->addMonth()->format('Y-m');
        $mesEntradaEhAtual = $mesEntradaValor === Carbon::now('America/Sao_Paulo')->format('Y-m');

        return view('home-entrada', compact(
            'nomeUsuario',
            'loginUsuario',
            'perfilUsuario',
            'nomeEmpresaUsuario',
            'acessoEm',
            'mesEntradaValor',
            'mesEntradaRotulo',
            'mesEntradaAnterior',
            'mesEntradaSeguinte',
            'mesEntradaEhAtual',
            'totaisMesEntrada'
        ));
    }

    private function mesReferenciaEntrada(Request $request): Carbon
    {
        $texto = trim((string) $request->query('mes', ''));
        if (preg_match('/^(\d{4})-(\d{2})$/', $texto, $partes) === 1) {
            $ano = (int) $partes[1];
            $numero = (int) $partes[2];
            if ($ano >= 2000 && $ano <= 2100 && $numero >= 1 && $numero <= 12) {
                return Carbon::create($ano, $numero, 1, 0, 0, 0, 'America/Sao_Paulo')->startOfMonth();
            }
        }

        return Carbon::now('America/Sao_Paulo')->startOfMonth();
    }

    private function rotuloMesEntrada(Carbon $mes): string
    {
        $nomes = [
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro',
        ];

        return ($nomes[(int) $mes->month] ?? $mes->format('m')) . '/' . $mes->year;
    }

    /**
     * @return array{previsto: float, pago: float}
     */
    private function totaisPrevisaoDoMes(Carbon $mes): array
    {
        $vazio = ['previsto' => 0.0, 'pago' => 0.0];
        if (!Schema::hasTable('transportadora_previsao_custo')) {
            return $vazio;
        }

        $linha = DB::table('transportadora_previsao_custo')
            ->whereYear('data_pagamento', $mes->year)
            ->whereMonth('data_pagamento', $mes->month)
            ->where(function ($query) {
                $query->whereNull('status_pagamento')
                    ->orWhereRaw("LOWER(TRIM(status_pagamento)) <> ?", ['removido']);
            })
            ->selectRaw('COALESCE(SUM(ABS(COALESCE(valor, 0))), 0) as total_previsto, COALESCE(SUM(ABS(COALESCE(valor_pago, 0))), 0) as total_pago')
            ->first();

        return [
            'previsto' => round((float) ($linha->total_previsto ?? 0), 2),
            'pago' => round((float) ($linha->total_pago ?? 0), 2),
        ];
    }

    public function transportadora()
    {
        return view('home-transportadora');
    }

    public function rh()
    {
        return view('home-rh');
    }

    public function cadastro(Request $request)
    {
        $user = auth()->user();
        $perfil = function_exists('perfilDoUsuario')
            ? perfilDoUsuario($user)
            : strtolower(trim((string) ($user->perfil ?? '')));

        if ($perfil === 'admin') {
            return redirect()->route('home')->with('error', 'O perfil admin não tem acesso à home de cadastro.');
        }

        $painel = $request->get('painel') === 'niveis' ? 'niveis' : 'usuarios';

        $users = Colaborador::orderBy('nome_colaborador')->paginate(10, ['*'], 'users_page');
        $users->withPath(route('home.cadastro'))->appends(['painel' => 'usuarios']);

        $totalUsers = Colaborador::count();
        $adminCount = Colaborador::whereIn('perfil', ['admin', 'master'])->count();
        $managerCount = Colaborador::where('perfil', 'manager')->count();
        $userCount = Colaborador::where('perfil', 'user')->count();

        $accessLevels = AccessLevel::ordered()->paginate(10, ['*'], 'niveis_page');
        $accessLevels->withPath(route('home.cadastro'))->appends(['painel' => 'niveis']);

        $totalLevels = AccessLevel::count();
        $activeLevels = AccessLevel::active()->count();
        $inactiveLevels = $totalLevels - $activeLevels;

        return view('home-cadastro', compact(
            'painel',
            'users',
            'totalUsers',
            'adminCount',
            'managerCount',
            'userCount',
            'accessLevels',
            'totalLevels',
            'activeLevels',
            'inactiveLevels'
        ));
    }

    public function index(Request $request)
    {
        $filtros = [];
        $empresaId = $this->getEmpresaIdDoUsuario();
        if ($empresaId !== null) {
            $filtros['id_empresa'] = $empresaId;
        }

        $historicoTratamento = TelecomResumoAgrupadoService::listarHistoricoPorVencimento($filtros);

        $historicoPorEmpresa = $historicoTratamento
            ->groupBy(fn ($item) => ($item->id_empresa ?? 0) . '|' . ($item->empresa ?? 'N/A'))
            ->map(function ($itens, $chave) {
                [$idEmpresa, $empresa] = explode('|', $chave, 2);

                return (object) [
                    'id_empresa' => (int) $idEmpresa,
                    'empresa' => $empresa,
                    'qtd_contas' => (int) $itens->sum('qtd_contas'),
                    'qtd_telefones' => (int) $itens->sum('qtd_telefones'),
                    'valor_total' => (float) $itens->sum('valor_total'),
                    'valor_empresa_total' => (float) $itens->sum('valor_empresa_total'),
                    'receita' => (float) $itens->sum('receita'),
                    'detalhes' => $itens->values(),
                ];
            })
            ->sortBy('empresa')
            ->values();

        $user = auth()->user();
        $isMasterOuParceiro = $user instanceof Colaborador
            && in_array($user->perfil, ['master', 'parceiro'], true);
        $isAdmin = $user instanceof Colaborador && ($user->perfil === 'admin');

        $colaboradoresQuery = Colaborador::where('status', true);
        if (!$isMasterOuParceiro && $empresaId) {
            $colaboradoresQuery->where('id_empresa', $empresaId);
        }

        $colaboradores = $colaboradoresQuery->orderBy('nome_colaborador')->get();
        $planos = Plano::where('status', true)
            ->when($empresaId, fn ($query) => $query->where('id_empresa', $empresaId))
            ->orderBy('nome_plano')
            ->get();
        $centrosCusto = CentroCustoTel::where('status', true)
            ->when($empresaId, fn ($query) => $query->where('id_empresa', $empresaId))
            ->orderBy('nome_cc')
            ->get();

        $idsEmpresasTratamento = null;
        if ($isMasterOuParceiro) {
            $colaboradoresCadastro = Colaborador::where('status', true)->orderBy('nome_colaborador')->get();
            $planosCadastro = Plano::where('status', true)->orderBy('nome_plano')->get();
            $centrosCustoCadastro = CentroCustoTel::where('status', true)->orderBy('nome_cc')->get();
        } else {
            $idsEmpresasTratamento = DB::table('telecom_tratar_importacao')
                ->whereNotNull('id_empresa')
                ->when($empresaId, fn ($query) => $query->where('id_empresa', $empresaId))
                ->distinct()
                ->pluck('id_empresa')
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->all();
            $filtrarCadastro = function ($query) use ($idsEmpresasTratamento) {
                if (empty($idsEmpresasTratamento)) {
                    return $query->whereRaw('1 = 0');
                }

                return $query->whereIn('id_empresa', $idsEmpresasTratamento);
            };
            $colaboradoresCadastro = $filtrarCadastro(Colaborador::where('status', true))->orderBy('nome_colaborador')->get();
            $planosCadastro = $filtrarCadastro(Plano::where('status', true))->orderBy('nome_plano')->get();
            $centrosCustoCadastro = $filtrarCadastro(CentroCustoTel::where('status', true))->orderBy('nome_cc')->get();
        }

        $empresasGrafico = Empresa::query()
            ->when($empresaId, fn ($query) => $query->where('id', $empresaId))
            ->orderBy('nome_fantasia')
            ->get(['id', 'nome_fantasia', 'razao_social']);
        $empresas = $empresasGrafico;

        $contasGrafico = Conta::query()
            ->where('status', true)
            ->when($empresaId, fn ($query) => $query->where('id_empresa', $empresaId))
            ->orderBy('nome_conta')
            ->get(['id', 'nome_conta', 'id_empresa']);

        $opcoesFiltroHistorico = TelecomResumoAgrupadoService::listarOpcoesFiltroHistorico($filtros);
        $posicoesHistorico = $opcoesFiltroHistorico['posicoes'] ?? [];

        $resumoTelefonesCadastro = [
            'total' => 0,
            'sem_colaborador' => 0,
            'sem_plano' => 0,
            'sem_importacao' => 0,
            'com_faturamento' => 0,
        ];
        $consultaTodosCadastro = true;

        return view('home', compact(
            'historicoPorEmpresa',
            'historicoTratamento',
            'colaboradores',
            'planos',
            'centrosCusto',
            'colaboradoresCadastro',
            'planosCadastro',
            'centrosCustoCadastro',
            'idsEmpresasTratamento',
            'empresasGrafico',
            'empresas',
            'contasGrafico',
            'posicoesHistorico',
            'resumoTelefonesCadastro',
            'isAdmin',
            'isMasterOuParceiro',
            'consultaTodosCadastro'
        ));
    }

    public function listarPorVencimento(Request $request)
    {
        $dados = TelecomResumoAgrupadoService::listarHistoricoPorVencimento(
            $this->filtrosConsulta($request)
        );

        return response()->json(['success' => true, 'dados' => $dados]);
    }

    public function listarPorTelefone(Request $request)
    {
        $dados = TelecomResumoAgrupadoService::listarPorTelefone(
            TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
            $this->filtrosConsulta($request)
        );

        return response()->json(['success' => true, 'dados' => $dados]);
    }

    public function listarPorEvento(Request $request)
    {
        $dados = TelecomResumoAgrupadoService::listarPorEvento(
            TelecomResumoAgrupadoService::ORIGEM_HISTORICO,
            $this->filtrosConsulta($request),
            true
        );

        return response()->json(['success' => true, 'dados' => $dados]);
    }

    public function opcoesFiltroHistorico(Request $request)
    {
        $opcoes = TelecomResumoAgrupadoService::listarOpcoesFiltroHistorico(
            $this->filtrosConsulta($request)
        );

        return response()->json(['success' => true] + $opcoes);
    }

    public function evolucaoGrafica(Request $request)
    {
        return response()->json(
            TelecomEvolucaoGraficaService::consultar(
                $request,
                'telecom_historico_contas',
                $this->getEmpresaIdDoUsuario()
            )
        );
    }

    private function filtrosConsulta(Request $request): array
    {
        $filtros = [];
        $empresaId = $this->getEmpresaIdDoUsuario();
        if ($empresaId !== null) {
            $filtros['id_empresa'] = $empresaId;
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

        $telefones = $request->input('telefones', []);
        if (is_string($telefones)) {
            $telefones = array_filter(array_map('trim', explode(',', $telefones)));
        }
        if (is_array($telefones)) {
            $filtros['telefones'] = array_values(array_filter(array_map('strval', $telefones)));
        }

        $posicoes = $request->input('posicoes', []);
        if (is_string($posicoes)) {
            $posicoes = array_filter(array_map('trim', explode(',', $posicoes)));
        }
        if (is_array($posicoes)) {
            $filtros['posicoes'] = array_values(array_filter(array_map('strval', $posicoes)));
        }

        return $filtros;
    }

    private function getEmpresaIdDoUsuario(): ?int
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

        return null;
    }
}
