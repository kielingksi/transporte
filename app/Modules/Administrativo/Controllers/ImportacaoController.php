<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\Importacao;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\Operadora;
use App\Modules\Administrativo\Models\Conta;
use App\Modules\Administrativo\Models\TipoEventoTel;
use App\Modules\Administrativo\Services\TelecomResumoAgrupadoService;
use App\Modules\Administrativo\Services\VivoContaEletronicaTxtService;
use App\Modules\Administrativo\Services\VivoRecebeTxtTotalService;
use App\Modules\Transporte\Models\TransportadoraNomeTomador;
use App\Modules\Transporte\Services\TransportadoraExtratoSicobImportacaoService;
use App\Modules\Transporte\Services\TransportadoraManifestoCentroSulImportacaoService;
use App\Modules\Transporte\Services\TransportadoraManifestoRteImportacaoService;
use App\Modules\Transporte\Services\TransportadoraNotaFiscalImportacaoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ImportacaoController extends Controller
{
    public function index()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)->orderBy('nome_conta')->get();
        
        // Buscar registros agrupados por empresa, operadora e conta com soma dos valores
        $resumos = \DB::table('telecom_tratar_importacao as tti')
            ->join('telecom_empresas as te', 'tti.id_empresa', '=', 'te.id')
            ->join('telecom_operadoras as top', 'tti.id_operadora', '=', 'top.id')
            ->join('telecom_contas as tc', 'tti.id_conta', '=', 'tc.id')
            ->select([
                'tti.id_empresa',
                'tti.id_operadora', 
                'tti.id_conta',
                'te.razao_social as empresa_nome',
                'top.nome_operadora as operadora_nome',
                'tc.nome_conta as conta_nome',
                \DB::raw('COUNT(tti.id) as total_registros'),
                \DB::raw('SUM(CAST(tti.valor AS DECIMAL(10,2))) as valor_total'),
                \DB::raw("SUM(CASE WHEN CAST(tti.ve AS CHAR) = '1' THEN CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(10,2)) ELSE 0 END) as valor_empresa_total"),
                \DB::raw('MIN(tti.created_at) as primeira_importacao'),
                \DB::raw('MAX(tti.created_at) as ultima_importacao')
            ])
            ->groupBy('tti.id_empresa', 'tti.id_operadora', 'tti.id_conta', 'te.razao_social', 'top.nome_operadora', 'tc.nome_conta')
            ->orderBy('te.razao_social')
            ->orderBy('top.nome_operadora')
            ->orderBy('tc.nome_conta')
            ->paginate(20);

        // Calcular totais gerais de TODOS os registros
        $totaisGerais = \DB::table('telecom_tratar_importacao as tti')
            ->select([
                \DB::raw('COUNT(tti.id) as total_registros_geral'),
                \DB::raw('SUM(CAST(tti.valor AS DECIMAL(10,2))) as valor_total_geral'),
                \DB::raw("SUM(CASE WHEN CAST(tti.ve AS CHAR) = '1' THEN CAST(REPLACE(REPLACE(COALESCE(NULLIF(tti.valor_empresa, ''), '0'), ',', '.'), ' ', '') AS DECIMAL(10,2)) ELSE 0 END) as valor_empresa_total_geral")
            ])
            ->first();

        return view('telecom.importacao.index', compact('empresas', 'operadoras', 'contas', 'resumos', 'totaisGerais'));
    }

    public function store(Request $request)
    {
        // ConfiguraÃ§Ãµes de tempo e memÃ³ria para arquivos muito grandes (150M+ registros)
        set_time_limit(0); // Sem limite de tempo
        ini_set('max_execution_time', 0); // Sem limite de tempo
        ini_set('memory_limit', '8192M'); // 8GB de memÃ³ria
        ini_set('max_input_time', 0); // Sem limite de tempo de entrada
        ini_set('upload_max_filesize', '2G'); // 2GB para upload
        ini_set('post_max_size', '2G'); // 2GB para POST
        ini_set('mysql.connect_timeout', 300); // 5 minutos timeout MySQL
        ini_set('default_socket_timeout', 300); // 5 minutos timeout socket

        // Obter tipo de importaÃ§Ã£o para ajustar validaÃ§Ã£o
        $tipoImportacao = $request->input('tipo_importacao', 'claro_txt');
        
        $rules = [
            'arquivo' => 'required|file|max:' . ($tipoImportacao === 'vivo_txt' ? '102400' : '20480'),
            'tipo_importacao' => 'required|in:claro_txt,vivo_tabulador,vivo_txt,dados_cadastrais,nota_fiscal,extrato_sicob,manifesto_centro_sul,manifesto_rte',
        ];

        if (in_array($tipoImportacao, ['manifesto_centro_sul', 'manifesto_rte'], true)) {
            $rules['data_chegada'] = 'required|date';
            $rules['id_tomador'] = 'required|exists:transportadora_nome_tomador,id';
        } elseif (!in_array($tipoImportacao, ['nota_fiscal', 'extrato_sicob'], true)) {
            $rules['id_empresa'] = 'required|exists:telecom_empresas,id';
        }

        $messages = [
            'arquivo.required' => 'Selecione o arquivo para importação.',
            'id_empresa.required' => 'Selecione a empresa.',
            'tipo_importacao.required' => 'Selecione o tipo de importação.',
            'id_operadora.required' => 'Selecione a operadora.',
            'id_conta.required' => 'Selecione a conta.',
            'data_vencimento.required' => 'Informe a data de vencimento.',
            'data_chegada.required' => 'Informe a data de chegada.',
            'id_tomador.required' => 'Selecione a empresa.',
            'id_tomador.exists' => 'A empresa selecionada não está cadastrada como tomador.',
        ];
        
        if (in_array($tipoImportacao, ['claro_txt', 'vivo_tabulador', 'vivo_txt'], true)
            || ($tipoImportacao === 'extrato_sicob' && $request->filled('id_empresa'))
        ) {
            $rules['id_operadora'] = 'required|exists:telecom_operadoras,id';
            $rules['id_conta'] = 'required|exists:telecom_contas,id';
            $rules['data_vencimento'] = 'required|date';
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request, $tipoImportacao) {
            if (!in_array($tipoImportacao, ['claro_txt', 'vivo_tabulador', 'vivo_txt'], true)
                && !($tipoImportacao === 'extrato_sicob' && $request->filled('id_empresa'))
            ) {
                return;
            }

            $conta = Conta::find($request->input('id_conta'));
            if (!$conta) {
                return;
            }

            if ((int) $conta->id_empresa !== (int) $request->input('id_empresa')
                || (int) $conta->id_operadora !== (int) $request->input('id_operadora')) {
                $validator->errors()->add(
                    'id_conta',
                    'A conta selecionada não pertence à empresa e operadora informadas.'
                );
            }
        });

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $arquivo = $request->file('arquivo');
        $idEmpresa = $request->input('id_empresa');

        DB::beginTransaction();
        
        try {
            // Marcar inÃ­cio da importaÃ§Ã£o para calcular tempo
            $inicioImportacao = microtime(true);
            
            // ====================================================================
            // TIPO: CLARO TXT - REGRA ROBUSTA (VERSÃƒO FUNCIONAL DE HOJE Ã€S 17H)
            // ====================================================================
            if ($tipoImportacao === 'claro_txt') {
                \Log::info('ðŸš€ INICIANDO IMPORTAÃ‡ÃƒO CLARO TXT (OTIMIZADA PARA 150M+ REGISTROS)', [
                    'id_empresa' => $idEmpresa,
                    'arquivo' => $arquivo->getClientOriginalName()
                ]);
                
                // ConfiguraÃ§Ãµes adicionais para robustez com arquivos muito grandes (150M+ registros)
                DB::statement('SET SESSION sql_mode = ""'); // Desabilita modo SQL restritivo
                DB::statement('SET SESSION innodb_lock_wait_timeout = 720'); // 12 minutos timeout lock
                DB::statement('SET SESSION wait_timeout = 28800'); // 8 horas timeout conexÃ£o
                DB::statement('SET SESSION autocommit = 0'); // Desabilita autocommit para melhor performance

                // ConfiguraÃ§Ã£o inicial
                $idOperadora = $request->input('id_operadora');
                $idConta = $request->input('id_conta');
                $dataVencimento = $request->input('data_vencimento');
                
                \Log::info('ParÃ¢metros da importaÃ§Ã£o:', [
                    'id_empresa' => $idEmpresa,
                    'id_operadora' => $idOperadora,
                    'id_conta' => $idConta,
                    'data_vencimento' => $dataVencimento
                ]);

                // Leitura do arquivo
                $conteudo = file_get_contents($arquivo->getRealPath());
                $linhas = explode("\n", $conteudo);
                
                // Liberar memÃ³ria do conteÃºdo original para arquivos muito grandes
                unset($conteudo);
                
                \Log::info('Total de linhas no arquivo: ' . count($linhas));

                // Log das primeiras 10 linhas para debug
                \Log::info('Primeiras 10 linhas do arquivo:');
                for ($i = 0; $i < min(10, count($linhas)); $i++) {
                    \Log::info("Linha $i: " . trim($linhas[$i]));
                }

                // DetecÃ§Ã£o do cabeÃ§alho (robusta para arquivos grandes)
                $linhaCabecalho = -1;
                foreach ($linhas as $index => $linha) {
                    $linha = trim($linha);
                    
                    // DetecÃ§Ã£o mais robusta: procura por "Tel" seguido de ";" (cabeÃ§alho tÃ­pico)
                    if (preg_match('/^Tel\s*;.*Se[Ã§c][Ã£a]o/i', $linha)) {
                        $linhaCabecalho = $index;
                        \Log::info('âœ… CabeÃ§alho encontrado na linha ' . $index);
                        \Log::info('CabeÃ§alho: ' . $linha);
                        break;
                    }
                    // DetecÃ§Ã£o alternativa: procura por "Tel" e ponto-e-vÃ­rgula
                    elseif (strpos($linha, 'Tel') !== false && strpos($linha, ';') !== false) {
                        $linhaCabecalho = $index;
                        \Log::info('âœ… CabeÃ§alho encontrado na linha ' . $index . ' (detecÃ§Ã£o alternativa)');
                        \Log::info('CabeÃ§alho: ' . $linha);
                        break;
                    }
                }

                if ($linhaCabecalho === -1) {
                    \Log::error('âŒ CabeÃ§alho com "Tel" e ";" nÃ£o encontrado no arquivo');
                    return redirect()->back()->with('error', 'CabeÃ§alho com "Tel" e ";" nÃ£o encontrado no arquivo');
                }

                // Processamento dos registros
                $registrosInseridos = 0;
                $linhasProcessadas = 0;
                $linhasPuladas = 0;
                $linhasComErro = 0;
                $batchData = [];
                
                // Cache para eventos jÃ¡ verificados (otimizaÃ§Ã£o de performance)
                $eventosExistentesCache = [];
                
                // Carregar todos os eventos existentes em memÃ³ria (otimizaÃ§Ã£o)
                $todosEventos = DB::table('telecom_tipo_evento')
                    ->select('nome_evento')
                    ->pluck('nome_evento')
                    ->toArray();
                
                $eventosExistentesCache = array_flip($todosEventos);
                \Log::info('ðŸ“‹ Eventos existentes carregados em cache: ' . count($eventosExistentesCache));

                foreach ($linhas as $index => $linha) {
                    // SÃ³ processar apÃ³s encontrar o cabeÃ§alho
                    if ($index <= $linhaCabecalho) {
                        continue;
                    }

                    $linha = trim($linha);
                    // INSERIR TODAS AS LINHAS - SEM VALIDAÃ‡Ã•ES
                    // Mesmo linhas vazias serÃ£o processadas com valores padrÃ£o

                    // Processar linha de dados
                    $campos = explode(';', $linha);
                    // INSERIR TODAS AS LINHAS - SEM VALIDAÃ‡Ã•ES DE CAMPOS MÃNIMOS
                    // Mesmo linhas com poucos campos serÃ£o processadas

                    // Mapear campos essenciais (tel, secao, valor) - NORMALIZAR TEL
                    $tel = isset($campos[0]) ? $campos[0] : ''; // SEM trim inicial
                    // NORMALIZAR TEL: remover espaÃ§os e hÃ­fens
                    $tel = trim(str_replace([' ', '-'], '', $tel));
                    
                    // Se tel estiver vazio, usar "C-" + nome da conta
                    if (empty($tel)) {
                        $conta = \DB::table('telecom_contas')->where('id', $idConta)->first();
                        if ($conta && !empty($conta->nome_conta)) {
                            $tel = 'C-' . $conta->nome_conta;
                        }
                    }
                    $secao = isset($campos[1]) ? $campos[1] : ''; // SEM trim, SEM tratamento
                    
                    // Mapear todos os campos do arquivo Claro TXT
                    $data = isset($campos[2]) ? $campos[2] : '';
                    $hora = isset($campos[3]) ? $campos[3] : '';
                    $origemUF = isset($campos[4]) ? $campos[4] : '';
                    $numero = isset($campos[5]) ? $campos[5] : '';
                    $duracaoQuantidade = isset($campos[6]) ? $campos[6] : '';
                    $tarifa = isset($campos[7]) ? $campos[7] : '';
                    // Verificar valor na posiÃ§Ã£o 8 (Valor) ou 9 (Valor Cobrado) - SEM VALIDAÃ‡Ã•ES
                    $valor = isset($campos[8]) ? $campos[8] : ''; // SEM trim, SEM tratamento
                    $valorCobrado = isset($campos[9]) ? $campos[9] : ''; // SEM trim, SEM tratamento
                    $nome = isset($campos[10]) ? $campos[10] : '';
                    $cc = isset($campos[11]) ? $campos[11] : '';
                    $matricula = isset($campos[12]) ? $campos[12] : '';
                    $subSecao = isset($campos[13]) ? $campos[13] : '';
                    $tipoImposto = isset($campos[14]) ? $campos[14] : '';
                    $descricao = isset($campos[15]) ? $campos[15] : '';
                    $cargo = isset($campos[16]) ? $campos[16] : '';
                    $nomeLocalOrigem = isset($campos[17]) ? $campos[17] : '';
                    $nomeLocalDestino = isset($campos[18]) ? $campos[18] : '';
                    $codigoLocalOrigem = isset($campos[19]) ? $campos[19] : '';
                    $codigoLocalDestino = isset($campos[20]) ? $campos[20] : '';
                    
                    // Usar Valor Cobrado se Valor estiver vazio - SEM VALIDAÃ‡Ã•ES DE FORMATO
                    if (empty($valor) || $valor == '0' || $valor == '0,00') {
                        $valor = $valorCobrado;
                    }
                    
                    // GARANTIR QUE SEMPRE TENHA UM VALOR - mesmo que seja 0
                    if (empty($valor)) {
                        $valor = '0';
                    }
                    
                    // CORRIGIR FORMATO NUMÃ‰RICO: converter vÃ­rgula para ponto (formato MySQL)
                    $valor = str_replace(',', '.', $valor);
                    $valorCobrado = str_replace(',', '.', $valorCobrado);

                    // Processar campo secao e extrair periodo - SEM VALIDAÃ‡Ã•ES
                    $periodo = '';
                    if (!empty($secao) && strpos($secao, ':') !== false) {
                        // Extrair perÃ­odo apÃ³s ":"
                        $partes = explode(':', $secao, 2);
                        $secao = $partes[0]; // SEM trim
                        $periodo = $partes[1]; // SEM trim
                    }

                    // REGRA: Verificar se o evento existe na tabela telecom_tipo_evento
                    // Se nÃ£o existir, criar novo registro com id_operadora, id_conta e ve=1
                    if (!empty($secao)) {
                        // Verificar no cache primeiro (otimizaÃ§Ã£o)
                        if (!isset($eventosExistentesCache[$secao])) {
                            // Verificar se realmente nÃ£o existe no banco (evitar duplicaÃ§Ã£o)
                            $eventoExistente = DB::table('telecom_tipo_evento')
                                ->where('nome_evento', $secao)
                                ->first();
                            
                            if (!$eventoExistente) {
                                // Criar novo evento
                                try {
                                    $novoEventoId = DB::table('telecom_tipo_evento')->insertGetId([
                                        'nome_evento' => $secao,
                                        'descricao_evento' => $secao,
                                        'id_operadora' => $idOperadora,
                                        've' => 1,
                                        'status' => 1,
                                        'created_at' => now(),
                                        'updated_at' => now(),
                                    ]);
                                    
                                    // Adicionar ao cache
                                    $eventosExistentesCache[$secao] = true;
                                    \Log::info("ðŸ“ Novo evento criado: {$secao}");
                                } catch (\Exception $e) {
                                    \Log::warning("âš ï¸ Erro ao criar evento {$secao}: " . $e->getMessage());
                                }
                            } else {
                                // Adicionar ao cache mesmo que jÃ¡ existe
                                $eventosExistentesCache[$secao] = true;
                            }
                        }
                    }

                    // Log das primeiras linhas para debug
                    if ($index <= $linhaCabecalho + 5) {
                        \Log::info("âœ… Linha {$index} processada:");
                        \Log::info("  Tel: '{$tel}'");
                        \Log::info("  SeÃ§Ã£o: '{$secao}'");
                        \Log::info("  PerÃ­odo: '{$periodo}'");
                        \Log::info("  Data: '{$data}'");
                        \Log::info("  Hora: '{$hora}'");
                        \Log::info("  NÃºmero: '{$numero}'");
                        \Log::info("  DuraÃ§Ã£o/Quantidade: '{$duracaoQuantidade}'");
                        \Log::info("  Tarifa: '{$tarifa}'");
                        \Log::info("  Valor: {$valor}");
                        \Log::info("  Valor Cobrado: {$valorCobrado}");
                        \Log::info("  Nome: '{$nome}'");
                        \Log::info("  CC: '{$cc}'");
                        \Log::info("  Total de campos: " . count($campos));
                        \Log::info("  Array completo de campos: " . json_encode($campos));
                    }

                    // Preparar dados para inserÃ§Ã£o - SEM VALIDAÃ‡Ã•ES, INSERIR TODOS OS REGISTROS
                    // GARANTIR QUE TODOS OS CAMPOS TENHAM VALORES VÃLIDOS
                    $dadosInsercao = [
                        'tel' => $tel ?: '', // Garantir que nÃ£o seja null
                        'secao' => $secao ?: '', // Garantir que nÃ£o seja null
                        'periodo' => $periodo ?: '', // Garantir que nÃ£o seja null
                        'data' => $data ?: '',
                        'hora' => $hora ?: '',
                        'origem_uf_destino' => $origemUF ?: '',
                        'numero' => $numero ?: '',
                        'duracao_quantidade' => $duracaoQuantidade ?: '',
                        'tarifa' => $tarifa ?: '',
                        'valor' => $valor ?: '0', // Garantir que nÃ£o seja null
                        'valor_cobrado' => $valorCobrado ?: '0',
                        'valor_empresa' => $valor ?: '0', // Mesmo valor do campo valor
                        'nome' => $nome ?: '',
                        'cc' => $cc ?: '',
                        'matricula' => $matricula ?: '',
                        'sub_secao' => $subSecao ?: '',
                        'tipo_imposto' => $tipoImposto ?: '',
                        'descricao' => $descricao ?: '',
                        'cargo' => $cargo ?: '',
                        'nome_local_origem' => $nomeLocalOrigem ?: '',
                        'nome_local_destino' => $nomeLocalDestino ?: '',
                        'codigo_local_origem' => $codigoLocalOrigem ?: '',
                        'codigo_local_destino' => $codigoLocalDestino ?: '',
                        'id_empresa' => $idEmpresa,
                        'id_operadora' => $idOperadora,
                        'id_conta' => $idConta,
                        'data_vencimento' => date('Y-m-d', strtotime($dataVencimento)),
                        'login_usuario' => auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA',
                        'login_alteracao' => auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA',
                        'tipo_importacao' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    
                    // Log do campo duracao_quantidade para verificar
                    if ($index <= $linhaCabecalho + 5) {
                        \Log::info("ðŸ“‹ Dados que serÃ£o inseridos para duracao_quantidade: '{$dadosInsercao['duracao_quantidade']}'");
                    }

                    $linhasProcessadas++;
                    $batchData[] = $dadosInsercao;

                    // Inserir em lotes de 5000 registros (otimizado para arquivos muito grandes - 150M+ registros)
                    if (count($batchData) >= 5000) {
                        try {
                            DB::table('telecom_tratar_importacao')->insert($batchData);
                            $registrosInseridos += count($batchData);
                            \Log::info("âœ… Lote inserido: {$registrosInseridos} registros atÃ© agora");
                            
                            // Limpar memÃ³ria apÃ³s inserÃ§Ã£o
                            $batchData = []; // Limpar o array
                            gc_collect_cycles(); // ForÃ§ar garbage collection
                            
                            // Log de progresso para arquivos muito grandes
                            if ($registrosInseridos % 50000 === 0) {
                                \Log::info('ðŸ“Š PROGRESSO: ' . $registrosInseridos . ' registros processados');
                            }
                        } catch (\Exception $e) {
                            \Log::warning('âš ï¸ Erro ao inserir lote completo, tentando inserir individualmente: ' . $e->getMessage());
                            
                            // Tentar inserir registros individualmente para identificar problemas
                            $loteInseridoComSucesso = 0;
                            foreach ($batchData as $registroIndividual) {
                                try {
                                    DB::table('telecom_tratar_importacao')->insert([$registroIndividual]);
                                    $loteInseridoComSucesso++;
                                } catch (Exception $eIndividual) {
                                    \Log::warning("âš ï¸ Registro individual com problema ignorado: " . $eIndividual->getMessage());
                                    $linhasComErro++;
                                }
                            }
                            
                            $registrosInseridos += $loteInseridoComSucesso;
                            \Log::info("âœ… Lote parcialmente inserido: {$loteInseridoComSucesso} de " . count($batchData) . " registros");
                            
                            // Limpar memÃ³ria apÃ³s inserÃ§Ã£o
                            $batchData = []; // Limpar o array
                            gc_collect_cycles(); // ForÃ§ar garbage collection
                            
                            // Log de progresso para arquivos muito grandes
                            if ($registrosInseridos % 50000 === 0) {
                                \Log::info('ðŸ“Š PROGRESSO: ' . $registrosInseridos . ' registros processados');
                            }
                        }
                    }
                }

                // Inserir registros restantes
                if (!empty($batchData)) {
                    \Log::info('Inserindo lote final com ' . count($batchData) . ' registros');
                    try {
                        DB::table('telecom_tratar_importacao')->insert($batchData);
                        $registrosInseridos += count($batchData);
                        \Log::info('âœ… Lote final inserido com sucesso');
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir lote final, tentando inserir individualmente: ' . $e->getMessage());
                        
                        // Tentar inserir registros individualmente para identificar problemas
                        $loteFinalInseridoComSucesso = 0;
                        foreach ($batchData as $registroIndividual) {
                            try {
                                DB::table('telecom_tratar_importacao')->insert([$registroIndividual]);
                                $loteFinalInseridoComSucesso++;
                            } catch (Exception $eIndividual) {
                                \Log::warning("âš ï¸ Registro final individual com problema ignorado: " . $eIndividual->getMessage());
                                $linhasComErro++;
                            }
                        }
                        
                        $registrosInseridos += $loteFinalInseridoComSucesso;
                        \Log::info("âœ… Lote final parcialmente inserido: {$loteFinalInseridoComSucesso} de " . count($batchData) . " registros");
                    }
                }

                // Commit da transaÃ§Ã£o
                DB::commit();

                TelecomResumoAgrupadoService::atualizarGrupo(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $idConta,
                    $dataVencimento
                );

                // Resumo final
                \Log::info("âœ… IMPORTAÃ‡ÃƒO CLARO TXT CONCLUÃDA!");
                \Log::info("ðŸ“Š Resumo da importaÃ§Ã£o:");
                \Log::info("   - Total de linhas no arquivo: " . count($linhas));
                \Log::info("   - Linha do cabeÃ§alho: {$linhaCabecalho}");
                \Log::info("   - Linhas processadas: {$linhasProcessadas}");
                \Log::info("   - Linhas puladas: {$linhasPuladas}");
                \Log::info("   - Linhas com erro (ignoradas): {$linhasComErro}");
                \Log::info("   - Registros inseridos: {$registrosInseridos}");

                // Verificar se realmente foram inseridos
                $totalNaTabela = DB::table('telecom_tratar_importacao')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereDate('data_vencimento', $dataVencimento)
                    ->count();

                \Log::info("ðŸ“Š Total de registros na tabela para esta importaÃ§Ã£o: {$totalNaTabela}");
                
                // ====================================================================
                // REGRAS PÃ“S-IMPORTAÃ‡ÃƒO CLARO TXT
                // ====================================================================
                
                // REGRA 1: Normalizar campo tel (remover espaÃ§os e hÃ­fens)
                \Log::info('ðŸ”§ APLICANDO REGRA 1: Normalizando campo tel...');
                $registrosNormalizados = DB::table('telecom_tratar_importacao')
                    ->where('id_empresa', $idEmpresa)
                    ->where(function($query) {
                        $query->where('tel', 'LIKE', '% %')
                              ->orWhere('tel', 'LIKE', '%-%');
                    })
                    ->update([
                        'tel' => DB::raw("TRIM(REPLACE(REPLACE(tel, ' ', ''), '-', ''))")
                    ]);
                \Log::info("âœ… REGRA 1: {$registrosNormalizados} registros normalizados");
                
                // REGRA 2: Adicionar C- + nome da conta para registros sem telefone
                \Log::info('ðŸ”§ APLICANDO REGRA 2: Adicionando C- + nome da conta...');
                $registrosComConta = DB::table('telecom_tratar_importacao as tti')
                    ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                    ->where('tti.id_empresa', $idEmpresa)
                    ->where(function($query) {
                        $query->whereNull('tti.tel')
                              ->orWhere('tti.tel', '');
                    })
                    ->whereNotNull('c.nome_conta')
                    ->where('c.nome_conta', '!=', '')
                    ->update([
                        'tti.tel' => DB::raw("CONCAT('C-', c.nome_conta)")
                    ]);
                \Log::info("âœ… REGRA 2: {$registrosComConta} registros atualizados com conta");
                
                // REGRA 3: Inserir telefones que nÃ£o existem na tabela telecom_telefones
                \Log::info('ðŸ”§ APLICANDO REGRA 3: Inserindo telefones inexistentes...');
                $telefonesNovos = 0;
                $telefonesExistentes = DB::table('telecom_telefones')
                    ->select('numero_telefone')
                    ->pluck('numero_telefone')
                    ->toArray();
                
                $telefonesCache = array_flip($telefonesExistentes);
                
                // Buscar telefones Ãºnicos dos registros importados que nÃ£o existem
                $telefonesParaInserir = DB::table('telecom_tratar_importacao')
                    ->select('tel')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereNotNull('tel')
                    ->where('tel', '!=', '')
                    ->distinct()
                    ->get();
                
                foreach ($telefonesParaInserir as $telData) {
                    $tel = $telData->tel;
                    
                    // Verificar se jÃ¡ existe no cache
                    if (!isset($telefonesCache[$tel])) {
                        try {
                            DB::table('telecom_telefones')->insert([
                                'numero_telefone' => $tel,
                                'id_empresa' => $idEmpresa,
                                'id_operadora' => $idOperadora,
                                'id_conta' => $idConta,
                                'status' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            
                            $telefonesNovos++;
                            $telefonesCache[$tel] = true; // Adicionar ao cache
                        } catch (\Exception $e) {
                            \Log::warning("âš ï¸ Erro ao inserir telefone {$tel}: " . $e->getMessage());
                        }
                    }
                }
                \Log::info("âœ… REGRA 3: {$telefonesNovos} novos telefones inseridos");
                
                // REGRA 4: Inserir eventos que nÃ£o existem na tabela telecom_tipo_evento
                \Log::info('ðŸ”§ APLICANDO REGRA 4: Inserindo eventos inexistentes...');
                $eventosNovos = 0;
                $eventosExistentes = DB::table('telecom_tipo_evento')
                    ->select('nome_evento')
                    ->pluck('nome_evento')
                    ->toArray();
                
                $eventosCache = array_flip($eventosExistentes);
                
                // Buscar seÃ§Ãµes Ãºnicas dos registros importados que nÃ£o existem
                $eventosParaInserir = DB::table('telecom_tratar_importacao')
                    ->select('secao')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereNotNull('secao')
                    ->where('secao', '!=', '')
                    ->distinct()
                    ->get();
                
                foreach ($eventosParaInserir as $eventoData) {
                    $secao = $eventoData->secao;
                    
                    // Verificar se jÃ¡ existe no cache
                    if (!isset($eventosCache[$secao])) {
                        try {
                            DB::table('telecom_tipo_evento')->insert([
                                'nome_evento' => $secao,
                                'descricao_evento' => $secao,
                                'id_operadora' => $idOperadora,
                                've' => 1,
                                'status' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            
                            $eventosNovos++;
                            $eventosCache[$secao] = true; // Adicionar ao cache
                            \Log::info("ðŸ“ Novo evento criado: {$secao}");
                        } catch (\Exception $e) {
                            \Log::warning("âš ï¸ Erro ao inserir evento {$secao}: " . $e->getMessage());
                        }
                    }
                }
                \Log::info("âœ… REGRA 4: {$eventosNovos} novos eventos inseridos");
                
                // REGRA 5: Atualizar GB, MEDIDA e TIPO via SQL direto
                \Log::info('ðŸ”§ APLICANDO REGRA 5: Atualizando GB, MEDIDA e TIPO via SQL...');
                
                // UPDATE 1: Eventos com GB (reconhece espaÃ§os: "10 GB" ou "10GB")
                $sqlGb = "UPDATE telecom_tipo_evento 
                         SET gb = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nome_evento, 'GB', 1), ' ', -1) AS UNSIGNED),
                             medida = 'GB',
                             tipo = 'PACOTE',
                             updated_at = NOW()
                         WHERE nome_evento LIKE '%GB%' 
                           AND nome_evento REGEXP '[0-9]'";
                
                DB::statement($sqlGb);
                $totalGbSql = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE GB: {$totalGbSql} eventos atualizados");
                
                // UPDATE 2: Eventos com MB (reconhece espaÃ§os: "5 MB" ou "5MB")
                $sqlMb = "UPDATE telecom_tipo_evento 
                         SET gb = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nome_evento, 'MB', 1), ' ', -1) AS UNSIGNED),
                             medida = 'MB',
                             tipo = 'PACOTE',
                             updated_at = NOW()
                         WHERE nome_evento LIKE '%MB%' 
                           AND nome_evento REGEXP '[0-9]'";
                
                DB::statement($sqlMb);
                $totalMbSql = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE MB: {$totalMbSql} eventos atualizados");
                
                // UPDATE 3: Eventos com gb=0
                $sqlConsumo = "UPDATE telecom_tipo_evento 
                              SET gb = '',
                                  medida = '',
                                  tipo = 'CONSUMO',
                                  updated_at = NOW()
                              WHERE gb = '0'";
                
                DB::statement($sqlConsumo);
                $totalConsumo = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE CONSUMO: {$totalConsumo} eventos atualizados");
                
                // UPDATE 4: Eventos com nome_evento contendo 'Passaporte'
                $sqlPassaporte = "UPDATE telecom_tipo_evento 
                                  SET tipo = 'PCT INT',
                                      updated_at = NOW()
                                  WHERE nome_evento LIKE '%Passaporte%'";
                
                DB::statement($sqlPassaporte);
                $totalPassaporte = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE PCT INT: {$totalPassaporte} eventos atualizados");
                
                $totalGeralRegra5 = $totalGbSql + $totalMbSql + $totalConsumo + $totalPassaporte;
                
                // UPDATE 5 (FINAL): Eventos com nome_evento contendo 'BÃ´nus', 'BÃ”NUS' ou 'Bonus' em qualquer posiÃ§Ã£o
                // Este UPDATE deve ser o Ãºltimo para sobrescrever outros tipos
                $sqlBonus = "UPDATE telecom_tipo_evento 
                             SET tipo = 'BONUS',
                                 updated_at = NOW()
                             WHERE nome_evento LIKE '%BÃ´nus%' 
                                OR nome_evento LIKE '%BÃ”NUS%'
                                OR nome_evento LIKE '%Bonus%'";
                
                DB::statement($sqlBonus);
                $totalBonus = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE BONUS (FINAL): {$totalBonus} eventos atualizados");
                
                // Restaurar configuraÃ§Ãµes MySQL
                DB::statement('SET SESSION autocommit = 1'); // Restaura autocommit

                // Calcular tempo de execuÃ§Ã£o
                $tempoExecucao = microtime(true) - $inicioImportacao;
                $tempoFormatado = number_format($tempoExecucao, 2);

                $mensagem = "âœ… IMPORTAÃ‡ÃƒO CLARO TXT CONCLUÃDA COM SUCESSO! (OTIMIZADA PARA 150M+ REGISTROS)\n\n";
                $mensagem .= "ðŸ“‹ Total de registros inseridos: {$registrosInseridos}\n";
                $mensagem .= "â±ï¸ Tempo de execuÃ§Ã£o: {$tempoFormatado} segundos\n";
                $mensagem .= "ðŸ“Š Linhas processadas: {$linhasProcessadas}\n";
                $mensagem .= "ðŸ“Š Linhas puladas: {$linhasPuladas}\n";
                $mensagem .= "ðŸ”§ Registros normalizados (tel): {$registrosNormalizados}\n";
                $mensagem .= "ðŸ”§ Registros com conta (C-): {$registrosComConta}\n";
                $mensagem .= "ðŸ“± Novos telefones criados: {$telefonesNovos}\n";
                $mensagem .= "ðŸ“ Novos eventos criados: {$eventosNovos}\n";
                $mensagem .= "ðŸ“¦ Eventos atualizados (REGRA 5): {$totalGeralRegra5}";

                return redirect()->back()->with('success', $mensagem);
            }

            // ====================================================================
            // TIPO: VIVO TABULADOR (XLS/XLSX/CSV) - IMPLEMENTADO
            // ====================================================================
            elseif ($tipoImportacao === 'vivo_tabulador') {
                \Log::info('ðŸš€ INICIANDO IMPORTAÃ‡ÃƒO VIVO TABULADOR', [
                    'id_empresa' => $idEmpresa,
                    'arquivo' => $arquivo->getClientOriginalName()
                ]);

                $idOperadora = $request->input('id_operadora');
                $idConta = $request->input('id_conta');
                $dataVencimento = $request->input('data_vencimento');
                
                // ConfiguraÃ§Ãµes MySQL para robustez
                DB::statement('SET SESSION sql_mode = ""');
                DB::statement('SET SESSION innodb_lock_wait_timeout = 720');
                DB::statement('SET SESSION wait_timeout = 28800');
                DB::statement('SET SESSION autocommit = 0');

                // Ler arquivo via PhpSpreadsheet (suporta xlsx/xls/csv)
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($arquivo->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                $dados = $worksheet->toArray(null, true, true, true); // Preserva colunas por letra

                if (empty($dados) || count($dados) < 2) {
                    throw new \Exception('Arquivo vazio ou sem dados vÃ¡lidos.');
                }

                // Detectar cabeçalho: Tel, Seção/Evento, Valor, Duração/Quantidade
                $headerRowIndex = 1;
                $map = [ 'tel' => null, 'secao' => null, 'valor' => null, 'duracao_quantidade' => null ];
                $linhaCabecalho = null;

                foreach ($dados as $idx => $linha) {
                    $rotulosNorm = [];
                    foreach ($linha as $rotulo) {
                        $rotulosNorm[] = $this->normalizarRotuloColunaImportacao($rotulo);
                    }
                    if (in_array('tel', $rotulosNorm, true) || in_array('telefone', $rotulosNorm, true)) {
                        foreach ($linha as $colLetra => $rotulo) {
                            $rn = $this->normalizarRotuloColunaImportacao($rotulo);
                            if ($rn === '') {
                                continue;
                            }
                            if (in_array($rn, ['tel', 'telefone', 'nrotelefone', 'numerotelefone'], true)) {
                                $map['tel'] = $colLetra;
                            }
                            if (
                                $rn === 'secao'
                                || $rn === 'evento'
                                || $rn === 'tipo'
                                || strpos($rn, 'secao') !== false
                            ) {
                                $map['secao'] = $colLetra;
                            }
                            if ($rn === 'valor' || $rn === 'valorcobrado' || (strpos($rn, 'valor') === 0 && strpos($rn, 'quant') === false)) {
                                if ($map['valor'] === null || $rn === 'valor') {
                                    $map['valor'] = $colLetra;
                                }
                            }
                            if (
                                $rn === 'duracaoquantidade'
                                || $rn === 'qtdduracao'
                                || $rn === 'quantidade'
                                || $rn === 'duracao'
                                || $rn === 'qtde'
                                || $rn === 'qtd'
                                || strpos($rn, 'duracao') !== false
                                || strpos($rn, 'quantidade') !== false
                            ) {
                                $especifica = ($rn === 'duracaoquantidade' || strpos($rn, 'duracao') !== false);
                                if ($map['duracao_quantidade'] === null || $especifica) {
                                    $map['duracao_quantidade'] = $colLetra;
                                }
                            }
                        }
                        $headerRowIndex = $idx;
                        $linhaCabecalho = $linha;
                        break;
                    }
                }

                $primeiraLinha = $linhaCabecalho ?: reset($dados);
                $chaves = array_keys($primeiraLinha);
                if ($map['tel'] === null || $map['secao'] === null) {
                    $map['tel'] = $map['tel'] ?? ($chaves[0] ?? 'A');
                    $map['secao'] = $map['secao'] ?? ($chaves[1] ?? 'B');
                    $map['valor'] = $map['valor'] ?? ($chaves[2] ?? 'C');
                }

                if ($map['duracao_quantidade'] === null && is_array($linhaCabecalho)) {
                    foreach ($linhaCabecalho as $colLetra => $rotulo) {
                        $rn = $this->normalizarRotuloColunaImportacao($rotulo);
                        if ($rn !== '' && (strpos($rn, 'durac') !== false || strpos($rn, 'qtd') !== false || strpos($rn, 'quant') !== false)) {
                            $map['duracao_quantidade'] = $colLetra;
                            break;
                        }
                    }
                }

                if ($map['duracao_quantidade'] === null) {
                    $nCols = count($chaves);
                    if ($nCols === 4) {
                        $map['duracao_quantidade'] = $chaves[3] ?? 'D';
                    } elseif ($nCols >= 7) {
                        $map['duracao_quantidade'] = $chaves[6] ?? 'G';
                    } elseif (isset($chaves[3])) {
                        $map['duracao_quantidade'] = $chaves[3];
                    }
                }

                \Log::info('Mapa de colunas VIVO TABULADOR', $map);

                $batchData = [];
                $registrosInseridos = 0;
                $linhasProcessadas = 0;
                $eventosExistentes = DB::table('telecom_tipo_evento')->pluck('nome_evento')->toArray();
                $eventosCache = array_flip($eventosExistentes);

                foreach ($dados as $idx => $linha) {
                    if ($idx <= $headerRowIndex) continue; // pular cabeÃ§alho
                    // Verificar se a linha tem algum valor
                    $temValor = false;
                    foreach ($linha as $v) { if ($v !== null && $v !== '') { $temValor = true; break; } }
                    if (!$temValor) continue;

                    $tel = isset($linha[$map['tel']]) ? trim(str_replace([' ', '-'], '', (string)$linha[$map['tel']])) : '';
                    $secao = isset($linha[$map['secao']]) ? (string)$linha[$map['secao']] : '';
                    $valor = isset($map['valor']) && array_key_exists($map['valor'], $linha)
                        ? $this->converterCelulaImportacaoParaTexto($linha[$map['valor']])
                        : '0';
                    $duracaoQuantidade = '';
                    if (!empty($map['duracao_quantidade']) && array_key_exists($map['duracao_quantidade'], $linha)) {
                        $duracaoQuantidade = $this->converterCelulaImportacaoParaTexto($linha[$map['duracao_quantidade']]);
                    }

                    // Normalizar valor para ponto
                    $valor = str_replace(',', '.', $valor);
                    if ($valor === '' || !is_numeric($valor)) { $valor = '0'; }

                    // Criar evento automaticamente se nÃ£o existir
                    if (!empty($secao) && !isset($eventosCache[$secao])) {
                        try {
                            DB::table('telecom_tipo_evento')->insert([
                                'nome_evento' => $secao,
                                'descricao_evento' => $secao,
                                'id_operadora' => $idOperadora,
                                've' => 1,
                                'status' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            $eventosCache[$secao] = true;
                        } catch (\Exception $e) {
                            \Log::warning("Erro ao criar evento {$secao}: " . $e->getMessage());
                        }
                    }

                    $batchData[] = [
                        'tel' => $tel ?: '',
                        'secao' => $secao ?: '',
                        'periodo' => '',
                        'data' => '',
                        'hora' => '',
                        'origem_uf_destino' => '',
                        'numero' => '',
                        'duracao_quantidade' => $duracaoQuantidade === null ? '' : (string) $duracaoQuantidade,
                        'tarifa' => '',
                        'valor' => $valor,
                        'valor_cobrado' => $valor,
                        'valor_empresa' => $valor,
                        'nome' => '',
                        'cc' => '',
                        'matricula' => '',
                        'sub_secao' => '',
                        'tipo_imposto' => '',
                        'descricao' => '',
                        'cargo' => '',
                        'nome_local_origem' => '',
                        'nome_local_destino' => '',
                        'codigo_local_origem' => '',
                        'codigo_local_destino' => '',
                        'id_empresa' => $idEmpresa,
                        'id_operadora' => $idOperadora,
                        'id_conta' => $idConta,
                        'data_vencimento' => date('Y-m-d', strtotime($dataVencimento)),
                        'login_usuario' => auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA',
                        'login_alteracao' => auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA',
                        'tipo_importacao' => 2, // 2 = Vivo Tabulador
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (count($batchData) >= 1000) {
                        DB::table('telecom_tratar_importacao')->insert($batchData);
                        $registrosInseridos += count($batchData);
                        $batchData = [];
                    }

                    $linhasProcessadas++;
                }

                if (!empty($batchData)) {
                    DB::table('telecom_tratar_importacao')->insert($batchData);
                    $registrosInseridos += count($batchData);
                }

                DB::commit();

                TelecomResumoAgrupadoService::atualizarGrupo(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $idConta,
                    $dataVencimento
                );

                // ====================================================================
                // REGRAS PÃ“S-IMPORTAÃ‡ÃƒO VIVO TABULADOR (Mesmas do Claro TXT)
                // ====================================================================
                
                // REGRA 1: Normalizar campo tel (remover espaÃ§os e hÃ­fens)
                \Log::info('ðŸ”§ APLICANDO REGRA 1: Normalizando campo tel...');
                $registrosNormalizados = DB::table('telecom_tratar_importacao')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereDate('data_vencimento', $dataVencimento)
                    ->where(function($query) {
                        $query->where('tel', 'LIKE', '% %')
                              ->orWhere('tel', 'LIKE', '%-%');
                    })
                    ->update([
                        'tel' => DB::raw("TRIM(REPLACE(REPLACE(tel, ' ', ''), '-', ''))")
                    ]);
                \Log::info("âœ… REGRA 1: {$registrosNormalizados} registros normalizados");
                
                // REGRA 2: Adicionar C- + nome da conta para registros sem telefone
                \Log::info('ðŸ”§ APLICANDO REGRA 2: Adicionando C- + nome da conta...');
                $registrosComConta = DB::table('telecom_tratar_importacao as tti')
                    ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                    ->where('tti.id_empresa', $idEmpresa)
                    ->where('tti.id_operadora', $idOperadora)
                    ->where('tti.id_conta', $idConta)
                    ->where('tti.data_vencimento', $dataVencimento)
                    ->where(function($query) {
                        $query->whereNull('tti.tel')
                              ->orWhere('tti.tel', '');
                    })
                    ->whereNotNull('c.nome_conta')
                    ->where('c.nome_conta', '!=', '')
                    ->update([
                        'tti.tel' => DB::raw("CONCAT('C-', c.nome_conta)")
                    ]);
                \Log::info("âœ… REGRA 2: {$registrosComConta} registros atualizados com conta");
                
                // REGRA 3: Inserir telefones que nÃ£o existem na tabela telecom_telefones
                \Log::info('ðŸ”§ APLICANDO REGRA 3: Inserindo telefones inexistentes...');
                $telefonesNovos = 0;
                
                // Carregar todos os telefones existentes em cache (otimizaÃ§Ã£o)
                $telefonesExistentes = DB::table('telecom_telefones')
                    ->select('numero_telefone')
                    ->pluck('numero_telefone')
                    ->toArray();
                
                $telefonesCache = array_flip($telefonesExistentes);
                
                // Buscar telefones Ãºnicos dos registros importados que nÃ£o existem
                $telefonesParaInserir = DB::table('telecom_tratar_importacao')
                    ->select('tel')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereDate('data_vencimento', $dataVencimento)
                    ->whereNotNull('tel')
                    ->where('tel', '!=', '')
                    ->distinct()
                    ->get();
                
                foreach ($telefonesParaInserir as $telData) {
                    $tel = $telData->tel;
                    
                    // Verificar se jÃ¡ existe no cache (otimizaÃ§Ã£o)
                    if (!isset($telefonesCache[$tel])) {
                        try {
                            DB::table('telecom_telefones')->insert([
                                'numero_telefone' => $tel,
                                'id_empresa' => $idEmpresa,
                                'id_operadora' => $idOperadora,
                                'id_conta' => $idConta,
                                'status' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            
                            $telefonesNovos++;
                            $telefonesCache[$tel] = true; // Adicionar ao cache
                            \Log::info("ðŸ“± Novo telefone criado: {$tel}");
                        } catch (\Exception $e) {
                            \Log::warning("âš ï¸ Erro ao inserir telefone {$tel}: " . $e->getMessage());
                        }
                    }
                }
                \Log::info("âœ… REGRA 3: {$telefonesNovos} novos telefones inseridos");
                
                // REGRA 4: Inserir eventos que nÃ£o existem na tabela telecom_tipo_evento
                \Log::info('ðŸ”§ APLICANDO REGRA 4: Inserindo eventos inexistentes...');
                $eventosNovos = 0;
                
                // Carregar todos os eventos existentes em cache (otimizaÃ§Ã£o)
                $eventosExistentes = DB::table('telecom_tipo_evento')
                    ->select('nome_evento')
                    ->pluck('nome_evento')
                    ->toArray();
                
                $eventosCache = array_flip($eventosExistentes);
                
                // Buscar seÃ§Ãµes Ãºnicas dos registros importados que nÃ£o existem
                $eventosParaInserir = DB::table('telecom_tratar_importacao')
                    ->select('secao')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereDate('data_vencimento', $dataVencimento)
                    ->whereNotNull('secao')
                    ->where('secao', '!=', '')
                    ->distinct()
                    ->get();
                
                foreach ($eventosParaInserir as $eventoData) {
                    $secao = $eventoData->secao;
                    
                    // Verificar se jÃ¡ existe no cache (otimizaÃ§Ã£o)
                    if (!isset($eventosCache[$secao])) {
                        try {
                            DB::table('telecom_tipo_evento')->insert([
                                'nome_evento' => $secao,
                                'descricao_evento' => $secao,
                                'id_operadora' => $idOperadora,
                                've' => 1,
                                'status' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            
                            $eventosNovos++;
                            $eventosCache[$secao] = true; // Adicionar ao cache
                            \Log::info("ðŸ“ Novo evento criado: {$secao}");
                        } catch (\Exception $e) {
                            \Log::warning("âš ï¸ Erro ao inserir evento {$secao}: " . $e->getMessage());
                        }
                    }
                }
                \Log::info("âœ… REGRA 4: {$eventosNovos} novos eventos inseridos");
                
                // REGRA 5: Atualizar GB, MEDIDA e TIPO via SQL direto
                \Log::info('ðŸ”§ APLICANDO REGRA 5: Atualizando GB, MEDIDA e TIPO via SQL...');
                
                // UPDATE 1: Eventos com GB (reconhece espaÃ§os: "10 GB" ou "10GB")
                $sqlGb = "UPDATE telecom_tipo_evento 
                         SET gb = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nome_evento, 'GB', 1), ' ', -1) AS UNSIGNED),
                             medida = 'GB',
                             tipo = 'PACOTE',
                             updated_at = NOW()
                         WHERE nome_evento LIKE '%GB%' 
                           AND nome_evento REGEXP '[0-9]'";
                
                DB::statement($sqlGb);
                $totalGbSql = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE GB: {$totalGbSql} eventos atualizados");
                
                // UPDATE 2: Eventos com MB (reconhece espaÃ§os: "5 MB" ou "5MB")
                $sqlMb = "UPDATE telecom_tipo_evento 
                         SET gb = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nome_evento, 'MB', 1), ' ', -1) AS UNSIGNED),
                             medida = 'MB',
                             tipo = 'PACOTE',
                             updated_at = NOW()
                         WHERE nome_evento LIKE '%MB%' 
                           AND nome_evento REGEXP '[0-9]'";
                
                DB::statement($sqlMb);
                $totalMbSql = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE MB: {$totalMbSql} eventos atualizados");
                
                // UPDATE 3: Eventos com gb=0
                $sqlConsumo = "UPDATE telecom_tipo_evento 
                              SET gb = '',
                                  medida = '',
                                  tipo = 'CONSUMO',
                                  updated_at = NOW()
                              WHERE gb = '0'";
                
                DB::statement($sqlConsumo);
                $totalConsumo = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE CONSUMO: {$totalConsumo} eventos atualizados");
                
                // UPDATE 4: Eventos com nome_evento contendo 'Passaporte'
                $sqlPassaporte = "UPDATE telecom_tipo_evento 
                                  SET tipo = 'PCT INT',
                                      updated_at = NOW()
                                  WHERE nome_evento LIKE '%Passaporte%'";
                
                DB::statement($sqlPassaporte);
                $totalPassaporte = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE PCT INT: {$totalPassaporte} eventos atualizados");
                
                $totalGeralRegra5 = $totalGbSql + $totalMbSql + $totalConsumo + $totalPassaporte;
                
                // UPDATE 5 (FINAL): Eventos com nome_evento contendo 'BÃ´nus', 'BÃ”NUS' ou 'Bonus' em qualquer posiÃ§Ã£o
                // Este UPDATE deve ser o Ãºltimo para sobrescrever outros tipos
                $sqlBonus = "UPDATE telecom_tipo_evento 
                             SET tipo = 'BONUS',
                                 updated_at = NOW()
                             WHERE nome_evento LIKE '%BÃ´nus%' 
                                OR nome_evento LIKE '%BÃ”NUS%'
                                OR nome_evento LIKE '%Bonus%'";
                
                DB::statement($sqlBonus);
                $totalBonus = DB::select("SELECT ROW_COUNT() as total")[0]->total ?? 0;
                \Log::info("âœ… UPDATE BONUS (FINAL): {$totalBonus} eventos atualizados");
                
                // Restaurar configuraÃ§Ãµes MySQL
                DB::statement('SET SESSION autocommit = 1'); // Restaura autocommit

                // Calcular tempo de execuÃ§Ã£o
                $tempoExecucao = microtime(true) - $inicioImportacao;
                $tempoFormatado = number_format($tempoExecucao, 2);
                
                $mensagem = "âœ… IMPORTAÃ‡ÃƒO VIVO TABULADOR CONCLUÃDA!\n\n";
                $mensagem .= "ðŸ“‹ Registros inseridos: {$registrosInseridos}\n";
                $mensagem .= "â±ï¸ Tempo de execuÃ§Ã£o: {$tempoFormatado} segundos\n";
                $mensagem .= "ðŸ“Š Linhas processadas: {$linhasProcessadas}\n";
                $mensagem .= "ðŸ”§ Registros normalizados (tel): {$registrosNormalizados}\n";
                $mensagem .= "ðŸ”§ Registros com conta (C-): {$registrosComConta}\n";
                $mensagem .= "ðŸ“± Novos telefones criados: {$telefonesNovos}\n";
                $mensagem .= "ðŸ“ Novos eventos criados: {$eventosNovos}\n";
                $mensagem .= "ðŸ“¦ Eventos atualizados (REGRA 5): {$totalGeralRegra5}";

                return redirect()->back()->with('success', $mensagem);
            }

            elseif ($tipoImportacao === 'vivo_txt') {
                return $this->importarVivoArquivoTxt($request, $arquivo, $idEmpresa);
            }

            // ====================================================================
            // TIPO: DADOS CADASTRAIS - SCRIPT DE VÃNCULOS
            // ====================================================================
            elseif ($tipoImportacao === 'dados_cadastrais') {
                \Log::info('ðŸš€ INICIANDO IMPORTAÃ‡ÃƒO DADOS CADASTRAIS (Script de VÃ­nculos)');
                
                // Limpar tabela
                \Log::info('Limpando tabela telecom_tratar_importacao_cadastro...');
                DB::table('telecom_tratar_importacao_cadastro')->truncate();
                
                // Ler arquivo Excel
                $extensao = strtolower($arquivo->getClientOriginalExtension());
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($arquivo->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                $dados = $worksheet->toArray();
                
                \Log::info('Total de linhas no arquivo: ' . count($dados));
                
                if (empty($dados) || count($dados) < 2) {
                    throw new \Exception('Arquivo vazio ou sem dados vÃ¡lidos.');
                }
                
                // Processar linhas (ignorando linha 0 - cabeÃ§alho)
                $dadosParaInserir = [];
                $linhasIgnoradas = 0;
                $registrosInseridos = 0;
                
                for ($i = 1; $i < count($dados); $i++) {
                    $linha = $dados[$i];
                    
                    $temValor = false;
                    foreach ($linha as $valor) {
                        if ($valor !== null && $valor !== '') {
                            $temValor = true;
                            break;
                        }
                    }
                    
                    if (!$temValor) {
                        $linhasIgnoradas++;
                        continue;
                    }
                    
                    $registro = [
                        'colaborador' => isset($linha[0]) && $linha[0] !== '' ? trim($linha[0]) : null,
                        'telefone' => isset($linha[1]) && $linha[1] !== '' ? trim($linha[1]) : null,
                        'plano' => isset($linha[2]) && $linha[2] !== '' ? trim($linha[2]) : null,
                        'valor' => isset($linha[3]) && $linha[3] !== '' ? $linha[3] : null,
                        'contratados' => isset($linha[4]) && $linha[4] !== '' ? trim($linha[4]) : null,
                        'cc1' => isset($linha[5]) && $linha[5] !== '' ? trim($linha[5]) : null,
                        'cc2' => isset($linha[6]) && $linha[6] !== '' ? trim($linha[6]) : null,
                        'cc3' => isset($linha[7]) && $linha[7] !== '' ? trim($linha[7]) : null,
                        'id_empresa' => $idEmpresa,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                    
                    $dadosParaInserir[] = $registro;
                }
                
                \Log::info('Total de registros para inserir: ' . count($dadosParaInserir));
                
                if (!empty($dadosParaInserir)) {
                    // Inserir em lotes de 100
                    $lotes = array_chunk($dadosParaInserir, 100);
                    foreach ($lotes as $lote) {
                        DB::table('telecom_tratar_importacao_cadastro')->insert($lote);
                    }
                    
                    $registrosInseridos = count($dadosParaInserir);
                    \Log::info('Registros inseridos: ' . $registrosInseridos);
                }

                DB::commit();

                $mensagem = "Importação de dados cadastrais gravada com sucesso.\n\n";
                $mensagem .= "Registros importados: {$registrosInseridos}\n";
                $mensagem .= "Linhas ignoradas: {$linhasIgnoradas}\n\n";
                $mensagem .= "Use o botão \"Mostrar dados cadastrais\" para conferir os registros e \"Concluir\" para aplicar a regra (atualizar existentes e transferir novos telefones).";

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'tipo' => 'dados_cadastrais',
                        'message' => $mensagem,
                        'registros' => $registrosInseridos,
                    ]);
                }

                return redirect()->back()->with('success', $mensagem);
            }

            elseif ($tipoImportacao === 'nota_fiscal') {
                $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
                if ($extensao !== 'pdf') {
                    DB::rollBack();
                    $mensagem = 'Para Importar Nota Fiscal, selecione um arquivo em formato PDF.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'tipo' => 'nota_fiscal',
                            'message' => $mensagem,
                        ], 422);
                    }

                    return redirect()->back()->with('error', $mensagem)->withInput();
                }

                $resultado = app(TransportadoraNotaFiscalImportacaoService::class)
                    ->importarPdf($arquivo->getRealPath());

                DB::commit();

                $mensagem = 'Importação de nota fiscal concluída com sucesso.' . "\n\n";
                $mensagem .= 'Registros gravados: ' . $resultado['inseridos'] . "\n";
                if (!empty($resultado['atualizados'])) {
                    $mensagem .= 'Registros atualizados: ' . $resultado['atualizados'] . "\n";
                }
                if (!empty($resultado['ignorados'])) {
                    $mensagem .= 'Registros ignorados: ' . $resultado['ignorados'] . "\n";
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'tipo' => 'nota_fiscal',
                        'message' => $mensagem,
                        'registros' => $resultado['inseridos'],
                    ]);
                }

                return redirect()->back()->with('success', $mensagem);
            }

            elseif ($tipoImportacao === 'extrato_sicob') {
                $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
                $mime = strtolower((string) $arquivo->getMimeType());
                if ($extensao !== 'pdf' && !str_contains($mime, 'pdf')) {
                    DB::rollBack();
                    $mensagem = 'Para Importar Extrato SICOB, selecione um arquivo em formato PDF.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'tipo' => 'extrato_sicob',
                            'message' => $mensagem,
                        ], 422);
                    }

                    return redirect()->back()->with('error', $mensagem)->withInput();
                }

                $resultado = app(TransportadoraExtratoSicobImportacaoService::class)
                    ->importar($arquivo->getRealPath(), 'pdf');

                DB::commit();

                $mensagem = 'Importação do extrato SICOB concluída com sucesso.' . "\n\n";
                $mensagem .= 'Registros gravados: ' . $resultado['inseridos'] . "\n";
                if (!empty($resultado['ignorados'])) {
                    $mensagem .= 'Registros ignorados: ' . $resultado['ignorados'] . "\n";
                }
                if (!empty($resultado['removidos_nulos'])) {
                    $mensagem .= 'Registros sem valor removidos: ' . $resultado['removidos_nulos'] . "\n";
                }
                if (!empty($resultado['removidos_duplicados'])) {
                    $mensagem .= 'Registros duplicados removidos: ' . $resultado['removidos_duplicados'] . "\n";
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'tipo' => 'extrato_sicob',
                        'message' => $mensagem,
                        'registros' => $resultado['inseridos'],
                    ]);
                }

                return redirect()->back()->with('success', $mensagem);
            }

            elseif ($tipoImportacao === 'manifesto_centro_sul') {
                $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
                $mime = strtolower((string) $arquivo->getMimeType());
                if ($extensao !== 'pdf' && !str_contains($mime, 'pdf')) {
                    DB::rollBack();
                    $mensagem = 'Para Importar Manifesto CS, selecione um arquivo em formato PDF.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'tipo' => 'manifesto_centro_sul',
                            'message' => $mensagem,
                        ], 422);
                    }

                    return redirect()->back()->with('error', $mensagem)->withInput();
                }

                $tomador = TransportadoraNomeTomador::query()->find($request->input('id_tomador'));
                if ($tomador === null) {
                    DB::rollBack();
                    $mensagem = 'Selecione a empresa cadastrada como tomador.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'tipo' => 'manifesto_centro_sul',
                            'message' => $mensagem,
                        ], 422);
                    }

                    return redirect()->back()->with('error', $mensagem)->withInput();
                }

                $resultado = app(TransportadoraManifestoCentroSulImportacaoService::class)->importar(
                    $arquivo->getRealPath(),
                    (string) $request->input('data_chegada'),
                    trim((string) $tomador->nome_tomador),
                    trim((string) $tomador->numero_documento_tomador)
                );

                DB::commit();

                $mensagem = 'Importação do manifesto CS concluída com sucesso.' . "\n\n";
                $mensagem .= 'Registros gravados: ' . $resultado['inseridos'] . "\n";
                if (!empty($resultado['ignorados'])) {
                    $mensagem .= 'Registros ignorados: ' . $resultado['ignorados'] . "\n";
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'tipo' => 'manifesto_centro_sul',
                        'message' => $mensagem,
                        'registros' => $resultado['inseridos'],
                    ]);
                }

                return redirect()->back()->with('success', $mensagem);
            }

            elseif ($tipoImportacao === 'manifesto_rte') {
                $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
                $mime = strtolower((string) $arquivo->getMimeType());
                if ($extensao !== 'pdf' && !str_contains($mime, 'pdf')) {
                    DB::rollBack();
                    $mensagem = 'Para Importar Manifesto RTE, selecione um arquivo em formato PDF.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'tipo' => 'manifesto_rte',
                            'message' => $mensagem,
                        ], 422);
                    }

                    return redirect()->back()->with('error', $mensagem)->withInput();
                }

                $tomadorRte = TransportadoraNomeTomador::query()->find($request->input('id_tomador'));
                if ($tomadorRte === null) {
                    DB::rollBack();
                    $mensagem = 'Selecione a empresa cadastrada como tomador.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'tipo' => 'manifesto_rte',
                            'message' => $mensagem,
                        ], 422);
                    }

                    return redirect()->back()->with('error', $mensagem)->withInput();
                }

                $resultado = app(TransportadoraManifestoRteImportacaoService::class)->importar(
                    $arquivo->getRealPath(),
                    trim((string) $tomadorRte->nome_tomador),
                    trim((string) $tomadorRte->numero_documento_tomador),
                    (string) $request->input('data_chegada')
                );

                DB::commit();

                $mensagem = 'Importação do manifesto RTE concluída com sucesso.' . "\n\n";
                $mensagem .= 'Registros gravados: ' . $resultado['inseridos'] . "\n";
                if (!empty($resultado['ignorados'])) {
                    $mensagem .= 'Registros ignorados: ' . $resultado['ignorados'] . "\n";
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'tipo' => 'manifesto_rte',
                        'message' => $mensagem,
                        'registros' => $resultado['inseridos'],
                    ]);
                }

                return redirect()->back()->with('success', $mensagem);
            }


        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('âŒ Erro na importaÃ§Ã£o', [
                'tipo' => $tipoImportacao,
                'erro' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }
            
            return redirect()->back()->with('error', 'Erro na importaÃ§Ã£o: ' . $e->getMessage());
        }
    }

    private function importarVivoArquivoTxt(Request $request, $arquivo, $idEmpresa)
    {
        $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
        if ($extensao !== 'txt') {
            DB::rollBack();
            $mensagem = 'Para Importar Vivo Arq TXT, selecione um arquivo .TXT da conta eletrônica.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'tipo' => 'vivo_txt',
                    'message' => $mensagem,
                ], 422);
            }

            return redirect()->back()->with('error', $mensagem)->withInput();
        }

        $parser = new VivoContaEletronicaTxtService();
        $registros = $parser->ler($arquivo->getRealPath());
        $agora = now();
        $login = auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA';
        $nomeArquivo = $arquivo->getClientOriginalName();
        $idOperadora = $request->input('id_operadora');
        $idConta = $request->input('id_conta');
        $vencimento = $request->input('data_vencimento');

        DB::table('telecom_recebe_vivo_txt')
            ->where('id_conta', $idConta)
            ->where('data_vencimento', $vencimento)
            ->delete();

        $lote = [];
        $total = 0;
        foreach ($registros as $registro) {
            $lote[] = [
                'id_empresa' => $idEmpresa,
                'id_operadora' => $idOperadora,
                'id_conta' => $idConta,
                'data_vencimento' => $vencimento,
                'conta_arquivo' => $registro['conta_arquivo'],
                'tipo_registro' => $registro['tipo_registro'],
                'grupo' => $registro['grupo'],
                'telefone' => $registro['telefone'],
                'data_evento' => $registro['data_evento'],
                'periodo_inicio' => $registro['periodo_inicio'],
                'periodo_fim' => $registro['periodo_fim'],
                'secao' => $registro['secao'] !== null ? mb_substr((string) $registro['secao'], 0, 160) : null,
                'destino' => $registro['destino'] !== null ? mb_substr((string) $registro['destino'], 0, 40) : null,
                'quantidade' => $registro['quantidade'],
                'unidade' => $registro['unidade'],
                'valor' => $registro['valor'] ?? 0,
                'nome_arquivo' => mb_substr((string) $nomeArquivo, 0, 255),
                'login_usuario' => mb_substr((string) $login, 0, 100),
                'created_at' => $agora,
                'updated_at' => $agora,
            ];

            if (count($lote) >= 500) {
                DB::table('telecom_recebe_vivo_txt')->insert($lote);
                $total += count($lote);
                $lote = [];
            }
        }

        if ($lote) {
            DB::table('telecom_recebe_vivo_txt')->insert($lote);
            $total += count($lote);
        }

        VivoRecebeTxtTotalService::atualizar();

        DB::commit();

        $mensagem = "Importação Vivo Arq TXT gravada em telecom_recebe_vivo_txt.\n\n";
        $mensagem .= "Registros importados: {$total}\n";
        $mensagem .= "Arquivo: {$nomeArquivo}";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'tipo' => 'vivo_txt',
                'message' => $mensagem,
                'registros' => $total,
            ]);
        }

        return redirect()->back()->with('success', $mensagem);
    }

    public function listarRecebeVivoTxt(Request $request)
    {
        try {
            $linhas = DB::table('telecom_recebe_vivo_txt as v')
                ->leftJoin('telecom_empresas as e', 'e.id', '=', 'v.id_empresa')
                ->leftJoin('telecom_operadoras as o', 'o.id', '=', 'v.id_operadora')
                ->leftJoin('telecom_contas as c', 'c.id', '=', 'v.id_conta')
                ->selectRaw('
                    v.id_empresa,
                    v.id_operadora,
                    v.id_conta,
                    v.data_vencimento,
                    COALESCE(MAX(e.nome_fantasia), "N/A") as empresa,
                    COALESCE(MAX(o.nome_operadora), "N/A") as operadora,
                    COALESCE(MAX(c.nome_conta), "N/A") as conta,
                    COUNT(DISTINCT v.telefone) as qtd_telefones,
                    COALESCE(SUM(CASE WHEN v.duplicado = 0 THEN v.valor ELSE 0 END), 0) as valor_total
                ')
                ->groupBy('v.id_empresa', 'v.id_operadora', 'v.id_conta', 'v.data_vencimento')
                ->orderBy('v.data_vencimento', 'desc')
                ->get()
                ->map(function ($item) {
                    $vencimento = '';
                    if (!empty($item->data_vencimento)) {
                        $vencimento = substr((string) $item->data_vencimento, 0, 10);
                    }

                    return [
                        'id_empresa' => (int) $item->id_empresa,
                        'id_operadora' => (int) $item->id_operadora,
                        'id_conta' => (int) $item->id_conta,
                        'empresa' => $item->empresa,
                        'operadora' => $item->operadora,
                        'conta' => $item->conta,
                        'data_vencimento' => $vencimento,
                        'qtd_telefones' => (int) $item->qtd_telefones,
                        'valor_total' => (float) $item->valor_total,
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'dados' => $linhas,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar telecom_recebe_vivo_txt: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar o arquivo Vivo TXT.',
            ], 500);
        }
    }

    public function excluirRecebeVivoTxt(Request $request)
    {
        try {
            $idEmpresa = (int) $request->input('id_empresa');
            $idOperadora = (int) $request->input('id_operadora');
            $idConta = (int) $request->input('id_conta');
            $dataVencimentoInput = (string) $request->input('data_vencimento');
            $dataVencimento = null;

            if (strpos($dataVencimentoInput, '/') !== false) {
                $partes = explode('/', $dataVencimentoInput);
                if (count($partes) === 3) {
                    $dataVencimento = $partes[2] . '-' . $partes[1] . '-' . $partes[0];
                }
            } elseif ($dataVencimentoInput !== '') {
                $timestamp = strtotime($dataVencimentoInput);
                $dataVencimento = $timestamp !== false ? date('Y-m-d', $timestamp) : $dataVencimentoInput;
            }

            if (!$idEmpresa || !$idOperadora || !$idConta || !$dataVencimento) {
                return response()->json([
                    'success' => false,
                    'message' => 'Parâmetros obrigatórios não fornecidos.',
                ], 400);
            }

            $excluidos = DB::table('telecom_recebe_vivo_txt')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->whereDate('data_vencimento', $dataVencimento)
                ->delete();

            VivoRecebeTxtTotalService::atualizar();

            return response()->json([
                'success' => true,
                'message' => $excluidos > 0
                    ? 'Importação do arquivo Vivo TXT excluída.'
                    : 'Não havia registros para excluir.',
                'excluidos' => $excluidos,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao excluir telecom_recebe_vivo_txt: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir o arquivo Vivo TXT.',
            ], 500);
        }
    }

    public function transferirRecebeVivoTxt(Request $request)
    {
        try {
            $idEmpresa = (int) $request->input('id_empresa');
            $idOperadora = (int) $request->input('id_operadora');
            $idConta = (int) $request->input('id_conta');
            $dataVencimento = $this->normalizarDataVencimentoVivoTxt((string) $request->input('data_vencimento'));

            if (!$idEmpresa || !$idOperadora || !$idConta || !$dataVencimento) {
                return response()->json([
                    'success' => false,
                    'message' => 'Parâmetros obrigatórios não fornecidos.',
                ], 400);
            }

            $jaExiste = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->whereDate('data_vencimento', $dataVencimento)
                ->exists();

            if ($jaExiste) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este vencimento já está na importação de telefonia. Exclua esse lote antes de transferir novamente.',
                ], 409);
            }

            $login = auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA';
            $agora = now();
            $inseridos = 0;

            DB::table('telecom_recebe_vivo_txt')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->whereDate('data_vencimento', $dataVencimento)
                ->where('duplicado', 0)
                ->where('valor', '<>', 0)
                ->orderBy('id')
                ->chunk(500, function ($linhas) use ($login, $agora, &$inseridos) {
                    $lote = [];
                    foreach ($linhas as $linha) {
                        $lote[] = $this->mapearVivoTxtParaTabulador($linha, $login, $agora);
                    }
                    if ($lote !== []) {
                        DB::table('telecom_tratar_importacao')->insert($lote);
                        $inseridos += count($lote);
                    }
                });

            if ($inseridos === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não há registros considerados com valor para transferir neste vencimento.',
                ], 422);
            }

            $regras = $this->aplicarTratamentosImportacaoVivoTabulador(
                $idEmpresa,
                $idOperadora,
                $idConta,
                $dataVencimento
            );

            TelecomResumoAgrupadoService::atualizarGrupo(
                TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                $idEmpresa,
                $idOperadora,
                $idConta,
                $dataVencimento
            );

            return response()->json([
                'success' => true,
                'message' => 'Transferência concluída. '
                    . $inseridos . ' registros considerados foram enviados para a importação Vivo Tabulador. '
                    . 'Telefones normalizados: ' . $regras['normalizados'] . '. '
                    . 'Telefones com conta: ' . $regras['com_conta'] . '. '
                    . 'Novos telefones: ' . $regras['telefones_novos'] . '. '
                    . 'Novos eventos: ' . $regras['eventos_novos'] . '.',
                'inseridos' => $inseridos,
                'regras' => $regras,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao transferir telecom_recebe_vivo_txt: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao transferir os registros do arquivo Vivo TXT.',
            ], 500);
        }
    }

    private function normalizarDataVencimentoVivoTxt(string $dataVencimentoInput): ?string
    {
        if (strpos($dataVencimentoInput, '/') !== false) {
            $partes = explode('/', $dataVencimentoInput);
            if (count($partes) === 3) {
                return $partes[2] . '-' . $partes[1] . '-' . $partes[0];
            }
        }

        if ($dataVencimentoInput === '') {
            return null;
        }

        $timestamp = strtotime($dataVencimentoInput);

        return $timestamp !== false ? date('Y-m-d', $timestamp) : $dataVencimentoInput;
    }

    private function mapearVivoTxtParaTabulador(object $linha, string $login, $agora): array
    {
        $tel = trim(str_replace([' ', '-'], '', (string) ($linha->telefone ?? '')));

        $periodo = '';
        $inicio = !empty($linha->periodo_inicio) ? substr((string) $linha->periodo_inicio, 0, 10) : '';
        $fim = !empty($linha->periodo_fim) ? substr((string) $linha->periodo_fim, 0, 10) : '';
        if ($inicio !== '' && $fim !== '') {
            $periodo = $inicio . ' a ' . $fim;
        } else {
            $periodo = $inicio !== '' ? $inicio : $fim;
        }

        $data = '';
        $hora = '';
        if (!empty($linha->data_evento)) {
            $timestamp = strtotime((string) $linha->data_evento);
            if ($timestamp !== false) {
                $data = date('Y-m-d', $timestamp);
                $hora = date('H:i:s', $timestamp);
            }
        }

        $duracao = '';
        if ($linha->quantidade !== null && $linha->quantidade !== '') {
            $duracao = (string) $linha->quantidade;
            if (!empty($linha->unidade)) {
                $duracao .= ' ' . $linha->unidade;
            }
        }

        $valor = number_format((float) $linha->valor, 2, '.', '');

        return [
            'tel' => $tel,
            'secao' => (string) ($linha->secao ?? ''),
            'periodo' => $periodo,
            'data' => $data,
            'hora' => $hora,
            'origem_uf_destino' => '',
            'numero' => (string) ($linha->destino ?? ''),
            'duracao_quantidade' => $duracao,
            'tarifa' => '',
            'valor' => $valor,
            'valor_cobrado' => $valor,
            'valor_empresa' => $valor,
            'nome' => '',
            'cc' => '',
            'matricula' => '',
            'sub_secao' => '',
            'tipo_imposto' => '',
            'descricao' => '',
            'cargo' => '',
            'nome_local_origem' => '',
            'nome_local_destino' => '',
            'codigo_local_origem' => '',
            'codigo_local_destino' => '',
            'id_empresa' => $linha->id_empresa,
            'id_operadora' => $linha->id_operadora,
            'id_conta' => $linha->id_conta,
            'data_vencimento' => substr((string) $linha->data_vencimento, 0, 10),
            'login_usuario' => $login,
            'login_alteracao' => $login,
            'tipo_importacao' => 2,
            'created_at' => $agora,
            'updated_at' => $agora,
        ];
    }

    private function aplicarTratamentosImportacaoVivoTabulador($idEmpresa, $idOperadora, $idConta, $dataVencimento): array
    {
        DB::statement('SET SESSION sql_mode = ""');

        $registrosNormalizados = DB::table('telecom_tratar_importacao')
            ->where('id_empresa', $idEmpresa)
            ->where('id_operadora', $idOperadora)
            ->where('id_conta', $idConta)
            ->whereDate('data_vencimento', $dataVencimento)
            ->where(function ($query) {
                $query->where('tel', 'LIKE', '% %')
                    ->orWhere('tel', 'LIKE', '%-%');
            })
            ->update([
                'tel' => DB::raw("TRIM(REPLACE(REPLACE(tel, ' ', ''), '-', ''))"),
            ]);

        $registrosComConta = DB::table('telecom_tratar_importacao as tti')
            ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
            ->where('tti.id_empresa', $idEmpresa)
            ->where('tti.id_operadora', $idOperadora)
            ->where('tti.id_conta', $idConta)
            ->whereDate('tti.data_vencimento', $dataVencimento)
            ->where(function ($query) {
                $query->whereNull('tti.tel')->orWhere('tti.tel', '');
            })
            ->whereNotNull('c.nome_conta')
            ->where('c.nome_conta', '!=', '')
            ->update([
                'tti.tel' => DB::raw("CONCAT('C-', c.nome_conta)"),
            ]);

        $telefonesCache = array_flip(
            DB::table('telecom_telefones')->pluck('numero_telefone')->toArray()
        );
        $telefonesNovos = 0;
        $telefonesParaInserir = DB::table('telecom_tratar_importacao')
            ->select('tel')
            ->where('id_empresa', $idEmpresa)
            ->where('id_operadora', $idOperadora)
            ->where('id_conta', $idConta)
            ->whereDate('data_vencimento', $dataVencimento)
            ->whereNotNull('tel')
            ->where('tel', '!=', '')
            ->distinct()
            ->get();

        foreach ($telefonesParaInserir as $telData) {
            $tel = $telData->tel;
            if (isset($telefonesCache[$tel])) {
                continue;
            }
            try {
                DB::table('telecom_telefones')->insert([
                    'numero_telefone' => $tel,
                    'id_empresa' => $idEmpresa,
                    'id_operadora' => $idOperadora,
                    'id_conta' => $idConta,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $telefonesNovos++;
                $telefonesCache[$tel] = true;
            } catch (\Exception $e) {
                \Log::warning('Erro ao inserir telefone ' . $tel . ': ' . $e->getMessage());
            }
        }

        $eventosCache = array_flip(
            DB::table('telecom_tipo_evento')->pluck('nome_evento')->toArray()
        );
        $eventosNovos = 0;
        $eventosParaInserir = DB::table('telecom_tratar_importacao')
            ->select('secao')
            ->where('id_empresa', $idEmpresa)
            ->where('id_operadora', $idOperadora)
            ->where('id_conta', $idConta)
            ->whereDate('data_vencimento', $dataVencimento)
            ->whereNotNull('secao')
            ->where('secao', '!=', '')
            ->distinct()
            ->get();

        foreach ($eventosParaInserir as $eventoData) {
            $secao = $eventoData->secao;
            if (isset($eventosCache[$secao])) {
                continue;
            }
            try {
                DB::table('telecom_tipo_evento')->insert([
                    'nome_evento' => $secao,
                    'descricao_evento' => $secao,
                    'id_operadora' => $idOperadora,
                    've' => 1,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $eventosNovos++;
                $eventosCache[$secao] = true;
            } catch (\Exception $e) {
                \Log::warning('Erro ao inserir evento ' . $secao . ': ' . $e->getMessage());
            }
        }

        DB::statement("UPDATE telecom_tipo_evento
            SET gb = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nome_evento, 'GB', 1), ' ', -1) AS UNSIGNED),
                medida = 'GB',
                tipo = 'PACOTE',
                updated_at = NOW()
            WHERE nome_evento LIKE '%GB%'
              AND nome_evento REGEXP '[0-9]'");

        DB::statement("UPDATE telecom_tipo_evento
            SET gb = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nome_evento, 'MB', 1), ' ', -1) AS UNSIGNED),
                medida = 'MB',
                tipo = 'PACOTE',
                updated_at = NOW()
            WHERE nome_evento LIKE '%MB%'
              AND nome_evento REGEXP '[0-9]'");

        DB::statement("UPDATE telecom_tipo_evento
            SET gb = '',
                medida = '',
                tipo = 'CONSUMO',
                updated_at = NOW()
            WHERE gb = '0'");

        DB::statement("UPDATE telecom_tipo_evento
            SET tipo = 'PCT INT',
                updated_at = NOW()
            WHERE nome_evento LIKE '%Passaporte%'");

        DB::statement("UPDATE telecom_tipo_evento
            SET tipo = 'BONUS',
                updated_at = NOW()
            WHERE nome_evento LIKE '%Bônus%'
               OR nome_evento LIKE '%BÔNUS%'
               OR nome_evento LIKE '%Bonus%'
               OR nome_evento LIKE '%BÃ´nus%'
               OR nome_evento LIKE '%BÃ”NUS%'");

        return [
            'normalizados' => (int) $registrosNormalizados,
            'com_conta' => (int) $registrosComConta,
            'telefones_novos' => $telefonesNovos,
            'eventos_novos' => $eventosNovos,
        ];
    }

    public function listarTelefonesRecebeVivoTxt()
    {
        try {
            $telefones = DB::table('telecom_recebe_vivo_txt')
                ->whereNotNull('telefone')
                ->where('telefone', '<>', '')
                ->distinct()
                ->orderBy('telefone')
                ->pluck('telefone')
                ->values();

            return response()->json([
                'success' => true,
                'telefones' => $telefones,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar telefones de telecom_recebe_vivo_txt: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar os telefones importados.',
            ], 500);
        }
    }

    public function detalharRecebeVivoTxt(Request $request)
    {
        try {
            $telefone = trim((string) $request->input('telefone', ''));
            if ($telefone === '') {
                return response()->json([
                    'success' => true,
                    'dados' => [],
                ]);
            }

            $linhas = DB::table('telecom_recebe_vivo_txt as v')
                ->leftJoin('telecom_empresas as e', 'e.id', '=', 'v.id_empresa')
                ->leftJoin('telecom_operadoras as o', 'o.id', '=', 'v.id_operadora')
                ->leftJoin('telecom_contas as c', 'c.id', '=', 'v.id_conta')
                ->where('v.telefone', $telefone)
                ->when($request->input('valor') === 'acima_zero', function ($query) {
                    $query->where('v.valor', '>', 0);
                })
                ->when($request->input('considerado') === 'considerados', function ($query) {
                    $query->where('v.duplicado', 0);
                })
                ->when($request->input('considerado') === 'nao_considerados', function ($query) {
                    $query->where('v.duplicado', 1);
                })
                ->orderBy('v.valor', 'desc')
                ->orderBy('v.data_vencimento', 'desc')
                ->orderBy('v.id')
                ->select(
                    'e.nome_fantasia as empresa',
                    'o.nome_operadora as operadora',
                    'c.nome_conta as conta',
                    'v.data_vencimento',
                    'v.conta_arquivo',
                    'v.tipo_registro',
                    'v.grupo',
                    'v.telefone',
                    'v.data_evento',
                    'v.periodo_inicio',
                    'v.periodo_fim',
                    'v.secao',
                    'v.destino',
                    'v.quantidade',
                    'v.unidade',
                    'v.valor',
                    'v.duplicado',
                    'v.nome_arquivo'
                )
                ->get()
                ->map(function ($item) {
                    $dataEvento = '';
                    if (!empty($item->data_evento)) {
                        $dataEvento = date('d/m/Y H:i:s', strtotime($item->data_evento));
                    }

                    return [
                        'empresa' => $item->empresa ?: 'N/A',
                        'operadora' => $item->operadora ?: 'N/A',
                        'conta' => $item->conta ?: 'N/A',
                        'data_vencimento' => !empty($item->data_vencimento) ? substr((string) $item->data_vencimento, 0, 10) : '',
                        'conta_arquivo' => $item->conta_arquivo,
                        'tipo_registro' => $item->tipo_registro,
                        'grupo' => $item->grupo,
                        'telefone' => $item->telefone,
                        'data_evento' => $dataEvento,
                        'periodo_inicio' => !empty($item->periodo_inicio) ? date('d/m/Y', strtotime($item->periodo_inicio)) : '',
                        'periodo_fim' => !empty($item->periodo_fim) ? date('d/m/Y', strtotime($item->periodo_fim)) : '',
                        'secao' => $item->secao,
                        'destino' => $item->destino,
                        'quantidade' => $item->quantidade,
                        'unidade' => $item->unidade,
                        'valor' => $item->valor,
                        'duplicado' => (int) $item->duplicado === 1,
                        'nome_arquivo' => $item->nome_arquivo,
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'dados' => $linhas,
                'total' => $linhas->count(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            \Log::error('Erro ao detalhar telecom_recebe_vivo_txt: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao detalhar o telefone do arquivo Vivo TXT.',
            ], 500);
        }
    }

    public function listarDadosCadastrais()
    {
        try {
            $registros = DB::table('telecom_tratar_importacao_cadastro as tic')
                ->leftJoin('telecom_empresas as te', 'te.id', '=', 'tic.id_empresa')
                ->select(
                    'tic.id',
                    'tic.colaborador',
                    'tic.telefone',
                    'tic.plano',
                    'tic.valor',
                    'tic.contratados',
                    'tic.cc1',
                    'tic.cc2',
                    'tic.cc3',
                    'tic.id_empresa',
                    'te.nome_fantasia as empresa'
                )
                ->orderBy('tic.id')
                ->get();

            return response()->json([
                'success' => true,
                'dados' => $registros,
                'total' => $registros->count(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar dados cadastrais importados: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar dados cadastrais.',
            ], 500);
        }
    }

    public function excluirDadosCadastrais()
    {
        try {
            $total = DB::table('telecom_tratar_importacao_cadastro')->count();
            DB::table('telecom_tratar_importacao_cadastro')->delete();

            return response()->json([
                'success' => true,
                'message' => $total > 0
                    ? "{$total} registros excluídos. A tabela de dados cadastrais foi limpa."
                    : 'Não havia registros para excluir.',
                'excluidos' => $total,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao excluir dados cadastrais importados: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir os registros.',
            ], 500);
        }
    }

    public function concluirDadosCadastrais(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '8192M');

        $total = DB::table('telecom_tratar_importacao_cadastro')->count();
        if ($total === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Não há registros de dados cadastrais para concluir.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $idEmpresa = $request->filled('id_empresa') ? (int) $request->input('id_empresa') : null;
            $resultado = $this->aplicarRegraDadosCadastrais($idEmpresa);
            DB::table('telecom_tratar_importacao_cadastro')->delete();
            DB::commit();

            $mensagem = "Regra de dados cadastrais concluída.\n\n";
            $mensagem .= "Colaboradores criados: {$resultado['colaboradores_criados']}\n";
            $mensagem .= "Telefones atualizados: {$resultado['telefones_atualizados']}\n";
            $mensagem .= "Telefones novos transferidos: {$resultado['telefones_novos']}\n";
            $mensagem .= "A tabela de importação cadastral foi limpa.";

            return response()->json([
                'success' => true,
                'message' => $mensagem,
                'resumo' => $resultado,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erro ao concluir dados cadastrais: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao concluir a regra de dados cadastrais: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function aplicarRegraDadosCadastrais(?int $idEmpresa = null): array
    {
        $colaboradoresCriados = 0;
        $colaboradoresAtualizados = 0;
        $ccCriados = 0;
        $ccAtualizados = 0;
        $telefonesAtualizados = 0;
        $telefonesEncontradosParaAtualizar = 0;
        $telefonesNovos = 0;
        $eventosInseridos = 0;

                    // ====================================================================
                    // ETAPA 3: GARANTIR CC PADRÃƒO POR EMPRESA E INSERIR COLABORADORES
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 3: Garantindo CC padrÃ£o por empresa e inserindo colaboradores...');

                    // Garantir que cada empresa tenha ao menos um CC disponÃ­vel
                    $empresasCadastro = DB::table('telecom_tratar_importacao_cadastro')
                        ->select('id_empresa')
                        ->distinct()
                        ->pluck('id_empresa')
                        ->toArray();

                    foreach ($empresasCadastro as $empresaIdCc) {
                        $temCc = DB::table('telecom_cc')->where('id_empresa', $empresaIdCc)->exists();
                        if (!$temCc) {
                            // Garantir categoria 'Geral'
                            $categoria = DB::table('telecom_categoria_cc')->where('id_empresa', $empresaIdCc)->first();
                            if (!$categoria) {
                                DB::table('telecom_categoria_cc')->insert([
                                    'nome_categoria' => 'Geral',
                                    'nivel_cc' => 1,
                                    'id_empresa' => $empresaIdCc,
                                    'status' => 1,
                                    'login_usuario' => 'Sistema',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                                $categoria = DB::table('telecom_categoria_cc')->where('id_empresa', $empresaIdCc)->first();
                            }
                            // Criar CC 'PADRAO'
                            DB::table('telecom_cc')->insert([
                                'nome_cc' => 'PADRAO',
                                'id_categoria' => $categoria->id,
                                'id_empresa' => $empresaIdCc,
                                'status' => 1,
                                'login_usuario' => 'Sistema',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            \Log::info("ðŸ†• CC 'PADRAO' criado para empresa {$empresaIdCc}");
                        }
                    }

                    // Inserir colaboradores com id_centro_custo vÃ¡lido por empresa
                    \Log::info('ðŸ”§ INSERINDO COLABORADORES NA TABELA telecom_colaboradores...');
                    
                    $loginUsuario = auth()->user() ? (auth()->user()->login ?? auth()->user()->name ?? auth()->user()->email ?? 'Sistema') : 'Sistema';
                    $loginUsuarioEscapado = DB::getPdo()->quote($loginUsuario);
                    
                    // SQL para inserir colaboradores que nÃ£o existem
                    // Campo cpf aceita NULL (mesmo sendo UNIQUE, mÃºltiplos NULLs sÃ£o permitidos)
                    $sqlColaboradores = "INSERT INTO telecom_colaboradores (
                        nome_colaborador,
                        id_empresa,
                        id_centro_custo,
                        cpf,
                        status,
                        login_usuario,
                        created_at,
                        updated_at
                    )
                    SELECT DISTINCT
                        TRIM(tic.colaborador) as nome_colaborador,
                        tic.id_empresa,
                        (SELECT MIN(cc.id) FROM telecom_cc cc WHERE cc.id_empresa = tic.id_empresa) as id_centro_custo,
                        NULL as cpf,
                        1 as status,
                        {$loginUsuarioEscapado} as login_usuario,
                        NOW() as created_at,
                        NOW() as updated_at
                    FROM telecom_tratar_importacao_cadastro tic
                    WHERE tic.colaborador IS NOT NULL 
                      AND TRIM(tic.colaborador) != ''
                      AND tic.colaborador NOT REGEXP '^[0-9]+$'
                      AND NOT EXISTS (
                        SELECT 1 
                        FROM telecom_colaboradores tc
                        WHERE TRIM(tc.nome_colaborador) = TRIM(tic.colaborador)
                          AND tc.id_empresa = tic.id_empresa
                      )";
                    
                    try {
                        DB::statement($sqlColaboradores);
                        // Contar colaboradores inseridos
                        $colaboradoresInseridosCount = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $colaboradoresCriados += (int)$colaboradoresInseridosCount;
                        \Log::info("âœ… Colaboradores inseridos na tabela telecom_colaboradores: {$colaboradoresInseridosCount}");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir colaboradores via SQL: ' . $e->getMessage());
                        // Tentar mÃ©todo alternativo usando Query Builder
                        try {
                            // MÃ©todo alternativo usando Query Builder
                            $colaboradoresParaInserir = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('colaborador', 'id_empresa')
                                ->whereNotNull('colaborador')
                                ->whereRaw("TRIM(colaborador) != ''")
                                ->whereRaw('colaborador NOT REGEXP ?', ['^[0-9]+$'])
                                ->distinct()
                                ->get()
                                ->map(function($item) {
                                    return [
                                        'colaborador' => trim($item->colaborador),
                                        'id_empresa' => $item->id_empresa
                                    ];
                                })
                                ->unique(function($item) {
                                    return $item['colaborador'] . '|' . $item['id_empresa'];
                                })
                                ->values();
                            
                            // Verificar quais jÃ¡ existem (comparando com TRIM)
                            $colaboradoresExistentes = DB::table('telecom_colaboradores')
                                ->select('nome_colaborador', 'id_empresa')
                                ->whereIn('id_empresa', $colaboradoresParaInserir->pluck('id_empresa')->unique()->toArray())
                                ->get()
                                ->map(function($item) {
                                    return trim($item->nome_colaborador) . '|' . $item->id_empresa;
                                })
                                ->toArray();
                            
                            // Mapear CC mÃ­nimo por empresa para uso no insert
                            $ccPorEmpresa = DB::table('telecom_cc')
                                ->select('id_empresa', DB::raw('MIN(id) as id_cc'))
                                ->whereIn('id_empresa', $colaboradoresParaInserir->pluck('id_empresa')->unique()->toArray())
                                ->groupBy('id_empresa')
                                ->pluck('id_cc', 'id_empresa')
                                ->toArray();

                            $novosColaboradores = [];
                            foreach ($colaboradoresParaInserir as $col) {
                                $chave = $col['colaborador'] . '|' . $col['id_empresa'];
                                if (!in_array($chave, $colaboradoresExistentes)) {
                                    $novosColaboradores[] = [
                                        'nome_colaborador' => $col['colaborador'],
                                        'id_empresa' => $col['id_empresa'],
                                        'id_centro_custo' => $ccPorEmpresa[$col['id_empresa']] ?? null,
                                        'cpf' => null,
                                        'status' => 1,
                                        'login_usuario' => $loginUsuario,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ];
                                }
                            }
                            
                            if (!empty($novosColaboradores)) {
                                // Inserir em lotes para evitar problemas
                                $lotes = array_chunk($novosColaboradores, 50);
                                foreach ($lotes as $lote) {
                                    DB::table('telecom_colaboradores')->insert($lote);
                                }
                                $colaboradoresCriados += count($novosColaboradores);
                                \Log::info('âœ… ' . count($novosColaboradores) . ' colaboradores inseridos via mÃ©todo alternativo');
                            }
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao inserir colaboradores via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // ====================================================================
                    // ETAPA 4: ATUALIZAR CAMPO COLABORADOR COM IDs
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 4: Atualizando campo colaborador com IDs de telecom_colaboradores...');
                    
                    // Atualizar campo colaborador com o ID correspondente da tabela telecom_colaboradores
                    $sqlUpdateColaborador = "UPDATE telecom_tratar_importacao_cadastro tic
                                             INNER JOIN telecom_colaboradores tc 
                                                 ON TRIM(tc.nome_colaborador) = TRIM(tic.colaborador)
                                                 AND tc.id_empresa = tic.id_empresa
                                             SET tic.colaborador = tc.id,
                                                 tic.updated_at = NOW()
                                             WHERE tic.colaborador IS NOT NULL 
                                               AND TRIM(tic.colaborador) != ''
                                               AND tic.colaborador NOT REGEXP '^[0-9]+$'";
                    
                    try {
                        DB::statement($sqlUpdateColaborador);
                        $registrosAtualizados = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $colaboradoresAtualizados += (int)$registrosAtualizados;
                        \Log::info("âœ… ETAPA 4: {$registrosAtualizados} registros atualizados com IDs de colaboradores");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao atualizar campo colaborador via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo usando Query Builder
                        try {
                            $colaboradoresComIds = DB::table('telecom_colaboradores')
                                ->select('id', 'nome_colaborador', 'id_empresa')
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->keyBy(function($item) {
                                        return trim($item->nome_colaborador);
                                    });
                                })
                                ->toArray();
                            
                            $registrosParaAtualizar = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('id', 'colaborador', 'id_empresa')
                                ->whereNotNull('colaborador')
                                ->whereRaw("TRIM(colaborador) != ''")
                                ->whereRaw('colaborador NOT REGEXP ?', ['^[0-9]+$'])
                                ->get();
                            
                            $atualizados = 0;
                            foreach ($registrosParaAtualizar as $registro) {
                                $empresaId = $registro->id_empresa;
                                $nomeColaborador = trim($registro->colaborador);
                                
                                if (isset($colaboradoresComIds[$empresaId][$nomeColaborador])) {
                                    $colaboradorId = $colaboradoresComIds[$empresaId][$nomeColaborador]->id;
                                    DB::table('telecom_tratar_importacao_cadastro')
                                        ->where('id', $registro->id)
                                        ->update([
                                            'colaborador' => (string)$colaboradorId,
                                            'updated_at' => now()
                                        ]);
                                    $atualizados++;
                                }
                            }
                            
                            $colaboradoresAtualizados += $atualizados;
                            \Log::info("âœ… ETAPA 4 (alternativo): {$atualizados} registros atualizados com IDs de colaboradores");
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao atualizar campo colaborador via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // ====================================================================
                    // ETAPA 5: INSERIR PLANOS E ATUALIZAR CAMPO PLANO COM IDs
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 5: Inserindo planos na tabela telecom_planos e atualizando campo plano...');
                    
                    // Inserir planos que nÃ£o existem
                    $sqlPlanos = "INSERT INTO telecom_planos (
                        nome_plano,
                        id_empresa,
                        valor,
                        status,
                        login_usuario,
                        created_at,
                        updated_at
                    )
                    SELECT DISTINCT
                        TRIM(tic.plano) as nome_plano,
                        tic.id_empresa,
                        MAX(CAST(tic.valor AS DECIMAL(10,2))) as valor,
                        1 as status,
                        {$loginUsuarioEscapado} as login_usuario,
                        NOW() as created_at,
                        NOW() as updated_at
                    FROM telecom_tratar_importacao_cadastro tic
                    WHERE tic.plano IS NOT NULL 
                      AND TRIM(tic.plano) != ''
                      AND tic.plano NOT REGEXP '^[0-9]+$'
                      AND NOT EXISTS (
                        SELECT 1 
                        FROM telecom_planos tp
                        WHERE TRIM(tp.nome_plano) = TRIM(tic.plano)
                          AND tp.id_empresa = tic.id_empresa
                      )
                    GROUP BY TRIM(tic.plano), tic.id_empresa";
                    
                    try {
                        DB::statement($sqlPlanos);
                        $planosInseridos = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        \Log::info("âœ… ETAPA 5: {$planosInseridos} planos inseridos na tabela telecom_planos");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir planos via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            $planosParaInserir = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('plano', 'id_empresa', DB::raw('MAX(CAST(valor AS DECIMAL(10,2))) as valor'))
                                ->whereNotNull('plano')
                                ->whereRaw("TRIM(plano) != ''")
                                ->whereRaw('plano NOT REGEXP ?', ['^[0-9]+$'])
                                ->groupBy('plano', 'id_empresa')
                                ->get()
                                ->filter(function($item) use ($idEmpresa) {
                                    return !DB::table('telecom_planos')
                                        ->where('nome_plano', trim($item->plano))
                                        ->where('id_empresa', $item->id_empresa)
                                        ->exists();
                                });
                            
                            $novosPlanos = [];
                            foreach ($planosParaInserir as $plano) {
                                $novosPlanos[] = [
                                    'nome_plano' => trim($plano->plano),
                                    'id_empresa' => $plano->id_empresa,
                                    'valor' => $plano->valor,
                                    'status' => 1,
                                    'login_usuario' => $loginUsuario,
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ];
                            }
                            
                            if (!empty($novosPlanos)) {
                                DB::table('telecom_planos')->insert($novosPlanos);
                                \Log::info('âœ… ETAPA 5 (alternativo): ' . count($novosPlanos) . ' planos inseridos');
                            }
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao inserir planos via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // Atualizar campo plano com IDs
                    $sqlUpdatePlano = "UPDATE telecom_tratar_importacao_cadastro tic
                                       INNER JOIN telecom_planos tp 
                                           ON TRIM(tp.nome_plano) = TRIM(tic.plano)
                                           AND tp.id_empresa = tic.id_empresa
                                       SET tic.plano = tp.id,
                                           tic.updated_at = NOW()
                                       WHERE tic.plano IS NOT NULL 
                                         AND TRIM(tic.plano) != ''
                                         AND tic.plano NOT REGEXP '^[0-9]+$'";
                    
                    try {
                        DB::statement($sqlUpdatePlano);
                        $planosAtualizados = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        \Log::info("âœ… ETAPA 5: {$planosAtualizados} registros atualizados com IDs de planos");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao atualizar campo plano via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            $planosComIds = DB::table('telecom_planos')
                                ->select('id', 'nome_plano', 'id_empresa')
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->keyBy(function($item) {
                                        return trim($item->nome_plano);
                                    });
                                })
                                ->toArray();
                            
                            $registrosParaAtualizar = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('id', 'plano', 'id_empresa')
                                ->whereNotNull('plano')
                                ->whereRaw("TRIM(plano) != ''")
                                ->whereRaw('plano NOT REGEXP ?', ['^[0-9]+$'])
                                ->get();
                            
                            $atualizados = 0;
                            foreach ($registrosParaAtualizar as $registro) {
                                $empresaId = $registro->id_empresa;
                                $nomePlano = trim($registro->plano);
                                
                                if (isset($planosComIds[$empresaId][$nomePlano])) {
                                    $planoId = $planosComIds[$empresaId][$nomePlano]->id;
                                    DB::table('telecom_tratar_importacao_cadastro')
                                        ->where('id', $registro->id)
                                        ->update([
                                            'plano' => (string)$planoId,
                                            'updated_at' => now()
                                        ]);
                                    $atualizados++;
                                }
                            }
                            
                            \Log::info("âœ… ETAPA 5 (alternativo): {$atualizados} registros atualizados com IDs de planos");
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao atualizar campo plano via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // ====================================================================
                    // ETAPA 6: INSERIR CC1 E ATUALIZAR CAMPO CC1 COM IDs
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 6: Inserindo CC1 na tabela telecom_cc e atualizando campo cc1...');
                    
                    // Inserir CC1 que nÃ£o existem (com nivel_cc = 1)
                    $sqlCC1 = "INSERT INTO telecom_cc (
                        nome_cc,
                        id_empresa,
                        id_categoria,
                        status,
                        login_usuario,
                        created_at,
                        updated_at
                    )
                    SELECT DISTINCT
                        TRIM(tic.cc1) as nome_cc,
                        tic.id_empresa,
                        (SELECT MIN(cat.id) FROM telecom_categoria_cc cat 
                         WHERE cat.id_empresa = tic.id_empresa AND cat.nivel_cc = 1) as id_categoria,
                        1 as status,
                        {$loginUsuarioEscapado} as login_usuario,
                        NOW() as created_at,
                        NOW() as updated_at
                    FROM telecom_tratar_importacao_cadastro tic
                    WHERE tic.cc1 IS NOT NULL 
                      AND TRIM(tic.cc1) != ''
                      AND tic.cc1 NOT REGEXP '^[0-9]+$'
                      AND NOT EXISTS (
                        SELECT 1 
                        FROM telecom_cc cc
                        WHERE TRIM(cc.nome_cc) = TRIM(tic.cc1)
                          AND cc.id_empresa = tic.id_empresa
                      )";
                    
                    try {
                        DB::statement($sqlCC1);
                        $cc1Inseridos = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $ccCriados += (int)$cc1Inseridos;
                        \Log::info("âœ… ETAPA 6: {$cc1Inseridos} CCs inseridos na tabela telecom_cc");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir CC1 via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            // Buscar categorias com nivel_cc = 1 por empresa
                            $categoriasC1 = DB::table('telecom_categoria_cc')
                                ->select('id', 'id_empresa')
                                ->where('nivel_cc', 1)
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->first()->id;
                                })
                                ->toArray();
                            
                            $cc1ParaInserir = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('cc1', 'id_empresa')
                                ->whereNotNull('cc1')
                                ->whereRaw("TRIM(cc1) != ''")
                                ->whereRaw('cc1 NOT REGEXP ?', ['^[0-9]+$'])
                                ->distinct()
                                ->get()
                                ->filter(function($item) use ($idEmpresa) {
                                    return !DB::table('telecom_cc')
                                        ->where('nome_cc', trim($item->cc1))
                                        ->where('id_empresa', $item->id_empresa)
                                        ->exists();
                                });
                            
                            $novosCC1 = [];
                            foreach ($cc1ParaInserir as $cc) {
                                $empresaId = $cc->id_empresa;
                                $categoriaId = $categoriasC1[$empresaId] ?? null;
                                
                                if ($categoriaId) {
                                    $novosCC1[] = [
                                        'nome_cc' => trim($cc->cc1),
                                        'id_empresa' => $empresaId,
                                        'id_categoria' => $categoriaId,
                                        'status' => 1,
                                        'login_usuario' => $loginUsuario,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ];
                                }
                            }
                            
                            if (!empty($novosCC1)) {
                                DB::table('telecom_cc')->insert($novosCC1);
                                $ccCriados += count($novosCC1);
                                \Log::info('âœ… ETAPA 6 (alternativo): ' . count($novosCC1) . ' CCs inseridos');
                            }
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao inserir CC1 via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // Atualizar campo cc1 com IDs
                    $sqlUpdateCC1 = "UPDATE telecom_tratar_importacao_cadastro tic
                                     INNER JOIN telecom_cc cc 
                                         ON TRIM(cc.nome_cc) = TRIM(tic.cc1)
                                         AND cc.id_empresa = tic.id_empresa
                                     SET tic.cc1 = cc.id,
                                         tic.updated_at = NOW()
                                     WHERE tic.cc1 IS NOT NULL 
                                       AND TRIM(tic.cc1) != ''
                                       AND tic.cc1 NOT REGEXP '^[0-9]+$'";
                    
                    try {
                        DB::statement($sqlUpdateCC1);
                        $cc1Atualizados = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $ccAtualizados += (int)$cc1Atualizados;
                        \Log::info("âœ… ETAPA 6: {$cc1Atualizados} registros atualizados com IDs de CC1");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao atualizar campo cc1 via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            $ccsComIds = DB::table('telecom_cc')
                                ->select('id', 'nome_cc', 'id_empresa')
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->keyBy(function($item) {
                                        return trim($item->nome_cc);
                                    });
                                })
                                ->toArray();
                            
                            $registrosParaAtualizar = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('id', 'cc1', 'id_empresa')
                                ->whereNotNull('cc1')
                                ->whereRaw("TRIM(cc1) != ''")
                                ->whereRaw('cc1 NOT REGEXP ?', ['^[0-9]+$'])
                                ->get();
                            
                            $atualizados = 0;
                            foreach ($registrosParaAtualizar as $registro) {
                                $empresaId = $registro->id_empresa;
                                $nomeCC = trim($registro->cc1);
                                
                                if (isset($ccsComIds[$empresaId][$nomeCC])) {
                                    $ccId = $ccsComIds[$empresaId][$nomeCC]->id;
                                    DB::table('telecom_tratar_importacao_cadastro')
                                        ->where('id', $registro->id)
                                        ->update([
                                            'cc1' => (string)$ccId,
                                            'updated_at' => now()
                                        ]);
                                    $atualizados++;
                                }
                            }
                            
                            $ccAtualizados += $atualizados;
                            \Log::info("âœ… ETAPA 6 (alternativo): {$atualizados} registros atualizados com IDs de CC1");
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao atualizar campo cc1 via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // ====================================================================
                    // ETAPA 7: INSERIR CC2 E ATUALIZAR CAMPO CC2 COM IDs
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 7: Inserindo CC2 na tabela telecom_cc e atualizando campo cc2...');
                    
                    // Inserir CC2 que nÃ£o existem (com nivel_cc = 2)
                    $sqlCC2 = "INSERT INTO telecom_cc (
                        nome_cc,
                        id_empresa,
                        id_categoria,
                        status,
                        login_usuario,
                        created_at,
                        updated_at
                    )
                    SELECT DISTINCT
                        TRIM(tic.cc2) as nome_cc,
                        tic.id_empresa,
                        (SELECT MIN(cat.id) FROM telecom_categoria_cc cat 
                         WHERE cat.id_empresa = tic.id_empresa AND cat.nivel_cc = 2) as id_categoria,
                        1 as status,
                        {$loginUsuarioEscapado} as login_usuario,
                        NOW() as created_at,
                        NOW() as updated_at
                    FROM telecom_tratar_importacao_cadastro tic
                    WHERE tic.cc2 IS NOT NULL 
                      AND TRIM(tic.cc2) != ''
                      AND tic.cc2 NOT REGEXP '^[0-9]+$'
                      AND NOT EXISTS (
                        SELECT 1 
                        FROM telecom_cc cc
                        WHERE TRIM(cc.nome_cc) = TRIM(tic.cc2)
                          AND cc.id_empresa = tic.id_empresa
                      )";
                    
                    try {
                        DB::statement($sqlCC2);
                        $cc2Inseridos = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $ccCriados += (int)$cc2Inseridos;
                        \Log::info("âœ… ETAPA 7: {$cc2Inseridos} CCs inseridos na tabela telecom_cc");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir CC2 via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            // Buscar categorias com nivel_cc = 2 por empresa
                            $categoriasC2 = DB::table('telecom_categoria_cc')
                                ->select('id', 'id_empresa')
                                ->where('nivel_cc', 2)
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->first()->id;
                                })
                                ->toArray();
                            
                            $cc2ParaInserir = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('cc2', 'id_empresa')
                                ->whereNotNull('cc2')
                                ->whereRaw("TRIM(cc2) != ''")
                                ->whereRaw('cc2 NOT REGEXP ?', ['^[0-9]+$'])
                                ->distinct()
                                ->get()
                                ->filter(function($item) use ($idEmpresa) {
                                    return !DB::table('telecom_cc')
                                        ->where('nome_cc', trim($item->cc2))
                                        ->where('id_empresa', $item->id_empresa)
                                        ->exists();
                                });
                            
                            $novosCC2 = [];
                            foreach ($cc2ParaInserir as $cc) {
                                $empresaId = $cc->id_empresa;
                                $categoriaId = $categoriasC2[$empresaId] ?? null;
                                
                                if ($categoriaId) {
                                    $novosCC2[] = [
                                        'nome_cc' => trim($cc->cc2),
                                        'id_empresa' => $empresaId,
                                        'id_categoria' => $categoriaId,
                                        'status' => 1,
                                        'login_usuario' => $loginUsuario,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ];
                                }
                            }
                            
                            if (!empty($novosCC2)) {
                                DB::table('telecom_cc')->insert($novosCC2);
                                $ccCriados += count($novosCC2);
                                \Log::info('âœ… ETAPA 7 (alternativo): ' . count($novosCC2) . ' CCs inseridos');
                            }
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao inserir CC2 via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // Atualizar campo cc2 com IDs
                    $sqlUpdateCC2 = "UPDATE telecom_tratar_importacao_cadastro tic
                                     INNER JOIN telecom_cc cc 
                                         ON TRIM(cc.nome_cc) = TRIM(tic.cc2)
                                         AND cc.id_empresa = tic.id_empresa
                                     SET tic.cc2 = cc.id,
                                         tic.updated_at = NOW()
                                     WHERE tic.cc2 IS NOT NULL 
                                       AND TRIM(tic.cc2) != ''
                                       AND tic.cc2 NOT REGEXP '^[0-9]+$'";
                    
                    try {
                        DB::statement($sqlUpdateCC2);
                        $cc2Atualizados = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $ccAtualizados += (int)$cc2Atualizados;
                        \Log::info("âœ… ETAPA 7: {$cc2Atualizados} registros atualizados com IDs de CC2");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao atualizar campo cc2 via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            $ccsComIds = DB::table('telecom_cc')
                                ->select('id', 'nome_cc', 'id_empresa')
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->keyBy(function($item) {
                                        return trim($item->nome_cc);
                                    });
                                })
                                ->toArray();
                            
                            $registrosParaAtualizar = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('id', 'cc2', 'id_empresa')
                                ->whereNotNull('cc2')
                                ->whereRaw("TRIM(cc2) != ''")
                                ->whereRaw('cc2 NOT REGEXP ?', ['^[0-9]+$'])
                                ->get();
                            
                            $atualizados = 0;
                            foreach ($registrosParaAtualizar as $registro) {
                                $empresaId = $registro->id_empresa;
                                $nomeCC = trim($registro->cc2);
                                
                                if (isset($ccsComIds[$empresaId][$nomeCC])) {
                                    $ccId = $ccsComIds[$empresaId][$nomeCC]->id;
                                    DB::table('telecom_tratar_importacao_cadastro')
                                        ->where('id', $registro->id)
                                        ->update([
                                            'cc2' => (string)$ccId,
                                            'updated_at' => now()
                                        ]);
                                    $atualizados++;
                                }
                            }
                            
                            $ccAtualizados += $atualizados;
                            \Log::info("âœ… ETAPA 7 (alternativo): {$atualizados} registros atualizados com IDs de CC2");
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao atualizar campo cc2 via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // ====================================================================
                    // ETAPA 8: INSERIR CC3 E ATUALIZAR CAMPO CC3 COM IDs
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 8: Inserindo CC3 na tabela telecom_cc e atualizando campo cc3...');
                    
                    // Inserir CC3 que nÃ£o existem (com nivel_cc = 3)
                    $sqlCC3 = "INSERT INTO telecom_cc (
                        nome_cc,
                        id_empresa,
                        id_categoria,
                        status,
                        login_usuario,
                        created_at,
                        updated_at
                    )
                    SELECT DISTINCT
                        TRIM(tic.cc3) as nome_cc,
                        tic.id_empresa,
                        (SELECT MIN(cat.id) FROM telecom_categoria_cc cat 
                         WHERE cat.id_empresa = tic.id_empresa AND cat.nivel_cc = 3) as id_categoria,
                        1 as status,
                        {$loginUsuarioEscapado} as login_usuario,
                        NOW() as created_at,
                        NOW() as updated_at
                    FROM telecom_tratar_importacao_cadastro tic
                    WHERE tic.cc3 IS NOT NULL 
                      AND TRIM(tic.cc3) != ''
                      AND tic.cc3 NOT REGEXP '^[0-9]+$'
                      AND NOT EXISTS (
                        SELECT 1 
                        FROM telecom_cc cc
                        WHERE TRIM(cc.nome_cc) = TRIM(tic.cc3)
                          AND cc.id_empresa = tic.id_empresa
                      )";
                    
                    try {
                        DB::statement($sqlCC3);
                        $cc3Inseridos = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $ccCriados += (int)$cc3Inseridos;
                        \Log::info("âœ… ETAPA 8: {$cc3Inseridos} CCs inseridos na tabela telecom_cc");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir CC3 via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            // Buscar categorias com nivel_cc = 3 por empresa
                            $categoriasC3 = DB::table('telecom_categoria_cc')
                                ->select('id', 'id_empresa')
                                ->where('nivel_cc', 3)
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->first()->id;
                                })
                                ->toArray();
                            
                            $cc3ParaInserir = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('cc3', 'id_empresa')
                                ->whereNotNull('cc3')
                                ->whereRaw("TRIM(cc3) != ''")
                                ->whereRaw('cc3 NOT REGEXP ?', ['^[0-9]+$'])
                                ->distinct()
                                ->get()
                                ->filter(function($item) use ($idEmpresa) {
                                    return !DB::table('telecom_cc')
                                        ->where('nome_cc', trim($item->cc3))
                                        ->where('id_empresa', $item->id_empresa)
                                        ->exists();
                                });
                            
                            $novosCC3 = [];
                            foreach ($cc3ParaInserir as $cc) {
                                $empresaId = $cc->id_empresa;
                                $categoriaId = $categoriasC3[$empresaId] ?? null;
                                
                                if ($categoriaId) {
                                    $novosCC3[] = [
                                        'nome_cc' => trim($cc->cc3),
                                        'id_empresa' => $empresaId,
                                        'id_categoria' => $categoriaId,
                                        'status' => 1,
                                        'login_usuario' => $loginUsuario,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ];
                                }
                            }
                            
                            if (!empty($novosCC3)) {
                                DB::table('telecom_cc')->insert($novosCC3);
                                $ccCriados += count($novosCC3);
                                \Log::info('âœ… ETAPA 8 (alternativo): ' . count($novosCC3) . ' CCs inseridos');
                            }
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao inserir CC3 via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // Atualizar campo cc3 com IDs
                    $sqlUpdateCC3 = "UPDATE telecom_tratar_importacao_cadastro tic
                                     INNER JOIN telecom_cc cc 
                                         ON TRIM(cc.nome_cc) = TRIM(tic.cc3)
                                         AND cc.id_empresa = tic.id_empresa
                                     SET tic.cc3 = cc.id,
                                         tic.updated_at = NOW()
                                     WHERE tic.cc3 IS NOT NULL 
                                       AND TRIM(tic.cc3) != ''
                                       AND tic.cc3 NOT REGEXP '^[0-9]+$'";
                    
                    try {
                        DB::statement($sqlUpdateCC3);
                        $cc3Atualizados = DB::select("SELECT ROW_COUNT() AS total")[0]->total ?? 0;
                        $ccAtualizados += (int)$cc3Atualizados;
                        \Log::info("âœ… ETAPA 8: {$cc3Atualizados} registros atualizados com IDs de CC3");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao atualizar campo cc3 via SQL: ' . $e->getMessage());
                        // MÃ©todo alternativo
                        try {
                            $ccsComIds = DB::table('telecom_cc')
                                ->select('id', 'nome_cc', 'id_empresa')
                                ->get()
                                ->groupBy('id_empresa')
                                ->map(function($items) {
                                    return $items->keyBy(function($item) {
                                        return trim($item->nome_cc);
                                    });
                                })
                                ->toArray();
                            
                            $registrosParaAtualizar = DB::table('telecom_tratar_importacao_cadastro')
                                ->select('id', 'cc3', 'id_empresa')
                                ->whereNotNull('cc3')
                                ->whereRaw("TRIM(cc3) != ''")
                                ->whereRaw('cc3 NOT REGEXP ?', ['^[0-9]+$'])
                                ->get();
                            
                            $atualizados = 0;
                            foreach ($registrosParaAtualizar as $registro) {
                                $empresaId = $registro->id_empresa;
                                $nomeCC = trim($registro->cc3);
                                
                                if (isset($ccsComIds[$empresaId][$nomeCC])) {
                                    $ccId = $ccsComIds[$empresaId][$nomeCC]->id;
                                    DB::table('telecom_tratar_importacao_cadastro')
                                        ->where('id', $registro->id)
                                        ->update([
                                            'cc3' => (string)$ccId,
                                            'updated_at' => now()
                                        ]);
                                    $atualizados++;
                                }
                            }
                            
                            $ccAtualizados += $atualizados;
                            \Log::info("âœ… ETAPA 8 (alternativo): {$atualizados} registros atualizados com IDs de CC3");
                        } catch (\Exception $e2) {
                            \Log::error('âŒ Erro ao atualizar campo cc3 via mÃ©todo alternativo: ' . $e2->getMessage());
                        }
                    }
                    
                    // ====================================================================
                    // ETAPA 9: ATUALIZAR TABELA telecom_telefones COM DADOS DO CADASTRO
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 9: Atualizando tabela telecom_telefones com dados do cadastro...');
                    
                    // FunÃ§Ã£o auxiliar para normalizar nÃºmeros de telefone (remover caracteres nÃ£o numÃ©ricos)
                    $normalizarTelefone = function($telefone) {
                        if (empty($telefone)) return null;
                        return preg_replace('/[^0-9]/', '', $telefone);
                    };
                    
                    // Primeiro, normalizar os telefones na tabela de cadastro para facilitar o match
                    \Log::info('ðŸ“± Normalizando nÃºmeros de telefone na tabela de cadastro...');
                    $registrosCadastro = DB::table('telecom_tratar_importacao_cadastro')
                        ->select('id', 'telefone')
                        ->whereNotNull('telefone')
                        ->where('telefone', '!=', '')
                        ->get();
                    
                    foreach ($registrosCadastro as $reg) {
                        $telefoneNormalizado = $normalizarTelefone($reg->telefone);
                        if ($telefoneNormalizado && $telefoneNormalizado !== $reg->telefone) {
                            DB::table('telecom_tratar_importacao_cadastro')
                                ->where('id', $reg->id)
                                ->update(['telefone' => $telefoneNormalizado]);
                        }
                    }
                    
                    // Contar quantos registros serÃ£o afetados (telefones correspondentes)
                    try {
                        // Usar REPLACE para normalizar na query tambÃ©m
                        $resultadoContagem = DB::select("
                            SELECT COUNT(*) AS total
                            FROM telecom_telefones tt
                            INNER JOIN telecom_tratar_importacao_cadastro tic
                                ON REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(tt.numero_telefone, ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = 
                                   REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(tic.telefone, ' ', ''), '-', ''), '(', ''), ')', ''), '.', '')
                            WHERE tic.telefone IS NOT NULL 
                              AND tic.telefone != ''
                              AND tt.numero_telefone IS NOT NULL
                              AND tt.numero_telefone != ''
                        ");
                        $telefonesEncontradosParaAtualizar = isset($resultadoContagem[0]) ? (int)$resultadoContagem[0]->total : 0;
                        \Log::info("ðŸ“± ETAPA 9: Telefones encontrados para atualizar: {$telefonesEncontradosParaAtualizar}");
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao contar telefones para atualizaÃ§Ã£o: ' . $e->getMessage());
                        $telefonesEncontradosParaAtualizar = 0;
                    }

                    // Atualizar telefones usando mÃ©todo mais robusto
                    try {
                        $registrosParaAtualizar = DB::table('telecom_tratar_importacao_cadastro')
                            ->select('telefone', 'colaborador', 'plano', 'cc1', 'cc2', 'cc3', 'id_empresa')
                            ->whereNotNull('telefone')
                            ->where('telefone', '!=', '')
                            ->get();
                        
                        $atualizados = 0;
                        $naoEncontrados = 0;
                        
                        foreach ($registrosParaAtualizar as $registro) {
                            $telefoneNormalizado = $normalizarTelefone($registro->telefone);
                            
                            if (empty($telefoneNormalizado)) {
                                continue;
                            }
                            
                            // Buscar telefone usando nÃºmero normalizado (tentar match exato primeiro, depois normalizado)
                            $telefoneExiste = DB::table('telecom_telefones')
                                ->where(function($query) use ($registro, $telefoneNormalizado) {
                                    $query->where('numero_telefone', $registro->telefone)
                                          ->orWhere('numero_telefone', $telefoneNormalizado)
                                          ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(numero_telefone, ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = ?", [$telefoneNormalizado]);
                                })
                                ->first();
                            
                            if ($telefoneExiste) {
                                // Validar cada ID antes de incluir no update
                                $dadosUpdate = [];
                                
                                // Validar e adicionar id_colaborador (sempre atualizar se tiver valor vÃ¡lido)
                                if (!empty($registro->colaborador) && is_numeric($registro->colaborador)) {
                                    $colaboradorExiste = DB::table('telecom_colaboradores')
                                        ->where('id', (int)$registro->colaborador)
                                        ->exists();
                                    if ($colaboradorExiste) {
                                        $dadosUpdate['id_colaborador'] = (int)$registro->colaborador;
                                    }
                                }
                                
                                // Validar e adicionar id_plano
                                if (!empty($registro->plano) && is_numeric($registro->plano)) {
                                    $planoExiste = DB::table('telecom_planos')
                                        ->where('id', (int)$registro->plano)
                                        ->exists();
                                    if ($planoExiste) {
                                        $dadosUpdate['id_plano'] = (int)$registro->plano;
                                    }
                                }
                                
                                // Validar e adicionar id_cc1
                                if (!empty($registro->cc1) && is_numeric($registro->cc1)) {
                                    $cc1Existe = DB::table('telecom_cc')
                                        ->where('id', (int)$registro->cc1)
                                        ->exists();
                                    if ($cc1Existe) {
                                        $dadosUpdate['id_cc1'] = (int)$registro->cc1;
                                    }
                                }
                                
                                // Validar e adicionar id_cc2
                                if (!empty($registro->cc2) && is_numeric($registro->cc2)) {
                                    $cc2Existe = DB::table('telecom_cc')
                                        ->where('id', (int)$registro->cc2)
                                        ->exists();
                                    if ($cc2Existe) {
                                        $dadosUpdate['id_cc2'] = (int)$registro->cc2;
                                    }
                                }
                                
                                // Validar e adicionar id_cc3
                                if (!empty($registro->cc3) && is_numeric($registro->cc3)) {
                                    $cc3Existe = DB::table('telecom_cc')
                                        ->where('id', (int)$registro->cc3)
                                        ->exists();
                                    if ($cc3Existe) {
                                        $dadosUpdate['id_cc3'] = (int)$registro->cc3;
                                    }
                                }
                                
                                // Sempre atualizar updated_at
                                $dadosUpdate['updated_at'] = now();
                                
                                // SÃ³ fazer update se houver dados para atualizar
                                if (count($dadosUpdate) > 1) { // Mais que apenas updated_at
                                    $afetados = DB::table('telecom_telefones')
                                        ->where('id', $telefoneExiste->id)
                                        ->update($dadosUpdate);
                                    
                                    if ($afetados > 0) {
                                        $atualizados++;
                                    }
                                }
                            } else {
                                $naoEncontrados++;
                            }
                        }
                        
                        $telefonesAtualizados = $atualizados;
                        \Log::info("âœ… ETAPA 9: {$telefonesAtualizados} telefones atualizados na tabela telecom_telefones");
                        if ($naoEncontrados > 0) {
                            \Log::info("âš ï¸ ETAPA 9: {$naoEncontrados} telefones do cadastro nÃ£o foram encontrados na tabela telecom_telefones");
                        }
                        
                    } catch (\Exception $e) {
                        \Log::error('âŒ Erro ao atualizar telefones: ' . $e->getMessage());
                        \Log::error('Stack trace: ' . $e->getTraceAsString());
                        $telefonesAtualizados = 0;
                    }
                    
                    // Nota: O processamento de colaboradores e CCs jÃ¡ foi feito nas ETAPAS 3-8 acima,
                    // onde os IDs foram inseridos nas tabelas relacionadas e atualizados na tabela de cadastro.
                    // NÃ£o Ã© necessÃ¡rio processar novamente aqui.
                    

                    // ====================================================================
                    // ETAPA 9B: INSERIR TELEFONES NOVOS (transferência)
                    // ====================================================================
                    \Log::info('ETAPA 9B: Inserindo telefones inexistentes a partir do cadastro...');
                    $telefonesNovos = 0;
                    try {
                        $registrosNovos = DB::table('telecom_tratar_importacao_cadastro')
                            ->select('telefone', 'colaborador', 'plano', 'cc1', 'cc2', 'cc3', 'contratados', 'id_empresa')
                            ->whereNotNull('telefone')
                            ->where('telefone', '!=', '')
                            ->get();

                        $temContratoOper = Schema::hasColumn('telecom_telefones', 'contrato_oper');
                        $normalizarTel = function ($telefone) {
                            if ($telefone === null || $telefone === '') {
                                return null;
                            }
                            return preg_replace('/[^0-9]/', '', (string) $telefone);
                        };

                        foreach ($registrosNovos as $registro) {
                            $telefoneNormalizado = $normalizarTel($registro->telefone);
                            if (empty($telefoneNormalizado)) {
                                continue;
                            }

                            $existe = DB::table('telecom_telefones')
                                ->where(function ($query) use ($registro, $telefoneNormalizado) {
                                    $query->where('numero_telefone', $registro->telefone)
                                        ->orWhere('numero_telefone', $telefoneNormalizado)
                                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(numero_telefone, ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = ?", [$telefoneNormalizado]);
                                })
                                ->where('id_empresa', $registro->id_empresa)
                                ->exists();

                            if ($existe) {
                                continue;
                            }

                            $novo = [
                                'numero_telefone' => $telefoneNormalizado,
                                'id_empresa' => $registro->id_empresa,
                                'status' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                            if (!empty($registro->colaborador) && is_numeric($registro->colaborador)) {
                                $novo['id_colaborador'] = (int) $registro->colaborador;
                            }
                            if (!empty($registro->plano) && is_numeric($registro->plano)) {
                                $novo['id_plano'] = (int) $registro->plano;
                            }
                            if (!empty($registro->cc1) && is_numeric($registro->cc1)) {
                                $novo['id_cc1'] = (int) $registro->cc1;
                            }
                            if (!empty($registro->cc2) && is_numeric($registro->cc2)) {
                                $novo['id_cc2'] = (int) $registro->cc2;
                            }
                            if (!empty($registro->cc3) && is_numeric($registro->cc3)) {
                                $novo['id_cc3'] = (int) $registro->cc3;
                            }
                            if ($temContratoOper && $registro->contratados !== null && $registro->contratados !== '') {
                                $novo['contrato_oper'] = $registro->contratados;
                            }

                            DB::table('telecom_telefones')->insert($novo);
                            $telefonesNovos++;
                        }
                        \Log::info("ETAPA 9B: {$telefonesNovos} novos telefones inseridos");
                    } catch (\Exception $e) {
                        \Log::error('Erro ao inserir telefones novos do cadastro: ' . $e->getMessage());
                    }
                    // ====================================================================
                    // ETAPA 10: INSERIR PLANOS NA TABELA telecom_tipo_evento
                    // ====================================================================
                    \Log::info('ðŸ”§ ETAPA 10: Inserindo planos na tabela telecom_tipo_evento...');
                    
                    $eventosInseridos = 0;
                    $eventosJaExistentes = 0;
                    
                    try {
                        // Buscar todos os planos da tabela telecom_planos
                        // Filtrar apenas planos da empresa importada se necessÃ¡rio
                        $planosQuery = DB::table('telecom_planos')
                            ->select('id', 'nome_plano', 'id_empresa')
                            ->where('status', 1);
                        
                        if ($idEmpresa) {
                            $planosQuery->where('id_empresa', $idEmpresa);
                        }
                        
                        $planos = $planosQuery->get();
                        
                        \Log::info("ðŸ“‹ ETAPA 10: Total de planos encontrados: " . $planos->count());
                        
                        // Buscar eventos jÃ¡ existentes para evitar duplicatas
                        $eventosExistentes = DB::table('telecom_tipo_evento')
                            ->select('nome_evento')
                            ->pluck('nome_evento')
                            ->map(function($nome) {
                                return trim(strtolower($nome));
                            })
                            ->toArray();
                        
                        $eventosParaInserir = [];
                        
                        // Verificar se a coluna id_empresa existe na tabela
                        $temIdEmpresa = Schema::hasColumn('telecom_tipo_evento', 'id_empresa');
                        
                        foreach ($planos as $plano) {
                            $nomePlano = trim($plano->nome_plano);
                            $nomePlanoLower = strtolower($nomePlano);
                            
                            // Verificar se jÃ¡ existe um evento com este nome
                            if (!in_array($nomePlanoLower, $eventosExistentes)) {
                                $evento = [
                                    'id_plano' => $plano->id,
                                    'nome_evento' => $nomePlano,
                                    'descricao_evento' => $nomePlano,
                                    've' => true,
                                    'pf' => true,
                                    'status' => true,
                                    'login_usuario' => $loginUsuario,
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ];
                                
                                // Adicionar id_empresa apenas se a coluna existir
                                if ($temIdEmpresa && $plano->id_empresa) {
                                    $evento['id_empresa'] = $plano->id_empresa;
                                }
                                
                                $eventosParaInserir[] = $evento;
                                
                                // Adicionar ao array de existentes para evitar duplicatas no mesmo lote
                                $eventosExistentes[] = $nomePlanoLower;
                            } else {
                                $eventosJaExistentes++;
                            }
                        }
                        
                        if (!empty($eventosParaInserir)) {
                            // Inserir em lotes para evitar problemas
                            $lotes = array_chunk($eventosParaInserir, 50);
                            foreach ($lotes as $lote) {
                                try {
                                    DB::table('telecom_tipo_evento')->insert($lote);
                                    $eventosInseridos += count($lote);
                                } catch (\Exception $e) {
                                    \Log::warning('âš ï¸ Erro ao inserir lote de eventos: ' . $e->getMessage());
                                    // Tentar inserir um por um para identificar qual estÃ¡ causando problema
                                    foreach ($lote as $evento) {
                                        try {
                                            DB::table('telecom_tipo_evento')->insert($evento);
                                            $eventosInseridos++;
                                        } catch (\Exception $e2) {
                                            \Log::error('âŒ Erro ao inserir evento individual: ' . $e2->getMessage() . ' - Evento: ' . json_encode($evento));
                                        }
                                    }
                                }
                            }
                            
                            \Log::info("âœ… ETAPA 10: {$eventosInseridos} eventos inseridos na tabela telecom_tipo_evento");
                        } else {
                            \Log::info("â„¹ï¸ ETAPA 10: Nenhum evento novo para inserir (todos jÃ¡ existem)");
                        }
                        
                        if ($eventosJaExistentes > 0) {
                            \Log::info("â„¹ï¸ ETAPA 10: {$eventosJaExistentes} planos jÃ¡ possuÃ­am eventos correspondentes");
                        }
                        
                    } catch (\Exception $e) {
                        \Log::error('âŒ Erro ao inserir eventos na tabela telecom_tipo_evento: ' . $e->getMessage());
                        \Log::error('Stack trace: ' . $e->getTraceAsString());
                        // NÃ£o interromper o processo, apenas logar o erro
                    }

        return [
            'colaboradores_criados' => (int) $colaboradoresCriados,
            'colaboradores_atualizados' => (int) $colaboradoresAtualizados,
            'ccs_criados' => (int) $ccCriados,
            'ccs_atualizados' => (int) $ccAtualizados,
            'telefones_encontrados' => (int) $telefonesEncontradosParaAtualizar,
            'telefones_atualizados' => (int) $telefonesAtualizados,
            'telefones_novos' => (int) $telefonesNovos,
            'eventos_inseridos' => (int) ($eventosInseridos ?? 0),
        ];
    }
    public function destroy(Request $request)
    {
        try {
            $idEmpresa = $request->input('id_empresa');
            $idOperadora = $request->input('id_operadora');
            $idConta = $request->input('id_conta');
            $dataVencimento = $request->input('data_vencimento');

            $query = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->where('data_vencimento', $dataVencimento);

            $deleted = $query->delete();

            return redirect()->back()->with('success', "Registros excluÃ­dos com sucesso! {$deleted} registros removidos.");
        } catch (\Exception $e) {
            \Log::error('Erro ao excluir registros: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao excluir registros. Tente novamente.');
        }
    }

    public function excluirSelecionados(Request $request)
    {
        try {
            $ids = $request->input('ids', []);
            
            if (empty($ids)) {
                return response()->json(['success' => false, 'message' => 'Nenhum registro selecionado']);
            }

            $deleted = DB::table('telecom_tratar_importacao')
                ->whereIn('id', $ids)
                ->delete();

            return response()->json([
                'success' => true, 
                'message' => "{$deleted} registros excluÃ­dos com sucesso!"
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao excluir registros selecionados: ' . $e->getMessage());
            return response()->json([
                'success' => false, 
                'message' => 'Erro ao excluir registros: ' . $e->getMessage()
            ]);
        }
    }

    public function destroyAll(Request $request)
    {
        try {
            $this->mesclarParametrosCorpoRequisicao($request);

            $idEmpresa = (int) ($request->input('id_empresa') ?: $request->query('id_empresa'));
            $idOperadora = (int) ($request->input('id_operadora') ?: $request->query('id_operadora'));
            $idConta = (int) ($request->input('id_conta') ?: $request->query('id_conta'));
            $dataVencimentoInput = $request->input('data_vencimento') ?: $request->query('data_vencimento');

            if (!$idEmpresa || !$idOperadora || !$idConta || !$dataVencimentoInput) {
                \Log::warning('Parâmetros inválidos para exclusão', [
                    'id_empresa' => $request->input('id_empresa'),
                    'id_operadora' => $request->input('id_operadora'),
                    'id_conta' => $request->input('id_conta'),
                    'data_vencimento' => $request->input('data_vencimento'),
                    'query' => $request->query(),
                    'all' => $request->all(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Parâmetros obrigatórios não fornecidos.'
                ], 400);
            }

            // Normalizar data de vencimento para formato Y-m-d
            $dataVencimento = null;
            try {
                // Tentar parsear a data em diferentes formatos
                if (strpos($dataVencimentoInput, '/') !== false) {
                    // Formato brasileiro: dd/mm/yyyy
                    $dataParts = explode('/', $dataVencimentoInput);
                    if (count($dataParts) == 3) {
                        $dataVencimento = $dataParts[2] . '-' . $dataParts[1] . '-' . $dataParts[0];
                    }
                } else {
                    // Tentar formato ISO ou outros
                    $timestamp = strtotime($dataVencimentoInput);
                    if ($timestamp !== false) {
                        $dataVencimento = date('Y-m-d', $timestamp);
                    } else {
                        $dataVencimento = $dataVencimentoInput; // Tentar usar como estÃ¡
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('Erro ao formatar data de vencimento', [
                    'data_original' => $dataVencimentoInput,
                    'erro' => $e->getMessage()
                ]);
                $dataVencimento = $dataVencimentoInput;
            }

            // Verificar quantos registros serÃ£o excluÃ­dos antes de excluir (de ambas as tabelas)
            $countBeforeTratar = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->whereDate('data_vencimento', $dataVencimento)
                ->count();
            
            $countBeforeHistorico = 0;
            try {
                $countBeforeHistorico = DB::table('telecom_historico_contas')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereDate('data_vencimento', $dataVencimento)
                    ->count();
            } catch (\Exception $e) {
                // Tabela pode nÃ£o existir
                \Log::info('Tabela telecom_historico_contas nÃ£o encontrada ou vazia', [
                    'erro' => $e->getMessage()
                ]);
            }
            
            $countBefore = $countBeforeTratar + $countBeforeHistorico;

            \Log::info('Iniciando exclusÃ£o de importaÃ§Ã£o', [
                'id_empresa' => $idEmpresa,
                'id_operadora' => $idOperadora,
                'id_conta' => $idConta,
                'data_vencimento' => $dataVencimento,
                'data_vencimento_original' => $dataVencimentoInput,
                'registros_encontrados_tratar' => $countBeforeTratar,
                'registros_encontrados_historico' => $countBeforeHistorico,
                'total_encontrado' => $countBefore
            ]);

            if ($countBefore == 0) {
                \Log::warning('Nenhum registro encontrado para exclusÃ£o', [
                    'id_empresa' => $idEmpresa,
                    'id_operadora' => $idOperadora,
                    'id_conta' => $idConta,
                    'data_vencimento' => $dataVencimento
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum registro encontrado para exclusÃ£o com os parÃ¢metros fornecidos.'
                ], 404);
            }

            // Excluir todos os registros da linha selecionada de AMBAS as tabelas
            // 1. Excluir da tabela telecom_tratar_importacao
            $deletedTratar = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->whereDate('data_vencimento', $dataVencimento)
                ->delete();

            // 2. Excluir da tabela telecom_historico_contas (se existir)
            $deletedHistorico = 0;
            try {
                $deletedHistorico = DB::table('telecom_historico_contas')
                    ->where('id_empresa', $idEmpresa)
                    ->where('id_operadora', $idOperadora)
                    ->where('id_conta', $idConta)
                    ->whereDate('data_vencimento', $dataVencimento)
                    ->delete();
            } catch (\Exception $e) {
                // Tabela pode nÃ£o existir ou nÃ£o ter registros
                \Log::info('Nenhum registro encontrado em telecom_historico_contas ou tabela nÃ£o existe', [
                    'erro' => $e->getMessage()
                ]);
            }

            $totalDeleted = $deletedTratar + $deletedHistorico;

            \Log::info("ExclusÃ£o de importaÃ§Ã£o realizada", [
                'id_empresa' => $idEmpresa,
                'id_operadora' => $idOperadora,
                'id_conta' => $idConta,
                'data_vencimento' => $dataVencimento,
                'registros_excluidos_tratar' => $deletedTratar,
                'registros_excluidos_historico' => $deletedHistorico,
                'total_excluido' => $totalDeleted,
                'registros_encontrados_tratar' => $countBeforeTratar,
                'registros_encontrados_historico' => $countBeforeHistorico,
                'total_encontrado' => $countBefore
            ]);

            if ($totalDeleted == 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum registro foi excluído. Verifique os parâmetros fornecidos.'
                ], 400);
            }

            try {
                TelecomResumoAgrupadoService::atualizarPorVencimento(
                    TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                    $idEmpresa,
                    $idOperadora,
                    $dataVencimento
                );
            } catch (\Exception $e) {
                \Log::warning('Falha ao atualizar resumo após exclusão: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => "Registros excluídos com sucesso! {$totalDeleted} registros removidos.",
                'deleted_count' => $totalDeleted,
                'deleted_tratar' => $deletedTratar,
                'deleted_historico' => $deletedHistorico
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao excluir registros: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir registros: ' . $e->getMessage()
            ], 500);
        }
    }

    public function importarDados()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)->orderBy('nome_conta')->get();
        
        return view('telecom.importar-dados', compact('empresas', 'operadoras', 'contas'));
    }

    public function processarImportarDados(Request $request)
    {
        // ConfiguraÃ§Ãµes de tempo e memÃ³ria para arquivos muito grandes (150M+ registros)
        set_time_limit(0); // Sem limite de tempo
        ini_set('max_execution_time', 0); // Sem limite de tempo
        ini_set('memory_limit', '8192M'); // 8GB de memÃ³ria
        ini_set('max_input_time', 0); // Sem limite de tempo de entrada
        ini_set('upload_max_filesize', '2G'); // 2GB para upload
        ini_set('post_max_size', '2G'); // 2GB para POST
        ini_set('mysql.connect_timeout', 300); // 5 minutos timeout MySQL
        ini_set('default_socket_timeout', 300); // 5 minutos timeout socket

        // ConfiguraÃ§Ãµes adicionais para robustez com arquivos muito grandes (150M+ registros)
        DB::statement('SET SESSION sql_mode = ""'); // Desabilita modo SQL restritivo
        DB::statement('SET SESSION innodb_lock_wait_timeout = 720'); // 12 minutos timeout lock
        DB::statement('SET SESSION wait_timeout = 28800'); // 8 horas timeout conexÃ£o
        DB::statement('SET SESSION autocommit = 0'); // Desabilita autocommit para melhor performance

        $validator = Validator::make($request->all(), [
            'arquivo' => 'required|file|max:2097152|mimes:txt', // 2GB, apenas TXT
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_operadora' => 'required|exists:telecom_operadoras,id',
            'id_conta' => 'required|exists:telecom_contas,id',
            'data_vencimento' => 'required|date'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $arquivo = $request->file('arquivo');
        $idEmpresa = $request->input('id_empresa');
        $idOperadora = $request->input('id_operadora');
        $idConta = $request->input('id_conta');
        $dataVencimento = $request->input('data_vencimento');

        DB::beginTransaction();
        
        try {
            // ====================================================================
            // TIPO: CLARO TXT - REGRA SIMPLIFICADA (MESMA DA OPÃ‡ÃƒO IMPORTAR CLARO TXT)
            // ====================================================================
            \Log::info('ðŸš€ INICIANDO IMPORTAÃ‡ÃƒO CLARO TXT (Importar Dados)', [
                'id_empresa' => $idEmpresa,
                'arquivo' => $arquivo->getClientOriginalName()
            ]);

            // ConfiguraÃ§Ã£o inicial
            \Log::info('ParÃ¢metros da importaÃ§Ã£o:', [
                'id_empresa' => $idEmpresa,
                'id_operadora' => $idOperadora,
                'id_conta' => $idConta,
                'data_vencimento' => $dataVencimento
            ]);

            // Leitura do arquivo
            $conteudo = file_get_contents($arquivo->getRealPath());
            $linhas = explode("\n", $conteudo);
            \Log::info('Total de linhas no arquivo: ' . count($linhas));

            // DetecÃ§Ã£o do cabeÃ§alho (robusta para arquivos grandes)
            $linhaCabecalho = -1;
            foreach ($linhas as $index => $linha) {
                $linha = trim($linha);
                
                // DetecÃ§Ã£o mais robusta: procura por "Tel" seguido de ";" (cabeÃ§alho tÃ­pico)
                if (preg_match('/^Tel\s*;.*Se[Ã§c][Ã£a]o/i', $linha)) {
                    $linhaCabecalho = $index;
                    \Log::info('âœ… CabeÃ§alho encontrado na linha ' . $index);
                    \Log::info('CabeÃ§alho: ' . $linha);
                    break;
                }
                // DetecÃ§Ã£o alternativa: procura por "Tel" e ponto-e-vÃ­rgula
                elseif (strpos($linha, 'Tel') !== false && strpos($linha, ';') !== false) {
                    $linhaCabecalho = $index;
                    \Log::info('âœ… CabeÃ§alho encontrado na linha ' . $index . ' (detecÃ§Ã£o alternativa)');
                    \Log::info('CabeÃ§alho: ' . $linha);
                    break;
                }
            }

            if ($linhaCabecalho === -1) {
                \Log::error('âŒ CabeÃ§alho com "Tel;" nÃ£o encontrado no arquivo');
                return redirect()->back()->with('error', 'CabeÃ§alho com "Tel;" nÃ£o encontrado no arquivo');
            }

            // Processamento dos registros
            $registrosInseridos = 0;
            $linhasProcessadas = 0;
            $linhasComErro = 0;
            $batchData = [];

            foreach ($linhas as $index => $linha) {
                // SÃ³ processar apÃ³s encontrar o cabeÃ§alho
                if ($index <= $linhaCabecalho) {
                    continue;
                }

                $linha = trim($linha);
                // INSERIR TODAS AS LINHAS - SEM VALIDAÃ‡Ã•ES
                // Mesmo linhas vazias serÃ£o processadas com valores padrÃ£o

                // Processar linha de dados
                $campos = explode(';', $linha);
                // INSERIR TODAS AS LINHAS - SEM VALIDAÃ‡Ã•ES DE CAMPOS MÃNIMOS
                // Mesmo linhas com poucos campos serÃ£o processadas

                // Mapear apenas campos essenciais (tel, secao, valor) - NORMALIZAR TEL
                $tel = isset($campos[0]) ? $campos[0] : ''; // SEM trim inicial
                // NORMALIZAR TEL: remover espaÃ§os e hÃ­fens
                $tel = trim(str_replace([' ', '-'], '', $tel));
                
                // Se tel estiver vazio, usar "C-" + nome da conta
                if (empty($tel)) {
                    $conta = \DB::table('telecom_contas')->where('id', $idConta)->first();
                    if ($conta && !empty($conta->nome_conta)) {
                        $tel = 'C-' . $conta->nome_conta;
                    }
                }
                $secao = isset($campos[1]) ? $campos[1] : ''; // SEM trim, SEM tratamento
                
                // Verificar valor na posiÃ§Ã£o 8 (Valor) ou 9 (Valor Cobrado) - SEM VALIDAÃ‡Ã•ES
                $valor = isset($campos[8]) ? $campos[8] : ''; // SEM trim, SEM tratamento
                $valorCobrado = isset($campos[9]) ? $campos[9] : ''; // SEM trim, SEM tratamento
                
                // Usar Valor Cobrado se Valor estiver vazio - SEM VALIDAÃ‡Ã•ES DE FORMATO
                if (empty($valor) || $valor == '0' || $valor == '0,00') {
                    $valor = $valorCobrado;
                }
                
                // GARANTIR QUE SEMPRE TENHA UM VALOR - mesmo que seja 0
                if (empty($valor)) {
                    $valor = '0';
                }
                
                // CORRIGIR FORMATO NUMÃ‰RICO: converter vÃ­rgula para ponto (formato MySQL)
                $valor = str_replace(',', '.', $valor);
                $valorCobrado = str_replace(',', '.', $valorCobrado);

                // Processar campo secao e extrair periodo - SEM VALIDAÃ‡Ã•ES
                $periodo = '';
                if (!empty($secao) && strpos($secao, ':') !== false) {
                    // Extrair perÃ­odo apÃ³s ":"
                    $partes = explode(':', $secao, 2);
                    $secao = $partes[0]; // SEM trim
                    $periodo = $partes[1]; // SEM trim
                }

                // Log das primeiras linhas para debug
                if ($index <= $linhaCabecalho + 3) {
                    \Log::info("âœ… Linha {$index} processada:");
                    \Log::info("  Tel: '{$tel}'");
                    \Log::info("  SeÃ§Ã£o: '{$secao}'");
                    \Log::info("  PerÃ­odo: '{$periodo}'");
                    \Log::info("  Valor: {$valor}");
                    \Log::info("  Valor Empresa: {$valor}");
                }

                // Preparar dados para inserÃ§Ã£o - SEM VALIDAÃ‡Ã•ES, INSERIR TODOS OS REGISTROS
                // GARANTIR QUE TODOS OS CAMPOS TENHAM VALORES VÃLIDOS
                $dadosInsercao = [
                    'tel' => $tel ?: '', // Garantir que nÃ£o seja null
                    'secao' => $secao ?: '', // Garantir que nÃ£o seja null
                    'periodo' => $periodo ?: '', // Garantir que nÃ£o seja null
                    'valor' => $valor ?: '0', // Garantir que nÃ£o seja null
                    'valor_empresa' => $valor ?: '0', // Mesmo valor do campo valor
                    'id_empresa' => $idEmpresa,
                    'id_operadora' => $idOperadora,
                    'id_conta' => $idConta,
                    'data_vencimento' => date('Y-m-d', strtotime($dataVencimento)),
                    'login_usuario' => auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA',
                    'login_alteracao' => auth()->user()->login ?? auth()->user()->name ?? 'SISTEMA',
                    'tipo_importacao' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $linhasProcessadas++;
                $batchData[] = $dadosInsercao;

                // Inserir em lotes de 5000 registros (otimizado para arquivos muito grandes - 150M+ registros)
                if (count($batchData) >= 5000) {
                    try {
                        DB::table('telecom_tratar_importacao')->insert($batchData);
                        $registrosInseridos += count($batchData);
                        \Log::info("âœ… Lote inserido: {$registrosInseridos} registros atÃ© agora");
                        
                        // Limpar memÃ³ria apÃ³s inserÃ§Ã£o
                        $batchData = []; // Limpar o array
                        gc_collect_cycles(); // ForÃ§ar garbage collection
                        
                        // Log de progresso para arquivos muito grandes
                        if ($registrosInseridos % 50000 === 0) {
                            \Log::info('ðŸ“Š PROGRESSO: ' . $registrosInseridos . ' registros processados');
                        }
                    } catch (\Exception $e) {
                        \Log::warning('âš ï¸ Erro ao inserir lote completo, tentando inserir individualmente: ' . $e->getMessage());
                        
                        // Tentar inserir registros individualmente para identificar problemas
                        $loteInseridoComSucesso = 0;
                        foreach ($batchData as $registroIndividual) {
                            try {
                                DB::table('telecom_tratar_importacao')->insert([$registroIndividual]);
                                $loteInseridoComSucesso++;
                            } catch (Exception $eIndividual) {
                                \Log::warning("âš ï¸ Registro individual com problema ignorado: " . $eIndividual->getMessage());
                                $linhasComErro++;
                            }
                        }
                        
                        $registrosInseridos += $loteInseridoComSucesso;
                        \Log::info("âœ… Lote parcialmente inserido: {$loteInseridoComSucesso} de " . count($batchData) . " registros");
                        
                        // Limpar memÃ³ria apÃ³s inserÃ§Ã£o
                        $batchData = []; // Limpar o array
                        gc_collect_cycles(); // ForÃ§ar garbage collection
                        
                        // Log de progresso para arquivos muito grandes
                        if ($registrosInseridos % 50000 === 0) {
                            \Log::info('ðŸ“Š PROGRESSO: ' . $registrosInseridos . ' registros processados');
                        }
                    }
                }
            }

            // Inserir registros restantes
            if (!empty($batchData)) {
                \Log::info('Inserindo lote final com ' . count($batchData) . ' registros');
                try {
                    DB::table('telecom_tratar_importacao')->insert($batchData);
                    $registrosInseridos += count($batchData);
                    \Log::info('âœ… Lote final inserido com sucesso');
                } catch (\Exception $e) {
                    \Log::warning('âš ï¸ Erro ao inserir lote final, tentando inserir individualmente: ' . $e->getMessage());
                    
                    // Tentar inserir registros individualmente para identificar problemas
                    $loteFinalInseridoComSucesso = 0;
                    foreach ($batchData as $registroIndividual) {
                        try {
                            DB::table('telecom_tratar_importacao')->insert([$registroIndividual]);
                            $loteFinalInseridoComSucesso++;
                        } catch (Exception $eIndividual) {
                            \Log::warning("âš ï¸ Registro final individual com problema ignorado: " . $eIndividual->getMessage());
                            $linhasComErro++;
                        }
                    }
                    
                    $registrosInseridos += $loteFinalInseridoComSucesso;
                    \Log::info("âœ… Lote final parcialmente inserido: {$loteFinalInseridoComSucesso} de " . count($batchData) . " registros");
                }
            }

            // Commit da transaÃ§Ã£o
            DB::commit();

            TelecomResumoAgrupadoService::atualizarGrupo(
                TelecomResumoAgrupadoService::ORIGEM_TRATAMENTO,
                $idEmpresa,
                $idOperadora,
                $idConta,
                $dataVencimento
            );

            // Resumo final
            \Log::info("âœ… IMPORTAÃ‡ÃƒO CLARO TXT CONCLUÃDA!");
            \Log::info("ðŸ“Š Resumo da importaÃ§Ã£o:");
            \Log::info("   - Total de linhas no arquivo: " . count($linhas));
            \Log::info("   - Linha do cabeÃ§alho: {$linhaCabecalho}");
            \Log::info("   - Linhas processadas: {$linhasProcessadas}");
            \Log::info("   - Linhas com erro (ignoradas): {$linhasComErro}");
            \Log::info("   - Registros inseridos: {$registrosInseridos}");

            // Verificar se realmente foram inseridos
            $totalNaTabela = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->where('data_vencimento', $dataVencimento)
                ->count();

            \Log::info("ðŸ“Š Total de registros na tabela para esta importaÃ§Ã£o: {$totalNaTabela}");
            
            // ====================================================================
            // REGRAS PÃ“S-IMPORTAÃ‡ÃƒO CLARO TXT
            // ====================================================================
            
            // REGRA 1: Normalizar campo tel (remover espaÃ§os e hÃ­fens)
            \Log::info('ðŸ”§ APLICANDO REGRA 1: Normalizando campo tel...');
            $registrosNormalizados = DB::table('telecom_tratar_importacao')
                ->where('id_empresa', $idEmpresa)
                ->where('id_operadora', $idOperadora)
                ->where('id_conta', $idConta)
                ->where('data_vencimento', $dataVencimento)
                ->where(function($query) {
                    $query->where('tel', 'LIKE', '% %')
                          ->orWhere('tel', 'LIKE', '%-%');
                })
                ->update([
                    'tel' => DB::raw("TRIM(REPLACE(REPLACE(tel, ' ', ''), '-', ''))")
                ]);
            \Log::info("âœ… REGRA 1: {$registrosNormalizados} registros normalizados");
            
            // REGRA 2: Adicionar C- + nome da conta para registros sem telefone
            \Log::info('ðŸ”§ APLICANDO REGRA 2: Adicionando C- + nome da conta...');
            $registrosComConta = DB::table('telecom_tratar_importacao as tti')
                ->join('telecom_contas as c', 'tti.id_conta', '=', 'c.id')
                ->where('tti.id_empresa', $idEmpresa)
                ->where('tti.id_operadora', $idOperadora)
                ->where('tti.id_conta', $idConta)
                ->where('tti.data_vencimento', $dataVencimento)
                ->where(function($query) {
                    $query->whereNull('tti.tel')
                          ->orWhere('tti.tel', '');
                })
                ->whereNotNull('c.nome_conta')
                ->where('c.nome_conta', '!=', '')
                ->update([
                    'tti.tel' => DB::raw("CONCAT('C-', c.nome_conta)")
                ]);
            \Log::info("âœ… REGRA 2: {$registrosComConta} registros atualizados com conta");
            
            // REGRA 3: Verificar e inserir registros na telecom_telefones
            \Log::info('ðŸ”§ APLICANDO REGRA 3: Verificando e inserindo registros na telecom_telefones...');
            $registrosTelefones = DB::table('telecom_tratar_importacao as tti')
                ->leftJoin('telecom_telefones as t', function($join) {
                    $join->on(DB::raw('TRIM(REPLACE(REPLACE(tti.tel, " ", ""), "-", ""))'), '=', DB::raw('TRIM(REPLACE(REPLACE(t.numero_telefone, " ", ""), "-", ""))'));
                })
                ->where('tti.id_empresa', $idEmpresa)
                ->where('tti.id_operadora', $idOperadora)
                ->where('tti.id_conta', $idConta)
                ->where('tti.data_vencimento', $dataVencimento)
                ->whereNull('t.id')
                ->whereNotNull('tti.tel')
                ->where('tti.tel', '!=', '')
                ->where('tti.tel', 'NOT LIKE', 'C-%')
                ->select('tti.tel')
                ->distinct()
                ->get();
            
            $telefonesInseridos = 0;
            foreach ($registrosTelefones as $registro) {
                try {
                    DB::table('telecom_telefones')->insert([
                        'numero_telefone' => trim(str_replace([' ', '-'], '', $registro->tel)),
                        'id_empresa' => $idEmpresa,
                        'id_operadora' => $idOperadora,
                        'id_conta' => $idConta,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $telefonesInseridos++;
                } catch (\Exception $e) {
                    \Log::warning("âš ï¸ Erro ao inserir telefone {$registro->tel}: " . $e->getMessage());
                }
            }
            \Log::info("âœ… REGRA 3: {$telefonesInseridos} telefones inseridos na telecom_telefones");
            
            // REGRA 4: Verificar e inserir registros na telecom_tipo_eventos
            \Log::info('ðŸ”§ APLICANDO REGRA 4: Verificando e inserindo registros na telecom_tipo_eventos...');
            $registrosEventos = DB::table('telecom_tratar_importacao as tti')
                ->leftJoin('telecom_tipo_eventos as te', 'tti.secao', '=', 'te.nome_evento')
                ->where('tti.id_empresa', $idEmpresa)
                ->where('tti.id_operadora', $idOperadora)
                ->where('tti.id_conta', $idConta)
                ->where('tti.data_vencimento', $dataVencimento)
                ->whereNull('te.id')
                ->whereNotNull('tti.secao')
                ->where('tti.secao', '!=', '')
                ->select('tti.secao')
                ->distinct()
                ->get();
            
            $eventosInseridos = 0;
            foreach ($registrosEventos as $registro) {
                try {
                    DB::table('telecom_tipo_eventos')->insert([
                        'nome_evento' => $registro->secao,
                        'descricao_evento' => $registro->secao,
                        'id_empresa' => $idEmpresa,
                        'id_operadora' => $idOperadora,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $eventosInseridos++;
                } catch (\Exception $e) {
                    \Log::warning("âš ï¸ Erro ao inserir evento {$registro->secao}: " . $e->getMessage());
                }
            }
            \Log::info("âœ… REGRA 4: {$eventosInseridos} eventos inseridos na telecom_tipo_eventos");
            
            // Restaurar configuraÃ§Ãµes MySQL
            DB::statement('SET SESSION autocommit = 1'); // Restaura autocommit

            $mensagem = "âœ… IMPORTAÃ‡ÃƒO CLARO TXT CONCLUÃDA COM SUCESSO! (OTIMIZADA PARA 150M+ REGISTROS)\n\n";
            $mensagem .= "ðŸ“‹ Total de registros inseridos: {$registrosInseridos}\n";
            $mensagem .= "ðŸ“Š Linhas processadas: {$linhasProcessadas}\n";
            $mensagem .= "ðŸ”§ Registros normalizados (tel): {$registrosNormalizados}\n";
            $mensagem .= "ðŸ”§ Registros com conta (C-): {$registrosComConta}\n";
            $mensagem .= "ðŸ”§ Telefones inseridos na telecom_telefones: {$telefonesInseridos}\n";
            $mensagem .= "ðŸ”§ Eventos inseridos na telecom_tipo_eventos: {$eventosInseridos}";

            return redirect()->back()->with('success', $mensagem);

        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('âŒ Erro na importaÃ§Ã£o', [
                'tipo' => 'claro_txt',
                'erro' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()->with('error', 'Erro na importaÃ§Ã£o: ' . $e->getMessage());
        }
    }

    public function getTratarImportacaoTableData(Request $request)
    {
        return response()->json(['data' => []]);
    }

    public function export()
    {
        return redirect()->back()->with('error', 'Exportação não disponível neste módulo.');
    }

    public function tratar()
    {
        return redirect()->route('tratar-telecom.index');
    }

    public function visualizar()
    {
        return redirect()->route('tratar-telecom.index');
    }

    public function eventos()
    {
        return redirect()->route('tratar-telecom.index');
    }

    public function salvarEventos(Request $request)
    {
        return response()->json(['success' => false, 'message' => 'Use a Gestão Master para salvar eventos.']);
    }

    public function processarPlanosContratados(Request $request)
    {
        return app(TratarTelecomController::class)->processarPlanosContratados($request);
    }

    public function removerProcessamento(Request $request)
    {
        return app(TratarTelecomController::class)->removerProcessamento($request);
    }

    public function relatorioFechamento(Request $request)
    {
        return app(TratarTelecomController::class)->exportarRelatorioFechamento($request);
    }

    public function atualizarDadosImportacao(Request $request)
    {
        return response()->json(['success' => false, 'message' => 'Use a Gestão Master.']);
    }

    public function atualizarVeTodosRegistros(Request $request)
    {
        return response()->json(['success' => false, 'message' => 'Use a Gestão Master.']);
    }

    /**
     * Lê o corpo de DELETE/POST quando o PHP não preenche $_POST.
     */
    private function mesclarParametrosCorpoRequisicao(Request $request): void
    {
        if ($request->filled('id_empresa') && $request->filled('id_conta')) {
            return;
        }

        $raw = $request->getContent();
        if ($raw === null || $raw === '') {
            return;
        }

        $parsed = [];
        $contentType = (string) $request->header('Content-Type', '');
        if (stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $parsed = $decoded;
            }
        } else {
            parse_str($raw, $parsed);
        }

        if (!empty($parsed) && is_array($parsed)) {
            $request->merge($parsed);
        }
    }

    /**
     * Normaliza o rótulo do cabeçalho para comparar sem acento, espaço ou encoding corrompido.
     */
    private function normalizarRotuloColunaImportacao($rotulo)
    {
        if ($rotulo instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            $rotulo = $rotulo->getPlainText();
        }
        if (!is_string($rotulo) && !is_numeric($rotulo)) {
            return '';
        }

        $r = trim((string) $rotulo);
        $r = preg_replace('/^\xEF\xBB\xBF/', '', $r);
        $r = str_replace(
            ['Ã§', 'Ã£', 'Ã¡', 'Ã¢', 'Ã©', 'Ãª', 'Ã­', 'Ã³', 'Ã´', 'Ãº', 'Ã¼', 'Ã‡', 'Ãƒ', 'Ã‰'],
            ['ç', 'ã', 'á', 'â', 'é', 'ê', 'í', 'ó', 'ô', 'ú', 'ü', 'ç', 'ã', 'é'],
            $r
        );
        $r = mb_strtolower($r, 'UTF-8');
        $r = str_replace(
            ['ã§', 'ã£', 'ã¡', 'ã¢', 'ã©', 'ãª', 'ã­', 'ã³', 'ã´', 'ãº'],
            ['ç', 'ã', 'á', 'â', 'é', 'ê', 'í', 'ó', 'ô', 'ú'],
            $r
        );
        $mapa = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'ê' => 'e', 'è' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ò' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        $r = strtr($r, $mapa);

        return preg_replace('/[^a-z0-9]+/', '', $r);
    }

    /**
     * Converte célula do Excel/CSV para texto gravável em duracao_quantidade / valor.
     */
    private function converterCelulaImportacaoParaTexto($valor)
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('H:i:s');
        }
        if ($valor instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return trim($valor->getPlainText());
        }
        if (is_bool($valor)) {
            return $valor ? '1' : '0';
        }
        if (is_numeric($valor)) {
            $num = (float) $valor;
            if ($num > 0 && $num < 1) {
                $segundos = (int) round($num * 86400);
                return sprintf(
                    '%02d:%02d:%02d',
                    intdiv($segundos, 3600),
                    intdiv($segundos % 3600, 60),
                    $segundos % 60
                );
            }
            if (floor($num) == $num) {
                return (string) (int) $num;
            }
            return rtrim(rtrim(number_format($num, 6, '.', ''), '0'), '.');
        }

        return trim((string) $valor);
    }
}
