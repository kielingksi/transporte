<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\Conta;
use App\Modules\Administrativo\Models\Operadora;
use App\Shared\Models\Empresa;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ContaController extends Controller
{
    public function index(Request $request)
    {
        $query = Conta::with(['empresa', 'operadora']);

        // Filtro por perfil: Master e Parceiro veem todas as empresas, Empresa e Admin veem apenas sua empresa
        $user = Auth::user();
        if ($user && $user instanceof \App\Shared\Models\Colaborador) {
            // Master e Parceiro: sem filtro (veem todas)
            // Empresa e Admin: filtrar pela empresa do usuário
            if (in_array($user->perfil, ['empresa', 'admin']) && $user->id_empresa) {
                $query->where('id_empresa', $user->id_empresa);
            }
        }

        // Filtros
        if ($request->filled('status')) {
            if ($request->status === 'ativo') {
                $query->where('status', true);
            } elseif ($request->status === 'inativo') {
                $query->where('status', false);
            }
        }

        if ($request->filled('empresa')) {
            $query->where('id_empresa', $request->empresa);
        }

        if ($request->filled('operadora')) {
            $query->where('id_operadora', $request->operadora);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nome_conta', 'like', '%' . $search . '%')
                  ->orWhereHas('empresa', function($subQ) use ($search) {
                      $subQ->where('nome_fantasia', 'like', '%' . $search . '%')
                           ->orWhere('razao_social', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('operadora', function($subQ) use ($search) {
                      $subQ->where('nome_operadora', 'like', '%' . $search . '%');
                  });
            });
        }

        // Se for requisição AJAX/JSON, retornar dados
        if ($request->ajax() || $request->wantsJson() || $request->has('format')) {
            $contasList = $query->withCount('telefones')->orderBy('nome_conta')->get();
            return response()->json([
                'success' => true,
                'contas' => $contasList->map(function($conta) {
                    $qtdTelefones = (int) ($conta->telefones_count ?? 0);
                    return [
                        'id' => $conta->id,
                        'nome_conta' => $conta->nome_conta,
                        'id_empresa' => $conta->id_empresa,
                        'id_operadora' => $conta->id_operadora,
                        'empresa' => $conta->empresa ? ($conta->empresa->nome_fantasia ?? $conta->empresa->razao_social) : null,
                        'operadora' => $conta->operadora ? $conta->operadora->nome_operadora : null,
                        'status' => (bool) $conta->status,
                        'qtd_telefones' => $qtdTelefones,
                        'qtd_vinculos' => $qtdTelefones,
                    ];
                }),
                'data' => $contasList
            ]);
        }

        $contas = $query->orderBy('nome_conta')->paginate(15);

        // Estatísticas
        $totalContas = Conta::count();
        $ativasCount = Conta::where('status', true)->count();
        $inativasCount = Conta::where('status', false)->count();

        // Empresas e operadoras para filtro
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();

        return view('telecom.contas.index', compact(
            'contas',
            'totalContas',
            'ativasCount',
            'inativasCount',
            'empresas',
            'operadoras'
        ));
    }

    public function create()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();
        return view('telecom.contas.create', compact('empresas', 'operadoras'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), Conta::rules(), Conta::messages());

        if ($validator->fails()) {
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }
            
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;
        $data = $this->dadosContaParaPersistir($data);

        try {
            $conta = Conta::create($data);
        } catch (UniqueConstraintViolationException $e) {
            return $this->respostaContaDuplicada($request);
        } catch (QueryException $e) {
            if ($this->ehErroContaDuplicada($e)) {
                return $this->respostaContaDuplicada($request);
            }
            throw $e;
        }

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Conta criada com sucesso!',
                'conta' => $conta
            ]);
        }

        return redirect()->route('telecom-contas.index')
            ->with('success', 'Conta criada com sucesso!');
    }

    public function show(Conta $conta)
    {
        $conta->load(['empresa', 'operadora']);
        return view('telecom.contas.show', compact('conta'));
    }

    public function edit(Request $request, $id)
    {
        $conta = Conta::findOrFail($id);
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();
        
        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'conta' => [
                    'id' => $conta->id,
                    'nome_conta' => $conta->nome_conta,
                    'agrupador_conta' => $conta->agrupador_conta,
                    'id_empresa' => $conta->id_empresa,
                    'id_operadora' => $conta->id_operadora,
                    'status' => $conta->status
                ]
            ]);
        }
        
        return view('telecom.contas.edit', compact('conta', 'empresas', 'operadoras'));
    }

    public function update(Request $request, $id)
    {
        $conta = Conta::findOrFail($id);
        
        // Remover _method e _token se existirem
        $data = $request->except(['_method', '_token']);
        
        $validator = Validator::make($data, Conta::rulesUpdate($conta->id), Conta::messages());

        if ($validator->fails()) {
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }
            
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data['login_usuario'] = Auth::user()->email;
        $data = $this->dadosContaParaPersistir($data);

        try {
            $conta->update($data);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => 'Conta atualizada com sucesso!',
                    'conta' => $conta->fresh()
                ]);
            }

            return redirect()->route('telecom-contas.index')
            ->with('success', 'Conta atualizada com sucesso!');
        } catch (UniqueConstraintViolationException $e) {
            return $this->respostaContaDuplicada($request);
        } catch (QueryException $e) {
            if ($this->ehErroContaDuplicada($e)) {
                return $this->respostaContaDuplicada($request);
            }

            \Log::error('Erro ao atualizar conta', [
                'conta_id' => $id,
                'erro' => $e->getMessage()
            ]);

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao atualizar conta. Tente novamente.'
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Erro ao atualizar conta.')
                ->withInput();
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar conta', [
                'conta_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao atualizar conta. Tente novamente.'
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao atualizar conta.')
                ->withInput();
        }
    }

    public function alterarStatus(Request $request, $id)
    {
        $conta = Conta::findOrFail($id);
        $novoStatus = $request->has('status')
            ? ($request->input('status') == 1 || $request->input('status') === '1' || $request->boolean('status'))
            : !$conta->status;
        $conta->status = $novoStatus;
        $conta->save();

        return response()->json([
            'success' => true,
            'status' => (bool) $conta->status,
            'message' => $novoStatus ? 'Conta ativada com sucesso!' : 'Conta desativada com sucesso!'
        ]);
    }

    public function destroy(Request $request, $id)
    {
        // Converter ID para inteiro se necessário
        $id = (int)$id;
        
        \Log::info('=== ETAPA 1: INÍCIO EXCLUSÃO CONTA ===', [
            'conta_id' => $id,
            'request_method' => $request->method(),
            'is_ajax' => $request->ajax()
        ]);
        
        try {
            // ETAPA 2: Validar se a conta existe
            $conta = \DB::table('telecom_contas')
                ->leftJoin('telecom_empresas', 'telecom_contas.id_empresa', '=', 'telecom_empresas.id')
                ->leftJoin('telecom_operadoras', 'telecom_contas.id_operadora', '=', 'telecom_operadoras.id')
                ->where('telecom_contas.id', $id)
                ->select('telecom_contas.*', 'telecom_empresas.nome_fantasia', 'telecom_empresas.razao_social', 'telecom_operadoras.nome_operadora')
                ->first();
            
            if (!$conta) {
                \Log::warning('Conta não encontrada', ['id' => $id]);
                throw new \Exception('Conta não encontrada com ID: ' . $id);
            }
            
            $nomeConta = $conta->nome_conta ?? 'ID: ' . $id;

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                $qtdTelefones = \DB::table('telecom_telefones')->where('id_conta', $id)->count();
                if ($qtdTelefones > 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Não é possível excluir a conta "' . $nomeConta . '". Existem ' . $qtdTelefones . ' telefone(s) vinculado(s). Desative a conta ou desvincule os telefones antes de excluir.'
                    ], 422);
                }
            }
            
            \Log::info('=== ETAPA 2: Conta encontrada ===', [
                'id' => $id,
                'nome_conta' => $nomeConta
            ]);
            
            // Iniciar transação
            \DB::beginTransaction();
            
            try {
                // Desabilitar verificação de foreign keys temporariamente
                \DB::statement('SET FOREIGN_KEY_CHECKS=0');
                
                // ETAPA 3: Verificar e excluir telecom_telefones
                $countTelefones = 0;
                try {
                    $totalAntes = \DB::table('telecom_telefones')
                        ->where('id_conta', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countTelefones = \DB::table('telecom_telefones')
                            ->where('id_conta', $id)
                            ->delete();
                        \Log::info('=== ETAPA 3: Telefones excluídos ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countTelefones
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir telefones', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e;
                }
                
                // ETAPA 4: Verificar e excluir telecom_tratar_importacao
                $countTratarImportacao = 0;
                try {
                    $totalAntes = \DB::table('telecom_tratar_importacao')
                        ->where('id_conta', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countTratarImportacao = \DB::table('telecom_tratar_importacao')
                            ->where('id_conta', $id)
                            ->delete();
                        \Log::info('=== ETAPA 4: Tratar Importação excluído ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countTratarImportacao
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir tratar importação', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e;
                }
                
                // ETAPA 5: Verificar e excluir telecom_historico_contas
                $countHistorico = 0;
                try {
                    $totalAntes = \DB::table('telecom_historico_contas')
                        ->where('id_conta', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countHistorico = \DB::table('telecom_historico_contas')
                            ->where('id_conta', $id)
                            ->delete();
                        \Log::info('=== ETAPA 5: Histórico de Contas excluído ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countHistorico
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir histórico', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e;
                }
                
                // ETAPA 6: Excluir a conta
                $contaExcluida = 0;
                try {
                    $contaExcluida = \DB::table('telecom_contas')
                        ->where('id', $id)
                        ->delete();
                    
                    if ($contaExcluida === 0) {
                        throw new \Exception('Não foi possível excluir a conta da tabela.');
                    }
                    
                    \Log::info('=== ETAPA 6: Conta excluída ===', ['count' => $contaExcluida]);
                } catch (\Exception $e) {
                    \Log::error('Erro crítico ao excluir conta', ['erro' => $e->getMessage()]);
                    throw $e;
                }
                
                // Reabilitar verificação de foreign keys
                \DB::statement('SET FOREIGN_KEY_CHECKS=1');
                
                // Confirmar transação
                \DB::commit();
                
                \Log::info('=== TRANSACTION COMMIT REALIZADO ===');
                
                // Montar mensagem de sucesso com resumo
                $resumo = [];
                if ($countTelefones > 0) {
                    $resumo[] = "Telefones: {$countTelefones}";
                }
                if ($countTratarImportacao > 0) {
                    $resumo[] = "Tratar Importação: {$countTratarImportacao}";
                }
                if ($countHistorico > 0) {
                    $resumo[] = "Histórico de Contas: {$countHistorico}";
                }
                
                $mensagemResumo = implode(', ', $resumo);
                if (empty($mensagemResumo)) {
                    $mensagemResumo = 'Nenhum registro relacionado encontrado';
                }
                
                $mensagemSucesso = "Conta '{$nomeConta}' excluída com sucesso!\n\nRegistros excluídos:\n{$mensagemResumo}";
                
                \Log::info('=== EXCLUSÃO CONCLUÍDA COM SUCESSO ===', [
                    'conta_id' => $id,
                    'conta_nome' => $nomeConta,
                    'resumo' => [
                        'telefones' => $countTelefones,
                        'tratar_importacao' => $countTratarImportacao,
                        'historico' => $countHistorico
                    ]
                ]);
                
                // Retornar sucesso
                $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
                
                if ($isAjax) {
                    return response()->json([
                        'success' => true,
                        'message' => $mensagemSucesso,
                        'resumo' => [
                            'telefones' => $countTelefones,
                            'tratar_importacao' => $countTratarImportacao,
                            'historico' => $countHistorico
                        ]
                    ]);
                }
                
                return redirect()->route('telecom-contas.index')
                    ->with('success', $mensagemSucesso);
                    
            } catch (\Exception $e) {
                // Reverter transação
                \DB::rollBack();
                
                // Reabilitar foreign keys mesmo em caso de erro
                try {
                    \DB::statement('SET FOREIGN_KEY_CHECKS=1');
                } catch (\Exception $e2) {
                    \Log::error('Erro ao reabilitar FOREIGN_KEY_CHECKS', ['erro' => $e2->getMessage()]);
                }
                
                \Log::error('=== ERRO DENTRO DA TRANSAÇÃO ===', [
                    'conta_id' => $id,
                    'erro' => $e->getMessage(),
                    'codigo' => $e->getCode(),
                    'arquivo' => $e->getFile(),
                    'linha' => $e->getLine()
                ]);
                
                throw $e;
            }
                
        } catch (\Exception $e) {
            $erroCompleto = $e->getMessage();
            $codigoErro = $e->getCode();
            
            \Log::error('=== ERRO NA EXCLUSÃO ===', [
                'conta_id' => $id,
                'erro' => $erroCompleto,
                'codigo' => $codigoErro,
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 2000)
            ]);
            
            // Mensagem de erro mais amigável
            if (strpos($erroCompleto, 'foreign key constraint') !== false) {
                $mensagemErro = 'Erro: Não é possível excluir a conta pois existem registros vinculados que impedem a exclusão.';
            } elseif (strpos($erroCompleto, 'cannot delete') !== false) {
                $mensagemErro = 'Erro: Não foi possível excluir a conta. Verifique se não há registros dependentes.';
            } else {
                $mensagemErro = 'Erro ao excluir conta: ' . $erroCompleto;
            }
            
            $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
            
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $mensagemErro,
                    'erro_detalhado' => config('app.debug') ? $erroCompleto : null
                ], 500);
            }

        return redirect()->route('telecom-contas.index')
                ->with('error', $mensagemErro);
        }
    }

    public function export()
    {
        $contas = Conta::with(['empresa', 'operadora'])->orderBy('nome_conta')->get();

        $filename = 'contas_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($contas) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Empresa', 'Operadora', 'Nome da Conta', 'Agrupador de Conta', 'Status']);
            
            // Dados
            foreach ($contas as $conta) {
                fputcsv($file, [
                    $conta->id,
                    $conta->empresa->nome_fantasia,
                    $conta->operadora->nome_operadora,
                    $conta->nome_conta,
                    $conta->agrupador_conta ?? '',
                    $conta->status ? 'Ativo' : 'Inativo'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter contas ativas
    public function getAtivos()
    {
        $contas = Conta::where('status', true)
            ->with(['empresa', 'operadora'])
            ->orderBy('nome_conta')
            ->get()
            ->map(function($conta) {
                return [
                    'id' => $conta->id,
                    'nome_conta' => $conta->empresa->nome_fantasia . ' - ' . $conta->operadora->nome_operadora . ' - ' . $conta->nome_conta
                ];
            });

        return response()->json($contas);
    }

    public function filtrar(Request $request)
    {
        \Log::info('🔍 Filtrar Contas - Requisição recebida', [
            'id_empresa' => $request->id_empresa,
            'id_operadora' => $request->id_operadora,
            'all_params' => $request->all()
        ]);

        $query = Conta::where('status', true);

        // Filtrar por empresa (obrigatório)
        if ($request->filled('id_empresa')) {
            $query->where('id_empresa', $request->id_empresa);
            \Log::info('✅ Filtro por empresa aplicado: ' . $request->id_empresa);
        } else {
            // Se não tiver empresa, retornar vazio
            return response()->json([
                'success' => true,
                'contas' => [],
                'total' => 0,
                'message' => 'Empresa não informada'
            ]);
        }

        // Filtrar por operadora (opcional)
        if ($request->filled('id_operadora')) {
            $query->where('id_operadora', $request->id_operadora);
            \Log::info('✅ Filtro por operadora aplicado: ' . $request->id_operadora);
        }

        $contas = $query->orderBy('nome_conta')->get();

        \Log::info('📋 Total de contas encontradas: ' . $contas->count());
        \Log::info('📋 Contas: ' . $contas->pluck('nome_conta')->implode(', '));

        return response()->json([
            'success' => true,
            'contas' => $contas,
            'total' => $contas->count()
        ]);
    }

    private function dadosContaParaPersistir(array $data): array
    {
        if (array_key_exists('nome_conta', $data)) {
            $data['nome_conta'] = trim((string) $data['nome_conta']);
        }
        if (array_key_exists('agrupador_conta', $data)) {
            $agrupador = trim((string) $data['agrupador_conta']);
            $data['agrupador_conta'] = $agrupador !== '' ? $agrupador : null;
        }
        if (isset($data['status'])) {
            $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
        }

        return $data;
    }

    private function ehErroContaDuplicada(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $driverCode === 1062;
    }

    private function respostaContaDuplicada(Request $request)
    {
        $mensagem = 'Já existe uma conta com este nome para esta empresa e operadora.';

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => false,
                'message' => $mensagem
            ], 422);
        }

        return redirect()->back()
            ->withErrors(['nome_conta' => $mensagem])
            ->withInput();
    }
}