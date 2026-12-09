<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Models\TransportadoraPrevisaoCusto;
use App\Modules\Transporte\Models\TransporteCc;
use App\Modules\Transporte\Services\WhatsappDocumentoService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class TransportadoraPrevisaoCustoController extends Controller
{
    private const STATUS_PENDENTE = 'pendente';
    private const STATUS_PAGO = 'pago';
    private const STATUS_ATRASO = 'em_atraso';
    private const STATUS_SUSPENSO = 'pagamento_suspenso';
    private const STATUS_REMOVIDO = 'removido';

    public function agrupadas(): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => true,
                'dados' => [],
                'resumo' => $this->resumoVazio(),
            ]);
        }

        $this->atualizarStatusAtrasoAutomatico();

        $dados = $this->consultaAgrupada();

        return response()->json([
            'success' => true,
            'dados' => $dados,
            'resumo' => $this->comSaldo($this->resumoDeGrupos($dados)),
        ]);
    }

    public function porMes(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => true,
                'dados' => [],
                'resumo' => $this->resumoVazio(),
                'idc' => null,
            ]);
        }

        $this->atualizarStatusAtrasoAutomatico();

        $ano = (int) $request->input('ano');
        $mes = (int) $request->input('mes');
        $mesesSelecionados = $this->normalizarMesesSelecionados($request->input('meses'));
        $usaMeses = $mesesSelecionados !== [];
        $periodoInicio = $this->parsearData($request->input('periodo_inicio', $request->input('data_inicio')));
        $periodoFim = $this->parsearData($request->input('periodo_fim', $request->input('data_fim')));
        $usaPeriodoLivre = !$usaMeses && ($periodoInicio !== null || $periodoFim !== null);

        if (!$usaPeriodoLivre && !$usaMeses && ($ano < 1990 || $mes < 1 || $mes > 12)) {
            return response()->json([
                'success' => false,
                'message' => 'Mês inválido.',
                'dados' => [],
            ], 422);
        }

        if ($periodoInicio && $periodoFim && $periodoInicio->gt($periodoFim)) {
            [$periodoInicio, $periodoFim] = [$periodoFim, $periodoInicio];
        }

        $descricaoFiltro = trim((string) $request->input('descricao', ''));
        $statusFiltro = $this->normalizarStatusFiltro($request->input('status', $request->input('status_pagamento')));
        $valorFiltro = trim((string) $request->input('valor', ''));
        $previstoSemPagamento = $request->boolean('previsto_sem_pagamento');
        $somaFiltro = $this->normalizarSomaFiltro($request->input('soma'));
        $cc1Filtro = $this->normalizarId($request->input('cc1'));
        $cc2Filtro = $this->normalizarId($request->input('cc2'));
        $cc3Filtro = $this->normalizarId($request->input('cc3'));

        $inicioAnterior = $periodoInicio?->copy()->subYear();
        $fimAnterior = $periodoFim?->copy()->subYear();

        $dados = [];
        $resumo = $this->resumoVazio();
        $totalAnterior = 0.0;
        $mapaCc = $this->mapaNomesCc();

        foreach (TransportadoraPrevisaoCusto::query()->orderBy('data_pagamento')->orderBy('id')->get() as $item) {
            $data = $item->data_pagamento instanceof Carbon
                ? $item->data_pagamento->copy()->startOfDay()
                : $this->parsearData($item->data_pagamento);
            if ($data === null) {
                continue;
            }
            if (!$this->passaFiltros($item, $descricaoFiltro, $statusFiltro, $valorFiltro, $cc1Filtro, $cc2Filtro, $cc3Filtro, $previstoSemPagamento, $somaFiltro)) {
                continue;
            }

            $valor = abs((float) ($item->valor ?? 0));
            $valorPago = abs((float) ($item->valor_pago ?? 0));
            $cc1Id = $item->cc1 ? (int) $item->cc1 : null;
            $ehReceber = $this->ehCcValoresAReceber($cc1Id ? (string) ($mapaCc[$cc1Id] ?? '') : '');
            $status = $this->normalizarStatus((string) $item->status_pagamento);
            $contaNosTotais = $status !== self::STATUS_REMOVIDO;
            $estaNoPeriodo = $usaMeses
                ? isset($mesesSelecionados[(int) $data->year . '-' . (int) $data->month])
                : $this->dataNoPeriodo($data, $ano, $mes, $periodoInicio, $periodoFim, $usaPeriodoLivre);
            if ($estaNoPeriodo) {
                $dados[] = $this->serializar($item);
                $resumo[$status] = round(($resumo[$status] ?? 0) + $valor, 2);
                $campoPagoStatus = match ($status) {
                    self::STATUS_PAGO => 'valor_pago_pago',
                    self::STATUS_ATRASO => 'valor_pago_em_atraso',
                    self::STATUS_SUSPENSO => 'valor_pago_pagamento_suspenso',
                    self::STATUS_REMOVIDO => 'valor_pago_removido',
                    default => 'valor_pago_pendente',
                };
                $resumo[$campoPagoStatus] = round(($resumo[$campoPagoStatus] ?? 0) + $valorPago, 2);
                $this->acumularPorNatureza($resumo, $cc1Id, $valor, $status, $mapaCc);
                if ($contaNosTotais && !$ehReceber) {
                    $resumo['total'] = round($resumo['total'] + $valor, 2);
                    $resumo['valor_pago'] = round(($resumo['valor_pago'] ?? 0) + $valorPago, 2);
                } elseif ($contaNosTotais && $ehReceber) {
                    $resumo['valor_pago_receber'] = round(($resumo['valor_pago_receber'] ?? 0) + $valorPago, 2);
                }
            } elseif (!$usaMeses && $this->dataNoPeriodo($data, $ano - 1, $mes, $inicioAnterior, $fimAnterior, $usaPeriodoLivre)) {
                if ($contaNosTotais && !$ehReceber) {
                    $totalAnterior += $valor;
                }
            }
        }

        $resumo = $this->comSaldo($resumo);
        $dados = $this->ordenarConsultaPorCc($dados);

        return response()->json([
            'success' => true,
            'ano' => $ano,
            'mes' => $mes,
            'rotulo' => $usaMeses
                ? 'Período selecionado'
                : (($ano >= 1990 && $mes >= 1 && $mes <= 12)
                    ? $this->nomeMes($mes) . '/' . $ano
                    : 'Período filtrado'),
            'dados' => $dados,
            'total' => $resumo['total'],
            'resumo' => $resumo,
            'idc' => $this->calcularIdc($resumo['total'], $totalAnterior ?: null),
        ]);
    }

    public function listar(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json(['success' => true, 'dados' => []]);
        }

        $this->atualizarStatusAtrasoAutomatico();

        $ano = (int) $request->input('ano');
        $mes = (int) $request->input('mes');
        $periodoInicio = $this->parsearData($request->input('periodo_inicio', $request->input('data_inicio')));
        $periodoFim = $this->parsearData($request->input('periodo_fim', $request->input('data_fim')));
        $usaPeriodoLivre = $periodoInicio !== null || $periodoFim !== null;
        $usaMes = !$usaPeriodoLivre && $ano >= 1990 && $mes >= 1 && $mes <= 12;

        if ($periodoInicio && $periodoFim && $periodoInicio->gt($periodoFim)) {
            [$periodoInicio, $periodoFim] = [$periodoFim, $periodoInicio];
        }

        $descricaoFiltro = trim((string) $request->input('descricao', ''));
        $statusFiltro = $this->normalizarStatusFiltro($request->input('status', $request->input('status_pagamento')));
        $valorFiltro = trim((string) $request->input('valor', ''));
        $previstoSemPagamento = $request->boolean('previsto_sem_pagamento');
        $somaFiltro = $this->normalizarSomaFiltro($request->input('soma'));
        $cc1Filtro = $this->normalizarId($request->input('cc1'));
        $cc2Filtro = $this->normalizarId($request->input('cc2'));
        $cc3Filtro = $this->normalizarId($request->input('cc3'));

        $dados = [];
        foreach (TransportadoraPrevisaoCusto::query()->orderBy('data_pagamento')->orderBy('id')->get() as $item) {
            $data = $item->data_pagamento instanceof Carbon
                ? $item->data_pagamento->copy()->startOfDay()
                : $this->parsearData($item->data_pagamento);
            if ($data === null) {
                continue;
            }
            if (!$this->passaFiltros($item, $descricaoFiltro, $statusFiltro, $valorFiltro, $cc1Filtro, $cc2Filtro, $cc3Filtro, $previstoSemPagamento, $somaFiltro)) {
                continue;
            }
            if ($usaPeriodoLivre || $usaMes) {
                if (!$this->dataNoPeriodo($data, $ano, $mes, $periodoInicio, $periodoFim, $usaPeriodoLivre)) {
                    continue;
                }
            }
            $dados[] = $this->serializar($item);
        }

        return response()->json([
            'success' => true,
            'dados' => $this->ordenarConsultaPorCc($dados),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de previsão de custo ainda não existe. Execute as migrations.',
            ], 422);
        }

        $validado = $this->validarEvento($request);
        if ($validado instanceof JsonResponse) {
            return $validado;
        }

        $item = new TransportadoraPrevisaoCusto();
        $this->preencher($item, $validado);
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Evento de previsão de custo cadastrado com sucesso.',
            'dados' => $this->serializar($item->fresh() ?: $item),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->localizar($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Evento de previsão de custo não encontrado.',
            ], 404);
        }

        $validado = $this->validarEvento($request);
        if ($validado instanceof JsonResponse) {
            return $validado;
        }

        $this->preencher($item, $validado);
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Evento de previsão de custo atualizado com sucesso.',
            'dados' => $this->serializar($item->fresh() ?: $item),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $item = $this->localizar($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Evento de previsão de custo não encontrado.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Evento de previsão de custo excluído com sucesso.',
        ]);
    }

    public function enviarWhatsapp(Request $request, WhatsappDocumentoService $whatsapp): JsonResponse
    {
        $validado = $request->validate([
            'telefone' => 'required|string|max:20',
            'arquivo' => 'required|file|mimes:pdf|max:20480',
        ]);

        $telefone = preg_replace('/\D+/', '', (string) $validado['telefone']) ?? '';
        if (strlen($telefone) === 10 || strlen($telefone) === 11) {
            $telefone = '55' . $telefone;
        }
        if (strlen($telefone) < 12 || strlen($telefone) > 13) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um telefone válido com DDD.',
            ], 422);
        }

        if (!$whatsapp->configurado()) {
            return response()->json([
                'success' => false,
                'configurado' => false,
                'message' => 'Envio automático de anexo não está configurado.',
            ], 422);
        }

        $arquivo = $request->file('arquivo');
        $caminho = $arquivo?->getRealPath();
        $nome = $arquivo?->getClientOriginalName() ?: 'previsao-de-custos.pdf';
        if (!$caminho) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível ler o PDF gerado.',
            ], 422);
        }

        try {
            $whatsapp->enviarPdf($telefone, $caminho, $nome, 'PDF da previsão de custos');
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'configurado' => true,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'configurado' => true,
            'message' => 'PDF enviado para o WhatsApp ' . $telefone . '.',
        ]);
    }

    public function excluirMes(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de previsão de custo ainda não existe. Execute as migrations.',
            ], 422);
        }

        $validado = $request->validate([
            'ano' => 'required|integer|min:1990|max:2100',
            'mes' => 'required|integer|min:1|max:12',
        ]);

        $ano = (int) $validado['ano'];
        $mes = (int) $validado['mes'];
        $rotulo = $this->nomeMes($mes) . '/' . $ano;

        $qtd = (int) TransportadoraPrevisaoCusto::query()
            ->whereYear('data_pagamento', $ano)
            ->whereMonth('data_pagamento', $mes)
            ->count();
        if ($qtd < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Não há registros em ' . $rotulo . ' para excluir.',
            ], 422);
        }

        TransportadoraPrevisaoCusto::query()
            ->whereYear('data_pagamento', $ano)
            ->whereMonth('data_pagamento', $mes)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $qtd . ' registro(s) de ' . $rotulo . ' excluído(s).',
            'excluidos' => $qtd,
            'ano' => $ano,
            'mes' => $mes,
        ]);
    }

    public function opcoesCopia(Request $request): JsonResponse
    {
        $validado = $request->validate([
            'ano' => 'required|integer|min:1990|max:2100',
            'mes' => 'required|integer|min:1|max:12',
        ]);

        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => true,
                'grupos' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'grupos' => $this->gruposCopiaDoMes((int) $validado['ano'], (int) $validado['mes']),
        ]);
    }

    public function copiarMes(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de previsão de custo ainda não existe. Execute as migrations.',
            ], 422);
        }

        $validado = $request->validate([
            'ano_origem' => 'required|integer|min:1990|max:2100',
            'mes_origem' => 'required|integer|min:1|max:12',
            'ano_destino' => 'required|integer|min:1990|max:2100',
            'mes_destino' => 'required|integer|min:1|max:12',
            'cc1' => 'nullable|array',
            'cc1.*' => 'integer|min:0',
            'cc2' => 'nullable|array',
            'cc2.*' => 'integer|min:0',
            'sem_cc2' => 'nullable|array',
            'sem_cc2.*' => 'integer|min:0',
        ]);

        $anoOrigem = (int) $validado['ano_origem'];
        $mesOrigem = (int) $validado['mes_origem'];
        $anoDestino = (int) $validado['ano_destino'];
        $mesDestino = (int) $validado['mes_destino'];

        if ($anoOrigem === $anoDestino && $mesOrigem === $mesDestino) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um mês de destino diferente do mês de origem.',
            ], 422);
        }

        $origem = TransportadoraPrevisaoCusto::query()
            ->whereYear('data_pagamento', $anoOrigem)
            ->whereMonth('data_pagamento', $mesOrigem)
            ->orderBy('data_pagamento')
            ->orderBy('id')
            ->get();

        if ($origem->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Não há registros em ' . $this->nomeMes($mesOrigem) . '/' . $anoOrigem . ' para copiar.',
            ], 422);
        }

        $selecao = $this->selecaoCopia($validado);
        if ($selecao['cc1'] === []) {
            return response()->json([
                'success' => false,
                'message' => 'Marque ao menos um CC1 para copiar.',
            ], 422);
        }

        $origem = $origem->filter(function ($item) use ($selecao) {
            return $this->eventoAtendeSelecaoCopia($item, $selecao);
        })->values();

        if ($origem->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhum registro do mês de origem corresponde aos CC1/CC2 marcados.',
            ], 422);
        }

        $existentes = [];
        foreach (TransportadoraPrevisaoCusto::query()
            ->whereYear('data_pagamento', $anoDestino)
            ->whereMonth('data_pagamento', $mesDestino)
            ->get() as $destinoItem) {
            $chave = $this->chaveCopiaPrevCusto($destinoItem);
            if ($chave !== null) {
                $existentes[$chave] = true;
            }
        }

        $copiados = 0;
        $ignorados = 0;

        DB::transaction(function () use ($origem, $anoDestino, $mesDestino, &$existentes, &$copiados, &$ignorados) {
            foreach ($origem as $item) {
                $dataPagamentoOrigem = $item->data_pagamento instanceof Carbon
                    ? $item->data_pagamento->copy()->startOfDay()
                    : $this->parsearData($item->data_pagamento);
                if ($dataPagamentoOrigem === null) {
                    $ignorados++;
                    continue;
                }

                $dataPagamento = $this->dataNoMesDestino($dataPagamentoOrigem, $anoDestino, $mesDestino);
                $chave = $this->chaveCopiaPrevCusto($item, $dataPagamento);
                if ($chave === null || isset($existentes[$chave])) {
                    $ignorados++;
                    continue;
                }

                $novo = new TransportadoraPrevisaoCusto();
                $this->preencher($novo, [
                    'data_pagamento' => $dataPagamento,
                    'descricao' => $item->descricao,
                    'valor' => abs((float) ($item->valor ?? 0)),
                    'valor_pago' => $item->valor_pago !== null ? round((float) $item->valor_pago, 2) : null,
                    'status_pagamento' => self::STATUS_PENDENTE,
                    'data_previsao' => null,
                    'cc1' => $this->normalizarId($item->cc1),
                    'cc2' => $this->normalizarId($item->cc2),
                    'cc3' => $this->normalizarId($item->cc3),
                ]);
                $novo->save();
                $existentes[$chave] = true;
                $copiados++;
            }
        });

        if ($copiados < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhum evento foi copiado porque os registros já existem em '
                    . $this->nomeMes($mesDestino) . '/' . $anoDestino . '.',
                'copiados' => 0,
                'ignorados' => $ignorados,
            ], 422);
        }

        $mensagem = $copiados . ' evento(s) copiado(s) de '
            . $this->nomeMes($mesOrigem) . '/' . $anoOrigem
            . ' para ' . $this->nomeMes($mesDestino) . '/' . $anoDestino
            . ' com status pendente.';
        if ($ignorados > 0) {
            $mensagem .= ' ' . $ignorados . ' registro(s) ignorado(s) por já existirem no destino.';
        }

        return response()->json([
            'success' => true,
            'message' => $mensagem,
            'copiados' => $copiados,
            'ignorados' => $ignorados,
            'ano' => $anoDestino,
            'mes' => $mesDestino,
            'rotulo' => $this->nomeMes($mesDestino) . '/' . $anoDestino,
        ]);
    }

    public function projetar(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de previsão de custo ainda não existe. Execute as migrations.',
            ], 422);
        }

        $validado = $request->validate([
            'ano_origem' => 'required|integer|min:1990|max:2100',
            'mes_origem' => 'required|integer|min:1|max:12',
            'ano_destino' => 'required|integer|min:1990|max:2100',
            'mes_destino' => 'required|integer|min:1|max:12',
            'eventos' => 'required|array|min:1|max:500',
            'eventos.*.id' => 'required|integer|min:1',
            'eventos.*.valor' => 'required|string|max:255',
            'eventos.*.data' => 'required|string|max:255',
            'eventos.*.cc2' => 'nullable',
            'eventos.*.cc3' => 'nullable',
        ]);

        $anoOrigem = (int) $validado['ano_origem'];
        $mesOrigem = (int) $validado['mes_origem'];
        $anoDestino = (int) $validado['ano_destino'];
        $mesDestino = (int) $validado['mes_destino'];
        if ($anoOrigem === $anoDestino && $mesOrigem === $mesDestino) {
            return response()->json([
                'success' => false,
                'message' => 'Selecione um mês de destino diferente do mês dos eventos.',
            ], 422);
        }
        $preparados = [];
        foreach ($validado['eventos'] as $evento) {
            $item = $this->localizar((int) $evento['id']);
            $valor = $this->converterValor($evento['valor'] ?? null);
            $dataOrigem = $item?->data_pagamento instanceof Carbon
                ? $item->data_pagamento->copy()->startOfDay()
                : $this->parsearData($item?->data_pagamento);
            $dataPagamento = $this->parsearData($evento['data'] ?? null);
            if ($item === null || $valor === null || $dataOrigem === null || $dataPagamento === null
                || (int) $dataOrigem->year !== $anoOrigem
                || (int) $dataOrigem->month !== $mesOrigem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Informe a data no mês e o valor previsto de cada evento selecionado.',
                ], 422);
            }
            if ((int) $dataPagamento->year !== $anoDestino || (int) $dataPagamento->month !== $mesDestino) {
                return response()->json([
                    'success' => false,
                    'message' => 'A data no mês deve ficar dentro do mês de destino.',
                ], 422);
            }

            $ccs = $this->validarHierarquiaCc([
                'cc1' => $item->cc1,
                'cc2' => $evento['cc2'] ?? null,
                'cc3' => $evento['cc3'] ?? null,
            ]);
            if ($ccs instanceof JsonResponse) {
                return $ccs;
            }

            $preparados[] = [
                'item' => $item,
                'valor' => $valor,
                'data_pagamento' => $dataPagamento,
                'cc1' => $ccs['cc1'],
                'cc2' => $ccs['cc2'],
                'cc3' => $ccs['cc3'],
            ];
        }

        $lancados = 0;
        $ignorados = 0;

        DB::transaction(function () use ($preparados, $anoDestino, $mesDestino, &$lancados, &$ignorados) {
            $existentes = [];
            foreach (TransportadoraPrevisaoCusto::query()
                ->whereYear('data_pagamento', $anoDestino)
                ->whereMonth('data_pagamento', $mesDestino)
                ->get() as $destinoItem) {
                $chave = $this->chaveCopiaPrevCusto($destinoItem);
                if ($chave !== null) {
                    $existentes[$chave] = true;
                }
            }

            foreach ($preparados as $preparado) {
                $item = $preparado['item'];
                $valor = $preparado['valor'];
                $dataPagamento = $preparado['data_pagamento'];
                $novo = new TransportadoraPrevisaoCusto();
                $novo->descricao = $item->descricao;
                $novo->valor = $valor;
                $novo->cc1 = $preparado['cc1'];
                $novo->cc2 = $preparado['cc2'];
                $novo->cc3 = $preparado['cc3'];
                $chave = $this->chaveCopiaPrevCusto($novo, $dataPagamento);
                if ($chave === null || isset($existentes[$chave])) {
                    $ignorados++;
                    continue;
                }

                $this->preencher($novo, [
                    'data_pagamento' => $dataPagamento,
                    'descricao' => $item->descricao,
                    'valor' => $valor,
                    'valor_pago' => 0,
                    'status_pagamento' => $this->resolverStatus(self::STATUS_PENDENTE, $dataPagamento),
                    'data_previsao' => null,
                    'cc1' => $preparado['cc1'],
                    'cc2' => $preparado['cc2'],
                    'cc3' => $preparado['cc3'],
                ]);
                $novo->save();
                $existentes[$chave] = true;
                $lancados++;
            }
        });

        if ($lancados < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhum evento foi lançado em ' . $this->nomeMes($mesDestino) . '/' . $anoDestino . '.',
                'lancados' => 0,
                'ignorados' => $ignorados,
            ], 422);
        }

        $mensagem = $lancados . ' evento(s) lançado(s) em '
            . $this->nomeMes($mesDestino) . '/' . $anoDestino
            . ', com a data e os centros informados e valor pago 0.';
        if ($ignorados > 0) {
            $mensagem .= ' ' . $ignorados . ' registro(s) ignorado(s).';
        }

        return response()->json([
            'success' => true,
            'message' => $mensagem,
            'lancados' => $lancados,
            'ignorados' => $ignorados,
            'ano' => $anoDestino,
            'mes' => $mesDestino,
        ]);
    }

    private function tabelaExiste(): bool
    {
        return Schema::hasTable('transportadora_previsao_custo');
    }

    private function localizar(int $id): ?TransportadoraPrevisaoCusto
    {
        if (!$this->tabelaExiste()) {
            return null;
        }

        return TransportadoraPrevisaoCusto::query()->find($id);
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function validarEvento(Request $request)
    {
        $validado = $request->validate([
            'data_pagamento' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:255',
            'valor' => 'required|string|max:255',
            'valor_pago' => 'nullable|string|max:255',
            'status_pagamento' => 'nullable|string|max:20',
            'data_previsao' => 'nullable|string|max:255',
            'cc1' => $this->regraCc(),
            'cc2' => $this->regraCc(),
            'cc3' => $this->regraCc(),
        ]);

        $dataPagamento = $this->parsearData($validado['data_pagamento']);
        if ($dataPagamento === null) {
            return response()->json([
                'success' => false,
                'message' => 'Informe uma data de previsão válida.',
            ], 422);
        }

        $valor = $this->converterValor($validado['valor']);
        if ($valor === null) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um valor previsto válido.',
            ], 422);
        }

        $textoValorPago = trim((string) ($validado['valor_pago'] ?? ''));
        $valorPago = null;
        if ($textoValorPago !== '') {
            $valorPago = $this->converterValor($textoValorPago);
            if ($valorPago === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Informe um valor pago válido.',
                ], 422);
            }
        }

        $ccs = $this->validarHierarquiaCc($validado);
        if ($ccs instanceof JsonResponse) {
            return $ccs;
        }

        $status = $this->resolverStatus(
            (string) ($validado['status_pagamento'] ?? self::STATUS_PENDENTE),
            $dataPagamento
        );

        $dataPrevisao = $this->parsearData($validado['data_previsao'] ?? null);
        if ($status !== self::STATUS_ATRASO) {
            $dataPrevisao = $status === self::STATUS_PAGO ? $dataPrevisao : null;
        }

        return [
            'data_pagamento' => $dataPagamento,
            'descricao' => trim((string) ($validado['descricao'] ?? '')) ?: null,
            'valor' => $valor,
            'valor_pago' => $valorPago,
            'status_pagamento' => $status,
            'data_previsao' => $dataPrevisao,
            'cc1' => $ccs['cc1'],
            'cc2' => $ccs['cc2'],
            'cc3' => $ccs['cc3'],
        ];
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function preencher(TransportadoraPrevisaoCusto $item, array $dados): void
    {
        $item->data_pagamento = $dados['data_pagamento'];
        $item->descricao = $dados['descricao'];
        $item->valor = $dados['valor'];
        $item->valor_pago = $dados['valor_pago'] ?? null;
        $item->status_pagamento = $dados['status_pagamento'];
        $item->data_previsao = $dados['data_previsao'];
        $item->cc1 = $dados['cc1'];
        $item->cc2 = $dados['cc2'];
        $item->cc3 = $dados['cc3'];
    }

    private function atualizarStatusAtrasoAutomatico(): void
    {
        TransportadoraPrevisaoCusto::query()
            ->whereNotIn('status_pagamento', [self::STATUS_PAGO, self::STATUS_SUSPENSO, self::STATUS_REMOVIDO])
            ->whereDate('data_pagamento', '<', $this->hojeSistema()->toDateString())
            ->update(['status_pagamento' => self::STATUS_ATRASO]);
    }

    private function resolverStatus(string $informado, Carbon $dataPagamento): string
    {
        $status = $this->normalizarStatus($informado);
        if ($status === self::STATUS_PAGO) {
            return self::STATUS_PAGO;
        }
        if ($status === self::STATUS_SUSPENSO) {
            return self::STATUS_SUSPENSO;
        }
        if ($status === self::STATUS_REMOVIDO) {
            return self::STATUS_REMOVIDO;
        }
        if ($status === self::STATUS_ATRASO) {
            return self::STATUS_ATRASO;
        }
        if ($dataPagamento->lt($this->hojeSistema())) {
            return self::STATUS_ATRASO;
        }

        return self::STATUS_PENDENTE;
    }

    /**
     * @return array<int, array{ano: int, valor: float, idc: float|null, meses: array<int, array{ano: int, mes: int, rotulo: string, valor: float, idc: float|null}>}>
     */
    private function consultaAgrupada(): array
    {
        $porMes = [];
        $mapaCc = $this->mapaNomesCc();
        foreach (TransportadoraPrevisaoCusto::query()->get() as $item) {
            $data = $item->data_pagamento instanceof Carbon
                ? $item->data_pagamento->copy()->startOfDay()
                : $this->parsearData($item->data_pagamento);
            if ($data === null) {
                continue;
            }
            $chave = $data->format('Y-m');
            if (!isset($porMes[$chave])) {
                $porMes[$chave] = [
                    'ano' => (int) $data->year,
                    'mes' => (int) $data->month,
                    'rotulo' => $this->nomeMes((int) $data->month) . '/' . $data->format('Y'),
                    'valor' => 0.0,
                    'valor_pago' => 0.0,
                    'valor_pago_removido' => 0.0,
                    'valor_pago_receber' => 0.0,
                    'pendente' => 0.0,
                    'pago' => 0.0,
                    'em_atraso' => 0.0,
                    'pagamento_suspenso' => 0.0,
                    'removido' => 0.0,
                    'valores_receber' => 0.0,
                    'demais' => 0.0,
                    'pago_pagar' => 0.0,
                    'pendente_pagar' => 0.0,
                    'atraso_pagar' => 0.0,
                    'suspenso_pagar' => 0.0,
                    'pago_receber' => 0.0,
                    'pendente_receber' => 0.0,
                    'atraso_receber' => 0.0,
                    'suspenso_receber' => 0.0,
                ];
            }
            $valor = abs((float) ($item->valor ?? 0));
            $valorPago = abs((float) ($item->valor_pago ?? 0));
            $status = $this->normalizarStatus((string) $item->status_pagamento);
            $porMes[$chave][$status] = round(($porMes[$chave][$status] ?? 0) + $valor, 2);
            $cc1Id = $item->cc1 ? (int) $item->cc1 : null;
            $this->acumularPorNatureza($porMes[$chave], $cc1Id, $valor, $status, $mapaCc);
            $nomeCc = $cc1Id ? (string) ($mapaCc[$cc1Id] ?? '') : '';
            $ehReceber = $this->ehCcValoresAReceber($nomeCc);
            if ($status === self::STATUS_REMOVIDO) {
                $porMes[$chave]['valor_pago_removido'] = round($porMes[$chave]['valor_pago_removido'] + $valorPago, 2);
            } elseif ($ehReceber) {
                $porMes[$chave]['valor_pago_receber'] = round($porMes[$chave]['valor_pago_receber'] + $valorPago, 2);
            } else {
                $porMes[$chave]['valor_pago'] = round($porMes[$chave]['valor_pago'] + $valorPago, 2);
            }
        }

        $porAno = [];
        foreach ($porMes as $item) {
            $ano = $item['ano'];
            if (!isset($porAno[$ano])) {
                $porAno[$ano] = [
                    'ano' => $ano,
                    'valor' => 0.0,
                    'valor_pago' => 0.0,
                    'valor_pago_removido' => 0.0,
                    'valor_pago_receber' => 0.0,
                    'pendente' => 0.0,
                    'pago' => 0.0,
                    'em_atraso' => 0.0,
                    'pagamento_suspenso' => 0.0,
                    'removido' => 0.0,
                    'valores_receber' => 0.0,
                    'demais' => 0.0,
                    'pago_pagar' => 0.0,
                    'pendente_pagar' => 0.0,
                    'atraso_pagar' => 0.0,
                    'suspenso_pagar' => 0.0,
                    'pago_receber' => 0.0,
                    'pendente_receber' => 0.0,
                    'atraso_receber' => 0.0,
                    'suspenso_receber' => 0.0,
                    'meses' => [],
                ];
            }
            $item = $this->fecharIndicadores($item);
            $porAno[$ano]['valor'] += $item['valor'];
            $porAno[$ano]['valor_pago'] += $item['valor_pago'];
            $porAno[$ano]['valor_pago_removido'] += $item['valor_pago_removido'];
            $porAno[$ano]['valor_pago_receber'] += $item['valor_pago_receber'];
            $porAno[$ano]['pendente'] += $item['pendente'];
            $porAno[$ano]['pago'] += $item['pago'];
            $porAno[$ano]['em_atraso'] += $item['em_atraso'];
            $porAno[$ano]['pagamento_suspenso'] += $item['pagamento_suspenso'];
            $porAno[$ano]['removido'] += $item['removido'];
            $porAno[$ano]['valores_receber'] += $item['valores_receber'];
            $porAno[$ano]['demais'] += $item['demais'];
            $porAno[$ano]['pago_pagar'] += $item['pago_pagar'];
            $porAno[$ano]['pendente_pagar'] += $item['pendente_pagar'];
            $porAno[$ano]['atraso_pagar'] += $item['atraso_pagar'];
            $porAno[$ano]['suspenso_pagar'] += $item['suspenso_pagar'];
            $porAno[$ano]['pago_receber'] += $item['pago_receber'];
            $porAno[$ano]['pendente_receber'] += $item['pendente_receber'];
            $porAno[$ano]['atraso_receber'] += $item['atraso_receber'];
            $porAno[$ano]['suspenso_receber'] += $item['suspenso_receber'];
            $porAno[$ano]['meses'][] = $item;
        }

        foreach ($porAno as &$grupo) {
            $grupo = $this->fecharIndicadores($grupo);
            usort($grupo['meses'], fn ($a, $b) => ((int) $b['mes']) <=> ((int) $a['mes']));
        }
        unset($grupo);

        foreach ($porAno as $ano => &$grupo) {
            $grupo['idc'] = $this->calcularIdc(
                $grupo['valor'],
                isset($porAno[$ano - 1]) ? (float) $porAno[$ano - 1]['valor'] : null
            );
            $mesesAnoAnterior = [];
            if (isset($porAno[$ano - 1])) {
                foreach ($porAno[$ano - 1]['meses'] as $mesAnterior) {
                    $mesesAnoAnterior[(int) $mesAnterior['mes']] = (float) $mesAnterior['valor'];
                }
            }
            foreach ($grupo['meses'] as &$mesItem) {
                $mesItem['idc'] = $this->calcularIdc(
                    (float) $mesItem['valor'],
                    $mesesAnoAnterior[(int) $mesItem['mes']] ?? null
                );
            }
            unset($mesItem);
        }
        unset($grupo);

        krsort($porAno);

        return array_values($porAno);
    }

    /**
     * @param list<array<string, mixed>> $dados
     * @return list<array<string, mixed>>
     */
    private function ordenarConsultaPorCc(array $dados): array
    {
        usort($dados, function (array $a, array $b) {
            $data = strcmp(
                $this->chaveDataOrdenacao((string) ($a['data_pagamento'] ?? '')),
                $this->chaveDataOrdenacao((string) ($b['data_pagamento'] ?? ''))
            );
            if ($data !== 0) {
                return $data;
            }

            $cc1 = $this->compararNomeCc((string) ($a['cc1_nome'] ?? ''), (string) ($b['cc1_nome'] ?? ''));
            if ($cc1 !== 0) {
                return $cc1;
            }

            $cc2 = $this->compararNomeCc((string) ($a['cc2_nome'] ?? ''), (string) ($b['cc2_nome'] ?? ''));
            if ($cc2 !== 0) {
                return $cc2;
            }

            $cc3 = $this->compararNomeCc((string) ($a['cc3_nome'] ?? ''), (string) ($b['cc3_nome'] ?? ''));
            if ($cc3 !== 0) {
                return $cc3;
            }

            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        return array_values($dados);
    }

    private function compararNomeCc(string $a, string $b): int
    {
        $a = trim($a);
        $b = trim($b);
        if ($a === $b) {
            return 0;
        }
        if ($a === '') {
            return 1;
        }
        if ($b === '') {
            return -1;
        }
        if (class_exists(\Collator::class)) {
            return (new \Collator('pt_BR'))->compare($a, $b) ?: 0;
        }

        return strcasecmp($a, $b);
    }

    private function chaveDataOrdenacao(string $data): string
    {
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', trim($data), $partes)) {
            return $partes[3] . $partes[2] . $partes[1];
        }

        return trim($data) === '' ? '99999999' : trim($data);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(TransportadoraPrevisaoCusto $item): array
    {
        $mapa = $this->mapaNomesCc();
        $cc1 = $item->cc1 ? (int) $item->cc1 : null;
        $cc2 = $item->cc2 ? (int) $item->cc2 : null;
        $cc3 = $item->cc3 ? (int) $item->cc3 : null;
        $status = $this->normalizarStatus((string) $item->status_pagamento);

        return [
            'id' => $item->id,
            'data_pagamento' => $item->data_pagamento?->format('d/m/Y'),
            'descricao' => $item->descricao,
            'valor' => $item->valor !== null ? round((float) $item->valor, 2) : null,
            'valor_pago' => $item->valor_pago !== null ? round((float) $item->valor_pago, 2) : null,
            'cc1' => $cc1,
            'cc2' => $cc2,
            'cc3' => $cc3,
            'cc1_nome' => $cc1 ? (string) ($mapa[$cc1] ?? '') : '',
            'cc2_nome' => $cc2 ? (string) ($mapa[$cc2] ?? '') : '',
            'cc3_nome' => $cc3 ? (string) ($mapa[$cc3] ?? '') : '',
            'status_pagamento' => $status,
            'status_pagamento_nome' => $this->rotuloStatus($status),
            'data_previsao' => $item->data_previsao?->format('d/m/Y'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapaNomesCc(): array
    {
        if (!Schema::hasTable('transporte_cc')) {
            return [];
        }

        return TransporteCc::query()
            ->orderBy('id')
            ->pluck('nome_cc', 'id')
            ->map(fn ($nome) => (string) $nome)
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function regraCc(): array
    {
        $regras = ['nullable'];
        if (Schema::hasTable('transporte_cc')) {
            $regras[] = 'integer';
            $regras[] = 'exists:transporte_cc,id';
        }

        return $regras;
    }

    /**
     * @param array<string, mixed> $validado
     * @return array{cc1:?int,cc2:?int,cc3:?int}|JsonResponse
     */
    private function validarHierarquiaCc(array $validado)
    {
        $cc1 = $this->normalizarId($validado['cc1'] ?? null);
        $cc2 = $this->normalizarId($validado['cc2'] ?? null);
        $cc3 = $this->normalizarId($validado['cc3'] ?? null);

        if (!$cc1) {
            return ['cc1' => null, 'cc2' => null, 'cc3' => null];
        }

        $registro1 = TransporteCc::query()->find($cc1);
        if (!$registro1 || (int) ($registro1->nivel ?? 1) !== 1) {
            return response()->json(['success' => false, 'message' => 'O CC1 selecionado não é válido.'], 422);
        }

        if ($cc2) {
            $registro2 = TransporteCc::query()->find($cc2);
            if (!$registro2 || (int) $registro2->nivel !== 2 || (int) $registro2->id_pai !== $cc1) {
                return response()->json(['success' => false, 'message' => 'O CC2 selecionado não pertence ao CC1 informado.'], 422);
            }
        } else {
            $cc3 = null;
        }

        if ($cc3) {
            if (!$cc2) {
                return response()->json(['success' => false, 'message' => 'Selecione o CC2 antes do CC3.'], 422);
            }
            $registro3 = TransporteCc::query()->find($cc3);
            if (!$registro3 || (int) $registro3->nivel !== 3 || (int) $registro3->id_pai !== $cc2) {
                return response()->json(['success' => false, 'message' => 'O CC3 selecionado não pertence ao CC2 informado.'], 422);
            }
        }

        return ['cc1' => $cc1, 'cc2' => $cc2, 'cc3' => $cc3];
    }

    private function normalizarSomaFiltro(mixed $soma): string
    {
        $soma = strtolower(trim((string) $soma));

        return in_array($soma, ['previsto', 'pago'], true) ? $soma : '';
    }

    private function passaFiltros(
        TransportadoraPrevisaoCusto $item,
        string $descricao,
        array $statusFiltro,
        string $valorFiltro,
        ?int $cc1,
        ?int $cc2,
        ?int $cc3,
        bool $previstoSemPagamento = false,
        string $somaFiltro = ''
    ): bool {
        if ($descricao !== '' && mb_stripos((string) ($item->descricao ?? ''), $descricao) === false) {
            return false;
        }
        if ($statusFiltro) {
            $statusItem = $this->normalizarStatus((string) $item->status_pagamento);
            $bate = false;
            foreach ($statusFiltro as $status) {
                if ($statusItem === $status) {
                    $bate = true;
                    break;
                }
            }
            if (!$bate) {
                return false;
            }
        }
        if ($valorFiltro !== '') {
            $valorItem = $this->converterValor($item->valor);
            $valorBusca = $this->converterValor($valorFiltro);
            if ($valorBusca === null || $valorItem === null || abs($valorItem - $valorBusca) > 0.009) {
                return false;
            }
        }
        if ($cc1 && (int) ($item->cc1 ?? 0) !== $cc1) {
            return false;
        }
        if ($cc2 && (int) ($item->cc2 ?? 0) !== $cc2) {
            return false;
        }
        if ($cc3 && (int) ($item->cc3 ?? 0) !== $cc3) {
            return false;
        }
        if ($previstoSemPagamento && !$this->previstoMaiorQuePagoMenor($item)) {
            return false;
        }
        if ($somaFiltro === 'previsto' || $somaFiltro === 'pago') {
            if ($this->normalizarStatus((string) $item->status_pagamento) === self::STATUS_REMOVIDO) {
                return false;
            }
            $valorSoma = $somaFiltro === 'pago' ? ($item->valor_pago ?? 0) : ($item->valor ?? 0);
            if (round(abs((float) $valorSoma), 2) <= 0) {
                return false;
            }
        }

        return true;
    }

    private function previstoMaiorQuePagoMenor(TransportadoraPrevisaoCusto $item): bool
    {
        $valor = round((float) ($item->valor ?? 0), 2);
        $pago = $item->valor_pago === null || $item->valor_pago === ''
            ? 0.0
            : round((float) $item->valor_pago, 2);

        return $valor > 0.01 && $pago < 0.01;
    }

    private function dataNoPeriodo(
        Carbon $data,
        int $ano,
        int $mes,
        ?Carbon $inicio,
        ?Carbon $fim,
        bool $usaPeriodoLivre
    ): bool {
        if ($usaPeriodoLivre) {
            if ($inicio && $data->lt($inicio)) {
                return false;
            }
            if ($fim && $data->gt($fim->copy()->endOfDay())) {
                return false;
            }

            return true;
        }

        return (int) $data->year === $ano && (int) $data->month === $mes;
    }

    /**
     * @return array<string, true>
     */
    private function normalizarMesesSelecionados(mixed $bruto): array
    {
        if (is_string($bruto)) {
            $bruto = preg_split('/\s*,\s*/', trim($bruto), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (!is_array($bruto)) {
            return [];
        }

        $saida = [];
        foreach ($bruto as $item) {
            if (!preg_match('/^(\d{4})-(\d{1,2})$/', trim((string) $item), $partes)) {
                continue;
            }
            $ano = (int) $partes[1];
            $mes = (int) $partes[2];
            if ($ano < 1990 || $mes < 1 || $mes > 12) {
                continue;
            }
            $saida[$ano . '-' . $mes] = true;
        }

        return $saida;
    }

    /**
     * @return array<int, string>
     */
    private function normalizarStatusFiltro(mixed $valor): array
    {
        $lista = is_array($valor) ? $valor : (trim((string) $valor) === '' ? [] : [$valor]);
        $saida = [];
        foreach ($lista as $item) {
            $status = $this->normalizarStatus((string) $item);
            if ($status !== '' && $status !== 'todos') {
                $saida[] = $status;
            }
        }

        return array_values(array_unique($saida));
    }

    private function normalizarStatus(string $status): string
    {
        $status = strtolower(trim(str_replace([' ', '-'], '_', $status)));
        if (in_array($status, ['atraso', 'em_atraso', 'ematraso'], true)) {
            return self::STATUS_ATRASO;
        }
        if (in_array($status, [self::STATUS_SUSPENSO, 'pagamentosuspenso'], true)) {
            return self::STATUS_SUSPENSO;
        }
        if ($status === self::STATUS_REMOVIDO) {
            return self::STATUS_REMOVIDO;
        }
        if ($status === self::STATUS_PAGO) {
            return self::STATUS_PAGO;
        }

        return self::STATUS_PENDENTE;
    }

    private function rotuloStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_PAGO => 'Pago',
            self::STATUS_ATRASO => 'Em atraso',
            self::STATUS_SUSPENSO => 'Pagamento suspenso',
            self::STATUS_REMOVIDO => 'Removido',
            default => 'Pendente',
        };
    }

    /**
     * @return array{pendente:float,pago:float,em_atraso:float,total:float,valores_receber:float,demais:float,saldo:float,pagamentos_concluidos:float}
     */
    private function resumoVazio(): array
    {
        return [
            'pendente' => 0.0,
            'pago' => 0.0,
            'em_atraso' => 0.0,
            'pagamento_suspenso' => 0.0,
            'removido' => 0.0,
            'total' => 0.0,
            'valor_pago' => 0.0,
            'valor_pago_pendente' => 0.0,
            'valor_pago_pago' => 0.0,
            'valor_pago_em_atraso' => 0.0,
            'valor_pago_pagamento_suspenso' => 0.0,
            'valor_pago_removido' => 0.0,
            'valor_pago_receber' => 0.0,
            'valores_receber' => 0.0,
            'demais' => 0.0,
            'pago_pagar' => 0.0,
            'pendente_pagar' => 0.0,
            'atraso_pagar' => 0.0,
            'suspenso_pagar' => 0.0,
            'pago_receber' => 0.0,
            'pendente_receber' => 0.0,
            'atraso_receber' => 0.0,
            'suspenso_receber' => 0.0,
            'saldo' => 0.0,
            'pagamentos_concluidos' => 0.0,
            'pagamentos_nao_concluidos' => 0.0,
            'recebimentos_nao_concluidos' => 0.0,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $grupos
     * @return array{pendente:float,pago:float,em_atraso:float,total:float,valores_receber:float,demais:float,saldo:float,pagamentos_concluidos:float}
     */
    private function resumoDeGrupos(array $grupos): array
    {
        $resumo = $this->resumoVazio();
        foreach ($grupos as $grupo) {
            $resumo['pendente'] += (float) ($grupo['pendente'] ?? 0);
            $resumo['pago'] += (float) ($grupo['pago'] ?? 0);
            $resumo['em_atraso'] += (float) ($grupo['em_atraso'] ?? 0);
            $resumo['pagamento_suspenso'] += (float) ($grupo['pagamento_suspenso'] ?? 0);
            $resumo['removido'] += (float) ($grupo['removido'] ?? 0);
            $resumo['valores_receber'] += (float) ($grupo['valores_receber'] ?? 0);
            $resumo['demais'] += (float) ($grupo['demais'] ?? $grupo['valor'] ?? 0);
            $resumo['valor_pago'] += (float) ($grupo['valor_pago'] ?? 0);
            $resumo['valor_pago_removido'] += (float) ($grupo['valor_pago_removido'] ?? 0);
            $resumo['valor_pago_receber'] += (float) ($grupo['valor_pago_receber'] ?? 0);
            $resumo['pago_pagar'] += (float) ($grupo['pago_pagar'] ?? 0);
            $resumo['pendente_pagar'] += (float) ($grupo['pendente_pagar'] ?? 0);
            $resumo['atraso_pagar'] += (float) ($grupo['atraso_pagar'] ?? 0);
            $resumo['suspenso_pagar'] += (float) ($grupo['suspenso_pagar'] ?? 0);
            $resumo['pago_receber'] += (float) ($grupo['pago_receber'] ?? 0);
            $resumo['pendente_receber'] += (float) ($grupo['pendente_receber'] ?? 0);
            $resumo['atraso_receber'] += (float) ($grupo['atraso_receber'] ?? 0);
            $resumo['suspenso_receber'] += (float) ($grupo['suspenso_receber'] ?? 0);
        }

        return $resumo;
    }

    /**
     * @param array<string, mixed> $resumo
     * @return array<string, mixed>
     */
    private function comSaldo(array $resumo): array
    {
        return $this->fecharIndicadores($resumo);
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function fecharIndicadores(array $item): array
    {
        $item['pendente'] = round((float) ($item['pendente'] ?? 0), 2);
        $item['pago'] = round((float) ($item['pago'] ?? 0), 2);
        $item['em_atraso'] = round((float) ($item['em_atraso'] ?? 0), 2);
        $item['pagamento_suspenso'] = round((float) ($item['pagamento_suspenso'] ?? 0), 2);
        $item['removido'] = round((float) ($item['removido'] ?? 0), 2);
        $item['valores_receber'] = round((float) ($item['valores_receber'] ?? 0), 2);
        $item['demais'] = round((float) ($item['demais'] ?? 0), 2);
        $item['pago_pagar'] = round((float) ($item['pago_pagar'] ?? 0), 2);
        $item['pendente_pagar'] = round((float) ($item['pendente_pagar'] ?? 0), 2);
        $item['atraso_pagar'] = round((float) ($item['atraso_pagar'] ?? 0), 2);
        $item['suspenso_pagar'] = round((float) ($item['suspenso_pagar'] ?? 0), 2);
        $item['pago_receber'] = round((float) ($item['pago_receber'] ?? 0), 2);
        $item['pendente_receber'] = round((float) ($item['pendente_receber'] ?? 0), 2);
        $item['atraso_receber'] = round((float) ($item['atraso_receber'] ?? 0), 2);
        $item['suspenso_receber'] = round((float) ($item['suspenso_receber'] ?? 0), 2);
        foreach ([
            'valor_pago',
            'valor_pago_pendente',
            'valor_pago_pago',
            'valor_pago_em_atraso',
            'valor_pago_pagamento_suspenso',
            'valor_pago_removido',
            'valor_pago_receber',
        ] as $campoPago) {
            if (array_key_exists($campoPago, $item)) {
                $item[$campoPago] = round((float) $item[$campoPago], 2);
            }
        }
        $valoresPagar = $item['demais'];
        $item['total'] = $valoresPagar;
        $item['valores_pagar'] = $valoresPagar;
        if (array_key_exists('valor', $item)) {
            $item['valor'] = $valoresPagar;
        }
        $item['saldo'] = round($item['valores_receber'] - $valoresPagar, 2);
        $item['pagamentos_concluidos'] = round($item['pago_pagar'] - ($item['pendente_pagar'] + $item['atraso_pagar'] + $item['suspenso_pagar']), 2);
        $item['pagamentos_nao_concluidos'] = round($item['pendente_pagar'] + $item['atraso_pagar'] + $item['suspenso_pagar'], 2);
        $item['recebimentos_nao_concluidos'] = round($item['pendente_receber'] + $item['atraso_receber'] + $item['suspenso_receber'], 2);

        return $item;
    }

    /**
     * @param array<string, mixed> $destino
     * @param array<int, string> $mapa
     */
    private function acumularPorNatureza(array &$destino, ?int $cc1, float $valor, string $status, array $mapa): void
    {
        if ($status === self::STATUS_REMOVIDO) {
            return;
        }

        $nome = $cc1 ? (string) ($mapa[$cc1] ?? '') : '';
        $ehReceber = $this->ehCcValoresAReceber($nome);
        $campoValor = $ehReceber ? 'valores_receber' : 'demais';
        $destino[$campoValor] = round(((float) ($destino[$campoValor] ?? 0)) + $valor, 2);

        $campoStatus = match ($status) {
            self::STATUS_PAGO => $ehReceber ? 'pago_receber' : 'pago_pagar',
            self::STATUS_ATRASO => $ehReceber ? 'atraso_receber' : 'atraso_pagar',
            self::STATUS_SUSPENSO => $ehReceber ? 'suspenso_receber' : 'suspenso_pagar',
            default => $ehReceber ? 'pendente_receber' : 'pendente_pagar',
        };
        $destino[$campoStatus] = round(((float) ($destino[$campoStatus] ?? 0)) + $valor, 2);
    }

    private function ehCcValoresAReceber(?string $nome): bool
    {
        $texto = Str::lower(trim((string) preg_replace('/\s+/u', ' ', Str::ascii((string) $nome))));

        return $texto === 'valores a receber';
    }

    private function hojeSistema(): Carbon
    {
        return Carbon::now('America/Sao_Paulo')->startOfDay();
    }

    private function dataNoMesDestino(Carbon $origem, int $ano, int $mes): Carbon
    {
        $ultimoDia = Carbon::createFromDate($ano, $mes, 1, 'America/Sao_Paulo')->endOfMonth()->day;
        $dia = min((int) $origem->day, $ultimoDia);

        return Carbon::createFromDate($ano, $mes, $dia, 'America/Sao_Paulo')->startOfDay();
    }

    /**
     * @return list<array{cc1:int,cc1_nome:string,qtd:int,cc2:list<array{cc2:int,cc2_nome:string,qtd:int}>}>
     */
    private function gruposCopiaDoMes(int $ano, int $mes): array
    {
        $mapa = $this->mapaNomesCc();
        $grupos = [];

        foreach (TransportadoraPrevisaoCusto::query()
            ->whereYear('data_pagamento', $ano)
            ->whereMonth('data_pagamento', $mes)
            ->orderBy('id')
            ->get(['cc1', 'cc2']) as $item) {
            $cc1 = (int) ($item->cc1 ?? 0);
            $cc2 = (int) ($item->cc2 ?? 0);
            if (!isset($grupos[$cc1])) {
                $grupos[$cc1] = [
                    'cc1' => $cc1,
                    'cc1_nome' => $cc1 > 0 ? (string) ($mapa[$cc1] ?? ('CC1 #' . $cc1)) : 'Sem CC1',
                    'qtd' => 0,
                    'cc2' => [],
                ];
            }
            $grupos[$cc1]['qtd']++;
            if (!isset($grupos[$cc1]['cc2'][$cc2])) {
                $grupos[$cc1]['cc2'][$cc2] = [
                    'cc2' => $cc2,
                    'cc2_nome' => $cc2 > 0 ? (string) ($mapa[$cc2] ?? ('CC2 #' . $cc2)) : 'Sem CC2',
                    'qtd' => 0,
                ];
            }
            $grupos[$cc1]['cc2'][$cc2]['qtd']++;
        }

        $lista = array_values($grupos);
        usort($lista, function (array $a, array $b) {
            return strcasecmp($a['cc1_nome'], $b['cc1_nome']);
        });
        foreach ($lista as &$grupo) {
            $filhos = array_values($grupo['cc2']);
            usort($filhos, function (array $a, array $b) {
                if ($a['cc2'] === 0) {
                    return 1;
                }
                if ($b['cc2'] === 0) {
                    return -1;
                }

                return strcasecmp($a['cc2_nome'], $b['cc2_nome']);
            });
            $grupo['cc2'] = $filhos;
        }
        unset($grupo);

        return $lista;
    }

    /**
     * @param array<string, mixed> $validado
     * @return array{cc1:array<int,true>,cc2:array<int,true>,sem_cc2:array<int,true>}
     */
    private function selecaoCopia(array $validado): array
    {
        $cc1 = [];
        foreach ((array) ($validado['cc1'] ?? []) as $id) {
            $cc1[(int) $id] = true;
        }
        $cc2 = [];
        foreach ((array) ($validado['cc2'] ?? []) as $id) {
            $numero = (int) $id;
            if ($numero > 0) {
                $cc2[$numero] = true;
            }
        }
        $semCc2 = [];
        foreach ((array) ($validado['sem_cc2'] ?? []) as $id) {
            $semCc2[(int) $id] = true;
        }

        return [
            'cc1' => $cc1,
            'cc2' => $cc2,
            'sem_cc2' => $semCc2,
        ];
    }

    /**
     * @param array{cc1:array<int,true>,cc2:array<int,true>,sem_cc2:array<int,true>} $selecao
     */
    private function eventoAtendeSelecaoCopia(TransportadoraPrevisaoCusto $item, array $selecao): bool
    {
        $cc1 = (int) ($item->cc1 ?? 0);
        $cc2 = (int) ($item->cc2 ?? 0);
        if (!isset($selecao['cc1'][$cc1])) {
            return false;
        }
        if ($cc2 < 1) {
            return isset($selecao['sem_cc2'][$cc1]);
        }

        return isset($selecao['cc2'][$cc2]);
    }

    private function chaveCopiaPrevCusto(TransportadoraPrevisaoCusto $item, ?Carbon $dataPagamento = null): ?string
    {
        $data = $dataPagamento
            ?? ($item->data_pagamento instanceof Carbon
                ? $item->data_pagamento->copy()->startOfDay()
                : $this->parsearData($item->data_pagamento));
        if ($data === null) {
            return null;
        }

        $descricao = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) ($item->descricao ?? '')) ?: ''));

        return implode('|', [
            $data->format('Y-m-d'),
            $descricao,
            number_format(abs((float) ($item->valor ?? 0)), 2, '.', ''),
            (string) ((int) ($item->cc1 ?? 0)),
            (string) ((int) ($item->cc2 ?? 0)),
            (string) ((int) ($item->cc3 ?? 0)),
        ]);
    }

    private function parsearData(mixed $valor): ?Carbon
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd/m/Y H:i:s', 'Y-m-d H:i:s'] as $formato) {
            try {
                $parsed = Carbon::createFromFormat('!' . $formato, $valor);
                if ($parsed instanceof Carbon) {
                    return $parsed->startOfDay();
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        try {
            return Carbon::parse($valor)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function converterValor(mixed $valor): ?float
    {
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }
        $texto = str_replace(['R$', 'r$', ' '], '', $texto);
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        if (!is_numeric($texto)) {
            return null;
        }

        return round((float) $texto, 2);
    }

    private function normalizarId(mixed $id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }
        $valor = (int) $id;

        return $valor > 0 ? $valor : null;
    }

    private function calcularIdc(float $atual, ?float $anterior): ?float
    {
        if ($anterior === null || abs($anterior) < 0.00001) {
            return null;
        }

        return round((($atual - $anterior) / abs($anterior)) * 100, 2);
    }

    private function nomeMes(int $mes): string
    {
        $meses = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        return $meses[$mes] ?? str_pad((string) $mes, 2, '0', STR_PAD_LEFT);
    }
}
