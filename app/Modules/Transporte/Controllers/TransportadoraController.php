<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Models\TransportadoraManifesto;
use App\Modules\Transporte\Models\TransportadoraManifestoHistorico;
use App\Modules\Transporte\Models\TransportadoraManifestoRte;
use App\Modules\Transporte\Models\TransportadoraMovimentacao;
use App\Modules\Transporte\Models\TransportadoraMovimentacaoHistorico;
use App\Modules\Transporte\Models\TransportadoraPrevisaoCusto;
use App\Modules\Transporte\Models\TransportadoraNomePrestador;
use App\Modules\Transporte\Models\TransportadoraNomeTomador;
use App\Modules\Transporte\Models\TransportadoraNotaFiscal;
use App\Modules\Transporte\Models\TransportadoraNotaFiscalHistorico;
use App\Modules\Transporte\Models\TransporteCc;
use App\Modules\Transporte\Services\DestinoManifestoRte;
use App\Modules\Transporte\Services\ManifestoEntregaService;
use App\Modules\Transporte\Services\TransportadoraExtratoSicobImportacaoService;
use App\Modules\Transporte\Services\TransportadoraNotaFiscalImportacaoService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransportadoraController extends Controller
{
    /**
     * @var array<int, string>|null
     */
    private ?array $mapaNomesCcTransportesCache = null;

    public function index(Request $request)
    {
        $view = app(HomeController::class)->index($request);

        if (!$view instanceof View) {
            return $view;
        }

        $opcoesFiltro = $this->opcoesFiltroEvolucao(
            $this->queryNotasConsulta()->select(['nome_tomador', 'data_emissao', 'grupo_economico'])->get()
        );

        $consultaComercial = strtolower((string) $request->query('consulta', '')) === 'comercial';
        $gpsComercial = app(TransportadoraGpsController::class);
        $consultaCnpjPorCidade = $consultaComercial ? $this->totaisBaseCnpjPorCidade() : [];
        $consultaGooglePorCidade = $consultaComercial ? $gpsComercial->totaisGooglePorCidade() : [];
        $consultaNossoGuiaPorCidade = $consultaComercial ? $gpsComercial->totaisNossoGuiaPorCidade() : [];
        $consultaGuiaPjPorCidade = $consultaComercial ? $gpsComercial->totaisGuiaPjPorCidade() : [];
        $consultaInteliguePorCidade = $consultaComercial ? $gpsComercial->totaisInteliguePorCidade() : [];
        $consultaGeralPorCidade = $consultaComercial
            ? $this->totalGeralComercial($consultaCnpjPorCidade, $consultaGooglePorCidade, $consultaNossoGuiaPorCidade, $consultaGuiaPjPorCidade, $consultaInteliguePorCidade)
            : [];

        return view('home', array_merge($view->getData(), [
            'isGestaoTransportes' => true,
            'operadoras' => \App\Modules\Administrativo\Models\Operadora::orderBy('nome_operadora')->get(),
            'contas' => \App\Modules\Administrativo\Models\Conta::where('status', true)->orderBy('nome_conta')->get(),
            'anosGraficoNf' => $opcoesFiltro['anos'],
            'tomadoresGraficoNf' => $opcoesFiltro['tomadores'],
            'gruposEconomicosGraficoNf' => $opcoesFiltro['grupos_economicos'],
            'consultaNfPorAno' => $this->consultaNotasAgrupadas(),
            'consultaNfLinhasTotais' => $this->consultaNotasLinhasTotais(),
            'consultaMovPorAno' => $this->consultaMovimentacoesAgrupadas(),
            'consultaManPorAno' => $this->consultaManifestosAgrupados(),
            'consultaManLinhasTotais' => $this->consultaManifestosLinhasTotais(),
            'consultaCnpjPorCidade' => $consultaCnpjPorCidade,
            'consultaGooglePorCidade' => $consultaGooglePorCidade,
            'consultaNossoGuiaPorCidade' => $consultaNossoGuiaPorCidade,
            'consultaGeralPorCidade' => $consultaGeralPorCidade,
            'tomadoresCadastroNf' => $this->opcoesTomadorCadastro(),
            'centrosCustoTransportes' => $this->listarCentrosCustoTransportes(),
        ]));
    }

    /**
     * @param  list<array{cidade: string, registros: int}>  $cnpj
     * @param  list<array{cidade: string, registros: int}>  $google
     * @param  list<array{cidade: string, registros: int}>  $guia
     * @param  list<array{cidade: string, registros: int}>  $guiaPj
     * @param  list<array{cidade: string, registros: int}>  $inteligue
     * @return list<array{cidade: string, google: int, nosso_guia: int, guia_pj: int, inteligue: int, receita: int}>
     */
    private function totalGeralComercial(array $cnpj, array $google, array $guia, array $guiaPj, array $inteligue): array
    {
        $porCidade = [];
        foreach ($cnpj as $linha) {
            $porCidade[$linha['cidade']]['receita'] = (int) $linha['registros'];
        }
        foreach ($google as $linha) {
            $porCidade[$linha['cidade']]['google'] = (int) $linha['registros'];
        }
        foreach ($guia as $linha) {
            $porCidade[$linha['cidade']]['nosso_guia'] = (int) $linha['registros'];
        }
        foreach ($guiaPj as $linha) {
            $porCidade[$linha['cidade']]['guia_pj'] = (int) $linha['registros'];
        }
        foreach ($inteligue as $linha) {
            $porCidade[$linha['cidade']]['inteligue'] = (int) $linha['registros'];
        }

        $ordem = ['Alegrete' => 1, 'Quaraí' => 2, 'Manoel Viana' => 3];
        uksort($porCidade, function (string $a, string $b) use ($ordem) {
            return [$ordem[$a] ?? 99, $a] <=> [$ordem[$b] ?? 99, $b];
        });

        $linhas = [];
        foreach ($porCidade as $cidade => $valores) {
            $linhas[] = [
                'cidade' => $cidade,
                'google' => (int) ($valores['google'] ?? 0),
                'nosso_guia' => (int) ($valores['nosso_guia'] ?? 0),
                'guia_pj' => (int) ($valores['guia_pj'] ?? 0),
                'inteligue' => (int) ($valores['inteligue'] ?? 0),
                'receita' => (int) ($valores['receita'] ?? 0),
            ];
        }

        return $linhas;
    }

    /**
     * @return list<array{cidade: string, registros: int}>
     */
    private function totaisBaseCnpjPorCidade(): array
    {
        if (!Schema::hasTable('cadastro_cnpj_nacional')) {
            return [];
        }

        $nomes = [
            'alegrete' => 'Alegrete',
            'quarai' => 'Quaraí',
            'manoel viana' => 'Manoel Viana',
        ];
        $ordem = [
            'alegrete' => 1,
            'quarai' => 2,
            'manoel viana' => 3,
        ];
        $chaveCidade = function (string $cidade): string {
            $chave = strtr(mb_strtolower($cidade, 'UTF-8'), [
                'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
                'é' => 'e', 'ê' => 'e',
                'í' => 'i',
                'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
                'ú' => 'u',
                'ç' => 'c',
            ]);

            return trim($chave);
        };

        return DB::table('cadastro_cnpj_nacional')
            ->select('municipio', DB::raw('COUNT(*) as registros'))
            ->groupBy('municipio')
            ->get()
            ->map(function ($linha) use ($nomes, $chaveCidade) {
                $chave = $chaveCidade((string) $linha->municipio);

                return [
                    'cidade' => $nomes[$chave] ?? (string) $linha->municipio,
                    'registros' => (int) $linha->registros,
                    'ordem' => $chave,
                ];
            })
            ->sortBy(function (array $linha) use ($ordem) {
                return [$ordem[$linha['ordem']] ?? 99, $linha['cidade']];
            })
            ->map(function (array $linha) {
                unset($linha['ordem']);

                return $linha;
            })
            ->values()
            ->all();
    }

    public function listarNotasFiscais(): JsonResponse
    {
        $dados = TransportadoraNotaFiscal::query()
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        return response()->json([
            'success' => true,
            'dados' => $dados,
            'total' => $dados->count(),
        ]);
    }

    public function listarMovimentacoes(): JsonResponse
    {
        app(TransportadoraExtratoSicobImportacaoService::class)->reclassificarTiposEventoExistentes();

        $dados = TransportadoraMovimentacao::query()
            ->orderByDesc('id')
            ->limit(2000)
            ->get()
            ->map(function ($item) {
                $item->origem_consulta = 'movimentacao';
                return $this->serializarMovimentacaoHistorico($item);
            })
            ->values();

        return response()->json([
            'success' => true,
            'dados' => $dados,
            'total' => $dados->count(),
            'totais' => $this->totaisMovimentacaoSicob(),
        ]);
    }

    public function removerMovimentacoes(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de movimentação ainda não existe. Execute as migrations.',
            ], 422);
        }

        try {
            $quantidade = TransportadoraMovimentacao::query()->count();
            if ($quantidade === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não há registros na tabela de movimentação para remover.',
                ], 422);
            }

            TransportadoraMovimentacao::query()->delete();
        } catch (\Throwable $e) {
            \Log::error('Erro ao remover movimentações da transportadora', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao remover os registros da tabela de movimentação.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registros removidos com sucesso.',
            'quantidade_removida' => $quantidade,
        ]);
    }

    public function transferirParaHistorico(): JsonResponse
    {
        $transferidos = 0;
        $ignorados = 0;

        try {
            DB::transaction(function () use (&$transferidos, &$ignorados) {
                $origem = TransportadoraNotaFiscal::query()->orderBy('id')->get();
                if ($origem->isEmpty()) {
                    return;
                }

                $chavesDestino = [];
                foreach (TransportadoraNotaFiscalHistorico::query()->get([
                    'numero_documento',
                    'numero_documento_tomador',
                    'numero_nfse',
                    'data_emissao',
                    'valor_total_nfse',
                ]) as $notaHistorico) {
                    $chave = $this->chaveDuplicidadeNota($notaHistorico);
                    if ($chave !== '') {
                        $chavesDestino[$chave] = true;
                    }
                }

                $campos = (new TransportadoraNotaFiscal())->getFillable();
                $linhas = [];

                foreach ($origem as $nota) {
                    $chave = $this->chaveDuplicidadeNota($nota);
                    if ($chave !== '' && isset($chavesDestino[$chave])) {
                        $ignorados++;
                        continue;
                    }

                    $linha = $nota->only($campos);
                    $linha['created_at'] = $nota->created_at;
                    $linha['updated_at'] = $nota->updated_at;
                    $linhas[] = $linha;
                    $transferidos++;
                    if ($chave !== '') {
                        $chavesDestino[$chave] = true;
                    }
                }

                foreach (array_chunk($linhas, 500) as $lote) {
                    TransportadoraNotaFiscalHistorico::insert($lote);
                }

                TransportadoraNotaFiscal::query()->delete();
            });

            (new TransportadoraNotaFiscalImportacaoService())->cruzarGrupoEconomicoComNomeTomador();
        } catch (\Throwable $e) {
            \Log::error('Erro ao transferir notas fiscais para histórico', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir os registros para o histórico.',
            ], 500);
        }

        if ($transferidos === 0 && $ignorados === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Não há registros na tabela de notas fiscais para transferir.',
            ], 422);
        }

        $mensagem = 'Transferência concluída com sucesso.';
        if ($transferidos === 0) {
            $mensagem = 'Nenhum registro novo foi gravado no histórico. Os registros já existiam na tabela de destino.';
        }

        return response()->json([
            'success' => true,
            'message' => $mensagem,
            'quantidade_transferida' => $transferidos,
            'quantidade_ignorada' => $ignorados,
        ]);
    }

    public function transferirMovimentacoesParaHistorico(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao')
            || !\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao_historico')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de histórico da movimentação ainda não existe. Execute as migrations.',
            ], 422);
        }

        $transferidos = 0;
        $ignorados = 0;

        try {
            DB::transaction(function () use (&$transferidos, &$ignorados) {
                $origem = TransportadoraMovimentacao::query()->orderBy('id')->get();
                if ($origem->isEmpty()) {
                    return;
                }

                $temTipoEventoOrigem = \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao', 'tipo_evento');
                $temTipoEventoDestino = \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao_historico', 'tipo_evento');
                $temBancoOrigem = \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao', 'banco');
                $temBancoDestino = \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao_historico', 'banco');
                $camposCc = [];
                foreach (['cc1', 'cc2', 'cc3'] as $campo) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao', $campo)
                        && \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao_historico', $campo)
                    ) {
                        $camposCc[] = $campo;
                    }
                }

                $chavesDestino = [];
                foreach (TransportadoraMovimentacaoHistorico::query()->get(['data', 'descricao', 'valor']) as $item) {
                    $chavesDestino[$this->chaveDuplicidadeMovimentacao(
                        (string) $item->data,
                        (string) $item->descricao,
                        $item->valor
                    )] = true;
                }

                $linhas = [];
                foreach ($origem as $item) {
                    $valor = $this->converterValorMovimentacaoHistorico($item->valor);
                    $chave = $this->chaveDuplicidadeMovimentacao(
                        (string) $item->data,
                        (string) $item->descricao,
                        $valor
                    );
                    if (isset($chavesDestino[$chave])) {
                        $ignorados++;
                        continue;
                    }

                    $linha = [
                        'data' => $item->data,
                        'descricao' => $item->descricao,
                        'valor' => $valor,
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at,
                    ];
                    if ($temTipoEventoDestino) {
                        $linha['tipo_evento'] = $temTipoEventoOrigem ? $item->tipo_evento : null;
                    }
                    if ($temBancoDestino) {
                        $linha['banco'] = $temBancoOrigem
                            ? ($this->normalizarBancoMovimentacao((string) ($item->banco ?? '')) ?: 'SICOB')
                            : 'SICOB';
                    }
                    foreach ($camposCc as $campo) {
                        $linha[$campo] = $item->{$campo} ? (int) $item->{$campo} : null;
                    }
                    $linhas[] = $linha;
                    $transferidos++;
                    $chavesDestino[$chave] = true;
                }

                foreach (array_chunk($linhas, 500) as $lote) {
                    if ($lote !== []) {
                        TransportadoraMovimentacaoHistorico::insert($lote);
                    }
                }

                TransportadoraMovimentacao::query()->delete();
            });
        } catch (\Throwable $e) {
            \Log::error('Erro ao transferir movimentações para histórico', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir os registros para o histórico.',
            ], 500);
        }

        if ($transferidos === 0 && $ignorados === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Não há registros na tabela de movimentação para transferir.',
            ], 422);
        }

        $mensagem = 'Transferência concluída com sucesso.';
        if ($transferidos === 0) {
            $mensagem = 'Nenhum registro novo foi gravado no histórico. Os registros já existiam na tabela de destino.';
        }

        return response()->json([
            'success' => true,
            'message' => $mensagem,
            'quantidade_transferida' => $transferidos,
            'quantidade_ignorada' => $ignorados,
        ]);
    }

    public function listarNotasPorMes(Request $request): JsonResponse
    {
        $ano = (int) $request->input('ano');
        $mes = (int) $request->input('mes');
        if ($ano < 1990 || $mes < 1 || $mes > 12) {
            return response()->json([
                'success' => false,
                'message' => 'Mês inválido.',
                'dados' => [],
            ], 422);
        }

        $notas = $this->queryNotasConsulta()->get();

        $porTomador = [];
        $porTomadorAnterior = [];
        $total = 0.0;
        $totalAnterior = 0.0;

        foreach ($notas as $nota) {
            $data = $this->parsearDataEmissao($nota->data_emissao);
            if ($data === null || (int) $data->month !== $mes) {
                continue;
            }

            $anoNota = (int) $data->year;
            $valor = $this->parsearValorNfse($nota->valor_total_nfse);
            $chave = $this->chaveAgrupamentoTomador($nota);

            if ($anoNota === $ano) {
                if (!isset($porTomador[$chave])) {
                    $porTomador[$chave] = [
                        'nome_tomador' => trim((string) $nota->nome_tomador),
                        'numero_documento_tomador' => trim((string) $nota->numero_documento_tomador),
                        'grupo_economico' => trim((string) ($nota->grupo_economico ?? '')),
                        'numeros_nfse' => [],
                        'notas' => [],
                        'valor' => 0.0,
                    ];
                }
                $documentoTomador = trim((string) $nota->numero_documento_tomador);
                if ($documentoTomador !== '' && trim((string) $porTomador[$chave]['numero_documento_tomador']) === '') {
                    $porTomador[$chave]['numero_documento_tomador'] = $documentoTomador;
                }
                $grupoEconomico = trim((string) ($nota->grupo_economico ?? ''));
                if ($grupoEconomico !== '' && trim((string) ($porTomador[$chave]['grupo_economico'] ?? '')) === '') {
                    $porTomador[$chave]['grupo_economico'] = $grupoEconomico;
                }
                $numeroNfse = trim((string) $nota->numero_nfse);
                if ($numeroNfse !== '' && !in_array($numeroNfse, $porTomador[$chave]['numeros_nfse'], true)) {
                    $porTomador[$chave]['numeros_nfse'][] = $numeroNfse;
                }
                $porTomador[$chave]['notas'][] = $this->serializarNotaHistorico($nota);
                $porTomador[$chave]['valor'] += $valor;
                $total += $valor;
            } elseif ($anoNota === $ano - 1) {
                if (!isset($porTomadorAnterior[$chave])) {
                    $porTomadorAnterior[$chave] = 0.0;
                }
                $porTomadorAnterior[$chave] += $valor;
                $totalAnterior += $valor;
            }
        }

        $dados = [];
        foreach ($porTomador as $chave => $item) {
            $notasTomador = $item['notas'] ?? [];
            usort($notasTomador, function ($a, $b) {
                return $this->compararDataEmissaoOrdenacao($a['data_emissao'] ?? '', $b['data_emissao'] ?? '');
            });
            $idcTomador = $this->calcularIdc(
                round((float) $item['valor'], 2),
                isset($porTomadorAnterior[$chave]) ? round((float) $porTomadorAnterior[$chave], 2) : null
            );
            foreach ($notasTomador as $nota) {
                $dataEmissao = trim((string) ($nota['data_emissao'] ?? ''));
                $dados[] = [
                    'nome_tomador' => trim((string) ($nota['nome_tomador'] ?? $item['nome_tomador'] ?? '')),
                    'numero_documento_tomador' => trim((string) ($nota['numero_documento_tomador'] ?? $item['numero_documento_tomador'] ?? '')),
                    'grupo_economico' => trim((string) ($nota['grupo_economico'] ?? '')),
                    'numero_nfse' => trim((string) ($nota['numero_nfse'] ?? '')),
                    'data_emissao' => $this->formatarDataEmissaoLista($dataEmissao),
                    'valor' => round($this->parsearValorNfse($nota['valor_total_nfse'] ?? 0), 2),
                    'desconto_avarias' => round($this->parsearValorNfse($nota['desconto_avarias'] ?? 0), 2),
                    'desconto_compras' => round($this->parsearValorNfse($nota['desconto_compras'] ?? 0), 2),
                    'idc' => $idcTomador,
                    'notas' => [$nota],
                ];
            }
        }

        usort($dados, function ($a, $b) {
            $porData = $this->compararDataEmissaoOrdenacao($a['data_emissao'] ?? '', $b['data_emissao'] ?? '');
            if ($porData !== 0) {
                return $porData;
            }

            $porNome = strcasecmp((string) $a['nome_tomador'], (string) $b['nome_tomador']);
            if ($porNome !== 0) {
                return $porNome;
            }

            return strnatcasecmp((string) ($a['numero_nfse'] ?? ''), (string) ($b['numero_nfse'] ?? ''));
        });

        $this->anexarCadastroNomeTomador($dados);

        $total = 0.0;
        foreach ($dados as $linha) {
            $total += (float) ($linha['valor'] ?? 0);
        }

        return response()->json([
            'success' => true,
            'ano' => $ano,
            'mes' => $mes,
            'rotulo' => $this->nomeMes($mes) . '/' . $ano,
            'dados' => $dados,
            'total' => round($total, 2),
            'idc' => $this->calcularIdc(round($total, 2), round($totalAnterior, 2) ?: null),
            'grupos_economicos' => $this->opcoesGrupoEconomicoTomador(),
            'prestadores' => $this->opcoesPrestadorNotaFiscal(),
            'tomadores' => $this->opcoesTomadorCadastro(),
        ]);
    }

    public function atualizarNomeTomador(Request $request, int $id): JsonResponse
    {
        $tomador = TransportadoraNomeTomador::query()->find($id);
        if ($tomador === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tomador não encontrado.',
            ], 404);
        }

        $validado = $request->validate([
            'numero_documento_tomador' => 'required|string|max:255',
            'nome_tomador' => 'required|string|max:255',
            'sigla' => 'nullable|string|max:40',
            'grupo_economico' => 'nullable|string|max:255',
        ]);

        $docNovo = $this->somenteDigitos((string) $validado['numero_documento_tomador']);
        if ($docNovo === '') {
            return response()->json([
                'success' => false,
                'message' => 'Informe um número de documento do tomador válido.',
            ], 422);
        }

        $duplicado = TransportadoraNomeTomador::query()
            ->where('id', '!=', $tomador->id)
            ->get(['id', 'numero_documento_tomador'])
            ->contains(function ($item) use ($docNovo) {
                return $this->somenteDigitos((string) $item->numero_documento_tomador) === $docNovo;
            });
        if ($duplicado) {
            return response()->json([
                'success' => false,
                'message' => 'Já existe um tomador com este número de documento.',
            ], 422);
        }

        $this->persistirAlteracaoNomeTomador(
            $tomador,
            trim((string) $validado['numero_documento_tomador']),
            trim((string) $validado['nome_tomador']),
            trim((string) ($validado['sigla'] ?? '')) ?: null,
            trim((string) ($validado['grupo_economico'] ?? '')) ?: null
        );

        return response()->json([
            'success' => true,
            'message' => 'Tomador atualizado com sucesso.',
            'dados' => $tomador->fresh(),
        ]);
    }

    public function buscarNomePrestador(Request $request): JsonResponse
    {
        $documento = trim((string) $request->query('numero_documento', $request->input('numero_documento', '')));
        $prestador = $this->encontrarPrestadorPorDocumento($documento);

        return response()->json([
            'success' => true,
            'encontrado' => $prestador !== null,
            'dados' => $prestador ? $this->serializarOpcaoPrestador($prestador) : null,
        ]);
    }

    public function salvarNomePrestador(Request $request): JsonResponse
    {
        $validado = $request->validate([
            'id' => 'nullable|integer',
            'numero_documento_prestador' => 'required|string|max:255',
            'nome_prestador' => 'required|string|max:255',
        ]);

        $docBruto = trim((string) $validado['numero_documento_prestador']);
        $doc = $this->somenteDigitos($docBruto);
        if ($doc === '') {
            return response()->json([
                'success' => false,
                'message' => 'Informe um número de documento do prestador válido.',
            ], 422);
        }

        $nome = trim((string) $validado['nome_prestador']);
        $id = (int) ($validado['id'] ?? 0);
        $existente = null;
        if ($id > 0) {
            $existente = TransportadoraNomePrestador::query()->find($id);
            if ($existente === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Prestador não encontrado.',
                ], 404);
            }
        } else {
            $existente = $this->encontrarPrestadorPorDocumento($doc);
        }
        $criado = $existente === null;

        if ($existente !== null) {
            $outro = $this->encontrarPrestadorPorDocumento($doc);
            if ($outro !== null && (int) $outro->id !== (int) $existente->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Já existe um prestador com este número de documento.',
                ], 422);
            }
            $existente->numero_documento_prestador = $docBruto;
            $existente->nome_prestador = $nome;
            $existente->save();
            $prestador = $existente->fresh();
        } else {
            $prestador = TransportadoraNomePrestador::create([
                'numero_documento_prestador' => mb_substr($docBruto, 0, 255),
                'nome_prestador' => mb_substr($nome, 0, 255),
            ]);
        }

        return response()->json([
            'success' => true,
            'criado' => $criado,
            'message' => $criado ? 'Prestador cadastrado com sucesso.' : 'Prestador atualizado com sucesso.',
            'dados' => $this->serializarOpcaoPrestador($prestador),
            'prestadores' => $this->opcoesPrestadorNotaFiscal(),
        ]);
    }

    public function buscarNomeTomador(Request $request): JsonResponse
    {
        $documento = trim((string) $request->query('numero_documento', $request->input('numero_documento', '')));
        $tomador = $this->encontrarTomadorPorDocumento($documento);

        return response()->json([
            'success' => true,
            'encontrado' => $tomador !== null,
            'dados' => $tomador ? $this->serializarOpcaoTomador($tomador) : null,
        ]);
    }

    public function salvarNomeTomador(Request $request): JsonResponse
    {
        $validado = $request->validate([
            'id' => 'nullable|integer',
            'numero_documento_tomador' => 'required|string|max:255',
            'nome_tomador' => 'required|string|max:255',
            'sigla' => 'nullable|string|max:40',
            'grupo_economico' => 'nullable|string|max:255',
        ]);

        $docBruto = trim((string) $validado['numero_documento_tomador']);
        $doc = $this->somenteDigitos($docBruto);
        if ($doc === '') {
            return response()->json([
                'success' => false,
                'message' => 'Informe um número de documento do tomador válido.',
            ], 422);
        }

        $nome = trim((string) $validado['nome_tomador']);
        $sigla = trim((string) ($validado['sigla'] ?? '')) ?: null;
        $grupo = trim((string) ($validado['grupo_economico'] ?? '')) ?: null;
        $id = (int) ($validado['id'] ?? 0);
        $existente = null;
        if ($id > 0) {
            $existente = TransportadoraNomeTomador::query()->find($id);
            if ($existente === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tomador não encontrado.',
                ], 404);
            }
        } else {
            $existente = $this->encontrarTomadorPorDocumento($doc);
        }
        $criado = $existente === null;

        if ($existente !== null) {
            $outro = $this->encontrarTomadorPorDocumento($doc);
            if ($outro !== null && (int) $outro->id !== (int) $existente->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Já existe um tomador com este número de documento.',
                ], 422);
            }
            $this->persistirAlteracaoNomeTomador($existente, $docBruto, $nome, $sigla, $grupo);
            $tomador = $existente->fresh();
        } else {
            $tomador = TransportadoraNomeTomador::create([
                'numero_documento_tomador' => mb_substr($docBruto, 0, 255),
                'nome_tomador' => mb_substr($nome, 0, 255),
                'sigla' => $sigla !== null ? mb_substr($sigla, 0, 40) : null,
                'grupo_economico' => $grupo,
            ]);
        }

        return response()->json([
            'success' => true,
            'criado' => $criado,
            'message' => $criado ? 'Tomador cadastrado com sucesso.' : 'Tomador atualizado com sucesso.',
            'dados' => $this->serializarOpcaoTomador($tomador),
            'tomadores' => $this->opcoesTomadorCadastro(),
            'grupos_economicos' => $this->opcoesGrupoEconomicoTomador(),
        ]);
    }

    public function atualizarNotaFiscalHistorico(Request $request, int $id): JsonResponse
    {
        $nota = TransportadoraNotaFiscalHistorico::query()->find($id);
        if ($nota === null) {
            return response()->json([
                'success' => false,
                'message' => 'Nota fiscal não encontrada.',
            ], 404);
        }

        $validado = $request->validate([
            'numero_documento' => 'nullable|string|max:255',
            'nome_prestador' => 'nullable|string|max:255',
            'nome_tomador' => 'nullable|string|max:255',
            'numero_documento_tomador' => 'nullable|string|max:255',
            'grupo_economico' => 'nullable|string|max:255',
            'numero_nfse' => 'nullable|string|max:255',
            'data_emissao' => 'nullable|string|max:255',
            'valor_total_nfse' => 'nullable|string|max:255',
            'desconto_inadimplencia' => 'nullable|string|max:255',
            'desconto_avarias' => 'nullable|string|max:255',
            'desconto_compras' => 'nullable|string|max:255',
            'descricao' => 'nullable|string|max:65535',
        ]);

        foreach ([
            'numero_documento',
            'nome_prestador',
            'nome_tomador',
            'numero_documento_tomador',
            'grupo_economico',
            'numero_nfse',
            'data_emissao',
            'valor_total_nfse',
            'desconto_inadimplencia',
            'desconto_avarias',
            'desconto_compras',
            'descricao',
        ] as $campo) {
            $nota->{$campo} = array_key_exists($campo, $validado)
                ? (trim((string) ($validado[$campo] ?? '')) ?: null)
                : $nota->{$campo};
        }

        $nota->save();

        return response()->json([
            'success' => true,
            'message' => 'Nota fiscal atualizada com sucesso.',
            'dados' => $this->serializarNotaHistorico($nota->fresh()),
        ]);
    }

    public function criarNotaFiscalHistorico(Request $request): JsonResponse
    {
        $validado = $request->validate([
            'numero_documento' => 'nullable|string|max:255',
            'nome_prestador' => 'required|string|max:255',
            'nome_tomador' => 'required|string|max:255',
            'numero_documento_tomador' => 'nullable|string|max:255',
            'grupo_economico' => 'nullable|string|max:255',
            'numero_nfse' => 'nullable|string|max:255',
            'data_emissao' => 'nullable|string|max:255',
            'valor_total_nfse' => 'nullable|string|max:255',
            'desconto_inadimplencia' => 'nullable|string|max:255',
            'desconto_avarias' => 'nullable|string|max:255',
            'desconto_compras' => 'nullable|string|max:255',
            'descricao' => 'nullable|string|max:65535',
        ]);

        $prestador = $this->resolverPrestadorPorSelecao(
            (string) ($validado['nome_prestador'] ?? ''),
            (string) ($validado['numero_documento'] ?? '')
        );
        $tomador = $this->resolverTomadorPorSelecao(
            (string) ($validado['nome_tomador'] ?? ''),
            (string) ($validado['numero_documento_tomador'] ?? '')
        );

        if ($prestador['nome'] === '' && $prestador['documento'] === '') {
            return response()->json([
                'success' => false,
                'message' => 'Selecione o nome do prestador.',
            ], 422);
        }
        if ($tomador['nome'] === '' && $tomador['documento'] === '') {
            return response()->json([
                'success' => false,
                'message' => 'Selecione o nome do tomador.',
            ], 422);
        }

        $nota = new TransportadoraNotaFiscalHistorico();
        $nota->numero_documento = $prestador['documento'] !== '' ? $prestador['documento'] : null;
        $nota->nome_prestador = $prestador['nome'] !== '' ? $prestador['nome'] : null;
        $nota->nome_tomador = $tomador['nome'] !== '' ? $tomador['nome'] : null;
        $nota->numero_documento_tomador = $tomador['documento'] !== '' ? $tomador['documento'] : null;
        $nota->grupo_economico = trim((string) ($validado['grupo_economico'] ?? '')) ?: ($tomador['grupo'] !== '' ? $tomador['grupo'] : null);
        $nota->numero_nfse = trim((string) ($validado['numero_nfse'] ?? '')) ?: null;
        $nota->data_emissao = trim((string) ($validado['data_emissao'] ?? '')) ?: null;
        $nota->valor_total_nfse = trim((string) ($validado['valor_total_nfse'] ?? '')) ?: null;
        $nota->desconto_inadimplencia = trim((string) ($validado['desconto_inadimplencia'] ?? '')) ?: null;
        $nota->desconto_avarias = trim((string) ($validado['desconto_avarias'] ?? '')) ?: null;
        $nota->desconto_compras = trim((string) ($validado['desconto_compras'] ?? '')) ?: null;
        $nota->descricao = trim((string) ($validado['descricao'] ?? '')) ?: null;
        $nota->save();

        return response()->json([
            'success' => true,
            'message' => 'Nota fiscal cadastrada com sucesso.',
            'dados' => $this->serializarNotaHistorico($nota->fresh()),
        ]);
    }

    public function excluirNotasFiscaisConsulta(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return response()->json([
                'success' => false,
                'message' => 'Informe as notas fiscais a excluir.',
            ], 422);
        }

        $notas = TransportadoraNotaFiscalHistorico::query()->whereIn('id', $ids)->get();
        if ($notas->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Nota fiscal não encontrada.',
            ], 404);
        }

        $chaves = [];
        foreach ($notas as $nota) {
            $chave = $this->chaveDuplicidadeNota($nota);
            if ($chave !== '') {
                $chaves[$chave] = true;
            }
            $nota->delete();
        }

        if ($chaves !== []) {
            foreach (TransportadoraNotaFiscal::query()->orderBy('id')->get() as $origem) {
                $chave = $this->chaveDuplicidadeNota($origem);
                if ($chave !== '' && isset($chaves[$chave])) {
                    $origem->delete();
                }
            }
        }

        $quantidade = $notas->count();

        return response()->json([
            'success' => true,
            'quantidade' => $quantidade,
            'message' => $quantidade === 1
                ? 'Nota fiscal excluída com sucesso.'
                : $quantidade . ' notas fiscais excluídas com sucesso.',
        ]);
    }

    public function listarNotasAgrupadas(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'dados' => $this->consultaNotasAgrupadas(),
            'linhas_totais' => $this->consultaNotasLinhasTotais(),
        ]);
    }

    public function listarMovimentacoesAgrupadas(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'dados' => $this->consultaMovimentacoesAgrupadas(),
        ]);
    }

    public function listarManifestos(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifestos')) {
            return response()->json(['success' => true, 'dados' => [], 'total' => 0]);
        }

        $dados = TransportadoraManifesto::query()
            ->orderByDesc('id')
            ->get()
            ->map(fn ($item) => $this->serializarManifesto($item))
            ->values();

        return response()->json([
            'success' => true,
            'dados' => $dados,
            'total' => $dados->count(),
        ]);
    }

    public function listarManifestoRte(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_rte')) {
            return response()->json([
                'success' => true,
                'dados' => [],
                'total' => 0,
                'peso' => 0,
                'valor_ctrc' => 0,
            ]);
        }

        $itens = TransportadoraManifestoRte::query()->orderBy('id')->get();
        $dados = $itens->map(function ($item) {
            return $this->serializarManifestoRte($item);
        })->values();

        return response()->json([
            'success' => true,
            'dados' => $dados,
            'total' => $dados->count(),
            'peso' => round((float) $itens->sum('peso'), 2),
            'valor_ctrc' => round((float) $itens->sum('valor_ctrc'), 2),
        ]);
    }

    public function excluirManifestoRte(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_rte')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela do manifesto RTE ainda não existe. Execute as migrations.',
            ], 422);
        }

        try {
            $quantidade = TransportadoraManifestoRte::query()->count();
            if ($quantidade === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não há registros do manifesto RTE para excluir.',
                ], 422);
            }

            TransportadoraManifestoRte::query()->delete();
        } catch (\Throwable $e) {
            \Log::error('Erro ao excluir registros do manifesto RTE', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir os registros do manifesto RTE.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registros do manifesto RTE excluídos com sucesso.',
            'quantidade_removida' => $quantidade,
        ]);
    }

    public function excluirManifestos(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifestos')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela do manifesto CS ainda não existe. Execute as migrations.',
            ], 422);
        }

        try {
            $quantidade = TransportadoraManifesto::query()->count();
            if ($quantidade === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não há registros do manifesto CS para excluir.',
                ], 422);
            }

            TransportadoraManifesto::query()->delete();
        } catch (\Throwable $e) {
            \Log::error('Erro ao excluir registros do manifesto CS', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir os registros do manifesto CS.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registros do manifesto CS excluídos com sucesso.',
            'quantidade_removida' => $quantidade,
        ]);
    }

    public function transferirManifestosParaHistorico(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifestos')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela do manifesto CS ainda não existe. Execute as migrations.',
            ], 422);
        }

        return $this->transferirOrigemManifestoParaHistorico(
            'transportadora_manifestos',
            TransportadoraManifesto::query()->orderBy('id')->get(),
            fn (TransportadoraManifesto $item) => $this->linhaHistoricoDesdeManifestoCs($item),
            TransportadoraManifesto::class,
            'manifesto CS'
        );
    }

    public function transferirManifestoRteParaHistorico(): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_rte')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela do manifesto RTE ainda não existe. Execute as migrations.',
            ], 422);
        }

        return $this->transferirOrigemManifestoParaHistorico(
            'transportadora_manifesto_rte',
            TransportadoraManifestoRte::query()->orderBy('id')->get(),
            fn (TransportadoraManifestoRte $item) => $this->linhaHistoricoDesdeManifestoRte($item),
            TransportadoraManifestoRte::class,
            'manifesto RTE'
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, TransportadoraManifesto|TransportadoraManifestoRte>  $origem
     * @param  callable(TransportadoraManifesto|TransportadoraManifestoRte): array<string, mixed>  $montarLinha
     * @param  class-string<TransportadoraManifesto|TransportadoraManifestoRte>  $modeloOrigem
     */
    private function transferirOrigemManifestoParaHistorico(
        string $tabelaOrigem,
        Collection $origem,
        callable $montarLinha,
        string $modeloOrigem,
        string $rotulo
    ): JsonResponse {
        if (!\Illuminate\Support\Facades\Schema::hasTable($tabelaOrigem)
            || !\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_historico')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de histórico do manifesto ainda não existe. Execute as migrations.',
            ], 422);
        }

        if ($origem->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Não há registros do '.$rotulo.' para transferir.',
            ], 422);
        }

        $transferidos = 0;
        $ignorados = 0;

        try {
            DB::transaction(function () use ($origem, $montarLinha, $modeloOrigem, &$transferidos, &$ignorados) {
                $chavesDestino = [];
                foreach (TransportadoraManifestoHistorico::query()->get(['id', 'numero_ctrc', 'nota_fiscal', 'data_chegada', 'empresa', 'destinatario', 'remetente', 'valor_frete']) as $item) {
                    $chave = $this->chaveDuplicidadeManifestoHistorico([
                        'numero_ctrc' => $item->numero_ctrc,
                        'nota_fiscal' => $item->nota_fiscal,
                        'data_chegada' => $item->data_chegada,
                        'empresa' => $item->empresa,
                        'destinatario' => $item->destinatario,
                        'remetente' => $item->remetente,
                        'valor_frete' => $item->valor_frete,
                    ]);
                    if ($chave !== '') {
                        $chavesDestino[$chave] = (int) $item->id;
                    }
                }

                $linhas = [];
                foreach ($origem as $item) {
                    $linha = $montarLinha($item);
                    $chave = $this->chaveDuplicidadeManifestoHistorico($linha);
                    if ($chave !== '' && isset($chavesDestino[$chave])) {
                        $idDestino = (int) $chavesDestino[$chave];
                        if ($idDestino > 0) {
                            $destinoPadrao = $linha['destino'] ?? null;
                            if (in_array($destinoPadrao, ['Alegrete', 'Quaraí', 'Manoel Viana'], true)) {
                                TransportadoraManifestoHistorico::query()
                                    ->where('id', $idDestino)
                                    ->where(function ($consulta) use ($destinoPadrao) {
                                        $consulta->whereNull('destino')->orWhere('destino', '<>', $destinoPadrao);
                                    })
                                    ->update([
                                        'destino' => $destinoPadrao,
                                        'updated_at' => now(),
                                    ]);
                            }
                            if ($linha['peso'] !== null) {
                                TransportadoraManifestoHistorico::query()
                                    ->where('id', $idDestino)
                                    ->whereNull('peso')
                                    ->update([
                                        'peso' => $linha['peso'],
                                        'updated_at' => now(),
                                    ]);
                            }
                        }
                        $ignorados++;
                        continue;
                    }

                    $linhas[] = $linha;
                    $transferidos++;
                    if ($chave !== '') {
                        $chavesDestino[$chave] = 0;
                    }
                }

                foreach (array_chunk($linhas, 200) as $lote) {
                    if ($lote !== []) {
                        TransportadoraManifestoHistorico::insert($lote);
                    }
                }

                $modeloOrigem::query()->delete();
            });
        } catch (\Throwable $e) {
            \Log::error('Erro ao transferir '.$rotulo.' para histórico', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir os registros do '.$rotulo.' para o histórico.',
            ], 500);
        }

        $removidos = $origem->count();
        $mensagem = 'Transferência concluída com sucesso. A tabela de origem foi esvaziada.';
        if ($transferidos === 0) {
            $mensagem = 'Nenhum registro novo foi gravado no histórico. Os registros já existiam na tabela de destino. A tabela de origem foi esvaziada.';
        }

        return response()->json([
            'success' => true,
            'message' => $mensagem,
            'quantidade_transferida' => $transferidos,
            'quantidade_ignorada' => $ignorados,
            'quantidade_removida' => $removidos,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function linhaHistoricoDesdeManifestoCs(TransportadoraManifesto $item): array
    {
        $data = $this->dataManifesto($item);
        $nota = trim((string) ($item->nota ?? ''));
        if ($nota === '') {
            $nota = trim((string) ($item->nota_2 ?? ''));
        }
        $ctrc = trim((string) ($item->conhec ?? ''));
        if ($ctrc === '') {
            $ctrc = trim((string) ($item->frete ?? ''));
        }

        return $this->linhaHistoricoManifesto(
            $data?->format('Y-m-d'),
            $item->empresa,
            $item->remetente,
            $item->destinatario,
            $item->destino,
            $nota,
            $ctrc,
            $this->pesoDesdeCubag($item->cubag),
            $item->vol,
            $item->vlr,
            $item->created_at,
            $item->updated_at
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function linhaHistoricoDesdeManifestoRte(TransportadoraManifestoRte $item): array
    {
        $data = $this->dataManifestoRte($item);
        $destino = DestinoManifestoRte::formatar((string) ($item->entrega ?? ''));
        if ($destino === 'Sem destino') {
            $destino = trim((string) ($item->entrega ?? ''));
        }

        return $this->linhaHistoricoManifesto(
            $data?->format('Y-m-d'),
            $item->empresa,
            $item->remetente,
            $item->destinatario,
            $destino,
            $item->nota,
            $item->nr_ctrc,
            $item->peso,
            $item->vol,
            $item->valor_ctrc,
            $item->created_at,
            $item->updated_at
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function linhaHistoricoManifesto(
        ?string $dataChegada,
        mixed $empresa,
        mixed $remetente,
        mixed $destinatario,
        mixed $destino,
        mixed $notaFiscal,
        mixed $numeroCtrc,
        mixed $peso,
        mixed $volume,
        mixed $valorFrete,
        mixed $createdAt,
        mixed $updatedAt
    ): array {
        return [
            'data_chegada' => $dataChegada,
            'empresa' => $this->textoHistoricoManifesto($empresa),
            'remetente' => $this->textoHistoricoManifesto($remetente),
            'destinatario' => $this->textoHistoricoManifesto($destinatario),
            'destino' => $this->textoHistoricoManifesto(DestinoManifestoRte::padronizarHistorico($destino === null ? '' : (string) $destino)),
            'nota_fiscal' => $this->textoHistoricoManifesto($notaFiscal, 40),
            'numero_ctrc' => $this->textoHistoricoManifesto($numeroCtrc, 40),
            'peso' => $peso === null || $peso === '' ? null : round((float) $peso, 2),
            'volume' => $this->textoHistoricoManifesto($volume, 40),
            'valor_frete' => $valorFrete === null || $valorFrete === '' ? null : round((float) $valorFrete, 2),
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * @param  array<string, mixed>  $linha
     */
    private function chaveDuplicidadeManifestoHistorico(array $linha): string
    {
        $ctrc = $this->textoChaveManifesto($linha['numero_ctrc'] ?? '');
        $nota = $this->textoChaveManifesto($linha['nota_fiscal'] ?? '');
        $data = $this->dataChaveManifesto($linha['data_chegada'] ?? '');
        $empresa = $this->textoChaveManifesto($linha['empresa'] ?? '');
        if ($ctrc === '' && $nota === '') {
            $destinatario = $this->textoChaveManifesto($linha['destinatario'] ?? '');
            $remetente = $this->textoChaveManifesto($linha['remetente'] ?? '');
            $valor = $this->textoChaveManifesto($linha['valor_frete'] ?? '');
            if ($destinatario === '' && $remetente === '' && $valor === '') {
                return '';
            }

            return $empresa.'|'.$data.'|'.$remetente.'|'.$destinatario.'|'.$valor;
        }

        return $ctrc.'|'.$nota.'|'.$data.'|'.$empresa;
    }

    private function textoChaveManifesto(mixed $valor): string
    {
        $texto = trim((string) ($valor ?? ''));
        $texto = preg_replace('/\s+/u', ' ', $texto) ?? $texto;

        return mb_strtolower($texto);
    }

    private function dataChaveManifesto(mixed $data): string
    {
        if ($data instanceof \DateTimeInterface) {
            return $data->format('Y-m-d');
        }
        $texto = trim((string) $data);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $texto, $encontrado) === 1) {
            return $encontrado[1];
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $texto, $encontrado) === 1) {
            return $encontrado[3].'-'.$encontrado[2].'-'.$encontrado[1];
        }

        return $this->textoChaveManifesto($texto);
    }

    private function pesoDesdeCubag(mixed $cubag): ?float
    {
        $texto = trim((string) ($cubag ?? ''));
        if ($texto === '' || !preg_match('/\d/', $texto)) {
            return null;
        }

        return round($this->numeroCampoManifesto($texto), 2);
    }

    private function textoHistoricoManifesto(mixed $valor, int $limite = 255): ?string
    {
        $texto = trim((string) ($valor ?? ''));
        if ($texto === '') {
            return null;
        }

        return mb_substr($texto, 0, $limite);
    }

    public function listarManifestosAgrupados(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'dados' => $this->consultaManifestosAgrupados(),
            'linhas_totais' => $this->consultaManifestosLinhasTotais(),
        ]);
    }

    public function listarManifestosPorMes(Request $request): JsonResponse
    {
        $ano = (int) $request->input('ano');
        $mes = (int) $request->input('mes');

        if ($ano < 1900 || $mes < 1 || $mes > 12 || !\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_historico')) {
            return response()->json(['success' => true, 'dados' => []]);
        }

        $dados = TransportadoraManifestoHistorico::query()
            ->orderBy('data_chegada')
            ->orderBy('id')
            ->get()
            ->filter(function ($item) use ($ano, $mes) {
                $data = $this->dataManifestoHistorico($item);
                return $data !== null && (int) $data->year === $ano && (int) $data->month === $mes;
            })
            ->map(function ($item) {
                return $this->serializarManifestoHistorico($item);
            })
            ->values();

        return response()->json([
            'success' => true,
            'dados' => $dados,
        ]);
    }

    public function listarMovimentacoesPorMes(Request $request): JsonResponse
    {
        $ano = (int) $request->input('ano');
        $mes = (int) $request->input('mes');
        $periodoInicio = $this->parsearFiltroData($request->input('periodo_inicio', $request->input('data_inicio')));
        $periodoFim = $this->parsearFiltroData($request->input('periodo_fim', $request->input('data_fim')));
        $usaPeriodoLivre = $periodoInicio !== null || $periodoFim !== null;

        if (!$usaPeriodoLivre && ($ano < 1990 || $mes < 1 || $mes > 12)) {
            return response()->json([
                'success' => false,
                'message' => 'Mês inválido.',
                'dados' => [],
            ], 422);
        }

        $descricaoFiltro = trim((string) $request->input('descricao', ''));
        $tiposFiltro = $this->normalizarFiltroTiposEvento($request->input('tipo_evento', $request->input('tipos_evento')));
        $valorFiltro = trim((string) $request->input('valor', ''));
        $cc1Filtro = $this->normalizarIdCcMovimentacao($request->input('cc1'));
        $cc2Filtro = $this->normalizarIdCcMovimentacao($request->input('cc2'));
        $cc3Filtro = $this->normalizarIdCcMovimentacao($request->input('cc3'));

        if ($periodoInicio && $periodoFim && $periodoInicio->gt($periodoFim)) {
            [$periodoInicio, $periodoFim] = [$periodoFim, $periodoInicio];
        }

        $inicioAnterior = $periodoInicio?->copy()->subYear();
        $fimAnterior = $periodoFim?->copy()->subYear();

        $dados = [];
        $credito = 0.0;
        $debito = 0.0;
        $totalAnterior = 0.0;

        foreach ($this->registrosMovimentacaoConsulta() as $item) {
            $data = $this->parsearDataEmissao((string) ($item->data ?? ''));
            if ($data === null) {
                continue;
            }
            if (!$this->movimentacaoPassaFiltrosTexto($item, $descricaoFiltro, $tiposFiltro, $valorFiltro, $cc1Filtro, $cc2Filtro, $cc3Filtro)) {
                continue;
            }

            if ($this->dataMovimentacaoNoPeriodoConsulta($data, $ano, $mes, $periodoInicio, $periodoFim, $usaPeriodoLivre)) {
                $dados[] = $this->serializarMovimentacaoHistorico($item);
                $tipoNorm = $this->normalizarTipoEventoMovimentacao((string) ($item->tipo_evento ?? ''));
                $valorAbs = abs((float) ($this->converterValorMovimentacaoHistorico($item->valor) ?? 0));
                if ($tipoNorm === 'credito') {
                    $credito += $valorAbs;
                } elseif ($tipoNorm === 'debito') {
                    $debito += $valorAbs;
                }
            } elseif ($this->dataMovimentacaoNoPeriodoConsulta(
                $data,
                $ano - 1,
                $mes,
                $inicioAnterior,
                $fimAnterior,
                $usaPeriodoLivre
            )) {
                $totalAnterior += $this->valorMovimentacaoParaTotal($item);
            }
        }

        usort($dados, function ($a, $b) {
            $dataA = $this->parsearDataEmissao((string) ($a['data'] ?? ''));
            $dataB = $this->parsearDataEmissao((string) ($b['data'] ?? ''));
            $cmpData = ($dataA?->timestamp ?? 0) <=> ($dataB?->timestamp ?? 0);
            if ($cmpData !== 0) {
                return $cmpData;
            }
            $cmpDesc = strcasecmp((string) ($a['descricao'] ?? ''), (string) ($b['descricao'] ?? ''));
            if ($cmpDesc !== 0) {
                return $cmpDesc;
            }
            $cmpTipo = strcasecmp((string) ($a['tipo_evento'] ?? ''), (string) ($b['tipo_evento'] ?? ''));
            if ($cmpTipo !== 0) {
                return $cmpTipo;
            }

            return ((float) ($a['valor'] ?? 0)) <=> ((float) ($b['valor'] ?? 0));
        });

        $credito = round($credito, 2);
        $debito = round($debito, 2);
        $saldo = round($credito - $debito, 2);

        return response()->json([
            'success' => true,
            'ano' => $ano,
            'mes' => $mes,
            'rotulo' => ($ano >= 1990 && $mes >= 1 && $mes <= 12)
                ? $this->nomeMes($mes) . '/' . $ano
                : 'Período filtrado',
            'dados' => $dados,
            'total' => $saldo,
            'resumo' => [
                'credito' => $credito,
                'debito' => $debito,
                'saldo' => $saldo,
            ],
            'idc' => $this->calcularIdc($saldo, round($totalAnterior, 2) ?: null),
            'tipos_evento' => $this->opcoesTipoEventoMovimentacao(),
            'bancos' => $this->opcoesBancoMovimentacao(),
        ]);
    }

    public function criarMovimentacaoHistorico(Request $request): JsonResponse
    {
        $origem = trim((string) $request->input('origem', 'historico')) ?: 'historico';
        $tabela = $origem === 'movimentacao'
            ? 'transportadora_movimentacao'
            : 'transportadora_movimentacao_historico';

        if (!\Illuminate\Support\Facades\Schema::hasTable($tabela)) {
            return response()->json([
                'success' => false,
                'message' => $origem === 'movimentacao'
                    ? 'A tabela de movimentação ainda não existe. Execute as migrations.'
                    : 'A tabela de histórico da movimentação ainda não existe. Execute as migrations.',
            ], 422);
        }

        $request->merge([
            'banco' => $this->normalizarBancoMovimentacao((string) $request->input('banco'))
                ?? mb_strtoupper(trim((string) $request->input('banco'))),
        ]);
        $validado = $request->validate([
            'data' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:255',
            'tipo_evento' => 'required|string|max:255',
            'banco' => ['required', 'string', Rule::in($this->opcoesBancoMovimentacao())],
            'valor' => 'required|string|max:255',
            'origem' => 'nullable|string|max:40',
            'cc1' => $this->regraCcMovimentacao(),
            'cc2' => $this->regraCcMovimentacao(),
            'cc3' => $this->regraCcMovimentacao(),
        ]);

        $valor = $this->converterValorMovimentacaoHistorico($validado['valor']);
        if ($valor === null) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um valor válido.',
            ], 422);
        }

        $ccs = $this->validarHierarquiaCcMovimentacao($validado);
        if ($ccs instanceof JsonResponse) {
            return $ccs;
        }

        $item = $origem === 'movimentacao'
            ? new TransportadoraMovimentacao()
            : new TransportadoraMovimentacaoHistorico();
        $item->origem_consulta = $origem;
        $item->data = $this->dataMovimentacaoParaBanco((string) $validado['data']);
        $item->descricao = trim((string) ($validado['descricao'] ?? '')) ?: null;
        $item->tipo_evento = trim((string) $validado['tipo_evento']) ?: null;
        if (\Illuminate\Support\Facades\Schema::hasColumn($tabela, 'banco')) {
            $item->banco = $this->normalizarBancoMovimentacao((string) $validado['banco']);
        }
        $this->persistirCcMovimentacao($item, $ccs);
        $this->persistirValorMovimentacao($item, $valor);
        if (method_exists($item, 'offsetUnset')) {
            $item->offsetUnset('origem_consulta');
        }
        $item->save();
        $salvo = $item->fresh() ?: $item;
        $salvo->origem_consulta = $origem;

        return response()->json([
            'success' => true,
            'message' => 'Movimentação cadastrada com sucesso.',
            'dados' => $this->serializarMovimentacaoHistorico($salvo),
        ]);
    }

    public function atualizarMovimentacaoHistorico(Request $request, int $id): JsonResponse
    {
        $origem = trim((string) $request->input('origem', 'historico')) ?: 'historico';
        $item = $this->localizarMovimentacaoConsulta($id, $origem);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Movimentação não encontrada.',
            ], 404);
        }

        $request->merge([
            'banco' => $this->normalizarBancoMovimentacao((string) $request->input('banco'))
                ?? mb_strtoupper(trim((string) $request->input('banco'))),
        ]);
        $validado = $request->validate([
            'data' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:255',
            'tipo_evento' => 'required|string|max:255',
            'banco' => ['required', 'string', Rule::in($this->opcoesBancoMovimentacao())],
            'valor' => 'required|string|max:255',
            'origem' => 'nullable|string|max:40',
            'cc1' => $this->regraCcMovimentacao(),
            'cc2' => $this->regraCcMovimentacao(),
            'cc3' => $this->regraCcMovimentacao(),
        ]);

        $valor = $this->converterValorMovimentacaoHistorico($validado['valor']);
        if ($valor === null) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um valor válido.',
            ], 422);
        }

        $item->data = $this->dataMovimentacaoParaBanco((string) $validado['data']);
        $item->descricao = trim((string) ($validado['descricao'] ?? '')) ?: null;
        $item->tipo_evento = trim((string) $validado['tipo_evento']) ?: null;
        if (\Illuminate\Support\Facades\Schema::hasColumn($item->getTable(), 'banco')) {
            $item->banco = $this->normalizarBancoMovimentacao((string) $validado['banco']);
        }
        $ccs = $this->validarHierarquiaCcMovimentacao($validado);
        if ($ccs instanceof JsonResponse) {
            return $ccs;
        }
        $this->persistirCcMovimentacao($item, $ccs);
        $this->persistirValorMovimentacao($item, $valor);
        if (method_exists($item, 'offsetUnset')) {
            $item->offsetUnset('origem_consulta');
        }
        $item->save();
        $salvo = $item->fresh() ?: $item;
        $salvo->origem_consulta = $origem;

        return response()->json([
            'success' => true,
            'message' => 'Movimentação atualizada com sucesso.',
            'dados' => $this->serializarMovimentacaoHistorico($salvo),
        ]);
    }

    public function excluirMesManifestoHistorico(Request $request): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_historico')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela do histórico de manifesto ainda não existe. Execute as migrations.',
            ], 422);
        }

        $ano = (int) $request->input('ano');
        $mes = (int) $request->input('mes');
        if ($ano < 1900 || $mes < 1 || $mes > 12) {
            return response()->json([
                'success' => false,
                'message' => 'Informe o mês que deve ser excluído.',
            ], 422);
        }

        try {
            $consulta = TransportadoraManifestoHistorico::query()
                ->whereYear('data_chegada', $ano)
                ->whereMonth('data_chegada', $mes);
            $quantidade = (clone $consulta)->count();
            if ($quantidade === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não há registros deste mês no histórico de manifesto.',
                ], 422);
            }

            $consulta->delete();
        } catch (\Throwable $e) {
            \Log::error('Erro ao excluir o mês do histórico de manifesto', [
                'message' => $e->getMessage(),
                'ano' => $ano,
                'mes' => $mes,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir os registros do mês.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registros do mês excluídos com sucesso.',
            'quantidade_removida' => $quantidade,
            'ano' => $ano,
            'mes' => $mes,
        ]);
    }

    public function excluirManifestoHistorico(int $id): JsonResponse
    {
        $item = TransportadoraManifestoHistorico::query()->find($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Registro do manifesto não encontrado.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Registro do manifesto excluído com sucesso.',
        ]);
    }

    public function manifestarEntrega(Request $request, ManifestoEntregaService $entregas): JsonResponse
    {
        $empresa = trim((string) $request->input('empresa', ''));
        $destino = trim((string) $request->input('destino', ''));
        $dataChegada = trim((string) $request->input('data_chegada', ''));
        if ($dataChegada !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataChegada)) {
            return response()->json([
                'success' => false,
                'message' => 'Informe uma data de chegada válida.',
            ], 422);
        }

        return response()->json($entregas->listar($empresa, $dataChegada, $destino));
    }

    public function excluirMovimentacaoHistorico(Request $request, int $id): JsonResponse
    {
        $origem = trim((string) $request->input('origem', 'historico')) ?: 'historico';
        $item = $this->localizarMovimentacaoConsulta($id, $origem);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Movimentação não encontrada.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Movimentação excluída com sucesso.',
        ]);
    }

    public function excluirNomeTomador(int $id): JsonResponse
    {
        $tomador = TransportadoraNomeTomador::query()->find($id);
        if ($tomador === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tomador não encontrado.',
            ], 404);
        }

        $tomador->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tomador excluído com sucesso.',
        ]);
    }

    public function evolucaoGrafica(Request $request): JsonResponse
    {
        $todasNotas = $this->queryNotasConsulta()
            ->select(['data_emissao', 'valor_total_nfse', 'nome_tomador', 'numero_documento_tomador', 'grupo_economico'])
            ->get();

        $opcoesFiltro = $this->opcoesFiltroEvolucao($todasNotas);
        $tipoGrafico = $this->tipoGraficoEvolucao($request);
        $notas = $this->filtrarNotasEvolucao($todasNotas, $request);

        if ($tipoGrafico === 'tomador') {
            return $this->respostaGraficoPorTomador($notas, $opcoesFiltro);
        }

        $notasIdc = $this->filtrarNotasEvolucao($todasNotas, new Request([
            'tomador' => $request->input('tomador', ''),
            'grupos_economicos' => $this->gruposEconomicosDoFiltro($request),
        ]));

        $somas = $this->somarNotasPorMes($notas);
        $somasIdc = $this->somarNotasPorMes($notasIdc);

        ksort($somas);

        $labels = [];
        $valores = [];
        $idcs = [];
        $totalAnterior = 0.0;
        if ($somas !== []) {
            $inicio = Carbon::createFromFormat('Y-m-d', array_key_first($somas) . '-01')->startOfMonth();
            $fim = Carbon::createFromFormat('Y-m-d', array_key_last($somas) . '-01')->startOfMonth();
            $cursor = $inicio->copy();
            while ($cursor->lte($fim)) {
                $chave = $cursor->format('Y-m');
                $chaveAnterior = $cursor->copy()->subYear()->format('Y-m');
                $valorAtual = round((float) ($somas[$chave] ?? 0), 2);
                $valorAnterior = isset($somasIdc[$chaveAnterior])
                    ? round((float) $somasIdc[$chaveAnterior], 2)
                    : null;
                $labels[] = $this->rotuloMesAno($cursor);
                $valores[] = $valorAtual;
                $idcs[] = $this->calcularIdc($valorAtual, $valorAnterior);
                $totalAnterior += (float) ($somasIdc[$chaveAnterior] ?? 0);
                $cursor->addMonth();
            }
        }

        $total = round(array_sum($valores), 2);
        $media = count($valores) ? round($total / count($valores), 2) : 0;

        return response()->json([
            'success' => true,
            'labels' => $labels,
            'valores' => $valores,
            'idcs' => $idcs,
            'idc' => $this->calcularIdc($total, round($totalAnterior, 2) ?: null),
            'metric' => 'valor_total',
            'metric_label' => 'Valor total',
            'total' => $total,
            'media' => $media,
            'qtd_periodos' => count($valores),
            'formato' => 'moeda',
            'tipo_grafico' => 'emissao',
            'anos' => $opcoesFiltro['anos'],
            'tomadores' => $opcoesFiltro['tomadores'],
            'grupos_economicos' => $opcoesFiltro['grupos_economicos'],
        ]);
    }

    public function evolucaoGraficaMovimentacao(Request $request): JsonResponse
    {
        $registros = $this->registrosMovimentacaoConsulta();
        $opcoesFiltro = $this->opcoesFiltroEvolucaoMovimentacao($registros);
        $tipoGrafico = mb_strtolower(trim((string) $request->input('tipo_grafico', 'emissao')));
        $movimentacoes = $this->filtrarMovimentacoesEvolucao($registros, $request);

        if ($tipoGrafico === 'banco') {
            return $this->respostaGraficoPorBanco($movimentacoes, $opcoesFiltro);
        }

        $paraIdc = $this->filtrarMovimentacoesEvolucao($registros, new Request([
            'banco' => $request->input('banco', ''),
            'tipos_evento' => $request->input('tipos_evento', $request->input('tipo_evento', [])),
        ]));

        $somas = $this->somarMovimentacoesPorMes($movimentacoes);
        $somasIdc = $this->somarMovimentacoesPorMes($paraIdc);
        ksort($somas);

        $labels = [];
        $valores = [];
        $idcs = [];
        $totalAnterior = 0.0;
        if ($somas !== []) {
            $inicio = Carbon::createFromFormat('Y-m-d', array_key_first($somas) . '-01')->startOfMonth();
            $fim = Carbon::createFromFormat('Y-m-d', array_key_last($somas) . '-01')->startOfMonth();
            $cursor = $inicio->copy();
            while ($cursor->lte($fim)) {
                $chave = $cursor->format('Y-m');
                $chaveAnterior = $cursor->copy()->subYear()->format('Y-m');
                $valorAtual = round((float) ($somas[$chave] ?? 0), 2);
                $valorAnterior = isset($somasIdc[$chaveAnterior])
                    ? round((float) $somasIdc[$chaveAnterior], 2)
                    : null;
                $labels[] = $this->rotuloMesAno($cursor);
                $valores[] = $valorAtual;
                $idcs[] = $this->calcularIdc($valorAtual, $valorAnterior);
                $totalAnterior += (float) ($somasIdc[$chaveAnterior] ?? 0);
                $cursor->addMonth();
            }
        }

        $total = round(array_sum($valores), 2);
        $media = count($valores) ? round($total / count($valores), 2) : 0.0;

        return response()->json([
            'success' => true,
            'labels' => $labels,
            'valores' => $valores,
            'idcs' => $idcs,
            'idc' => $this->calcularIdc($total, round($totalAnterior, 2) ?: null),
            'metric' => 'valor_total',
            'metric_label' => 'Saldo (crédito − débito)',
            'total' => $total,
            'media' => $media,
            'qtd_periodos' => count($valores),
            'formato' => 'moeda',
            'tipo_grafico' => 'emissao',
            'anos' => $opcoesFiltro['anos'],
            'bancos' => $opcoesFiltro['bancos'],
            'tipos_evento' => $opcoesFiltro['tipos_evento'],
        ]);
    }

    private function queryNotasConsulta()
    {
        return TransportadoraNotaFiscalHistorico::query();
    }

    /**
     * @param  Collection<int, TransportadoraNotaFiscalHistorico>  $notas
     * @return array{anos: array<int, int>, tomadores: array<int, string>, grupos_economicos: array<int, string>}
     */
    private function opcoesFiltroEvolucao(Collection $notas): array
    {
        $tomadores = $notas
            ->pluck('nome_tomador')
            ->map(fn ($nome) => trim((string) $nome))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $anos = [];
        foreach ($notas as $nota) {
            $data = $this->parsearDataEmissao($nota->data_emissao);
            if ($data === null) {
                continue;
            }
            $anos[(int) $data->year] = true;
        }
        $anos = array_keys($anos);
        rsort($anos);

        $gruposNotas = $notas
            ->pluck('grupo_economico')
            ->map(fn ($grupo) => trim((string) $grupo))
            ->filter()
            ->all();

        $grupos = collect(array_merge($gruposNotas, $this->opcoesGrupoEconomicoTomador()))
            ->map(fn ($grupo) => trim((string) $grupo))
            ->filter()
            ->unique(fn ($grupo) => mb_strtoupper($grupo))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return [
            'anos' => $anos,
            'tomadores' => $tomadores,
            'grupos_economicos' => $grupos,
        ];
    }

    /**
     * @param  Collection<int, TransportadoraNotaFiscalHistorico>  $notas
     * @return Collection<int, TransportadoraNotaFiscalHistorico>
     */
    private function filtrarNotasEvolucao(Collection $notas, Request $request): Collection
    {
        $ano = trim((string) $request->input('ano', ''));
        $periodoInicio = $this->parsearFiltroData($request->input('periodo_inicio'));
        $periodoFim = $this->parsearFiltroData($request->input('periodo_fim'));
        $dataEmissao = $this->parsearFiltroData($request->input('data_emissao'));
        $tomador = trim((string) $request->input('tomador', ''));
        $grupos = $this->gruposEconomicosDoFiltro($request);
        $gruposChave = array_map(fn ($grupo) => mb_strtoupper($grupo), $grupos);

        return $notas->filter(function ($nota) use ($ano, $periodoInicio, $periodoFim, $dataEmissao, $tomador, $gruposChave) {
            if ($tomador !== '' && trim((string) $nota->nome_tomador) !== $tomador) {
                return false;
            }
            if ($gruposChave !== []) {
                $grupoNota = mb_strtoupper(trim((string) ($nota->grupo_economico ?? '')));
                if ($grupoNota === '' || !in_array($grupoNota, $gruposChave, true)) {
                    return false;
                }
            }

            $temFiltroData = $ano !== '' || $periodoInicio !== null || $periodoFim !== null || $dataEmissao !== null;
            $data = $this->parsearDataEmissao($nota->data_emissao);
            if ($data === null) {
                return !$temFiltroData;
            }

            $data = $data->copy()->startOfDay();
            if ($ano !== '' && (int) $data->year !== (int) $ano) {
                return false;
            }
            if ($periodoInicio && $data->lt($periodoInicio->copy()->startOfDay())) {
                return false;
            }
            if ($periodoFim && $data->gt($periodoFim->copy()->endOfDay())) {
                return false;
            }
            if ($dataEmissao && !$data->isSameDay($dataEmissao)) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * @return array<int, string>
     */
    private function gruposEconomicosDoFiltro(Request $request): array
    {
        $bruto = $request->input('grupos_economicos', $request->input('grupo_economico', []));
        if (!is_array($bruto)) {
            $bruto = trim((string) $bruto) === '' ? [] : [$bruto];
        }

        $vistos = [];
        $lista = [];
        foreach ($bruto as $grupo) {
            $texto = trim((string) $grupo);
            if ($texto === '') {
                continue;
            }
            $chave = mb_strtoupper($texto);
            if (isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $lista[] = $texto;
        }

        return $lista;
    }

    /**
     * @param  Collection<int, TransportadoraNotaFiscalHistorico>  $notas
     * @return array<string, float>
     */
    private function somarNotasPorMes(Collection $notas): array
    {
        $somas = [];
        foreach ($notas as $nota) {
            $data = $this->parsearDataEmissao($nota->data_emissao);
            if ($data === null) {
                continue;
            }
            $chave = $data->format('Y-m');
            if (!isset($somas[$chave])) {
                $somas[$chave] = 0.0;
            }
            $somas[$chave] += $this->parsearValorNfse($nota->valor_total_nfse);
        }

        return $somas;
    }

    private function tipoGraficoEvolucao(Request $request): string
    {
        $tipo = mb_strtolower(trim((string) $request->input('tipo_grafico', 'emissao')));

        return $tipo === 'tomador' ? 'tomador' : 'emissao';
    }

    /**
     * @param  Collection<int, TransportadoraNotaFiscalHistorico>  $notas
     * @param  array{anos: array<int, int>, tomadores: array<int, string>, grupos_economicos: array<int, string>}  $opcoesFiltro
     */
    private function respostaGraficoPorTomador(Collection $notas, array $opcoesFiltro): JsonResponse
    {
        $porTomador = [];
        foreach ($notas as $nota) {
            $chave = $this->chaveAgrupamentoTomador($nota);
            $nome = trim((string) $nota->nome_tomador);
            $documento = trim((string) $nota->numero_documento_tomador);
            $rotulo = $nome !== '' ? $nome : ($documento !== '' ? $documento : 'Sem tomador');
            if (!isset($porTomador[$chave])) {
                $porTomador[$chave] = [
                    'nome' => $rotulo,
                    'valor' => 0.0,
                ];
            } elseif ($nome !== '' && $porTomador[$chave]['nome'] === 'Sem tomador') {
                $porTomador[$chave]['nome'] = $nome;
            }
            $porTomador[$chave]['valor'] += $this->parsearValorNfse($nota->valor_total_nfse);
        }

        $lista = array_values($porTomador);
        usort($lista, function ($a, $b) {
            $cmp = $b['valor'] <=> $a['valor'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcasecmp((string) $a['nome'], (string) $b['nome']);
        });

        $total = round(array_sum(array_column($lista, 'valor')), 2);
        $labels = [];
        $valores = [];
        $participacoes = [];
        foreach ($lista as $item) {
            $valor = round((float) $item['valor'], 2);
            $labels[] = $item['nome'];
            $valores[] = $valor;
            $participacoes[] = $total > 0.00001 ? round(($valor / $total) * 100, 2) : 0.0;
        }

        $qtd = count($valores);
        $media = $qtd ? round($total / $qtd, 2) : 0.0;

        return response()->json([
            'success' => true,
            'labels' => $labels,
            'valores' => $valores,
            'participacoes' => $participacoes,
            'idcs' => [],
            'idc' => null,
            'metric' => 'valor_total',
            'metric_label' => 'Valor total',
            'total' => $total,
            'media' => $media,
            'qtd_periodos' => $qtd,
            'formato' => 'moeda',
            'tipo_grafico' => 'tomador',
            'anos' => $opcoesFiltro['anos'],
            'tomadores' => $opcoesFiltro['tomadores'],
            'grupos_economicos' => $opcoesFiltro['grupos_economicos'],
        ]);
    }

    /**
     * @param Collection<int, object> $registros
     * @return array{anos: array<int, int>, bancos: array<int, string>, tipos_evento: array<int, string>}
     */
    private function opcoesFiltroEvolucaoMovimentacao(Collection $registros): array
    {
        $anos = [];
        $bancos = [];
        foreach ($registros as $item) {
            $data = $this->parsearDataEmissao((string) ($item->data ?? ''));
            if ($data !== null) {
                $anos[(int) $data->year] = true;
            }
            $banco = $this->rotuloBancoMovimentacao($item);
            if ($banco !== '') {
                $bancos[$banco] = $banco;
            }
        }
        $anosLista = array_keys($anos);
        rsort($anosLista);

        $bancosLista = array_values(array_unique(array_merge($this->opcoesBancoMovimentacao(), array_values($bancos))));

        return [
            'anos' => $anosLista,
            'bancos' => $bancosLista,
            'tipos_evento' => $this->opcoesTipoEventoMovimentacao(),
        ];
    }

    /**
     * @param Collection<int, object> $registros
     * @return Collection<int, object>
     */
    private function filtrarMovimentacoesEvolucao(Collection $registros, Request $request): Collection
    {
        $ano = trim((string) $request->input('ano', ''));
        $periodoInicio = $this->parsearFiltroData($request->input('periodo_inicio'));
        $periodoFim = $this->parsearFiltroData($request->input('periodo_fim'));
        $dataMov = $this->parsearFiltroData($request->input('data', $request->input('data_emissao')));
        $bancoInput = trim((string) $request->input('banco', ''));
        $tiposFiltro = $this->normalizarFiltroTiposEvento($request->input('tipos_evento', $request->input('tipo_evento')));

        return $registros->filter(function ($item) use ($ano, $periodoInicio, $periodoFim, $dataMov, $bancoInput, $tiposFiltro) {
            if ($bancoInput !== '') {
                $rotuloItem = $this->rotuloBancoMovimentacao($item);
                $rotuloFiltro = $this->normalizarBancoMovimentacao($bancoInput) ?: $bancoInput;
                if (mb_strtoupper($rotuloItem) !== mb_strtoupper($rotuloFiltro)) {
                    return false;
                }
            }
            if (!$this->tipoMovimentacaoCorresponde($item, $tiposFiltro)) {
                return false;
            }

            $temFiltroData = $ano !== '' || $periodoInicio !== null || $periodoFim !== null || $dataMov !== null;
            $data = $this->parsearDataEmissao((string) ($item->data ?? ''));
            if ($data === null) {
                return !$temFiltroData;
            }

            $data = $data->copy()->startOfDay();
            if ($ano !== '' && (int) $data->year !== (int) $ano) {
                return false;
            }
            if ($periodoInicio && $data->lt($periodoInicio->copy()->startOfDay())) {
                return false;
            }
            if ($periodoFim && $data->gt($periodoFim->copy()->endOfDay())) {
                return false;
            }
            if ($dataMov && !$data->isSameDay($dataMov)) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * @param Collection<int, object> $registros
     * @return array<string, float>
     */
    private function somarMovimentacoesPorMes(Collection $registros): array
    {
        $somas = [];
        foreach ($registros as $item) {
            $data = $this->parsearDataEmissao((string) ($item->data ?? ''));
            if ($data === null) {
                continue;
            }
            $chave = $data->format('Y-m');
            if (!isset($somas[$chave])) {
                $somas[$chave] = 0.0;
            }
            $somas[$chave] += $this->valorMovimentacaoParaTotal($item);
        }

        return $somas;
    }

    /**
     * @param Collection<int, object> $registros
     * @param array{anos: array<int, int>, bancos: array<int, string>, tipos_evento: array<int, string>} $opcoesFiltro
     */
    private function respostaGraficoPorBanco(Collection $registros, array $opcoesFiltro): JsonResponse
    {
        $porBanco = [];
        foreach ($registros as $item) {
            $rotulo = $this->rotuloBancoMovimentacao($item);
            if (!isset($porBanco[$rotulo])) {
                $porBanco[$rotulo] = 0.0;
            }
            $porBanco[$rotulo] += $this->valorMovimentacaoParaTotal($item);
        }

        $lista = [];
        foreach ($porBanco as $nome => $valor) {
            $lista[] = ['nome' => $nome, 'valor' => (float) $valor];
        }
        usort($lista, function ($a, $b) {
            $cmp = $b['valor'] <=> $a['valor'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcasecmp((string) $a['nome'], (string) $b['nome']);
        });

        $total = round(array_sum(array_column($lista, 'valor')), 2);
        $labels = [];
        $valores = [];
        $participacoes = [];
        foreach ($lista as $item) {
            $valor = round((float) $item['valor'], 2);
            $labels[] = $item['nome'];
            $valores[] = $valor;
            $participacoes[] = abs($total) > 0.00001 ? round(($valor / $total) * 100, 2) : 0.0;
        }

        $qtd = count($valores);
        $media = $qtd ? round($total / $qtd, 2) : 0.0;

        return response()->json([
            'success' => true,
            'labels' => $labels,
            'valores' => $valores,
            'participacoes' => $participacoes,
            'idcs' => [],
            'idc' => null,
            'metric' => 'valor_total',
            'metric_label' => 'Saldo (crédito − débito)',
            'total' => $total,
            'media' => $media,
            'qtd_periodos' => $qtd,
            'formato' => 'moeda',
            'tipo_grafico' => 'banco',
            'anos' => $opcoesFiltro['anos'],
            'bancos' => $opcoesFiltro['bancos'],
            'tipos_evento' => $opcoesFiltro['tipos_evento'],
        ]);
    }

    private function rotuloBancoMovimentacao(object $item): string
    {
        $normalizado = $this->normalizarBancoMovimentacao((string) ($item->banco ?? ''));
        if ($normalizado) {
            return $normalizado;
        }
        $texto = mb_strtoupper(trim((string) ($item->banco ?? '')));

        return $texto !== '' ? $texto : 'Sem banco';
    }

    private function parsearFiltroData(mixed $valor): ?Carbon
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        try {
            $data = Carbon::createFromFormat('Y-m-d', $valor);
            return $data ? $data->startOfDay() : null;
        } catch (\Throwable $e) {
            $data = $this->parsearDataEmissao($valor);
            return $data ? $data->copy()->startOfDay() : null;
        }
    }

    /**
     * @return array<int, string>
     */
    private function normalizarFiltroTiposEvento(mixed $valor): array
    {
        if (is_array($valor)) {
            $lista = $valor;
        } else {
            $texto = trim((string) $valor);
            if ($texto === '') {
                return [];
            }
            $lista = preg_split('/[;,]/', $texto) ?: [$texto];
        }

        $tipos = [];
        foreach ($lista as $item) {
            $tipo = trim((string) $item);
            if ($tipo === '' || strcasecmp($tipo, 'todos') === 0) {
                continue;
            }
            $tipos[] = $tipo;
        }

        return array_values(array_unique($tipos));
    }

    private function movimentacaoPassaFiltrosTexto(
        object $item,
        string $descricaoFiltro,
        array $tiposFiltro,
        string $valorFiltro,
        ?int $cc1Filtro = null,
        ?int $cc2Filtro = null,
        ?int $cc3Filtro = null
    ): bool {
        return $this->descricaoMovimentacaoCorresponde($item, $descricaoFiltro)
            && $this->tipoMovimentacaoCorresponde($item, $tiposFiltro)
            && $this->valorMovimentacaoCorresponde($item, $valorFiltro)
            && $this->ccMovimentacaoCorresponde($item, $cc1Filtro, $cc2Filtro, $cc3Filtro);
    }

    private function ccMovimentacaoCorresponde(object $item, ?int $cc1, ?int $cc2, ?int $cc3): bool
    {
        if ($cc1 && (int) ($item->cc1 ?? 0) !== $cc1) {
            return false;
        }
        if ($cc2 && (int) ($item->cc2 ?? 0) !== $cc2) {
            return false;
        }
        if ($cc3 && (int) ($item->cc3 ?? 0) !== $cc3) {
            return false;
        }

        return true;
    }

    private function descricaoMovimentacaoCorresponde(object $item, string $filtro): bool
    {
        $filtro = trim($filtro);
        if ($filtro === '') {
            return true;
        }

        return mb_stripos((string) ($item->descricao ?? ''), $filtro) !== false;
    }

    /**
     * @param array<int, string> $filtros
     */
    private function tipoMovimentacaoCorresponde(object $item, array $filtros): bool
    {
        if ($filtros === []) {
            return true;
        }

        $tipoItem = trim((string) ($item->tipo_evento ?? ''));
        $tipoItemNorm = $this->normalizarTipoEventoMovimentacao($tipoItem);
        foreach ($filtros as $filtro) {
            $filtro = trim((string) $filtro);
            if ($filtro === '') {
                continue;
            }
            if (mb_strtolower($tipoItem) === mb_strtolower($filtro)) {
                return true;
            }
            if ($tipoItemNorm === $this->normalizarTipoEventoMovimentacao($filtro)) {
                return true;
            }
        }

        return false;
    }

    private function valorMovimentacaoCorresponde(object $item, string $filtro): bool
    {
        $filtro = trim($filtro);
        if ($filtro === '') {
            return true;
        }

        $valorItem = $this->converterValorMovimentacaoHistorico($item->valor);
        $valorFiltro = $this->converterValorMovimentacaoHistorico($filtro);
        if ($valorItem !== null && $valorFiltro !== null) {
            return abs($valorItem - $valorFiltro) < 0.005
                || abs(abs($valorItem) - abs($valorFiltro)) < 0.005;
        }

        return mb_stripos((string) ($item->valor ?? ''), $filtro) !== false;
    }

    private function dataMovimentacaoNoPeriodoConsulta(
        Carbon $data,
        int $ano,
        int $mes,
        ?Carbon $periodoInicio,
        ?Carbon $periodoFim,
        bool $usaPeriodoLivre
    ): bool {
        $dia = $data->copy()->startOfDay();
        if ($usaPeriodoLivre) {
            if ($periodoInicio && $dia->lt($periodoInicio->copy()->startOfDay())) {
                return false;
            }
            if ($periodoFim && $dia->gt($periodoFim->copy()->endOfDay())) {
                return false;
            }

            return true;
        }

        return (int) $data->year === $ano && (int) $data->month === $mes;
    }

    private function parsearDataEmissao(mixed $data): ?Carbon
    {
        $data = trim((string) $data);
        if ($data === '') {
            return null;
        }
        $data = preg_replace('/\.\d+$/', '', $data) ?? $data;

        foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $formato) {
            try {
                $parsed = Carbon::createFromFormat('!' . $formato, $data);
                if ($parsed instanceof Carbon) {
                    return $parsed;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        try {
            return Carbon::parse($data);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function formatarDataEmissaoLista(mixed $data): string
    {
        $parsed = $this->parsearDataEmissao($data);
        if ($parsed === null) {
            $texto = trim((string) $data);
            if (preg_match('/^(\d{2}\/\d{2}\/\d{4})/', $texto, $m)) {
                return $m[1];
            }
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $texto, $m)) {
                return $m[3] . '/' . $m[2] . '/' . $m[1];
            }

            return $texto;
        }

        return $parsed->format('d/m/Y');
    }

    private function compararDataEmissaoOrdenacao(mixed $a, mixed $b): int
    {
        $dataA = $this->parsearDataEmissao($a);
        $dataB = $this->parsearDataEmissao($b);
        if ($dataA && $dataB) {
            return $dataA->timestamp <=> $dataB->timestamp;
        }
        if ($dataA) {
            return -1;
        }
        if ($dataB) {
            return 1;
        }

        return strcasecmp(trim((string) $a), trim((string) $b));
    }

    private function parsearValorNfse(mixed $valor): float
    {
        if (is_int($valor) || is_float($valor)) {
            return round((float) $valor, 2);
        }

        $valor = trim((string) $valor);
        $valor = preg_replace('/[^\d,.\-]/', '', $valor) ?? '';
        if ($valor === '' || $valor === '-' || $valor === '.' || $valor === ',') {
            return 0.0;
        }

        if (str_contains($valor, ',') && str_contains($valor, '.')) {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        } elseif (str_contains($valor, ',')) {
            $valor = str_replace(',', '.', $valor);
        }

        return round((float) $valor, 2);
    }

    private function rotuloMesAno(Carbon $data): string
    {
        $meses = [
            1 => 'jan', 2 => 'fev', 3 => 'mar', 4 => 'abr',
            5 => 'mai', 6 => 'jun', 7 => 'jul', 8 => 'ago',
            9 => 'set', 10 => 'out', 11 => 'nov', 12 => 'dez',
        ];

        return ($meses[(int) $data->month] ?? $data->format('m')) . '/' . $data->format('Y');
    }

    /**
     * @return array<int, array{ano: int, valor: float, idc: float|null, meses: array<int, array{ano: int, mes: int, rotulo: string, valor: float, idc: float|null}>}>
     */
    private function consultaNotasAgrupadas(): array
    {
        $notas = $this->queryNotasConsulta()
            ->select(['data_emissao', 'valor_total_nfse', 'desconto_avarias', 'desconto_compras'])
            ->get();

        $porMes = [];
        foreach ($notas as $nota) {
            $data = $this->parsearDataEmissao($nota->data_emissao);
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
                ];
            }
            $porMes[$chave]['valor'] += $this->parsearValorNfse($nota->valor_total_nfse);
        }

        $porAno = [];
        foreach ($porMes as $item) {
            $ano = $item['ano'];
            if (!isset($porAno[$ano])) {
                $porAno[$ano] = [
                    'ano' => $ano,
                    'valor' => 0.0,
                    'meses' => [],
                ];
            }
            $item['valor'] = round((float) $item['valor'], 2);
            $porAno[$ano]['valor'] += $item['valor'];
            $porAno[$ano]['meses'][] = $item;
        }

        foreach ($porAno as $ano => &$grupo) {
            $grupo['valor'] = round((float) $grupo['valor'], 2);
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
     * @return array<int, array{data_emissao_iso: string, nome_tomador: string, grupo_economico: string, valor: float, desconto_avarias: float, desconto_compras: float}>
     */
    private function consultaNotasLinhasTotais(): array
    {
        $linhas = [];

        foreach ($this->queryNotasConsulta()->get(['data_emissao', 'nome_tomador', 'grupo_economico', 'valor_total_nfse', 'desconto_avarias', 'desconto_compras']) as $nota) {
            $data = $this->parsearDataEmissao($nota->data_emissao);
            $grupo = trim((string) ($nota->grupo_economico ?? ''));
            $linhas[] = [
                'data_emissao_iso' => $data ? $data->format('Y-m-d') : '',
                'nome_tomador' => trim((string) ($nota->nome_tomador ?? '')),
                'grupo_economico' => $grupo !== '' ? $grupo : 'Sem grupo',
                'valor' => round($this->parsearValorNfse($nota->valor_total_nfse), 2),
                'desconto_avarias' => round($this->parsearValorNfse($nota->desconto_avarias), 2),
                'desconto_compras' => round($this->parsearValorNfse($nota->desconto_compras), 2),
            ];
        }

        return $linhas;
    }

    private function numeroCampoManifesto(mixed $valor): float
    {
        if (is_int($valor) || is_float($valor)) {
            return (float) $valor;
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return 0.0;
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }

        return is_numeric($texto) ? (float) $texto : 0.0;
    }

    private function dataManifesto(TransportadoraManifesto $item): ?Carbon
    {
        $chegada = $item->data_chegada ?? null;
        if ($chegada instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($chegada));
        }
        $texto = trim((string) ($chegada ?? ''));
        if ($texto === '') {
            $texto = trim((string) ($item->data ?? ''));
        }

        return $this->parsearDataEmissao($texto);
    }

    /**
     * @return array{id: int, data: string, data_chegada: string, empresa: string, frete: string, vlr: float, servico: string, vol: string, vlr_2: float, nota: string, nota_2: string, cf: string}
     */
    private function serializarManifesto(TransportadoraManifesto $item): array
    {
        $data = $this->dataManifesto($item);

        return [
            'id' => $item->id,
            'data' => $data ? $data->format('d/m/Y') : '',
            'data_chegada' => $data ? $data->format('d/m/Y') : '',
            'data_chegada_iso' => $data ? $data->format('Y-m-d') : '',
            'empresa' => (string) ($item->empresa ?? ''),
            'conhec' => (string) ($item->conhec ?? ''),
            'orig' => (string) ($item->orig ?? ''),
            'remetente' => (string) ($item->remetente ?? ''),
            'destinatario' => (string) ($item->destinatario ?? ''),
            'destino' => DestinoManifestoRte::formatar((string) ($item->destino ?? '')),
            'cubag' => (string) ($item->cubag ?? ''),
            'frete' => (string) ($item->frete ?? ''),
            'vlr' => round((float) ($item->vlr ?? 0), 2),
            'comissao' => round((float) ($item->comissao ?? 0), 2),
            'servico' => (string) ($item->servico ?? ''),
            'vol' => (string) ($item->vol ?? ''),
            'vlr_2' => round((float) ($item->vlr_2 ?? 0), 2),
            'nota' => (string) ($item->nota ?? ''),
            'nota_2' => (string) ($item->nota_2 ?? ''),
            'cf' => (string) ($item->cf ?? ''),
        ];
    }

    /**
     * @return array<int, array{ano: int, valor: float, idc: float|null, meses: array<int, array{ano: int, mes: int, rotulo: string, valor: float, idc: float|null}>}>
     */
    private function consultaManifestosAgrupados(): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_historico')) {
            return [];
        }

        $porMes = [];
        foreach (TransportadoraManifestoHistorico::query()->orderBy('id')->get() as $item) {
            $data = $this->dataManifestoHistorico($item);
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
                    'vol' => 0.0,
                    'comissao' => 0.0,
                    'qtd' => 0,
                ];
            }
            $porMes[$chave]['valor'] += (float) ($item->valor_frete ?? 0);
            $porMes[$chave]['vol'] += $this->numeroCampoManifesto($item->volume ?? null);
            $porMes[$chave]['qtd']++;
        }

        $porAno = [];
        foreach ($porMes as $item) {
            $ano = $item['ano'];
            if (!isset($porAno[$ano])) {
                $porAno[$ano] = [
                    'ano' => $ano,
                    'valor' => 0.0,
                    'vol' => 0.0,
                    'comissao' => 0.0,
                    'qtd' => 0,
                    'meses' => [],
                ];
            }
            $item['valor'] = round((float) $item['valor'], 2);
            $item['vol'] = round((float) $item['vol'], 2);
            $item['comissao'] = round((float) $item['comissao'], 2);
            $porAno[$ano]['valor'] += $item['valor'];
            $porAno[$ano]['vol'] += $item['vol'];
            $porAno[$ano]['comissao'] += $item['comissao'];
            $porAno[$ano]['qtd'] += (int) $item['qtd'];
            $porAno[$ano]['meses'][] = $item;
        }

        foreach ($porAno as $ano => &$grupo) {
            $grupo['valor'] = round((float) $grupo['valor'], 2);
            $grupo['vol'] = round((float) $grupo['vol'], 2);
            $grupo['comissao'] = round((float) $grupo['comissao'], 2);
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
     * @return array<int, array{destino: string, cubag: float, vlr: float, vol: float}>
     */
    private function consultaManifestosLinhasTotais(): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transportadora_manifesto_historico')) {
            return [];
        }

        $linhas = [];
        foreach (TransportadoraManifestoHistorico::query()->orderBy('data_chegada')->orderBy('id')->get() as $item) {
            $linhas[] = $this->serializarManifestoHistorico($item);
        }

        return $linhas;
    }

    private function dataManifestoHistorico(TransportadoraManifestoHistorico $item): ?Carbon
    {
        $chegada = $item->data_chegada ?? null;
        if ($chegada instanceof Carbon) {
            return $chegada->copy();
        }
        if ($chegada instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($chegada));
        }
        $texto = trim((string) $chegada);
        if ($texto === '') {
            return null;
        }

        return $this->parsearDataEmissao($texto);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarManifestoHistorico(TransportadoraManifestoHistorico $item): array
    {
        $data = $this->dataManifestoHistorico($item);
        $destinoBruto = trim((string) ($item->destino ?? ''));
        $destino = $destinoBruto === '' ? '' : DestinoManifestoRte::formatar($destinoBruto);
        if ($destino === 'Sem destino') {
            $destino = $destinoBruto;
        }

        return [
            'id' => $item->id,
            'data_chegada' => $data ? $data->format('d/m/Y') : '',
            'data_chegada_iso' => $data ? $data->format('Y-m-d') : '',
            'empresa' => (string) ($item->empresa ?? ''),
            'remetente' => (string) ($item->remetente ?? ''),
            'destinatario' => (string) ($item->destinatario ?? ''),
            'destino' => $destino,
            'nota' => (string) ($item->nota_fiscal ?? ''),
            'nota_fiscal' => (string) ($item->nota_fiscal ?? ''),
            'numero_ctrc' => (string) ($item->numero_ctrc ?? ''),
            'nr_ctrc' => (string) ($item->numero_ctrc ?? ''),
            'peso' => $item->peso === null ? null : round((float) $item->peso, 2),
            'vol' => (string) ($item->volume ?? ''),
            'volume' => (string) ($item->volume ?? ''),
            'vlr' => round((float) ($item->valor_frete ?? 0), 2),
            'valor_frete' => round((float) ($item->valor_frete ?? 0), 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarManifestoRte(TransportadoraManifestoRte $item): array
    {
        $entrega = (string) ($item->entrega ?? '');
        $destino = DestinoManifestoRte::formatar($entrega);
        $data = $this->dataManifestoRte($item);

        return [
            'id' => $item->id,
            'data_chegada' => $data ? $data->format('d/m/Y') : '',
            'data_chegada_iso' => $data ? $data->format('Y-m-d') : '',
            'empresa' => (string) ($item->empresa ?? ''),
            'numero_documento_tomador' => (string) ($item->numero_documento_tomador ?? ''),
            'nr_ctrc' => (string) ($item->nr_ctrc ?? ''),
            'nota' => (string) ($item->nota ?? ''),
            'tipo' => (string) ($item->tipo ?? ''),
            'vol' => (string) ($item->vol ?? ''),
            'remetente' => (string) ($item->remetente ?? ''),
            'coleta' => (string) ($item->coleta ?? ''),
            'destinatario' => (string) ($item->destinatario ?? ''),
            'entrega' => $entrega,
            'destino' => $destino,
            'peso' => round((float) ($item->peso ?? 0), 2),
            'valor_ctrc' => round((float) ($item->valor_ctrc ?? 0), 2),
        ];
    }

    private function dataManifestoRte(TransportadoraManifestoRte $item): ?Carbon
    {
        $chegada = $item->data_chegada ?? null;
        if ($chegada instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($chegada));
        }
        $texto = trim((string) ($chegada ?? ''));
        if ($texto === '') {
            return null;
        }

        return $this->parsearDataEmissao($texto);
    }

    /**
     * @return \Illuminate\Support\Collection<int, TransportadoraMovimentacaoHistorico>
     */
    private function registrosMovimentacaoConsulta(): Collection
    {
        $lista = collect();

        if (\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao_historico')) {
            foreach (TransportadoraMovimentacaoHistorico::query()->orderBy('id')->get() as $item) {
                $item->origem_consulta = 'historico';
                $lista->push($item);
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao')) {
            foreach (TransportadoraMovimentacao::query()->orderBy('id')->get() as $item) {
                $item->origem_consulta = 'movimentacao';
                $lista->push($item);
            }
        }

        return $lista;
    }

    /**
     * @return array<int, array{ano: int, valor: float, idc: float|null, meses: array<int, array{ano: int, mes: int, rotulo: string, valor: float, idc: float|null}>}>
     */
    private function consultaMovimentacoesAgrupadas(): array
    {
        $porMes = [];
        foreach ($this->registrosMovimentacaoConsulta() as $item) {
            $data = $this->parsearDataEmissao((string) ($item->data ?? ''));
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
                ];
            }
            $porMes[$chave]['valor'] += $this->valorMovimentacaoParaTotal($item);
        }

        $porAno = [];
        foreach ($porMes as $item) {
            $ano = $item['ano'];
            if (!isset($porAno[$ano])) {
                $porAno[$ano] = [
                    'ano' => $ano,
                    'valor' => 0.0,
                    'meses' => [],
                ];
            }
            $item['valor'] = round((float) $item['valor'], 2);
            $porAno[$ano]['valor'] += $item['valor'];
            $porAno[$ano]['meses'][] = $item;
        }

        foreach ($porAno as $ano => &$grupo) {
            $grupo['valor'] = round((float) $grupo['valor'], 2);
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

    private function valorMovimentacaoParaTotal(object $item): float
    {
        $tipo = $this->normalizarTipoEventoMovimentacao((string) ($item->tipo_evento ?? ''));
        $valor = abs((float) ($this->converterValorMovimentacaoHistorico($item->valor) ?? 0));
        if ($tipo === 'credito') {
            return $valor;
        }
        if ($tipo === 'debito') {
            return -$valor;
        }

        return 0.0;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarMovimentacaoHistorico(object $item): array
    {
        $mapa = $this->mapaNomesCcTransportes();
        $cc1 = $item->cc1 ? (int) $item->cc1 : null;
        $cc2 = $item->cc2 ? (int) $item->cc2 : null;
        $cc3 = $item->cc3 ? (int) $item->cc3 : null;

        return [
            'id' => $item->id,
            'origem' => (string) ($item->origem_consulta ?? 'historico'),
            'data' => $item->data,
            'descricao' => $item->descricao,
            'tipo_evento' => $item->tipo_evento,
            'banco' => $this->normalizarBancoMovimentacao((string) ($item->banco ?? '')),
            'valor' => $this->converterValorMovimentacaoHistorico($item->valor),
            'cc1' => $cc1,
            'cc2' => $cc2,
            'cc3' => $cc3,
            'cc1_nome' => $cc1 ? (string) ($mapa[$cc1] ?? '') : '',
            'cc2_nome' => $cc2 ? (string) ($mapa[$cc2] ?? '') : '',
            'cc3_nome' => $cc3 ? (string) ($mapa[$cc3] ?? '') : '',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapaNomesCcTransportes(): array
    {
        if (is_array($this->mapaNomesCcTransportesCache)) {
            return $this->mapaNomesCcTransportesCache;
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('transporte_cc')) {
            $this->mapaNomesCcTransportesCache = [];
            return $this->mapaNomesCcTransportesCache;
        }

        $this->mapaNomesCcTransportesCache = TransporteCc::query()
            ->orderBy('id')
            ->pluck('nome_cc', 'id')
            ->map(fn ($nome) => (string) $nome)
            ->all();

        return $this->mapaNomesCcTransportesCache;
    }

    /**
     * @return array<int, string>
     */
    private function opcoesTipoEventoMovimentacao(): array
    {
        $padrao = ['Credito', 'Debito', 'Lanc futuro', 'Saldo Bloq', 'Saldo do dia'];
        $existentes = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao_historico')
            && \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao_historico', 'tipo_evento')
        ) {
            $existentes = TransportadoraMovimentacaoHistorico::query()
                ->whereNotNull('tipo_evento')
                ->where('tipo_evento', '!=', '')
                ->orderBy('tipo_evento')
                ->pluck('tipo_evento')
                ->map(fn ($tipo) => trim((string) $tipo))
                ->filter()
                ->unique(fn ($tipo) => mb_strtolower($tipo))
                ->values()
                ->all();
        }

        $vistos = [];
        $lista = [];
        foreach (array_merge($padrao, $existentes) as $tipo) {
            $texto = trim((string) $tipo);
            if ($texto === '') {
                continue;
            }
            $chave = mb_strtolower($texto);
            if (isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $lista[] = $texto;
        }

        return $lista;
    }

    /**
     * @return array<int, string>
     */
    private function opcoesBancoMovimentacao(): array
    {
        return ['SICOB', 'ASAS', 'MEI', 'CCX FED - POUP'];
    }

    private function normalizarBancoMovimentacao(?string $banco): ?string
    {
        $banco = mb_strtoupper(trim((string) $banco));
        if ($banco === 'SICOOB') {
            $banco = 'SICOB';
        }
        if (!in_array($banco, $this->opcoesBancoMovimentacao(), true)) {
            return null;
        }

        return $banco;
    }

    private function dataMovimentacaoParaBanco(?string $data): ?string
    {
        $data = trim((string) $data);
        if ($data === '') {
            return null;
        }

        $parsed = $this->parsearFiltroData($data) ?? $this->parsearDataEmissao($data);
        if ($parsed === null) {
            return mb_substr($data, 0, 255);
        }

        return $parsed->format('d/m/Y');
    }

    private function localizarMovimentacaoConsulta(int $id, string $origem): ?object
    {
        if ($origem === 'movimentacao') {
            $item = TransportadoraMovimentacao::query()->find($id);
            if ($item !== null) {
                $item->origem_consulta = 'movimentacao';
            }

            return $item;
        }

        $item = TransportadoraMovimentacaoHistorico::query()->find($id);
        if ($item !== null) {
            $item->origem_consulta = 'historico';
        }

        return $item;
    }

    private function persistirValorMovimentacao(object $item, float $valor): void
    {
        if (($item->origem_consulta ?? 'historico') === 'movimentacao') {
            $item->valor = number_format($valor, 2, ',', '.');
            return;
        }

        $item->valor = $valor;
    }

    public function salvarCentroCustoTransportes(Request $request): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transporte_cc')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de centros de custo ainda não existe. Execute as migrations.',
            ], 422);
        }

        $validado = $request->validate([
            'id' => 'nullable|integer',
            'nome_cc' => 'required|string|max:255',
            'nivel' => 'required|integer|in:1,2,3',
            'id_pai' => 'nullable|integer',
        ]);

        $id = $this->normalizarIdCcMovimentacao($validado['id'] ?? null);
        $nivel = (int) $validado['nivel'];
        $idPai = $this->normalizarIdCcMovimentacao($validado['id_pai'] ?? null);
        $nome = trim((string) $validado['nome_cc']);

        $itemExistente = null;
        if ($id) {
            $itemExistente = TransporteCc::query()->find($id);
            if (!$itemExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Centro de custo não encontrado.',
                ], 404);
            }
            $nivel = (int) ($itemExistente->nivel ?: $nivel);
            $idPai = $itemExistente->id_pai ? (int) $itemExistente->id_pai : null;
        }

        if ($nivel === 1) {
            $idPai = null;
        } else {
            if (!$idPai) {
                return response()->json([
                    'success' => false,
                    'message' => $nivel === 2 ? 'Selecione o CC1 antes de cadastrar o CC2.' : 'Selecione o CC2 antes de cadastrar o CC3.',
                ], 422);
            }
            $pai = TransporteCc::query()->find($idPai);
            if (!$pai || (int) $pai->nivel !== ($nivel - 1)) {
                return response()->json([
                    'success' => false,
                    'message' => 'O centro de custo superior informado não é válido para este nível.',
                ], 422);
            }
        }

        $existe = TransporteCc::query()
            ->where('nivel', $nivel)
            ->whereRaw('LOWER(nome_cc) = ?', [mb_strtolower($nome)])
            ->when($idPai, fn ($query) => $query->where('id_pai', $idPai), fn ($query) => $query->whereNull('id_pai'))
            ->when($id, fn ($query) => $query->where('id', '!=', $id))
            ->exists();
        if ($existe) {
            return response()->json([
                'success' => false,
                'message' => 'Já existe um centro de custo com este nome neste nível.',
            ], 422);
        }

        if ($itemExistente) {
            $itemExistente->nome_cc = $nome;
            $itemExistente->save();
            $item = $itemExistente;
        } else {
            $item = TransporteCc::create([
                'nome_cc' => $nome,
                'nivel' => $nivel,
                'id_pai' => $idPai,
                'status' => true,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $itemExistente
                ? 'Centro de custo atualizado com sucesso.'
                : 'Centro de custo cadastrado com sucesso.',
            'dados' => $this->serializarCentroCustoTransportes($item),
        ]);
    }

    public function buscarCentroCustoTransportes(Request $request): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transporte_cc')) {
            return response()->json([
                'success' => true,
                'dados' => null,
                'lista' => [],
            ]);
        }

        $nivel = (int) $request->input('nivel', 1);
        if (!in_array($nivel, [1, 2, 3], true)) {
            $nivel = 1;
        }
        $idPai = $this->normalizarIdCcMovimentacao($request->input('id_pai'));
        $nome = trim((string) $request->input('nome_cc', ''));

        $query = TransporteCc::query()
            ->where('nivel', $nivel)
            ->where('status', true);
        if ($nivel === 1) {
            $query->whereNull('id_pai');
        } else {
            $query->where('id_pai', $idPai ?: 0);
        }
        if ($nome !== '') {
            $query->where('nome_cc', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $nome) . '%');
        }

        $lista = $query->orderBy('nome_cc')
            ->limit(20)
            ->get()
            ->map(fn ($item) => $this->serializarCentroCustoTransportes($item))
            ->values();

        $nomeMin = mb_strtolower($nome);
        $exato = $nomeMin === '' ? null : $lista->first(
            fn ($item) => mb_strtolower((string) ($item['nome_cc'] ?? '')) === $nomeMin
        );
        if ($exato) {
            $exato = $this->serializarCentroCustoTransportes(
                TransporteCc::query()->find($exato['id']),
                true
            );
        }

        return response()->json([
            'success' => true,
            'dados' => $exato,
            'lista' => $lista,
        ]);
    }

    public function excluirCentroCustoTransportes(int $id): JsonResponse
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transporte_cc')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de centros de custo ainda não existe. Execute as migrations.',
            ], 422);
        }

        $item = TransporteCc::query()->find($id);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Centro de custo não encontrado.',
            ], 404);
        }

        $vinculos = $this->contarVinculosCcTransportes($id);
        if (($vinculos['total'] ?? 0) > 0) {
            $partes = [];
            if (($vinculos['movimentacao'] ?? 0) > 0) {
                $partes[] = $vinculos['movimentacao'] . ' movimentação(ões) salva(s)';
            }
            if (($vinculos['previsao'] ?? 0) > 0) {
                $partes[] = $vinculos['previsao'] . ' previsão(ões) de custo';
            }
            if (($vinculos['filhos'] ?? 0) > 0) {
                $partes[] = $vinculos['filhos'] . ' centro(s) de custo subordinado(s)';
            }

            return response()->json([
                'success' => false,
                'message' => 'Não é possível excluir o centro de custo "' . $item->nome_cc . '".'
                    . "\n\nExistem " . implode(' e ', $partes) . '.'
                    . "\nRemova os vínculos antes de excluir.",
                'vinculos' => $vinculos,
            ], 422);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Centro de custo excluído com sucesso.',
        ]);
    }

    private function listarCentrosCustoTransportes()
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('transporte_cc')) {
            return collect();
        }

        $campos = ['id', 'nome_cc'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('transporte_cc', 'nivel')) {
            $campos[] = 'nivel';
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('transporte_cc', 'id_pai')) {
            $campos[] = 'id_pai';
        }

        return TransporteCc::query()
            ->where('status', true)
            ->orderBy('nome_cc')
            ->get($campos)
            ->map(function ($item) {
                return [
                    'id' => (int) $item->id,
                    'nome_cc' => $item->nome_cc,
                    'nivel' => (int) ($item->nivel ?? 1),
                    'id_pai' => $item->id_pai ? (int) $item->id_pai : null,
                ];
            })
            ->values();
    }

    private function regraCcMovimentacao(): array
    {
        $regras = ['nullable'];
        if (\Illuminate\Support\Facades\Schema::hasTable('transporte_cc')) {
            $regras[] = 'integer';
            $regras[] = 'exists:transporte_cc,id';
        }

        return $regras;
    }

    private function normalizarIdCcMovimentacao(mixed $id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }

        $valor = (int) $id;
        return $valor > 0 ? $valor : null;
    }

    private function validarHierarquiaCcMovimentacao(array $validado)
    {
        $cc1 = $this->normalizarIdCcMovimentacao($validado['cc1'] ?? null);
        $cc2 = $this->normalizarIdCcMovimentacao($validado['cc2'] ?? null);
        $cc3 = $this->normalizarIdCcMovimentacao($validado['cc3'] ?? null);

        if (!$cc1) {
            return ['cc1' => null, 'cc2' => null, 'cc3' => null];
        }

        $registro1 = TransporteCc::query()->find($cc1);
        if (!$registro1 || (int) ($registro1->nivel ?? 1) !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'O CC1 selecionado não é válido.',
            ], 422);
        }

        if ($cc2) {
            $registro2 = TransporteCc::query()->find($cc2);
            if (!$registro2 || (int) $registro2->nivel !== 2 || (int) $registro2->id_pai !== $cc1) {
                return response()->json([
                    'success' => false,
                    'message' => 'O CC2 selecionado não pertence ao CC1 informado.',
                ], 422);
            }
        } else {
            $cc3 = null;
        }

        if ($cc3) {
            if (!$cc2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selecione o CC2 antes do CC3.',
                ], 422);
            }
            $registro3 = TransporteCc::query()->find($cc3);
            if (!$registro3 || (int) $registro3->nivel !== 3 || (int) $registro3->id_pai !== $cc2) {
                return response()->json([
                    'success' => false,
                    'message' => 'O CC3 selecionado não pertence ao CC2 informado.',
                ], 422);
            }
        }

        return ['cc1' => $cc1, 'cc2' => $cc2, 'cc3' => $cc3];
    }

    private function persistirCcMovimentacao(object $item, array $ccs): void
    {
        foreach (['cc1', 'cc2', 'cc3'] as $campo) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn($item->getTable(), $campo)) {
                continue;
            }
            $item->{$campo} = $ccs[$campo] ?? null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarCentroCustoTransportes(?TransporteCc $item, bool $comVinculos = false): array
    {
        if (!$item) {
            return [];
        }

        $dados = [
            'id' => (int) $item->id,
            'nome_cc' => $item->nome_cc,
            'nivel' => (int) ($item->nivel ?? 1),
            'id_pai' => $item->id_pai ? (int) $item->id_pai : null,
            'status' => (bool) $item->status,
        ];
        if ($comVinculos) {
            $dados['vinculos'] = $this->contarVinculosCcTransportes((int) $item->id);
            $dados['qtd_vinculos'] = (int) ($dados['vinculos']['total'] ?? 0);
        }

        return $dados;
    }

    /**
     * @return array{movimentacao:int,filhos:int,total:int,detalhe_movimentacao:int,detalhe_historico:int,previsao:int}
     */
    private function contarVinculosCcTransportes(int $id): array
    {
        $movimentacao = 0;
        $historico = 0;
        $previsao = 0;
        foreach (['cc1', 'cc2', 'cc3'] as $campo) {
            if (\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao')
                && \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao', $campo)
            ) {
                $movimentacao += (int) TransportadoraMovimentacao::query()->where($campo, $id)->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('transportadora_movimentacao_historico')
                && \Illuminate\Support\Facades\Schema::hasColumn('transportadora_movimentacao_historico', $campo)
            ) {
                $historico += (int) TransportadoraMovimentacaoHistorico::query()->where($campo, $id)->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('transportadora_previsao_custo')
                && \Illuminate\Support\Facades\Schema::hasColumn('transportadora_previsao_custo', $campo)
            ) {
                $previsao += (int) TransportadoraPrevisaoCusto::query()->where($campo, $id)->count();
            }
        }

        $filhos = 0;
        if (\Illuminate\Support\Facades\Schema::hasColumn('transporte_cc', 'id_pai')) {
            $filhos = (int) TransporteCc::query()->where('id_pai', $id)->count();
        }

        return [
            'movimentacao' => $movimentacao + $historico,
            'filhos' => $filhos,
            'total' => $movimentacao + $historico + $previsao + $filhos,
            'detalhe_movimentacao' => $movimentacao,
            'detalhe_historico' => $historico,
            'previsao' => $previsao,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $dados
     */
    private function anexarCadastroNomeTomador(array &$dados): void
    {
        $mapa = [];
        foreach (TransportadoraNomeTomador::query()->orderBy('id')->get() as $item) {
            $doc = $this->somenteDigitos((string) $item->numero_documento_tomador);
            if ($doc !== '' && !isset($mapa[$doc])) {
                $mapa[$doc] = $item;
            }
        }

        foreach ($dados as &$item) {
            $doc = $this->somenteDigitos((string) ($item['numero_documento_tomador'] ?? ''));
            $cadastro = $doc !== '' ? ($mapa[$doc] ?? null) : null;
            $item['id_nome_tomador'] = $cadastro?->id;
            $item['grupo_economico'] = trim((string) ($item['grupo_economico'] ?? ''));
        }
        unset($item);
    }

    /**
     * @return array<int, string>
     */
    private function opcoesGrupoEconomicoTomador(): array
    {
        return TransportadoraNomeTomador::query()
            ->whereNotNull('grupo_economico')
            ->where('grupo_economico', '!=', '')
            ->orderBy('id')
            ->pluck('grupo_economico')
            ->map(fn ($grupo) => trim((string) $grupo))
            ->filter()
            ->unique(fn ($grupo) => mb_strtoupper($grupo))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{nome_prestador: string, numero_documento: string, numero_documento_prestador: string}>
     */
    private function opcoesPrestadorNotaFiscal(): array
    {
        $lista = [];
        $vistos = [];
        foreach (TransportadoraNomePrestador::query()->orderBy('nome_prestador')->get() as $prestador) {
            $nome = trim((string) $prestador->nome_prestador);
            $doc = trim((string) $prestador->numero_documento_prestador);
            $chave = $this->somenteDigitos($doc);
            if ($chave === '') {
                $chave = $nome !== '' ? 'nome:' . mb_strtoupper($nome) : '';
            }
            if ($chave === '' || isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $lista[] = $this->serializarOpcaoPrestador($prestador);
        }

        return $lista;
    }

    /**
     * @return array<int, array{id: int, nome_tomador: string, numero_documento_tomador: string, sigla: string, grupo_economico: string}>
     */
    private function opcoesTomadorCadastro(): array
    {
        $lista = [];
        $vistos = [];
        foreach (TransportadoraNomeTomador::query()->orderBy('nome_tomador')->get() as $tomador) {
            $nome = trim((string) $tomador->nome_tomador);
            $doc = trim((string) $tomador->numero_documento_tomador);
            $chave = $this->somenteDigitos($doc);
            if ($chave === '') {
                $chave = $nome !== '' ? 'nome:' . mb_strtoupper($nome) : '';
            }
            if ($chave === '' || isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $lista[] = $this->serializarOpcaoTomador($tomador);
        }

        return $lista;
    }

    /**
     * @return array{nome: string, documento: string}
     */
    private function resolverPrestadorPorSelecao(string $nome, string $documento): array
    {
        $nome = trim($nome);
        $documento = trim($documento);
        $docDigitos = $this->somenteDigitos($documento);
        foreach ($this->opcoesPrestadorNotaFiscal() as $item) {
            $itemDoc = $this->somenteDigitos((string) ($item['numero_documento_prestador'] ?? $item['numero_documento'] ?? ''));
            if ($docDigitos !== '' && $itemDoc === $docDigitos) {
                return [
                    'nome' => trim((string) $item['nome_prestador']) !== '' ? trim((string) $item['nome_prestador']) : $nome,
                    'documento' => trim((string) ($item['numero_documento_prestador'] ?? $item['numero_documento'] ?? '')) !== ''
                        ? trim((string) ($item['numero_documento_prestador'] ?? $item['numero_documento']))
                        : $documento,
                ];
            }
            if ($nome !== '' && strcasecmp(trim((string) $item['nome_prestador']), $nome) === 0) {
                return [
                    'nome' => trim((string) $item['nome_prestador']),
                    'documento' => trim((string) ($item['numero_documento_prestador'] ?? $item['numero_documento'] ?? '')),
                ];
            }
        }

        return ['nome' => $nome, 'documento' => $documento];
    }

    /**
     * @return array{nome: string, documento: string, grupo: string}
     */
    private function resolverTomadorPorSelecao(string $nome, string $documento): array
    {
        $nome = trim($nome);
        $documento = trim($documento);
        $docDigitos = $this->somenteDigitos($documento);
        foreach ($this->opcoesTomadorCadastro() as $item) {
            $itemDoc = $this->somenteDigitos((string) $item['numero_documento_tomador']);
            if ($docDigitos !== '' && $itemDoc === $docDigitos) {
                return [
                    'nome' => trim((string) $item['nome_tomador']) !== '' ? trim((string) $item['nome_tomador']) : $nome,
                    'documento' => trim((string) $item['numero_documento_tomador']) !== '' ? trim((string) $item['numero_documento_tomador']) : $documento,
                    'grupo' => trim((string) ($item['grupo_economico'] ?? '')),
                ];
            }
            if ($nome !== '' && strcasecmp(trim((string) $item['nome_tomador']), $nome) === 0) {
                return [
                    'nome' => trim((string) $item['nome_tomador']),
                    'documento' => trim((string) $item['numero_documento_tomador']),
                    'grupo' => trim((string) ($item['grupo_economico'] ?? '')),
                ];
            }
        }

        return ['nome' => $nome, 'documento' => $documento, 'grupo' => ''];
    }

    private function serializarNotaHistorico(TransportadoraNotaFiscalHistorico $nota): array
    {
        $createdAt = $nota->created_at ? Carbon::parse($nota->created_at)->format('Y-m-d H:i:s') : '';
        $updatedAt = $nota->updated_at ? Carbon::parse($nota->updated_at)->format('Y-m-d H:i:s') : '';

        return [
            'id' => $nota->id,
            'numero_documento' => (string) ($nota->numero_documento ?? ''),
            'nome_prestador' => (string) ($nota->nome_prestador ?? ''),
            'nome_tomador' => (string) ($nota->nome_tomador ?? ''),
            'numero_documento_tomador' => (string) ($nota->numero_documento_tomador ?? ''),
            'grupo_economico' => (string) ($nota->grupo_economico ?? ''),
            'numero_nfse' => (string) ($nota->numero_nfse ?? ''),
            'data_emissao' => (string) ($nota->data_emissao ?? ''),
            'valor_total_nfse' => (string) ($nota->valor_total_nfse ?? ''),
            'desconto_inadimplencia' => (string) ($nota->desconto_inadimplencia ?? ''),
            'desconto_avarias' => (string) ($nota->desconto_avarias ?? ''),
            'desconto_compras' => (string) ($nota->desconto_compras ?? ''),
            'descricao' => (string) ($nota->descricao ?? ''),
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ];
    }

    private function parsearTimestamp(?string $valor): ?Carbon
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        try {
            return Carbon::parse($valor);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array{id: int, nome_prestador: string, numero_documento: string, numero_documento_prestador: string}
     */
    private function serializarOpcaoPrestador(TransportadoraNomePrestador $prestador): array
    {
        $doc = trim((string) $prestador->numero_documento_prestador);

        return [
            'id' => (int) $prestador->id,
            'nome_prestador' => trim((string) $prestador->nome_prestador),
            'numero_documento' => $doc,
            'numero_documento_prestador' => $doc,
        ];
    }

    /**
     * @return array{id: int, nome_tomador: string, numero_documento_tomador: string, sigla: string, grupo_economico: string}
     */
    private function serializarOpcaoTomador(TransportadoraNomeTomador $tomador): array
    {
        return [
            'id' => (int) $tomador->id,
            'nome_tomador' => trim((string) $tomador->nome_tomador),
            'numero_documento_tomador' => trim((string) $tomador->numero_documento_tomador),
            'sigla' => trim((string) ($tomador->sigla ?? '')),
            'grupo_economico' => trim((string) ($tomador->grupo_economico ?? '')),
        ];
    }

    private function encontrarPrestadorPorDocumento(string $documento): ?TransportadoraNomePrestador
    {
        $doc = $this->somenteDigitos($documento);
        if ($doc === '') {
            return null;
        }

        foreach (TransportadoraNomePrestador::query()->orderBy('id')->get() as $prestador) {
            if ($this->somenteDigitos((string) $prestador->numero_documento_prestador) === $doc) {
                return $prestador;
            }
        }

        return null;
    }

    private function encontrarTomadorPorDocumento(string $documento): ?TransportadoraNomeTomador
    {
        $doc = $this->somenteDigitos($documento);
        if ($doc === '') {
            return null;
        }

        foreach (TransportadoraNomeTomador::query()->orderBy('id')->get() as $tomador) {
            if ($this->somenteDigitos((string) $tomador->numero_documento_tomador) === $doc) {
                return $tomador;
            }
        }

        return null;
    }

    private function persistirAlteracaoNomeTomador(
        TransportadoraNomeTomador $tomador,
        string $documentoNovo,
        string $nomeNovo,
        ?string $sigla,
        ?string $grupoEconomico
    ): void {
        $docAntigo = $this->somenteDigitos((string) $tomador->numero_documento_tomador);
        $tomador->numero_documento_tomador = $documentoNovo;
        $tomador->nome_tomador = $nomeNovo;
        $tomador->sigla = $sigla !== null && $sigla !== '' ? mb_substr($sigla, 0, 40) : null;
        $tomador->grupo_economico = $grupoEconomico;
        $tomador->save();

        $this->sincronizarNotasDoTomador(
            $docAntigo,
            $tomador->numero_documento_tomador,
            $tomador->nome_tomador,
            $tomador->grupo_economico
        );
    }

    private function sincronizarNotasDoTomador(string $docAntigo, string $documentoNovo, string $nomeNovo, ?string $grupoEconomico = null): void
    {
        if ($docAntigo === '') {
            return;
        }

        $atualizar = function ($nota) use ($docAntigo, $documentoNovo, $nomeNovo, $grupoEconomico): void {
            if ($this->somenteDigitos((string) $nota->numero_documento_tomador) !== $docAntigo) {
                return;
            }
            $nota->numero_documento_tomador = $documentoNovo;
            $nota->nome_tomador = $nomeNovo;
            $nota->grupo_economico = $grupoEconomico;
            $nota->save();
        };

        TransportadoraNotaFiscalHistorico::query()
            ->get(['id', 'numero_documento_tomador', 'nome_tomador', 'grupo_economico'])
            ->each($atualizar);
        TransportadoraNotaFiscal::query()
            ->get(['id', 'numero_documento_tomador', 'nome_tomador', 'grupo_economico'])
            ->each($atualizar);
    }

    private function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    private function calcularIdc(float $atual, ?float $anterior): ?float
    {
        if ($anterior === null || abs($anterior) < 0.00001) {
            return null;
        }

        return round((($atual - $anterior) / abs($anterior)) * 100, 2);
    }

    private function chaveDuplicidadeNota(object $nota): string
    {
        $prestador = preg_replace('/\D+/', '', (string) ($nota->numero_documento ?? '')) ?? '';
        $tomador = preg_replace('/\D+/', '', (string) ($nota->numero_documento_tomador ?? '')) ?? '';
        $nfse = trim((string) ($nota->numero_nfse ?? ''));
        $data = trim((string) ($nota->data_emissao ?? ''));
        $valor = trim((string) ($nota->valor_total_nfse ?? ''));

        if ($prestador === '' && $tomador === '' && $nfse === '' && $data === '' && $valor === '') {
            return '';
        }

        return strtolower($prestador . '|' . $tomador . '|' . $nfse . '|' . $data . '|' . $valor);
    }

    private function totaisMovimentacaoSicob(): array
    {
        $credito = 0.0;
        $debito = 0.0;
        foreach (TransportadoraMovimentacao::query()->get(['tipo_evento', 'valor']) as $item) {
            $tipo = $this->normalizarTipoEventoMovimentacao((string) ($item->tipo_evento ?? ''));
            $valor = abs($this->converterValorMovimentacaoHistorico($item->valor) ?? 0.0);
            if ($tipo === 'credito') {
                $credito += $valor;
            } elseif ($tipo === 'debito') {
                $debito += $valor;
            }
        }

        return [
            'credito' => round($credito, 2),
            'debito' => round($debito, 2),
            'saldo' => round($credito - $debito, 2),
        ];
    }

    private function normalizarTipoEventoMovimentacao(string $tipo): string
    {
        $tipo = mb_strtolower(trim($tipo));
        $tipo = strtr($tipo, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
            'é' => 'e', 'ê' => 'e',
            'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u',
            'ç' => 'c',
        ]);
        $tipo = trim(preg_replace('/[^a-z]+/i', ' ', $tipo) ?? $tipo);
        if (str_contains($tipo, 'debit')) {
            return 'debito';
        }
        if (str_contains($tipo, 'credit')) {
            return 'credito';
        }

        return $tipo;
    }

    private function chaveDuplicidadeMovimentacao(string $data, string $descricao, mixed $valor): string
    {
        $valorNormalizado = $valor === null || $valor === ''
            ? ''
            : number_format((float) $valor, 2, '.', '');

        return mb_strtolower(trim($data) . '|' . trim($descricao) . '|' . $valorNormalizado);
    }

    private function converterValorMovimentacaoHistorico(mixed $valor): ?float
    {
        $texto = trim((string) $valor);
        if ($texto === '' || strcasecmp($texto, 'NULL') === 0 || strcasecmp($texto, '(NULL)') === 0) {
            return null;
        }

        $texto = preg_replace('/[A-Za-z*]/', '', $texto) ?? $texto;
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

    private function chaveAgrupamentoTomador(TransportadoraNotaFiscalHistorico $nota): string
    {
        $documento = preg_replace('/\D+/', '', (string) $nota->numero_documento_tomador) ?? '';
        if ($documento !== '') {
            return 'doc:' . $documento;
        }

        $nome = mb_strtoupper(trim((string) $nota->nome_tomador));
        return $nome !== '' ? 'nome:' . $nome : 'sem-tomador';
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
