<?php

namespace App\Modules\Site\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Models\CadastroCnpjNacional;
use App\Shared\Models\Colaborador;
use App\Modules\Site\Models\TransportadoraCotacao;
use App\Core\Auth\AutenticacaoColaborador;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TransportadoraCotacaoController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'cnpj_remetente' => preg_replace('/\D/', '', (string) $request->input('cnpj_remetente')),
            'cnpj_destinatario' => preg_replace('/\D/', '', (string) $request->input('cnpj_destinatario')),
            'cep_remetente' => preg_replace('/\D/', '', (string) $request->input('cep_remetente')),
            'cep_destinatario' => preg_replace('/\D/', '', (string) $request->input('cep_destinatario')),
            'telefone_contato' => preg_replace('/\D/', '', (string) $request->input('telefone_contato')),
            'numero_documento' => trim((string) $request->input('numero_documento')),
            'nome_contato' => trim((string) $request->input('nome_contato')),
            'tipo_pessoa_remetente' => $request->input('tipo_pessoa_remetente') === 'cpf' ? 'cpf' : 'cnpj',
            'tipo_pessoa_destinatario' => $request->input('tipo_pessoa_destinatario') === 'cpf' ? 'cpf' : 'cnpj',
            'valor_nfe' => $this->decimal($request->input('valor_nfe')),
            'volume' => preg_replace('/\D/', '', (string) $request->input('volume')),
            'comprimento' => $this->decimal($request->input('comprimento')),
            'largura' => $this->decimal($request->input('largura')),
            'altura' => $this->decimal($request->input('altura')),
            'peso' => $this->decimal($request->input('peso')),
        ]);

        $dados = $request->validate([
            'tipo_pessoa_remetente' => ['required', 'in:cnpj,cpf'],
            'tipo_pessoa_destinatario' => ['required', 'in:cnpj,cpf'],
            'cnpj_remetente' => ['required', 'regex:/^\d+$/'],
            'cnpj_destinatario' => ['required', 'regex:/^\d+$/'],
            'cep_remetente' => ['required', 'digits:8'],
            'cep_destinatario' => ['required', 'digits:8'],
            'tipo_documento' => ['required', 'in:nfe,declaracao'],
            'numero_documento' => ['nullable', 'required_if:tipo_documento,nfe', 'string', 'max:60'],
            'valor_nfe' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'volume' => ['required', 'integer', 'min:1', 'max:99999'],
            'comprimento' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'largura' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'altura' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'peso' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'nome_contato' => ['required', 'string', 'max:120'],
            'telefone_contato' => ['required', 'digits_between:10,11'],
        ], [
            'cnpj_remetente.required' => 'Informe o CNPJ ou CPF do remetente.',
            'cnpj_destinatario.required' => 'Informe o CNPJ ou CPF do destinatário.',
            'cep_remetente.required' => 'Informe o CEP do remetente.',
            'cep_remetente.digits' => 'O CEP do remetente deve ter 8 números.',
            'cep_destinatario.required' => 'Informe o CEP do destinatário.',
            'cep_destinatario.digits' => 'O CEP do destinatário deve ter 8 números.',
            'tipo_documento.required' => 'Informe se a carga tem NFe ou declaração.',
            'numero_documento.required_if' => 'Informe o número da NFe de transferência.',
            'valor_nfe.required' => 'Informe o valor da NFe.',
            'valor_nfe.numeric' => 'O valor da NFe deve ser um número.',
            'volume.required' => 'Informe o volume.',
            'volume.integer' => 'O volume deve ser um número inteiro.',
            'volume.min' => 'O volume deve ser no mínimo 1.',
            'comprimento.required' => 'Informe o comprimento.',
            'comprimento.numeric' => 'O comprimento deve ser um número.',
            'comprimento.gt' => 'O comprimento deve ser maior que zero.',
            'largura.required' => 'Informe a largura.',
            'largura.numeric' => 'A largura deve ser um número.',
            'largura.gt' => 'A largura deve ser maior que zero.',
            'altura.required' => 'Informe a altura.',
            'altura.numeric' => 'A altura deve ser um número.',
            'altura.gt' => 'A altura deve ser maior que zero.',
            'peso.required' => 'Informe o peso.',
            'peso.numeric' => 'O peso deve ser um número.',
            'peso.gt' => 'O peso deve ser maior que zero.',
            'nome_contato.required' => 'Informe o nome de contato.',
            'telefone_contato.required' => 'Informe o telefone de contato.',
            'telefone_contato.digits_between' => 'O telefone deve ter DDD e 8 ou 9 números.',
        ]);

        $errosDocumento = [];
        foreach (['remetente', 'destinatario'] as $lado) {
            $tipo = $dados['tipo_pessoa_'.$lado];
            $tamanho = $tipo === 'cpf' ? 11 : 14;
            if (strlen($dados['cnpj_'.$lado]) !== $tamanho) {
                $errosDocumento['cnpj_'.$lado] = [
                    $tipo === 'cpf'
                        ? 'O CPF do '.($lado === 'remetente' ? 'remetente' : 'destinatário').' deve ter 11 números.'
                        : 'O CNPJ do '.($lado === 'remetente' ? 'remetente' : 'destinatário').' deve ter 14 números.',
                ];
            }
        }
        if ($errosDocumento !== []) {
            return response()->json([
                'message' => reset($errosDocumento)[0],
                'errors' => $errosDocumento,
            ], 422);
        }

        if ($dados['tipo_documento'] === 'declaracao' && (float) $dados['valor_nfe'] > 2500) {
            return response()->json([
                'message' => 'A declaração é válida até R$ 2.500,00. Acima desse valor, informe a NFe.',
                'errors' => [
                    'valor_nfe' => ['A declaração é válida até R$ 2.500,00. Acima desse valor, informe a NFe.'],
                ],
            ], 422);
        }

        $cotacao = TransportadoraCotacao::create([
            'cnpj_remetente' => $dados['cnpj_remetente'],
            'cnpj_destinatario' => $dados['cnpj_destinatario'],
            'cep_remetente' => $dados['cep_remetente'],
            'cep_destinatario' => $dados['cep_destinatario'],
            'tipo_documento' => $dados['tipo_documento'],
            'numero_documento' => $dados['numero_documento'] !== '' ? $dados['numero_documento'] : null,
            'valor_nfe' => $dados['valor_nfe'],
            'volume' => (int) $dados['volume'],
            'comprimento' => $dados['comprimento'],
            'largura' => $dados['largura'],
            'altura' => $dados['altura'],
            'peso' => $dados['peso'],
            'cubagem' => number_format(((float) $dados['comprimento'] * (float) $dados['largura'] * (float) $dados['altura']) / 1000000, 6, '.', ''),
            'nome_contato' => $dados['nome_contato'],
            'telefone_contato' => $dados['telefone_contato'],
            'status' => 'pendente',
        ]);

        return response()->json([
            'ok' => true,
            'protocolo' => $cotacao->id,
            'mensagem' => 'Registro realizado com sucesso. Status: Pendente. Você receberá retorno em até 4 horas úteis.',
        ]);
    }

    public function acompanhar(Request $request): JsonResponse
    {
        $protocolo = preg_replace('/\D/', '', (string) $request->input('protocolo'));
        $telefone = preg_replace('/\D/', '', (string) $request->input('telefone'));

        if ($protocolo === '' && $telefone === '') {
            return response()->json([
                'message' => 'Informe o número do protocolo ou o telefone de contato.',
            ], 422);
        }

        if ($telefone !== '' && (strlen($telefone) < 10 || strlen($telefone) > 11)) {
            return response()->json([
                'message' => 'O telefone deve ter DDD e 8 ou 9 números.',
            ], 422);
        }

        $cotacoes = TransportadoraCotacao::query()
            ->where(function ($consulta) use ($protocolo, $telefone) {
                if ($protocolo !== '') {
                    $consulta->orWhere('id', (int) $protocolo);
                }
                if ($telefone !== '') {
                    $consulta->orWhere('telefone_contato', $telefone);
                }
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(function (TransportadoraCotacao $cotacao) {
                return [
                    'protocolo' => $cotacao->id,
                    'status' => $this->rotuloStatus((string) $cotacao->status),
                    'nome_contato' => $cotacao->nome_contato,
                    'telefone_contato' => $this->formatarTelefone($cotacao->telefone_contato),
                    'rotulo_remetente' => strlen($cotacao->cnpj_remetente) === 11 ? 'CPF remetente' : 'CNPJ remetente',
                    'rotulo_destinatario' => strlen($cotacao->cnpj_destinatario) === 11 ? 'CPF destinatário' : 'CNPJ destinatário',
                    'cnpj_remetente' => $this->formatarDocumento($cotacao->cnpj_remetente),
                    'cnpj_destinatario' => $this->formatarDocumento($cotacao->cnpj_destinatario),
                    'registrada_em' => $cotacao->created_at?->timezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                ];
            })
            ->values();

        return response()->json([
            'cotacoes' => $cotacoes,
        ]);
    }

    public function entrar(Request $request): JsonResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
            'senha' => ['required', 'string'],
        ], [
            'login.required' => 'Informe o login.',
            'senha.required' => 'Informe a senha.',
        ]);

        $resultado = app(AutenticacaoColaborador::class)->autenticar(
            (string) $request->input('login'),
            (string) $request->input('senha')
        );

        if ($resultado['colaborador'] === null) {
            $campo = $resultado['campo'] === 'cpf' ? 'login' : 'senha';

            return response()->json([
                'message' => $resultado['erro'],
                'errors' => [
                    $campo => [$resultado['erro']],
                ],
            ], 422);
        }

        $request->session()->regenerate();
        $request->session()->put('cotacao_editor_id', $resultado['colaborador']->id);
        $request->session()->put('cotacao_editor_ativo_em', time());

        return response()->json([
            'ok' => true,
            'url' => route('site.inicio'),
        ]);
    }

    public function inicio(Request $request): View
    {
        $editor = $request->attributes->get('cotacao_editor');
        $hora = (int) now('America/Sao_Paulo')->format('G');
        $saudacao = $hora < 12 ? 'Bom dia' : ($hora < 18 ? 'Boa tarde' : 'Boa noite');
        $perfilBruto = trim((string) ($editor->perfil ?? ''));
        $perfil = $perfilBruto === ''
            ? 'Usuário'
            : ($editor->access_level_name === 'Desconhecido' ? ucfirst($perfilBruto) : $editor->access_level_name);

        $mes = $this->mesReferenciaInicio($request);
        $previsao = $this->previsaoDoMes($mes);
        $mesAtual = Carbon::now('America/Sao_Paulo')->format('Y-m');
        $urlInicio = function (string $mesAlvo) use ($mesAtual): string {
            return $mesAlvo === $mesAtual
                ? route('site.inicio')
                : route('site.inicio', ['mes' => $mesAlvo]);
        };
        $mesValor = $mes->format('Y-m');
        $consulta = [
            'inicio' => $mes->copy()->startOfMonth()->toDateString(),
            'fim' => $mes->copy()->endOfMonth()->toDateString(),
            'aba' => 'detalhamento',
        ];

        return view('site.inicio', [
            'saudacao' => $saudacao,
            'nome' => trim((string) ($editor->nome_colaborador ?? '')) ?: 'Usuário',
            'perfil' => $perfil,
            'pendentes' => TransportadoraCotacao::query()
                ->where(function ($consultaCotacao) {
                    $consultaCotacao->where('status', 'pendente')->orWhereNull('status')->orWhere('status', '');
                })
                ->count(),
            'confirmadas' => TransportadoraCotacao::query()->where('status', 'confirmada')->count(),
            'mesValor' => $mesValor,
            'mesRotulo' => $this->rotuloMesInicio($mes),
            'mesEhAtual' => $mesValor === $mesAtual,
            'totaisMes' => $previsao,
            'urlMesAnterior' => $urlInicio($mes->copy()->subMonth()->format('Y-m')),
            'urlMesSeguinte' => $urlInicio($mes->copy()->addMonth()->format('Y-m')),
            'urlMesAtual' => route('site.inicio'),
            'urlPrevisto' => route('site.financeiro', $consulta + ['soma' => 'previsto']),
            'urlPago' => route('site.financeiro', $consulta + ['soma' => 'pago']),
        ]);
    }

    private function mesReferenciaInicio(Request $request): Carbon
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

    private function rotuloMesInicio(Carbon $mes): string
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

        return ($nomes[(int) $mes->month] ?? $mes->format('m')).'/'.$mes->year;
    }

    /**
     * @return array{previsto: float, pago: float}
     */
    private function previsaoDoMes(Carbon $mes): array
    {
        $resultado = ['previsto' => 0.0, 'pago' => 0.0];
        if (! Schema::hasTable('transportadora_previsao_custo')) {
            return $resultado;
        }

        $linhas = DB::table('transportadora_previsao_custo')
            ->whereYear('data_pagamento', $mes->year)
            ->whereMonth('data_pagamento', $mes->month)
            ->where(function ($query) {
                $query->whereNull('status_pagamento')
                    ->orWhereRaw('LOWER(TRIM(status_pagamento)) <> ?', ['removido']);
            })
            ->get(['valor', 'valor_pago']);

        $previsto = 0.0;
        $pago = 0.0;
        foreach ($linhas as $linha) {
            $previsto += round(abs((float) ($linha->valor ?? 0)), 2);
            $pago += round(abs((float) ($linha->valor_pago ?? 0)), 2);
        }

        return [
            'previsto' => round($previsto, 2),
            'pago' => round($pago, 2),
        ];
    }

    public function atendimento(Request $request): View
    {
        $abaAtendimento = $request->query('aba') === 'email' ? 'email' : 'cotacao';

        return view('site.atendimento', array_merge(
            $this->dadosConsulta($request),
            app(SiteEmailController::class)->dadosPainel($request),
            ['abaAtendimento' => $abaAtendimento]
        ));
    }

    /**
     * @return array{registros: \Illuminate\Support\Collection, editor: mixed}
     */
    private function dadosConsulta(Request $request): array
    {
        $cotacoes = TransportadoraCotacao::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $empresas = $this->empresasPorCnpj($cotacoes->flatMap(fn (TransportadoraCotacao $cotacao) => [
            $cotacao->cnpj_remetente,
            $cotacao->cnpj_destinatario,
        ])->all());

        $nomes = $this->nomesPorId($cotacoes->pluck('alterado_por')->filter()->all());

        return [
            'registros' => $cotacoes
                ->map(fn (TransportadoraCotacao $cotacao) => $this->registroParaEdicao($cotacao, $empresas, $nomes))
                ->values(),
            'editor' => $request->attributes->get('cotacao_editor'),
        ];
    }

    public function cadastroPj(Request $request): JsonResponse
    {
        $cnpj = preg_replace('/\D/', '', (string) $request->query('cnpj'));
        $empresa = strlen($cnpj) === 14 ? ($this->empresasPorCnpj([$cnpj])[$cnpj] ?? null) : null;

        return response()->json([
            'encontrado' => $empresa !== null,
            'razao_social' => $empresa['razao_social'] ?? '',
            'cidade' => $empresa['cidade'] ?? '',
        ]);
    }

    public function atualizar(Request $request, TransportadoraCotacao $cotacao): JsonResponse
    {
        $request->merge([
            'cnpj_remetente' => preg_replace('/\D/', '', (string) $request->input('cnpj_remetente')),
            'cnpj_destinatario' => preg_replace('/\D/', '', (string) $request->input('cnpj_destinatario')),
            'cep_remetente' => preg_replace('/\D/', '', (string) $request->input('cep_remetente')),
            'cep_destinatario' => preg_replace('/\D/', '', (string) $request->input('cep_destinatario')),
            'telefone_contato' => preg_replace('/\D/', '', (string) $request->input('telefone_contato')),
            'numero_documento' => trim((string) $request->input('numero_documento')),
            'nome_contato' => trim((string) $request->input('nome_contato')),
            'tipo_pessoa_remetente' => $request->input('tipo_pessoa_remetente') === 'cpf' ? 'cpf' : 'cnpj',
            'tipo_pessoa_destinatario' => $request->input('tipo_pessoa_destinatario') === 'cpf' ? 'cpf' : 'cnpj',
            'valor_nfe' => $this->decimal($request->input('valor_nfe')),
            'volume' => preg_replace('/\D/', '', (string) $request->input('volume')),
            'comprimento' => $this->decimal($request->input('comprimento')),
            'largura' => $this->decimal($request->input('largura')),
            'altura' => $this->decimal($request->input('altura')),
            'peso' => $this->decimal($request->input('peso')),
        ]);

        $statusAtual = $cotacao->status ?: 'pendente';
        $regras = [
            'status' => ['required', 'in:pendente,confirmada,coleta realizada,envio realizado,perdida'],
            'detalhes' => ['nullable', 'string', 'max:2000'],
            'data_coleta' => ['nullable', 'date'],
            'data_envio' => ['nullable', 'date'],
        ];
        $mensagens = [
            'status.required' => 'Informe o status.',
            'status.in' => 'Escolha um status válido.',
            'detalhes.max' => 'Os detalhes devem ter no máximo 2000 caracteres.',
            'data_coleta.required' => 'Informe a data de coleta.',
            'data_coleta.date' => 'Informe uma data de coleta válida.',
            'data_envio.required' => 'Informe a data de envio.',
            'data_envio.date' => 'Informe uma data de envio válida.',
            'transportadora.required' => 'Selecione a transportadora.',
            'transportadora.in' => 'Selecione uma transportadora válida.',
        ];

        if ($request->input('status') === 'coleta realizada') {
            $regras['data_coleta'] = ['required', 'date'];
        }
        if ($request->input('status') === 'envio realizado') {
            $regras['data_envio'] = ['required', 'date'];
        }

        if ($statusAtual === 'pendente') {
            $regras = array_merge($regras, [
                'nome_contato' => ['required', 'string', 'max:120'],
                'telefone_contato' => ['required', 'digits_between:10,11'],
                'tipo_pessoa_remetente' => ['required', 'in:cnpj,cpf'],
                'tipo_pessoa_destinatario' => ['required', 'in:cnpj,cpf'],
                'cnpj_remetente' => ['required', 'regex:/^\d+$/'],
                'cnpj_destinatario' => ['required', 'regex:/^\d+$/'],
                'cep_remetente' => ['required', 'digits:8'],
                'cep_destinatario' => ['required', 'digits:8'],
                'tipo_documento' => ['required', 'in:nfe,declaracao'],
                'numero_documento' => ['nullable', 'required_if:tipo_documento,nfe', 'string', 'max:60'],
                'valor_nfe' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
                'volume' => ['required', 'integer', 'min:1', 'max:99999'],
                'comprimento' => ['required', 'numeric', 'gt:0', 'max:9999'],
                'largura' => ['required', 'numeric', 'gt:0', 'max:9999'],
                'altura' => ['required', 'numeric', 'gt:0', 'max:9999'],
                'peso' => ['required', 'numeric', 'gt:0', 'max:99999'],
                'transportadora' => in_array($request->input('status'), ['confirmada', 'coleta realizada', 'envio realizado'], true)
                    ? ['required', 'in:TW,RTE,CS,VOP,BBM']
                    : ['nullable', 'in:TW,RTE,CS,VOP,BBM'],
            ]);
            $mensagens = array_merge($mensagens, [
                'nome_contato.required' => 'Informe o nome de contato.',
                'telefone_contato.required' => 'Informe o telefone de contato.',
                'telefone_contato.digits_between' => 'O telefone deve ter DDD e 8 ou 9 números.',
                'volume.required' => 'Informe o volume.',
                'volume.integer' => 'O volume deve ser um número inteiro.',
                'volume.min' => 'O volume deve ser no mínimo 1.',
            ]);
        }

        $dados = $request->validate($regras, $mensagens);

        if ($statusAtual === 'pendente') {
            foreach (['remetente', 'destinatario'] as $lado) {
                $tipo = $dados['tipo_pessoa_'.$lado];
                $tamanho = $tipo === 'cpf' ? 11 : 14;
                if (strlen($dados['cnpj_'.$lado]) !== $tamanho) {
                    $mensagem = $tipo === 'cpf'
                        ? 'O CPF do '.($lado === 'remetente' ? 'remetente' : 'destinatário').' deve ter 11 números.'
                        : 'O CNPJ do '.($lado === 'remetente' ? 'remetente' : 'destinatário').' deve ter 14 números.';

                    return response()->json([
                        'message' => $mensagem,
                        'errors' => ['cnpj_'.$lado => [$mensagem]],
                    ], 422);
                }
            }

            if ($dados['tipo_documento'] === 'declaracao' && (float) $dados['valor_nfe'] > 2500) {
                return response()->json([
                    'message' => 'A declaração é válida até R$ 2.500,00. Acima desse valor, informe a NFe.',
                    'errors' => [
                        'valor_nfe' => ['A declaração é válida até R$ 2.500,00. Acima desse valor, informe a NFe.'],
                    ],
                ], 422);
            }
        }

        $alteracao = $this->dadosAlteracao($request);
        $gravar = [
            'status' => $dados['status'],
            'detalhes' => $dados['status'] === 'pendente' ? null : (trim((string) ($dados['detalhes'] ?? '')) ?: null),
            'alterado_em' => $alteracao['alterado_em'],
            'alterado_login' => $alteracao['alterado_login'],
            'alterado_nome' => $alteracao['alterado_nome'],
            'alterado_por' => $alteracao['alterado_por'],
        ];

        if ($dados['status'] === 'coleta realizada') {
            $gravar['data_coleta'] = $dados['data_coleta'];
        }
        if ($dados['status'] === 'envio realizado') {
            $gravar['data_envio'] = $dados['data_envio'];
        }

        if ($statusAtual === 'pendente') {
            $gravar = array_merge($gravar, [
                'nome_contato' => $dados['nome_contato'],
                'telefone_contato' => $dados['telefone_contato'],
                'cnpj_remetente' => $dados['cnpj_remetente'],
                'cnpj_destinatario' => $dados['cnpj_destinatario'],
                'cep_remetente' => $dados['cep_remetente'],
                'cep_destinatario' => $dados['cep_destinatario'],
                'tipo_documento' => $dados['tipo_documento'],
                'numero_documento' => $dados['numero_documento'] !== '' ? $dados['numero_documento'] : null,
                'valor_nfe' => $dados['valor_nfe'],
                'volume' => (int) $dados['volume'],
                'comprimento' => $dados['comprimento'],
                'largura' => $dados['largura'],
                'altura' => $dados['altura'],
                'peso' => $dados['peso'],
                'cubagem' => number_format(((float) $dados['comprimento'] * (float) $dados['largura'] * (float) $dados['altura']) / 1000000, 6, '.', ''),
                'transportadora' => $dados['status'] === 'pendente' ? ($dados['transportadora'] ?: null) : $dados['transportadora'],
            ]);
        }

        $cotacao->update($gravar);
        $cotacao->refresh();
        $empresas = $this->empresasPorCnpj([$cotacao->cnpj_remetente, $cotacao->cnpj_destinatario]);

        return response()->json([
            'ok' => true,
            'registro' => $this->registroParaEdicao($cotacao, $empresas),
        ]);
    }

    public function sair(Request $request): RedirectResponse
    {
        $request->session()->forget(['cotacao_editor_id', 'cotacao_editor_ativo_em']);

        return redirect()->route('site');
    }

    /**
     * @param  list<string|null>  $cnpjs
     * @return array<string, array{razao_social: string, cidade: string}>
     */
    private function empresasPorCnpj(array $cnpjs): array
    {
        $cnpjs = array_values(array_unique(array_filter($cnpjs, fn ($cnpj) => strlen((string) $cnpj) === 14)));
        if ($cnpjs === []) {
            return [];
        }

        return CadastroCnpjNacional::query()
            ->whereIn('cnpj', $cnpjs)
            ->get(['cnpj', 'razao_social', 'municipio', 'uf'])
            ->mapWithKeys(function (CadastroCnpjNacional $empresa) {
                $cidade = trim((string) $empresa->municipio);
                if ($empresa->uf) {
                    $cidade = $cidade !== '' ? $cidade.'/'.$empresa->uf : (string) $empresa->uf;
                }

                return [$empresa->cnpj => [
                    'razao_social' => (string) $empresa->razao_social,
                    'cidade' => $cidade,
                ]];
            })
            ->all();
    }

    /**
     * @return array{alterado_em: \Illuminate\Support\Carbon, alterado_login: string, alterado_nome: string, alterado_por: int|null}
     */
    private function dadosAlteracao(Request $request): array
    {
        $editor = $request->attributes->get('cotacao_editor');
        $login = $editor instanceof Colaborador ? Colaborador::formatCpf((string) $editor->cpf) : '';
        if ($login === '' && $editor instanceof Colaborador) {
            $login = (string) ($editor->login ?: $editor->nome_colaborador);
        }

        return [
            'alterado_em' => now(),
            'alterado_login' => $login,
            'alterado_nome' => $editor instanceof Colaborador ? trim((string) $editor->nome_colaborador) : '',
            'alterado_por' => $editor instanceof Colaborador ? $editor->id : null,
        ];
    }

    /**
     * @param  list<int|string|null>  $ids
     * @return array<int, string>
     */
    private function nomesPorId(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }

        return Colaborador::query()
            ->whereIn('id', $ids)
            ->pluck('nome_colaborador', 'id')
            ->all();
    }

    /**
     * @param  array<string, array{razao_social: string, cidade: string}>  $empresas
     * @param  array<int, string>  $nomes
     * @return array<string, mixed>
     */
    private function registroParaEdicao(TransportadoraCotacao $cotacao, array $empresas = [], array $nomes = []): array
    {
        $empresa = function (string $documento) use ($empresas): array {
            if (strlen($documento) !== 14) {
                return ['encontrado' => false, 'razao_social' => '', 'cidade' => ''];
            }

            $cadastro = $empresas[$documento] ?? null;

            return [
                'encontrado' => $cadastro !== null,
                'razao_social' => $cadastro['razao_social'] ?? '',
                'cidade' => $cadastro['cidade'] ?? '',
            ];
        };

        return [
            'id' => $cotacao->id,
            'nome_contato' => $cotacao->nome_contato,
            'telefone_contato' => $this->formatarTelefone((string) $cotacao->telefone_contato),
            'tipo_pessoa_remetente' => strlen((string) $cotacao->cnpj_remetente) === 11 ? 'cpf' : 'cnpj',
            'tipo_pessoa_destinatario' => strlen((string) $cotacao->cnpj_destinatario) === 11 ? 'cpf' : 'cnpj',
            'cnpj_remetente' => $this->formatarDocumento((string) $cotacao->cnpj_remetente),
            'cnpj_destinatario' => $this->formatarDocumento((string) $cotacao->cnpj_destinatario),
            'cep_remetente' => strlen((string) $cotacao->cep_remetente) === 8
                ? substr($cotacao->cep_remetente, 0, 5).'-'.substr($cotacao->cep_remetente, 5)
                : $cotacao->cep_remetente,
            'cep_destinatario' => strlen((string) $cotacao->cep_destinatario) === 8
                ? substr($cotacao->cep_destinatario, 0, 5).'-'.substr($cotacao->cep_destinatario, 5)
                : $cotacao->cep_destinatario,
            'tipo_documento' => $cotacao->tipo_documento,
            'numero_documento' => $cotacao->numero_documento,
            'valor_nfe' => number_format((float) $cotacao->valor_nfe, 2, ',', '.'),
            'volume' => $cotacao->volume !== null ? (int) $cotacao->volume : null,
            'comprimento' => number_format((float) $cotacao->comprimento, 2, ',', '.'),
            'largura' => number_format((float) $cotacao->largura, 2, ',', '.'),
            'altura' => number_format((float) $cotacao->altura, 2, ',', '.'),
            'peso' => number_format((float) $cotacao->peso, 2, ',', '.'),
            'cubagem' => number_format((float) $cotacao->cubagem, 3, ',', '.'),
            'status' => $cotacao->status ?: 'pendente',
            'status_rotulo' => $this->rotuloStatus((string) ($cotacao->status ?: 'pendente')),
            'transportadora' => $cotacao->transportadora,
            'detalhes' => $cotacao->detalhes,
            'data_coleta' => $cotacao->data_coleta?->format('Y-m-d') ?? '',
            'data_envio' => $cotacao->data_envio?->format('Y-m-d') ?? '',
            'alterado_em' => $cotacao->alterado_em?->timezone('America/Sao_Paulo')->format('d/m/Y H:i'),
            'alterado_nome' => trim((string) ($cotacao->alterado_nome ?: ($nomes[$cotacao->alterado_por] ?? ''))),
            'empresa_remetente' => $empresa((string) $cotacao->cnpj_remetente),
            'empresa_destinatario' => $empresa((string) $cotacao->cnpj_destinatario),
            'registrada_em' => $cotacao->created_at?->timezone('America/Sao_Paulo')->format('d/m/Y H:i'),
            'registrada_data' => $cotacao->created_at?->timezone('America/Sao_Paulo')->format('Y-m-d'),
        ];
    }

    private function rotuloStatus(string $status): string
    {
        return match ($status) {
            'pendente' => 'Pendente',
            'confirmada' => 'Confirmada',
            'coleta realizada' => 'Coleta realizada',
            'envio realizado' => 'Envio realizado',
            'perdida' => 'Perdida',
            default => ucfirst($status),
        };
    }

    private function decimal(mixed $valor): ?float
    {
        $texto = trim(str_replace(' ', '', (string) $valor));
        if ($texto === '') {
            return null;
        }

        $virgula = strrpos($texto, ',');
        $ponto = strrpos($texto, '.');
        if ($virgula !== false && ($ponto === false || $virgula > $ponto)) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        } elseif ($ponto !== false && $virgula !== false) {
            $texto = str_replace(',', '', $texto);
        } elseif ($ponto !== false && preg_match('/^\d{1,3}(\.\d{3})+$/', $texto)) {
            $texto = str_replace('.', '', $texto);
        }

        return is_numeric($texto) ? (float) $texto : null;
    }

    private function formatarDocumento(string $documento): string
    {
        if (strlen($documento) === 11) {
            return substr($documento, 0, 3).'.'.substr($documento, 3, 3).'.'.substr($documento, 6, 3).'-'.substr($documento, 9, 2);
        }

        if (strlen($documento) === 14) {
            return substr($documento, 0, 2).'.'.substr($documento, 2, 3).'.'.substr($documento, 5, 3).'/'.substr($documento, 8, 4).'-'.substr($documento, 12, 2);
        }

        return $documento;
    }

    private function formatarTelefone(string $telefone): string
    {
        if (strlen($telefone) === 11) {
            return '('.substr($telefone, 0, 2).') '.substr($telefone, 2, 5).'-'.substr($telefone, 7, 4);
        }

        if (strlen($telefone) === 10) {
            return '('.substr($telefone, 0, 2).') '.substr($telefone, 2, 4).'-'.substr($telefone, 6, 4);
        }

        return $telefone;
    }
}
