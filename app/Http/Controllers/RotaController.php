<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Exceptions\OperacaoException;
use App\Models\Ajudante;
use App\Models\Conferente;
use App\Models\Rota;
use App\Models\Veiculo;
use App\Servicos\CondutorServico;
use App\Servicos\EntregaServico;
use App\Servicos\RotaServico;
use App\Support\Catalogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RotaController extends Controller
{
    public function index(CondutorServico $condutores): View
    {
        return view('rotas.index', [
            'podeMontar' => auth()->user()->permite(Perfil::Operacional),
            'rotas' => Rota::query()
                ->with(['motorista', 'veiculo', 'ajudante', 'conferente'])
                ->withCount([
                    'protocolos',
                    'protocolos as entregues_count' => fn ($consulta) => $consulta->where('status', 'entregue'),
                    'protocolos as problemas_count' => fn ($consulta) => $consulta->where('status', 'nao_entregue'),
                    'protocolos as pendentes_count' => fn ($consulta) => $consulta->where('status', 'pendente'),
                ])
                ->withSum('protocolos as volume_total', 'volume')
                ->withSum('protocolos as valor_total', 'valor_estimado')
                ->latest('id')
                ->limit(30)
                ->get(),
            'motoristas' => $condutores->motoristas()->where('ativo', true),
            'ajudantes' => Ajudante::query()->where('ativo', true)->orderBy('nome')->get(),
            'conferentes' => Conferente::query()->where('ativo', true)->orderBy('nome')->get(),
            'veiculos' => Veiculo::query()->where('ativo', true)->orderBy('placa')->get(),
            'empresa' => auth()->user()->empresa,
        ]);
    }

    public function store(Request $request, RotaServico $rotas): RedirectResponse
    {
        set_time_limit(90);
        $request->merge([
            'parada_volume' => array_map(
                fn ($valor) => Catalogo::numeroInformado($valor),
                (array) $request->input('parada_volume', [])
            ),
            'parada_valor' => array_map(
                fn ($valor) => Catalogo::numeroInformado($valor),
                (array) $request->input('parada_valor', [])
            ),
        ]);
        $enderecoEmpresa = trim((string) auth()->user()->empresa?->endereco);
        if ($enderecoEmpresa === '') {
            return back()->withInput()->withErrors([
                'partida' => 'Cadastre o endereço da empresa. A partida da rota usa esse endereço.',
            ]);
        }

        $dados = $request->validate([
            'partida_nome' => ['required', 'string', 'max:120'],
            'motorista_id' => ['required', 'integer'],
            'ajudante_id' => ['nullable', 'integer'],
            'conferente_id' => ['nullable', 'integer'],
            'veiculo_id' => ['required', 'integer'],
            'parada_cliente' => ['required', 'array', 'min:1', 'max:12'],
            'parada_endereco' => ['required', 'array', 'min:1', 'max:12'],
            'parada_volume' => ['nullable', 'array', 'max:12'],
            'parada_valor' => ['nullable', 'array', 'max:12'],
            'parada_cliente.*' => ['nullable', 'string', 'max:120'],
            'parada_endereco.*' => ['nullable', 'string', 'max:255'],
            'parada_volume.*' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'parada_valor.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'partida_nome.required' => 'Informe o nome da rota.',
            'motorista_id.required' => 'Escolha um motorista ativo.',
            'veiculo_id.required' => 'Escolha um veículo ativo.',
            'parada_cliente.required' => 'Informe ao menos um ponto de parada.',
            'parada_volume.*.numeric' => 'Informe o volume com número.',
            'parada_volume.*.min' => 'O volume não pode ser negativo.',
            'parada_valor.*.numeric' => 'Informe o valor estimado com número.',
            'parada_valor.*.min' => 'O valor estimado não pode ser negativo.',
        ]);

        try {
            $rota = $rotas->criar(
                $dados['partida_nome'],
                $enderecoEmpresa,
                (int) $dados['motorista_id'],
                isset($dados['ajudante_id']) ? (int) $dados['ajudante_id'] : null,
                isset($dados['conferente_id']) ? (int) $dados['conferente_id'] : null,
                (int) $dados['veiculo_id'],
                $dados['parada_cliente'],
                $dados['parada_endereco'],
                $dados['parada_volume'] ?? [],
                $dados['parada_valor'] ?? [],
            );
        } catch (OperacaoException $excecao) {
            $texto = $excecao->getMessage();
            if (! str_contains($texto, 'Nada foi gravado')) {
                $texto .= ' Nada foi gravado.';
            }

            return back()->withInput()->withErrors(['rota' => $texto]);
        }

        $quantidade = $rota->protocolos()->count();
        $mensagem = $quantidade === 1
            ? 'Rota gerada. A parada recebeu um protocolo de entrega.'
            : 'Rota gerada. Cada parada recebeu um protocolo de entrega ('.$quantidade.').';

        return redirect()->route('rotas.show', $rota)->with('ok', $mensagem);
    }

    public function show(Rota $rota): View
    {
        $rota->load([
            'motorista',
            'ajudante',
            'conferente',
            'veiculo',
            'protocolos.pendencia.protocoloNovo',
            'protocolos.origem',
        ]);
        $rota->setRelation(
            'protocolos',
            $rota->protocolos->sortBy(fn ($protocolo) => sprintf('%05d-%05d', $protocolo->ordem, $protocolo->id))->values()
        );

        return view('rotas.show', [
            'podeOperar' => auth()->user()->permite(Perfil::Operacional),
            'motoristas' => app(CondutorServico::class)->motoristas()->where('ativo', true),
            'ajudantes' => Ajudante::query()->where('ativo', true)->orderBy('nome')->get(),
            'conferentes' => Conferente::query()->where('ativo', true)->orderBy('nome')->get(),
            'veiculos' => Veiculo::query()->where('ativo', true)->orderBy('placa')->get(),
            'rota' => $rota,
            'ocorrencias' => Catalogo::ocorrencias(),
            'mapa' => [
                'centro' => ['lat' => -29.7836, 'lon' => -55.7915],
                'partida' => [
                    'nome' => $rota->nome,
                    'endereco' => $rota->partida_endereco,
                    'lat' => $rota->partida_lat,
                    'lon' => $rota->partida_lon,
                ],
                'paradas' => $rota->protocolos->map(fn ($protocolo) => [
                    'ordem' => $protocolo->ordem,
                    'cliente' => $protocolo->cliente,
                    'endereco' => $protocolo->endereco,
                    'protocolo' => $protocolo->codigo,
                    'situacao' => $protocolo->situacao(),
                    'lat' => $protocolo->latitude,
                    'lon' => $protocolo->longitude,
                ])->all(),
                'geometry' => $rota->geometry,
            ],
        ]);
    }

    public function equipe(Request $request, Rota $rota, RotaServico $rotas): RedirectResponse
    {
        $dados = $request->validate([
            'motorista_id' => ['required', 'integer'],
            'ajudante_id' => ['nullable', 'integer'],
            'conferente_id' => ['nullable', 'integer'],
            'veiculo_id' => ['required', 'integer'],
        ], [
            'motorista_id.required' => 'Escolha um motorista ativo.',
            'veiculo_id.required' => 'Escolha um veículo ativo.',
        ]);

        try {
            $rotas->definirEquipe(
                $rota,
                (int) $dados['motorista_id'],
                isset($dados['ajudante_id']) ? (int) $dados['ajudante_id'] : null,
                isset($dados['conferente_id']) ? (int) $dados['conferente_id'] : null,
                (int) $dados['veiculo_id'],
            );
        } catch (OperacaoException $excecao) {
            return back()->withErrors(['equipe' => $excecao->getMessage()]);
        }

        return redirect()->route('rotas.show', $rota)->with('ok', 'Equipe e veículo da rota atualizados.');
    }

    public function lancar(Request $request, Rota $rota, EntregaServico $entregas): RedirectResponse
    {
        $dados = $request->validate([
            'protocolo_id' => ['required', 'integer'],
            'ocorrencia' => ['required', 'string'],
            'recebido_por' => ['nullable', 'string', 'max:120'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ]);

        $protocolo = $rota->protocolos()->whereKey($dados['protocolo_id'])->first();
        if (! $protocolo) {
            return back()->withErrors(['entrega' => 'Esta parada não pertence à rota.']);
        }

        try {
            $protocolo = $entregas->confirmar(
                $protocolo,
                $request->user(),
                $dados['ocorrencia'],
                (string) ($dados['recebido_por'] ?? ''),
                (string) ($dados['observacao'] ?? ''),
            );
        } catch (OperacaoException $excecao) {
            return back()->withErrors(['entrega' => $excecao->getMessage()]);
        }

        return back()->with('ok', 'Lançamento '.$protocolo->codigo.' registrado: '.$protocolo->situacao(false).'.');
    }

    public function resumo(): JsonResponse
    {
        $itens = Rota::query()
            ->withCount([
                'protocolos',
                'protocolos as entregues_count' => fn ($consulta) => $consulta->where('status', 'entregue'),
                'protocolos as problemas_count' => fn ($consulta) => $consulta->where('status', 'nao_entregue'),
                'protocolos as pendentes_count' => fn ($consulta) => $consulta->where('status', 'pendente'),
            ])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (Rota $rota) => [
                'id' => $rota->id,
                'entregues' => $rota->entregues_count,
                'problemas' => $rota->problemas_count,
                'pendentes' => $rota->pendentes_count,
                'paradas' => $rota->protocolos_count,
            ])
            ->values();

        return response()->json(['ok' => true, 'itens' => $itens]);
    }

    public function excluir(Rota $rota): RedirectResponse
    {
        $rota->delete();

        return redirect()->route('rotas.index')->with('ok', 'Rota excluída, junto com os protocolos de entrega.');
    }

    public function status(Rota $rota): JsonResponse
    {
        $itens = $rota->protocolos()
            ->with('rota.veiculo')
            ->orderBy('ordem')
            ->orderBy('id')
            ->get()
            ->map->paraAcompanhamento()
            ->values();

        return response()->json(['ok' => true, 'itens' => $itens]);
    }
}
