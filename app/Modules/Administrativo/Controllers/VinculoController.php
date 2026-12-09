<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class VinculoController extends Controller
{
    /**
     * Exibe a lista de vínculos
     */
    public function index()
    {
        $vinculos = DB::table('telecom_vinculos')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        $empresas = DB::table('telecom_empresas')
            ->select('id', 'razao_social', 'nome_fantasia')
            ->orderBy('razao_social')
            ->get();

        return view('telecom.vinculos.index', compact('vinculos', 'empresas'));
    }

    /**
     * Exibe o formulário de importar cadastro
     */
    public function showImportarCadastro()
    {
        $empresas = DB::table('telecom_empresas')
            ->select('id', 'razao_social', 'nome_fantasia')
            ->orderBy('razao_social')
            ->get();

        return view('telecom.vinculos.importar-cadastro', compact('empresas'));
    }

    /**
     * Baixa o script SQL completo da regra de importação
     */
    public function baixarScriptSQL()
    {
        $dataAtual = date('Y-m-d H:i:s');
        $nomeArquivo = 'script_importacao_cadastro_' . date('Y-m-d_His') . '.txt';
        
        $conteudo = "###############################################################
#                                                             #
#   DOCUMENTAÇÃO COMPLETA - REGRAS DE IMPORTAÇÃO DE VÍNCULOS #
#                                                             #
###############################################################
# Gerado em: {$dataAtual}
# Sistema: Gestão Modelo - Telecom
# Controller: VinculoController
###############################################################

═══════════════════════════════════════════════════════════════
1. ESTRUTURA DO ARQUIVO EXCEL
═══════════════════════════════════════════════════════════════

📊 TABELA DESTINO: telecom_vinculos

┌─────────┬────────────────┬─────────┬──────────────┐
│ Coluna  │ Campo na DB    │ Tipo    │ Obrigatório  │
├─────────┼────────────────┼─────────┼──────────────┤
│ A (1)   │ colaborador    │ Texto   │ Não          │
│ B (2)   │ telefone       │ Texto   │ Não          │
│ C (3)   │ plano          │ Texto   │ Não          │
│ D (4)   │ valor          │ Número  │ Não          │
│ E (5)   │ contratados    │ Texto   │ Não          │
│ F (6)   │ cc1            │ Texto   │ Não          │
│ G (7)   │ cc2            │ Texto   │ Não          │
│ H (8)   │ cc3            │ Texto   │ Não          │
└─────────┴────────────────┴─────────┴──────────────┘

⚠️ IMPORTANTE: A primeira linha (cabeçalho) será IGNORADA!


═══════════════════════════════════════════════════════════════
2. OPÇÃO 1: IMPORTAR VÍNCULOS (Modal Vínculos)
═══════════════════════════════════════════════════════════════

📍 ROTA: POST /telecom-vinculos/importar
📍 MÉTODO: VinculoController::importar()
📍 LOCALIZAÇÃO: Aba \"Cadastro\" > Botão \"Vínculos\"

✅ CARACTERÍSTICAS:
   • PERMITE DUPLICAÇÃO (não limpa a tabela)
   • Adiciona novos registros aos existentes
   • Processa colaboradores automaticamente
   • Processa centros de custo (CC1, CC2, CC3)
   • Tempo máximo: 600 segundos (10 minutos)
   • Memória máxima: 512M

⚙️ PROCESSAMENTO:
   1. Valida arquivo e empresa
   2. Lê todas as linhas (ignora linha 1 - cabeçalho)
   3. Insere dados na tabela telecom_vinculos
   4. Processa colaboradores:
      - Verifica se existe em telecom_colaboradores
      - Se NÃO existir: CRIA novo colaborador
      - Atualiza campo colaborador com o ID
   5. Processa centros de custo (CC1, CC2, CC3):
      - Verifica se existe em telecom_cc
      - Se NÃO existir: CRIA novo CC
      - Atualiza campos cc1/cc2/cc3 com os IDs

📊 RETORNO:
   {
     \"success\": true,
     \"quantidade\": 100,
     \"colaboradores_criados\": 10,
     \"vinculos_atualizados\": 50,
     \"cc_criados\": 15,
     \"cc_atualizados\": 30
   }


═══════════════════════════════════════════════════════════════
3. OPÇÃO 2: IMPORTAR CADASTRO COMPLETO (Modal Cadastro)
═══════════════════════════════════════════════════════════════

📍 ROTA: POST /telecom-vinculos/importar-cadastro
📍 MÉTODO: VinculoController::importarCadastro()
📍 LOCALIZAÇÃO: Aba \"Cadastro\" > Botão \"Importar Cadastro\"

⚠️ ATENÇÃO: Esta opção LIMPA TODOS OS REGISTROS antes!

✅ CARACTERÍSTICAS:
   • LIMPA a tabela telecom_vinculos (TRUNCATE)
   • Importa dados \"do zero\"
   • Processa colaboradores automaticamente
   • Processa centros de custo (CC1, CC2, CC3)
   • Tempo máximo: 600 segundos (10 minutos)
   • Memória máxima: 512M

⚙️ PROCESSAMENTO:
   1. Valida arquivo e empresa
   2. TRUNCATE telecom_vinculos (LIMPA TUDO!)
   3. Lê todas as linhas (ignora linha 1 - cabeçalho)
   4. Insere dados em lotes de 100 registros
   5. Processa colaboradores:
      - Verifica se existe em telecom_colaboradores
      - Se NÃO existir: CRIA novo colaborador
      - Atualiza campo colaborador com o ID
   6. Processa centros de custo (CC1, CC2, CC3):
      - Verifica se existe em telecom_cc (por empresa)
      - Se NÃO existir: CRIA novo CC
      - Atualiza campos cc1/cc2/cc3 com os IDs
   7. Executa UPDATE final via SQL para garantir consistência

📊 RETORNO:
   {
     \"success\": true,
     \"quantidade\": 100,
     \"colaboradores_criados\": 10,
     \"colaboradores_atualizados\": 50,
     \"cc_criados\": 15,
     \"cc_atualizados\": 30,
     \"total_na_tabela\": 100
   }


═══════════════════════════════════════════════════════════════
4. OPÇÃO 3: IMPORTAR CADASTRO SIMPLES
═══════════════════════════════════════════════════════════════

📍 ROTA: POST /telecom-vinculos/importar-cadastro-simples
📍 MÉTODO: VinculoController::importarCadastroSimples()
📍 LOCALIZAÇÃO: (Não implementado no frontend ainda)

✅ CARACTERÍSTICAS:
   • APENAS insere dados
   • NÃO limpa a tabela antes
   • NÃO processa colaboradores
   • NÃO processa centros de custo
   • Tempo máximo: 600 segundos (10 minutos)
   • Memória máxima: 512M

⚙️ PROCESSAMENTO:
   1. Valida arquivo e empresa
   2. Lê todas as linhas (ignora linha 1 - cabeçalho)
   3. Insere dados \"crus\" na tabela telecom_vinculos
   4. Adiciona apenas id_empresa
   5. FIM (sem processamento adicional)

📊 RETORNO:
   {
     \"success\": true,
     \"quantidade\": 100,
     \"linhas_ignoradas\": 5
   }


═══════════════════════════════════════════════════════════════
5. TABELAS RELACIONADAS
═══════════════════════════════════════════════════════════════

📋 telecom_vinculos
   - Tabela principal que recebe os dados
   - Campos: colaborador, telefone, plano, valor, contratados, 
            cc1, cc2, cc3, id_empresa

📋 telecom_empresas
   - Armazena as empresas
   - Relacionamento: telecom_vinculos.id_empresa

📋 telecom_colaboradores
   - Armazena os colaboradores
   - Criados automaticamente se não existirem
   - Relacionamento: telecom_vinculos.colaborador (ID)

📋 telecom_cc
   - Armazena os centros de custo
   - Criados automaticamente se não existirem
   - Relacionamento: telecom_vinculos.cc1/cc2/cc3 (IDs)

📋 telecom_categoria_cc
   - Categorias dos centros de custo
   - Usada ao criar novos CCs


═══════════════════════════════════════════════════════════════
6. MENSAGENS DE ERRO COMUNS
═══════════════════════════════════════════════════════════════

❌ \"Nenhum arquivo foi enviado\"
   → Você precisa selecionar um arquivo Excel

❌ \"Selecione uma empresa\"
   → Campo id_empresa é obrigatório

❌ \"Arquivo com extensão .xxx não é suportado\"
   → Use apenas .xlsx, .xls ou .csv

❌ \"Unknown column\"
   → Alguma coluna não existe na tabela telecom_vinculos
   → Execute: php artisan migrate

❌ \"Base table or view not found\"
   → Alguma tabela não existe no banco de dados
   → Execute: php artisan migrate

❌ \"Maximum execution time\"
   → O arquivo é muito grande (excedeu 10 minutos)
   → Divida o arquivo em partes menores


═══════════════════════════════════════════════════════════════
7. EXEMPLO DE ARQUIVO EXCEL
═══════════════════════════════════════════════════════════════

Colaborador       | Telefone    | Plano      | Valor | Contratado | CC1        | CC2        | CC3
------------------|-------------|------------|-------|------------|------------|------------|------------
João Silva        | 11999998888 | Controle   | 89.90 | Sim        | TI         | Matriz     | Custos
Maria Santos      | 11988887777 | Pós-pago   | 129.90| Sim        | Vendas     | Filial SP  | Despesas
Carlos Oliveira   | 11977776666 | Pré-pago   | 29.90 | Não        | RH         | Matriz     | Custos


═══════════════════════════════════════════════════════════════
8. COMANDOS ÚTEIS
═══════════════════════════════════════════════════════════════

📝 Ver logs de importação:
   Get-Content storage\\logs\\laravel.log -Tail 100

🔄 Limpar cache:
   php artisan cache:clear
   php artisan config:clear
   php artisan view:clear

🗄️ Verificar tabelas:
   php artisan migrate:status

📊 Contar registros:
   SELECT COUNT(*) FROM telecom_vinculos;


###############################################################
# FIM DA DOCUMENTAÇÃO
###############################################################
# Gerado automaticamente pelo sistema.
# Data: {$dataAtual}
###############################################################";

        return response($conteudo)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="' . $nomeArquivo . '"');
    }

    /**
     * Importa vínculos de um arquivo Excel (PERMITE DUPLICAÇÃO)
     */
    public function importar(Request $request)
    {
        try {
            // Aumentar timeout para 600 segundos (10 minutos)
            set_time_limit(600);
            ini_set('max_execution_time', '600');
            ini_set('memory_limit', '512M');
            
            \Log::info('==================================================');
            \Log::info('Iniciando importação de vínculos...');
            \Log::info('Configurações: Timeout=600s, Memory=512M');
            \Log::info('==================================================');
            
            if (!$request->hasFile('arquivo')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum arquivo foi enviado.'
                ], 400);
            }
            
            $idEmpresa = $request->input('id_empresa');
            if (!$idEmpresa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Por favor, selecione uma empresa.'
                ], 400);
            }

            $arquivo = $request->file('arquivo');
            
            $extensao = strtolower($arquivo->getClientOriginalExtension());
            if (!in_array($extensao, ['xlsx', 'xls', 'csv'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Arquivo inválido. Por favor, envie um arquivo Excel (.xlsx, .xls ou .csv).'
                ], 400);
            }
            
            \Log::info('Arquivo recebido: ' . $arquivo->getClientOriginalName());
            
            $spreadsheet = IOFactory::load($arquivo->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $dados = $worksheet->toArray();
            
            if (empty($dados)) {
                return response()->json([
                    'success' => false,
                    'message' => 'O arquivo está vazio.'
                ], 400);
            }
            
            \Log::info('Total de linhas no arquivo: ' . count($dados));
            
            $quantidadeInserida = 0;
            $dadosParaInserir = [];
            $linhasIgnoradas = 0;
            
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
            
            $colaboradoresCriados = 0;
            $colaboradoresAtualizados = 0;
            $ccCriados = 0;
            $ccAtualizados = 0;
            
            if (!empty($dadosParaInserir)) {
                DB::table('telecom_vinculos')->insert($dadosParaInserir);
                $quantidadeInserida = count($dadosParaInserir);
                
                \Log::info('Total de ' . $quantidadeInserida . ' registros inseridos com sucesso!');
                
                // Processar colaboradores
                \Log::info('Iniciando processamento de colaboradores...');
                
                $vinculosParaProcessar = DB::table('telecom_vinculos')
                    ->whereNotNull('colaborador')
                    ->where('colaborador', '!=', '')
                    ->get()
                    ->filter(function($vinculo) {
                        return !is_numeric($vinculo->colaborador);
                    });
                
                \Log::info('Encontrados ' . count($vinculosParaProcessar) . ' vínculos com nomes de colaboradores para processar.');
                
                foreach ($vinculosParaProcessar as $vinculo) {
                    $nomeColaborador = trim($vinculo->colaborador);
                    
                    if (empty($nomeColaborador)) {
                        continue;
                    }
                    
                    $colaboradorExistente = DB::table('telecom_colaboradores')
                        ->where('nome_colaborador', $nomeColaborador)
                        ->first();
                    
                    $idColaborador = null;
                    
                    if ($colaboradorExistente) {
                        $idColaborador = $colaboradorExistente->id;
                        \Log::info("Colaborador '{$nomeColaborador}' já existe com ID: {$idColaborador}");
                    } else {
                        \Log::info("Criando novo colaborador: '{$nomeColaborador}'");
                        
                        try {
                            $idEmpresaVinculo = $vinculo->id_empresa ?? 1;
                            
                            $empresaExiste = DB::table('telecom_empresas')
                                ->where('id', $idEmpresaVinculo)
                                ->exists();
                            
                            if (!$empresaExiste) {
                                $primeiraEmpresa = DB::table('telecom_empresas')
                                    ->orderBy('id')
                                    ->first();
                                $idEmpresaVinculo = $primeiraEmpresa ? $primeiraEmpresa->id : 1;
                            }
                            
                            $colaboradorReferencia = DB::table('telecom_colaboradores')
                                ->where('id_empresa', $idEmpresaVinculo)
                                ->orderBy('id')
                                ->first();
                            
                            if ($colaboradorReferencia) {
                                $idCentroCusto = $colaboradorReferencia->id_centro_custo;
                            } else {
                                $qualquerColaborador = DB::table('telecom_colaboradores')
                                    ->orderBy('id')
                                    ->first();
                                $idCentroCusto = $qualquerColaborador ? $qualquerColaborador->id_centro_custo : 1;
                            }
                            
                            $idColaborador = DB::table('telecom_colaboradores')->insertGetId([
                                'nome_colaborador' => $nomeColaborador,
                                'id_empresa' => $idEmpresaVinculo,
                                'id_centro_custo' => $idCentroCusto,
                                'cpf' => null,
                                'status' => 1,
                                'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                                'created_at' => now(),
                                'updated_at' => now()
                            ]);
                            
                            $colaboradoresCriados++;
                            \Log::info("Colaborador '{$nomeColaborador}' criado com ID: {$idColaborador}");
                            
                        } catch (\Exception $e) {
                            \Log::error("Erro ao criar colaborador '{$nomeColaborador}': " . $e->getMessage());
                            continue;
                        }
                    }
                    
                    if ($idColaborador) {
                        DB::table('telecom_vinculos')
                            ->where('id', $vinculo->id)
                            ->update([
                                'colaborador' => $idColaborador,
                                'updated_at' => now()
                            ]);
                        
                        $colaboradoresAtualizados++;
                    }
                }
                
                \Log::info("Processamento de colaboradores concluído. Criados: {$colaboradoresCriados}, Vínculos atualizados: {$colaboradoresAtualizados}");
                
                // Processar centros de custo
                \Log::info('Iniciando processamento de centros de custo...');
                
                $vinculosComCC = DB::table('telecom_vinculos')
                    ->where(function($query) {
                        $query->where(function($q) {
                            $q->whereNotNull('cc1')
                              ->where('cc1', '!=', '')
                              ->whereRaw('cc1 NOT REGEXP "^[0-9]+$"');
                        })->orWhere(function($q) {
                            $q->whereNotNull('cc2')
                              ->where('cc2', '!=', '')
                              ->whereRaw('cc2 NOT REGEXP "^[0-9]+$"');
                        })->orWhere(function($q) {
                            $q->whereNotNull('cc3')
                              ->where('cc3', '!=', '')
                              ->whereRaw('cc3 NOT REGEXP "^[0-9]+$"');
                        });
                    })
                    ->get();
                
                \Log::info('Encontrados ' . count($vinculosComCC) . ' vínculos com centros de custo para processar.');
                
                foreach ($vinculosComCC as $vinculo) {
                    $camposParaAtualizar = [];
                    $empresaVinculo = $vinculo->id_empresa ?? $idEmpresa;
                    
                    // Processar CC1
                    if (!empty($vinculo->cc1) && !is_numeric($vinculo->cc1)) {
                        $nomeCc1 = trim($vinculo->cc1);
                        
                        $cc1Existente = DB::table('telecom_cc')
                            ->where('nome_cc', $nomeCc1)
                            ->where('id_empresa', $empresaVinculo)
                            ->first();
                        
                        if ($cc1Existente) {
                            $camposParaAtualizar['cc1'] = $cc1Existente->id;
                        } else {
                            try {
                                $categoria = DB::table('telecom_categoria_cc')
                                    ->where('id_empresa', $empresaVinculo)
                                    ->first();
                                
                                if (!$categoria) {
                                    $categoria = DB::table('telecom_categoria_cc')
                                        ->orderBy('id')
                                        ->first();
                                }
                                
                                $idCategoria = $categoria ? $categoria->id : 1;
                                
                                $idCc1 = DB::table('telecom_cc')->insertGetId([
                                    'nome_cc' => $nomeCc1,
                                    'id_empresa' => $empresaVinculo,
                                    'id_categoria' => $idCategoria,
                                    'status' => 1,
                                    'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ]);
                                
                                $camposParaAtualizar['cc1'] = $idCc1;
                                $ccCriados++;
                            } catch (\Exception $e) {
                                \Log::error("Erro ao criar CC1 '{$nomeCc1}': " . $e->getMessage());
                            }
                        }
                    }
                    
                    // Processar CC2
                    if (!empty($vinculo->cc2) && !is_numeric($vinculo->cc2)) {
                        $nomeCc2 = trim($vinculo->cc2);
                        
                        $cc2Existente = DB::table('telecom_cc')
                            ->where('nome_cc', $nomeCc2)
                            ->where('id_empresa', $empresaVinculo)
                            ->first();
                        
                        if ($cc2Existente) {
                            $camposParaAtualizar['cc2'] = $cc2Existente->id;
                        } else {
                            try {
                                $categoria = DB::table('telecom_categoria_cc')
                                    ->where('id_empresa', $empresaVinculo)
                                    ->first();
                                
                                if (!$categoria) {
                                    $categoria = DB::table('telecom_categoria_cc')
                                        ->orderBy('id')
                                        ->first();
                                }
                                
                                $idCategoria = $categoria ? $categoria->id : 1;
                                
                                $idCc2 = DB::table('telecom_cc')->insertGetId([
                                    'nome_cc' => $nomeCc2,
                                    'id_empresa' => $empresaVinculo,
                                    'id_categoria' => $idCategoria,
                                    'status' => 1,
                                    'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ]);
                                
                                $camposParaAtualizar['cc2'] = $idCc2;
                                $ccCriados++;
                            } catch (\Exception $e) {
                                \Log::error("Erro ao criar CC2 '{$nomeCc2}': " . $e->getMessage());
                            }
                        }
                    }
                    
                    // Processar CC3
                    if (!empty($vinculo->cc3) && !is_numeric($vinculo->cc3)) {
                        $nomeCc3 = trim($vinculo->cc3);
                        
                        $cc3Existente = DB::table('telecom_cc')
                            ->where('nome_cc', $nomeCc3)
                            ->where('id_empresa', $empresaVinculo)
                            ->first();
                        
                        if ($cc3Existente) {
                            $camposParaAtualizar['cc3'] = $cc3Existente->id;
                        } else {
                            try {
                                $categoria = DB::table('telecom_categoria_cc')
                                    ->where('id_empresa', $empresaVinculo)
                                    ->first();
                                
                                if (!$categoria) {
                                    $categoria = DB::table('telecom_categoria_cc')
                                        ->orderBy('id')
                                        ->first();
                                }
                                
                                $idCategoria = $categoria ? $categoria->id : 1;
                                
                                $idCc3 = DB::table('telecom_cc')->insertGetId([
                                    'nome_cc' => $nomeCc3,
                                    'id_empresa' => $empresaVinculo,
                                    'id_categoria' => $idCategoria,
                                    'status' => 1,
                                    'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ]);
                                
                                $camposParaAtualizar['cc3'] = $idCc3;
                                $ccCriados++;
                            } catch (\Exception $e) {
                                \Log::error("Erro ao criar CC3 '{$nomeCc3}': " . $e->getMessage());
                            }
                        }
                    }
                    
                    if (!empty($camposParaAtualizar)) {
                        $camposParaAtualizar['updated_at'] = now();
                        DB::table('telecom_vinculos')
                            ->where('id', $vinculo->id)
                            ->update($camposParaAtualizar);
                        $ccAtualizados++;
                    }
                }
                
                \Log::info("Processamento de centros de custo concluído. Criados: {$ccCriados}, Vínculos atualizados: {$ccAtualizados}");
            } else {
                \Log::warning('Nenhum registro válido encontrado para inserir.');
            }
            
            $logDetalhado = [
                "📊 IMPORTAÇÃO DE VÍNCULOS",
                "=====================================",
                "✓ Arquivo processado com sucesso",
                "✓ Registros importados: " . ($quantidadeInserida ?? 0),
                "",
                "👥 PROCESSAMENTO DE COLABORADORES:",
                "✓ Novos colaboradores criados: " . $colaboradoresCriados,
                "✓ Vínculos atualizados com ID: " . $colaboradoresAtualizados,
                "",
                "📁 PROCESSAMENTO DE CENTROS DE CUSTO:",
                "✓ Novos centros criados: " . ($ccCriados ?? 0),
                "✓ Vínculos atualizados: " . ($ccAtualizados ?? 0),
                "",
                "📝 Status: CONCLUÍDO"
            ];
            
            return response()->json([
                'success' => true,
                'message' => 'Importação concluída com sucesso!',
                'quantidade' => $quantidadeInserida,
                'colaboradores_criados' => $colaboradoresCriados,
                'vinculos_atualizados' => $colaboradoresAtualizados,
                'cc_criados' => $ccCriados ?? 0,
                'cc_atualizados' => $ccAtualizados ?? 0,
                'log_detalhado' => implode("\n", $logDetalhado)
            ], 200);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao importar vínculos: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao importar arquivo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Importa cadastro COMPLETO de vínculos
     * LIMPA a tabela e processa colaboradores e CCs
     */
    public function importarCadastro(Request $request)
    {
        try {
            // Aumentar timeout para 600 segundos (10 minutos)
            set_time_limit(600);
            ini_set('max_execution_time', '600');
            ini_set('memory_limit', '512M');
            
            \Log::info('==================================================');
            \Log::info('=== IMPORTAÇÃO COMPLETA DE CADASTRO (COM TRUNCATE) ===');
            \Log::info('==================================================');
            \Log::info('Configurações: Timeout=600s, Memory=512M');
            \Log::info('Dados recebidos: ', $request->all());
            \Log::info('Arquivo recebido: ' . ($request->hasFile('arquivo') ? 'SIM' : 'NÃO'));
            
            if (!$request->hasFile('arquivo')) {
                \Log::error('ERRO: Nenhum arquivo foi enviado!');
                return response()->json([
                    'success' => false,
                    'message' => 'ERRO: Nenhum arquivo foi enviado. Verifique se você selecionou um arquivo Excel (.xlsx, .xls ou .csv).'
                ], 400);
            }
            
            $arquivo = $request->file('arquivo');
            if (!$arquivo->isValid()) {
                \Log::error('ERRO: Arquivo recebido é inválido');
                return response()->json([
                    'success' => false, 
                    'message' => 'ERRO: O arquivo recebido é inválido. Tente novamente.'
                ], 400);
            }
            
            $idEmpresa = $request->input('id_empresa');
            if (!$idEmpresa) {
                \Log::error('ERRO: ID da empresa não foi fornecido');
                return response()->json([
                    'success' => false,
                    'message' => 'ERRO: Selecione uma empresa antes de importar. (Campo obrigatório: id_empresa)'
                ], 400);
            }

            // Verificar se a empresa existe
            $empresaExiste = DB::table('telecom_empresas')->where('id', $idEmpresa)->exists();
            if (!$empresaExiste) {
                \Log::error("ERRO: Empresa com ID {$idEmpresa} não existe na tabela telecom_empresas");
                return response()->json([
                    'success' => false, 
                    'message' => "ERRO: A empresa selecionada (ID: {$idEmpresa}) não existe na tabela telecom_empresas. Selecione uma empresa válida."
                ], 400);
            }
            
            $extensao = strtolower($arquivo->getClientOriginalExtension());
            if (!in_array($extensao, ['xlsx', 'xls', 'csv'])) {
                \Log::error("ERRO: Extensão de arquivo inválida: {$extensao}");
                return response()->json([
                    'success' => false,
                    'message' => "ERRO: Arquivo com extensão .{$extensao} não é suportado. Use apenas arquivos Excel (.xlsx, .xls ou .csv)"
                ], 400);
            }
            
            \Log::info("Importando arquivo: {$arquivo->getClientOriginalName()}");
            
            // LIMPAR tabela
            \Log::info('Limpando tabela telecom_vinculos...');
            DB::table('telecom_vinculos')->truncate();
            \Log::info('Tabela limpa!');
            
            // Carregar Excel
            \Log::info('Carregando arquivo Excel...');
            $spreadsheet = IOFactory::load($arquivo->getPathname());
            $dados = $spreadsheet->getActiveSheet()->toArray();
            
            \Log::info('Total de linhas no arquivo: ' . count($dados));
            
            if (empty($dados) || count($dados) < 2) {
                \Log::error('ERRO: Arquivo vazio ou com apenas cabeçalho');
                return response()->json(['success' => false, 'message' => 'Arquivo vazio.'], 400);
            }
            
            // Log das primeiras linhas para debug
            if (count($dados) > 0) {
                \Log::info('Cabeçalho (linha 0): ' . json_encode($dados[0]));
            }
            if (count($dados) > 1) {
                \Log::info('Primeira linha de dados (linha 1): ' . json_encode($dados[1]));
            }
            
            // Processar linhas
            $dadosParaInserir = [];
            $linhasIgnoradas = 0;
            
            \Log::info('Iniciando processamento de linhas (ignorando primeira linha de cabeçalho)...');
            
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
                    \Log::info("Linha {$i} ignorada (vazia)");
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
                
                // Log apenas das primeiras 3 linhas para não poluir o log
                if ($i <= 3) {
                    \Log::info("Linha {$i} processada: " . json_encode($registro));
                }
            }
            
            \Log::info('Total de linhas processadas: ' . count($dadosParaInserir));
            \Log::info('Total de linhas ignoradas: ' . $linhasIgnoradas);
            
            $quantidadeInserida = 0;
            $colaboradoresCriados = 0;
            $colaboradoresAtualizados = 0;
            $ccCriados = 0;
            $ccAtualizados = 0;
            
            if (!empty($dadosParaInserir)) {
                \Log::info('Total de registros para inserir: ' . count($dadosParaInserir));
                \Log::info('Primeiro registro: ' . json_encode($dadosParaInserir[0]));
                
                try {
                    // Inserir em lotes menores para evitar problemas
                    $lotes = array_chunk($dadosParaInserir, 100);
                    foreach ($lotes as $indice => $lote) {
                        \Log::info("Inserindo lote " . ($indice + 1) . " com " . count($lote) . " registros...");
                        DB::table('telecom_vinculos')->insert($lote);
                        $quantidadeInserida += count($lote);
                    }
                    
                    \Log::info("Total de registros inseridos: {$quantidadeInserida}");
                    
                    // Verificar quantos registros existem na tabela
                    $totalNaTabela = DB::table('telecom_vinculos')->count();
                    \Log::info("Total de registros na tabela após inserção: {$totalNaTabela}");
                    
                } catch (\Exception $e) {
                    \Log::error('Erro ao inserir dados: ' . $e->getMessage());
                    throw $e;
                }
                
                // Processar colaboradores
                \Log::info('Iniciando processamento de colaboradores...');
                $vinculos = DB::table('telecom_vinculos')
                        ->whereNotNull('colaborador')
                        ->where('colaborador', '!=', '')
                    ->get()
                    ->filter(fn($v) => !is_numeric($v->colaborador));
                
                \Log::info('Total de colaboradores para processar: ' . count($vinculos));
                
                foreach ($vinculos as $vinculo) {
                    $nome = trim($vinculo->colaborador);
                    if (empty($nome)) continue;
                    
                    $colab = DB::table('telecom_colaboradores')->where('nome_colaborador', $nome)->first();
                    if (!$colab) {
                        $colabId = DB::table('telecom_colaboradores')->insertGetId([
                            'nome_colaborador' => $nome,
                            'id_empresa' => $idEmpresa,
                            'id_centro_custo' => 1,
                            'status' => 1,
                            'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                        $colaboradoresCriados++;
                    } else {
                        $colabId = $colab->id;
                    }
                    
                    DB::table('telecom_vinculos')->where('id', $vinculo->id)->update(['colaborador' => $colabId]);
                    $colaboradoresAtualizados++;
                }
                
                \Log::info("Colaboradores processados - Criados: {$colaboradoresCriados}, Atualizados: {$colaboradoresAtualizados}");
                
                // Processar CCs
                \Log::info('Iniciando processamento de centros de custo...');
                $vinculosCC = DB::table('telecom_vinculos')->get();
                \Log::info('Total de vínculos para processar CCs: ' . count($vinculosCC));
                
                foreach ($vinculosCC as $vinculo) {
                    $campos = [];
                    
                    foreach (['cc1', 'cc2', 'cc3'] as $campo) {
                        if (!empty($vinculo->$campo) && !is_numeric($vinculo->$campo)) {
                            $cc = DB::table('telecom_cc')
                                ->where('nome_cc', $vinculo->$campo)
                                ->where('id_empresa', $idEmpresa)
                                            ->first();
                            
                            if (!$cc) {
                                $ccId = DB::table('telecom_cc')->insertGetId([
                                    'nome_cc' => $vinculo->$campo,
                                    'id_empresa' => $idEmpresa,
                                    'id_categoria' => 1,
                                    'status' => 1,
                                    'login_usuario' => auth()->user() ? auth()->user()->email : 'Sistema',
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ]);
                                $ccCriados++;
                                    } else {
                                $ccId = $cc->id;
                            }
                            
                            $campos[$campo] = $ccId;
                        }
                    }
                    
                    if (!empty($campos)) {
                        $campos['updated_at'] = now();
                        DB::table('telecom_vinculos')->where('id', $vinculo->id)->update($campos);
                        $ccAtualizados++;
                    }
                }
                
                \Log::info("CCs processados - Criados: {$ccCriados}, Vínculos atualizados: {$ccAtualizados}");
                                    } else {
                \Log::warning('Array dadosParaInserir está vazio!');
            }
            
            \Log::info('==================================================');
            \Log::info('=== RESUMO DA IMPORTAÇÃO ===');
            \Log::info('Registros inseridos: ' . $quantidadeInserida);
            \Log::info('Colaboradores criados: ' . $colaboradoresCriados);
            \Log::info('Colaboradores atualizados: ' . $colaboradoresAtualizados);
            \Log::info('CCs criados: ' . $ccCriados);
            \Log::info('CCs atualizados: ' . $ccAtualizados);
            \Log::info('Linhas ignoradas: ' . $linhasIgnoradas);
            \Log::info('==================================================');
            
            // Verificar total na tabela após importação
            $totalFinal = DB::table('telecom_vinculos')->count();
            \Log::info('Total FINAL de registros na tabela: ' . $totalFinal);
            
            return response()->json([
                'success' => true,
                'message' => 'Importação COMPLETA concluída! (Tabela foi limpa antes)',
                'quantidade' => $quantidadeInserida,
                'colaboradores_criados' => $colaboradoresCriados,
                'colaboradores_atualizados' => $colaboradoresAtualizados,
                'cc_criados' => $ccCriados,
                'cc_atualizados' => $ccAtualizados,
                'linhas_ignoradas' => $linhasIgnoradas,
                'total_na_tabela' => $totalFinal
            ], 200);
                                    
                                } catch (\Exception $e) {
            \Log::error('==================================================');
            \Log::error('ERRO CRÍTICO NA IMPORTAÇÃO DE CADASTRO');
            \Log::error('Mensagem: ' . $e->getMessage());
            \Log::error('Arquivo: ' . $e->getFile());
            \Log::error('Linha: ' . $e->getLine());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            \Log::error('==================================================');
            
            $mensagemErro = 'ERRO ao importar cadastro: ' . $e->getMessage();
            
            // Verificar tipos específicos de erro para fornecer dicas úteis
            if (strpos($e->getMessage(), 'Unknown column') !== false) {
                $mensagemErro .= "\n\n💡 DICA: O erro indica que há uma COLUNA INEXISTENTE na tabela telecom_vinculos. Verifique se todas as colunas necessárias existem.";
            } elseif (strpos($e->getMessage(), 'Integrity constraint violation') !== false) {
                $mensagemErro .= "\n\n💡 DICA: O erro indica VIOLAÇÃO DE INTEGRIDADE REFERENCIAL. Verifique se as tabelas relacionadas estão corretas.";
            } elseif (strpos($e->getMessage(), 'doesn\'t exist') !== false || strpos($e->getMessage(), 'Base table or view not found') !== false) {
                $mensagemErro .= "\n\n💡 DICA: O erro indica que uma TABELA NÃO EXISTE. Verifique se estas tabelas existem: telecom_vinculos, telecom_empresas, telecom_colaboradores, telecom_cc";
            } elseif (strpos($e->getMessage(), 'Maximum execution time') !== false) {
                $mensagemErro .= "\n\n💡 DICA: O processo excedeu o TEMPO LIMITE (600 segundos). Tente importar um arquivo menor ou entre em contato com o suporte.";
            }
            
            return response()->json([
                'success' => false, 
                'message' => $mensagemErro,
                'error_details' => [
                    'file' => basename($e->getFile()),
                    'line' => $e->getLine(),
                    'type' => get_class($e)
                ]
            ], 500);
        }
    }

    /**
     * Importa cadastro SIMPLES de vínculos
     * APENAS insere dados SEM processar colaboradores/CCs
     */
    public function importarCadastroSimples(Request $request)
    {
        try {
            \Log::info('=== IMPORTAÇÃO SIMPLES DE CADASTRO (SEM PROCESSAMENTO) ===');
            
            if (!$request->hasFile('arquivo')) {
                return response()->json(['success' => false, 'message' => 'Nenhum arquivo foi enviado.'], 400);
            }
            
            $arquivo = $request->file('arquivo');
            if (!$arquivo->isValid()) {
                return response()->json(['success' => false, 'message' => 'Arquivo inválido.'], 400);
            }
            
            $idEmpresa = $request->input('id_empresa');
            if (!$idEmpresa) {
                return response()->json(['success' => false, 'message' => 'Selecione uma empresa.'], 400);
            }
            
            $empresaExiste = DB::table('telecom_empresas')->where('id', $idEmpresa)->exists();
            if (!$empresaExiste) {
                return response()->json(['success' => false, 'message' => 'Empresa não existe.'], 400);
            }
            
            $extensao = strtolower($arquivo->getClientOriginalExtension());
            if (!in_array($extensao, ['xlsx', 'xls', 'csv'])) {
                return response()->json(['success' => false, 'message' => 'Arquivo inválido.'], 400);
            }
            
            \Log::info("Importando arquivo: {$arquivo->getClientOriginalName()}");
            
            $spreadsheet = IOFactory::load($arquivo->getPathname());
            $dados = $spreadsheet->getActiveSheet()->toArray();
            
            if (empty($dados) || count($dados) < 2) {
                return response()->json(['success' => false, 'message' => 'Arquivo vazio.'], 400);
            }
            
            $dadosParaInserir = [];
            $linhasIgnoradas = 0;
            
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
                
                $dadosParaInserir[] = [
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
            }
            
            $quantidadeInserida = 0;
            
            if (!empty($dadosParaInserir)) {
                try {
                    DB::table('telecom_vinculos')->insert($dadosParaInserir);
                    $quantidadeInserida = count($dadosParaInserir);
                } catch (\Exception $e) {
                    \Log::error("Erro na inserção: " . $e->getMessage());
                    foreach ($dadosParaInserir as $registro) {
                        try {
                            DB::table('telecom_vinculos')->insert($registro);
                            $quantidadeInserida++;
                        } catch (\Exception $e2) {
                            \Log::error("Erro individual: " . $e2->getMessage());
                        }
                    }
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Importação SIMPLES concluída! (Dados inseridos sem processamento)',
                'quantidade' => $quantidadeInserida,
                'linhas_ignoradas' => $linhasIgnoradas
            ], 200);
            
        } catch (\Exception $e) {
            \Log::error('Erro: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erro: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Remove um vínculo
     */
    public function destroy($id)
    {
        try {
            DB::table('telecom_vinculos')->where('id', $id)->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Vínculo excluído com sucesso!'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir vínculo: ' . $e->getMessage()
            ], 500);
        }
    }
}
