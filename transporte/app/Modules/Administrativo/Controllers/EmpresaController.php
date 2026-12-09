<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Shared\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EmpresaController extends Controller
{
    public function index(Request $request)
    {
        $query = Empresa::query();
        
        // Verificar perfil do usuário logado
        $user = Auth::user();
        
        // Filtro por perfil: Master e Parceiro veem todas as empresas, Empresa e Admin veem apenas sua empresa
        if ($user && $user instanceof \App\Shared\Models\Colaborador) {
            // Master e Parceiro: sem filtro (veem todas as empresas)
            if (in_array($user->perfil, ['master', 'parceiro'])) {
                // Sem filtro, continua sem restrições
            }
            // Empresa e Admin: filtrar apenas pela empresa do usuário logado
            elseif (in_array($user->perfil, ['empresa', 'admin']) && $user->id_empresa) {
                $query->where('id', $user->id_empresa);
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

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('razao_social', 'like', '%' . $search . '%')
                  ->orWhere('nome_fantasia', 'like', '%' . $search . '%')
                  ->orWhere('cnpj', 'like', '%' . $search . '%');
            });
        }

        $empresas = $query->orderBy('razao_social')->paginate(15);

        // Se for requisição AJAX/JSON, retornar dados
        if ($request->ajax() || $request->wantsJson() || $request->has('format')) {
            // Aplicar os mesmos filtros de perfil para a lista AJAX
            $empresasListQuery = Empresa::query();
            
            // Filtro por perfil: Master e Parceiro veem todas as empresas, Empresa e Admin veem apenas sua empresa
            if ($user && $user instanceof \App\Shared\Models\Colaborador) {
                // Master e Parceiro: sem filtro (veem todas as empresas)
                if (in_array($user->perfil, ['master', 'parceiro'])) {
                    // Sem filtro, continua sem restrições
                }
                // Empresa e Admin: filtrar apenas pela empresa do usuário logado
                elseif (in_array($user->perfil, ['empresa', 'admin']) && $user->id_empresa) {
                    $empresasListQuery->where('id', $user->id_empresa);
                }
            }
            
            // Aplicar filtro de status se houver
            if ($request->filled('status')) {
                if ($request->status === 'ativo') {
                    $empresasListQuery->where('status', true);
                } elseif ($request->status === 'inativo') {
                    $empresasListQuery->where('status', false);
                }
            }
            
            if ($request->filled('search')) {
                $search = $request->search;
                $empresasListQuery->where(function($q) use ($search) {
                    $q->where('razao_social', 'like', '%' . $search . '%')
                      ->orWhere('nome_fantasia', 'like', '%' . $search . '%')
                      ->orWhere('cnpj', 'like', '%' . $search . '%');
                });
            }

            $empresasList = $empresasListQuery
                ->withCount(['contas', 'colaboradores', 'telefones'])
                ->orderBy('nome_fantasia')
                ->orderBy('razao_social')
                ->get()
                ->map(function ($empresa) {
                    $qtdVinculos = (int) ($empresa->contas_count ?? 0)
                        + (int) ($empresa->colaboradores_count ?? 0)
                        + (int) ($empresa->telefones_count ?? 0);
                    return [
                        'id' => $empresa->id,
                        'nome_fantasia' => $empresa->nome_fantasia,
                        'razao_social' => $empresa->razao_social,
                        'cnpj' => $empresa->cnpj,
                        'status' => (bool) $empresa->status,
                        'qtd_contas' => (int) ($empresa->contas_count ?? 0),
                        'qtd_colaboradores' => (int) ($empresa->colaboradores_count ?? 0),
                        'qtd_telefones' => (int) ($empresa->telefones_count ?? 0),
                        'qtd_vinculos' => $qtdVinculos,
                    ];
                });
            return response()->json([
                'success' => true,
                'empresas' => $empresasList,
                'data' => $empresasList
            ]);
        }

        // Estatísticas
        $totalEmpresas = Empresa::count();
        $ativasCount = Empresa::where('status', true)->count();
        $inativasCount = Empresa::where('status', false)->count();

        return view('telecom.empresas.index', compact(
            'empresas',
            'totalEmpresas',
            'ativasCount',
            'inativasCount'
        ));
    }

    public function create()
    {
        return view('telecom.empresas.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), Empresa::rules(), Empresa::messages());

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
        
        // Remover login_usuario do request se existir (não confiar no que vem do cliente)
        unset($data['login_usuario']);
        
        // Garantir que login_usuario seja sempre preenchido
        // Se for colaborador, usar o login do colaborador; caso contrário, usar email
        if (Auth::check()) {
            $authUser = Auth::user();
            if ($authUser instanceof \App\Shared\Models\Colaborador) {
                // Se for colaborador, usar login ou email_contato
                if ($authUser->login && $authUser->login !== '') {
                    $data['login_usuario'] = $authUser->login;
                } elseif ($authUser->email_contato && $authUser->email_contato !== '') {
                    $data['login_usuario'] = $authUser->email_contato;
                } else {
                    $data['login_usuario'] = 'sistema@gestaoempresa.com';
                }
            } elseif ($authUser->email) {
                $data['login_usuario'] = $authUser->email;
            } else {
                $data['login_usuario'] = 'sistema@gestaoempresa.com';
            }
        } else {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        // Validação final: garantir que login_usuario não seja null ou vazio
        if (empty($data['login_usuario']) || $data['login_usuario'] === null) {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        // Converter status para boolean se necessário
        if (isset($data['status'])) {
            $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
        }
        
        // Tratar percentual_faturamento - converter string vazia para null
        if (isset($data['percentual_faturamento']) && ($data['percentual_faturamento'] === '' || $data['percentual_faturamento'] === null)) {
            $data['percentual_faturamento'] = null;
        } elseif (isset($data['percentual_faturamento'])) {
            // Tentar converter para float
            $data['percentual_faturamento'] = is_numeric($data['percentual_faturamento']) ? (float)$data['percentual_faturamento'] : null;
        }

        $empresa = Empresa::create($data);

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Empresa criada com sucesso!',
                'empresa' => $empresa
            ]);
        }

        return redirect()->route('telecom-empresas.index')
            ->with('success', 'Empresa criada com sucesso!');
    }

    public function show(Empresa $empresa)
    {
        return view('telecom.empresas.show', compact('empresa'));
    }

    public function edit(Empresa $empresa)
    {
        // Se for requisição AJAX, retornar JSON
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'empresa' => $empresa
            ]);
        }
        
        return view('telecom.empresas.edit', compact('empresa'));
    }

    public function update(Request $request, Empresa $empresa)
    {
        // Preparar dados para validação (sem _method e _token)
        $dadosValidacao = $request->except(['_method', '_token']);
        $validator = Validator::make($dadosValidacao, Empresa::rulesUpdate($empresa->id), Empresa::messages());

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

        $data = $request->except(['_method', '_token']);
        
        // Remover login_usuario do request se existir (não confiar no que vem do cliente)
        unset($data['login_usuario']);
        
        // Garantir que login_usuario seja sempre preenchido
        // Se for colaborador, usar o login do colaborador; caso contrário, usar email
        if (Auth::check()) {
            $authUser = Auth::user();
            if ($authUser instanceof \App\Shared\Models\Colaborador) {
                // Se for colaborador, usar login ou email_contato
                if ($authUser->login && $authUser->login !== '') {
                    $data['login_usuario'] = $authUser->login;
                } elseif ($authUser->email_contato && $authUser->email_contato !== '') {
                    $data['login_usuario'] = $authUser->email_contato;
                } else {
                    $data['login_usuario'] = 'sistema@gestaoempresa.com';
                }
            } elseif ($authUser->email) {
                $data['login_usuario'] = $authUser->email;
            } else {
                $data['login_usuario'] = 'sistema@gestaoempresa.com';
            }
        } else {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        // Validação final: garantir que login_usuario não seja null ou vazio
        if (empty($data['login_usuario']) || $data['login_usuario'] === null) {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }

        // Converter status para boolean se necessário
        if (isset($data['status'])) {
            $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
        }
        
        // Tratar percentual_faturamento - converter string vazia para null
        if (isset($data['percentual_faturamento']) && ($data['percentual_faturamento'] === '' || $data['percentual_faturamento'] === null)) {
            $data['percentual_faturamento'] = null;
        } elseif (isset($data['percentual_faturamento'])) {
            // Tentar converter para float
            $data['percentual_faturamento'] = is_numeric($data['percentual_faturamento']) ? (float)$data['percentual_faturamento'] : null;
        }

        try {
        $empresa->update($data);
            
            \Log::info('Empresa atualizada com sucesso', [
                'empresa_id' => $empresa->id,
                'is_ajax' => $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest'
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar empresa: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            \Log::error('Dados recebidos: ' . json_encode($request->all()));
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao atualizar empresa: ' . $e->getMessage()
                ], 500);
            }
            
            throw $e;
        }

        // Se for requisição AJAX ou tiver header X-Requested-With, retornar JSON
        $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
        
        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => 'Empresa atualizada com sucesso!',
                'empresa' => $empresa->fresh()
            ]);
        }

        return redirect()->route('telecom-empresas.index')
            ->with('success', 'Empresa atualizada com sucesso!');
    }

    public function verificarRegistrosRelacionados(Request $request, $id)
    {
        $registros = [];
        
        // Buscar registros em todas as tabelas relacionadas
        $registros['telecom_contas'] = \DB::table('telecom_contas')
            ->where('id_empresa', $id)
            ->select('id', 'nome_conta')
            ->get();
        
        $registros['telecom_telefones'] = \DB::table('telecom_telefones')
            ->where('id_empresa', $id)
            ->select('id', 'numero_telefone')
            ->get();
        
        $registros['telecom_tratar_importacao'] = \DB::table('telecom_tratar_importacao')
            ->where('id_empresa', $id)
            ->count();
        
        $registros['telecom_historico_contas'] = \DB::table('telecom_historico_contas')
            ->where('id_empresa', $id)
            ->count();
        
        $registros['telecom_categoria_cc'] = \DB::table('telecom_categoria_cc')
            ->where('id_empresa', $id)
            ->select('id', 'nome_categoria')
            ->get();
        
        $registros['telecom_cc'] = \DB::table('telecom_cc')
            ->where('id_empresa', $id)
            ->select('id', 'nome_cc')
            ->get();
        
        $registros['telecom_planos'] = \DB::table('telecom_planos')
            ->where('id_empresa', $id)
            ->select('id', 'nome_plano')
            ->get();
        
        $registros['telecom_colaboradores'] = \DB::table('telecom_colaboradores')
            ->where('id_empresa', $id)
            ->select('id', 'nome_colaborador')
            ->get();
        
        $registros['telecom_tratar_importacao_cadastro'] = \DB::table('telecom_tratar_importacao_cadastro')
            ->where('id_empresa', $id)
            ->count();
        
        // Contar total de registros
        $totalRegistros = 
            count($registros['telecom_contas']) +
            count($registros['telecom_telefones']) +
            $registros['telecom_tratar_importacao'] +
            $registros['telecom_historico_contas'] +
            count($registros['telecom_categoria_cc']) +
            count($registros['telecom_cc']) +
            count($registros['telecom_planos']) +
            count($registros['telecom_colaboradores']) +
            $registros['telecom_tratar_importacao_cadastro'];
        
        return response()->json([
            'success' => true,
            'total_registros' => $totalRegistros,
            'registros' => $registros
        ]);
    }
    
    public function destroy(Request $request, $id)
    {
        // Converter ID para inteiro se necessário
        $id = (int)$id;
        
        \Log::info('=== ETAPA 1: INÍCIO EXCLUSÃO EMPRESA ===', [
            'empresa_id' => $id,
            'tipo_id' => gettype($id),
            'request_method' => $request->method(),
            'is_ajax' => $request->ajax()
        ]);
        
        try {
            // ETAPA 2: Validar se a empresa existe
            $empresa = \DB::table('telecom_empresas')->where('id', $id)->first();
            
            if (!$empresa) {
                \Log::warning('Empresa não encontrada', ['id' => $id]);
                throw new \Exception('Empresa não encontrada com ID: ' . $id);
            }
            
            $nomeEmpresa = $empresa->nome_fantasia ?? $empresa->razao_social ?? 'ID: ' . $id;

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                $qtdVinculos = \DB::table('telecom_contas')->where('id_empresa', $id)->count()
                    + \DB::table('telecom_colaboradores')->where('id_empresa', $id)->count()
                    + \DB::table('telecom_telefones')->where('id_empresa', $id)->count();
                if ($qtdVinculos > 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Não é possível excluir a empresa "' . $nomeEmpresa . '". Existem registros vinculados (contas, colaboradores ou telefones). Desative a empresa ou remova os vínculos antes de excluir.'
                    ], 422);
                }
            }
            
            \Log::info('=== ETAPA 2: Empresa encontrada ===', [
                'id' => $id,
                'nome' => $nomeEmpresa,
                'razao_social' => $empresa->razao_social ?? null,
                'nome_fantasia' => $empresa->nome_fantasia ?? null
            ]);
            
            // Iniciar transação
            \DB::beginTransaction();
            
            try {
                // Desabilitar verificação de foreign keys temporariamente
                \DB::statement('SET FOREIGN_KEY_CHECKS=0');
                
                // ETAPA 3: Verificar e excluir telecom_categoria_cc (PRIMEIRA - outras tabelas dependem dela)
                $countCategoriaCC = 0;
                try {
                    $totalAntes = \DB::table('telecom_categoria_cc')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countCategoriaCC = \DB::table('telecom_categoria_cc')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 3: Categoria CC ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countCategoriaCC
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir categoria CC', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e; // Re-lançar para que a transação seja revertida
                }
                
                // ETAPA 4: Verificar e excluir telecom_cc (DEPENDE de categoria_cc)
                $countCC = 0;
                try {
                    $totalAntes = \DB::table('telecom_cc')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countCC = \DB::table('telecom_cc')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 4: Centro de Custo ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countCC
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir centro de custo', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e;
                }
                
                // ETAPA 5: Verificar e excluir telecom_contas (telefones dependem dela)
                $countContas = 0;
                try {
                    $totalAntes = \DB::table('telecom_contas')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countContas = \DB::table('telecom_contas')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 5: Contas ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countContas
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir contas', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e;
                }
                
                // ETAPA 6: Verificar e excluir telecom_colaboradores (DEPENDE de telecom_cc)
                $countColaboradores = 0;
                try {
                    $totalAntes = \DB::table('telecom_colaboradores')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countColaboradores = \DB::table('telecom_colaboradores')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 6: Colaboradores ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countColaboradores
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Erro ao excluir colaboradores', [
                        'erro' => $e->getMessage(),
                        'trace' => substr($e->getTraceAsString(), 0, 500)
                    ]);
                    throw $e;
                }
                
                // ETAPA 7: Verificar e excluir telecom_telefones (DEPENDE de contas e cc)
                $countTelefones = 0;
                try {
                    $totalAntes = \DB::table('telecom_telefones')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countTelefones = \DB::table('telecom_telefones')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 7: Telefones ===', [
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
                
                // ETAPA 8: Verificar e excluir telecom_planos (se houver)
                $countPlanos = 0;
                try {
                    $totalAntes = \DB::table('telecom_planos')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countPlanos = \DB::table('telecom_planos')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 8: Planos ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countPlanos
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Erro ao excluir planos (não crítico)', [
                        'erro' => $e->getMessage()
                    ]);
                    // Não é crítico, continua
                }
                
                // ETAPA 9: Verificar e excluir telecom_historico_contas (DEPENDE de contas)
                $countHistorico = 0;
                try {
                    $totalAntes = \DB::table('telecom_historico_contas')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countHistorico = \DB::table('telecom_historico_contas')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 9: Histórico de Contas ===', [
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
                
                // ETAPA 10: Verificar e excluir telecom_tratar_importacao (contas em tratamento - DEPENDE de contas)
                $countTratarImportacao = 0;
                try {
                    $totalAntes = \DB::table('telecom_tratar_importacao')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countTratarImportacao = \DB::table('telecom_tratar_importacao')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 10: Contas em Tratamento ===', [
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
                
                // ETAPA 11: Verificar e excluir telecom_tratar_importacao_cadastro
                $countTratarImportacaoCadastro = 0;
                try {
                    $totalAntes = \DB::table('telecom_tratar_importacao_cadastro')
                        ->where('id_empresa', $id)
                        ->count();
                    
                    if ($totalAntes > 0) {
                        $countTratarImportacaoCadastro = \DB::table('telecom_tratar_importacao_cadastro')
                            ->where('id_empresa', $id)
                            ->delete();
                        \Log::info('=== ETAPA 11: Tratar Importação Cadastro ===', [
                            'total_antes' => $totalAntes,
                            'count_excluido' => $countTratarImportacaoCadastro
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Erro ao excluir tratar importação cadastro (não crítico)', [
                        'erro' => $e->getMessage()
                    ]);
                    // Não é crítico, continua
                }
                
                // ETAPA 12: Excluir a empresa
                $empresaExcluida = 0;
                try {
                    $empresaExcluida = \DB::table('telecom_empresas')
                        ->where('id', $id)
                        ->delete();
                    
                    if ($empresaExcluida === 0) {
                        throw new \Exception('Não foi possível excluir a empresa da tabela.');
                    }
                    
                    \Log::info('=== ETAPA 12: Empresa excluída ===', ['count' => $empresaExcluida]);
                } catch (\Exception $e) {
                    \Log::error('Erro crítico ao excluir empresa', ['erro' => $e->getMessage()]);
                    throw $e;
                }
                
                // Reabilitar verificação de foreign keys
                \DB::statement('SET FOREIGN_KEY_CHECKS=1');
                
                // Confirmar transação
                \DB::commit();
                
                \Log::info('=== TRANSACTION COMMIT REALIZADO ===');
                
                // Montar mensagem de sucesso com resumo
                $resumo = [];
                if ($countCategoriaCC > 0) {
                    $resumo[] = "Categoria de Centro de Custo: {$countCategoriaCC}";
                }
                if ($countCC > 0) {
                    $resumo[] = "Centro de Custo: {$countCC}";
                }
                if ($countContas > 0) {
                    $resumo[] = "Contas: {$countContas}";
                }
                if ($countColaboradores > 0) {
                    $resumo[] = "Colaboradores: {$countColaboradores}";
                }
                if ($countTelefones > 0) {
                    $resumo[] = "Telefones: {$countTelefones}";
                }
                if ($countPlanos > 0) {
                    $resumo[] = "Planos: {$countPlanos}";
                }
                if ($countHistorico > 0) {
                    $resumo[] = "Histórico de Contas: {$countHistorico}";
                }
                if ($countTratarImportacao > 0) {
                    $resumo[] = "Contas em Tratamento: {$countTratarImportacao}";
                }
                if ($countTratarImportacaoCadastro > 0) {
                    $resumo[] = "Tratar Importação Cadastro: {$countTratarImportacaoCadastro}";
                }
                
                $mensagemResumo = implode(', ', $resumo);
                if (empty($mensagemResumo)) {
                    $mensagemResumo = 'Nenhum registro relacionado encontrado';
                }
                
                $mensagemSucesso = "Empresa '{$nomeEmpresa}' excluída com sucesso!\n\nRegistros excluídos:\n{$mensagemResumo}";
                
                \Log::info('=== EXCLUSÃO CONCLUÍDA COM SUCESSO ===', [
                    'empresa_id' => $id,
                    'empresa_nome' => $nomeEmpresa,
                    'resumo' => [
                        'categoria_cc' => $countCategoriaCC,
                        'centro_custo' => $countCC,
                        'contas' => $countContas,
                        'colaboradores' => $countColaboradores,
                        'telefones' => $countTelefones,
                        'planos' => $countPlanos,
                        'historico' => $countHistorico,
                        'tratar_importacao' => $countTratarImportacao,
                        'tratar_importacao_cadastro' => $countTratarImportacaoCadastro
                    ]
                ]);
                
                // Retornar sucesso
                $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
                
                if ($isAjax) {
                    return response()->json([
                        'success' => true,
                        'message' => $mensagemSucesso,
                        'resumo' => [
                            'categoria_cc' => $countCategoriaCC,
                            'centro_custo' => $countCC,
                            'contas' => $countContas,
                            'colaboradores' => $countColaboradores,
                            'telefones' => $countTelefones,
                            'planos' => $countPlanos,
                            'historico' => $countHistorico,
                            'tratar_importacao' => $countTratarImportacao
                        ]
                    ]);
                }
                
                return redirect()->route('telecom-empresas.index')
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
                    'empresa_id' => $id,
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
                'empresa_id' => $id,
                'erro' => $erroCompleto,
                'codigo' => $codigoErro,
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 2000)
            ]);
            
            // Mensagem de erro mais amigável
            if (strpos($erroCompleto, 'foreign key constraint') !== false) {
                $mensagemErro = 'Erro: Não é possível excluir a empresa pois existem registros vinculados que impedem a exclusão.';
            } elseif (strpos($erroCompleto, 'cannot delete') !== false) {
                $mensagemErro = 'Erro: Não foi possível excluir a empresa. Verifique se não há registros dependentes.';
            } else {
                $mensagemErro = 'Erro ao excluir empresa: ' . $erroCompleto;
            }
            
            $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
            
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $mensagemErro,
                    'erro_detalhado' => config('app.debug') ? $erroCompleto : null
                ], 500);
            }

        return redirect()->route('telecom-empresas.index')
                ->with('error', $mensagemErro);
        }
    }

    public function alterarStatus(Request $request, $id)
    {
        $empresa = Empresa::findOrFail($id);
        $novoStatus = $request->has('status')
            ? ($request->input('status') == 1 || $request->input('status') === '1' || $request->boolean('status'))
            : !$empresa->status;
        $empresa->status = $novoStatus;
        $empresa->save();

        return response()->json([
            'success' => true,
            'status' => (bool) $empresa->status,
            'message' => $novoStatus ? 'Empresa ativada com sucesso!' : 'Empresa desativada com sucesso!'
        ]);
    }

    public function export()
    {
        $empresas = Empresa::orderBy('razao_social')->get();

        $filename = 'empresas_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($empresas) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Razão Social', 'Nome Fantasia', 'CNPJ', 'Status']);
            
            // Dados
            foreach ($empresas as $empresa) {
                fputcsv($file, [
                    $empresa->id,
                    $empresa->razao_social,
                    $empresa->nome_fantasia,
                    $empresa->cnpj_formatado,
                    $empresa->status ? 'Ativo' : 'Inativo'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter empresas ativas
    public function getAtivos()
    {
        $query = Empresa::where('status', true);
        
        // Verificar perfil do usuário logado
        $user = Auth::user();
        
        // Perfil master visualiza tudo sem restrições
        if ($user && $user instanceof \App\Shared\Models\Colaborador && $user->perfil === 'master') {
            // Master não tem restrições, continua sem filtros
        }
        // Filtro por perfil: Master e Parceiro veem todas as empresas, Empresa e Admin veem apenas sua empresa
        if ($user && $user instanceof \App\Shared\Models\Colaborador) {
            // Master e Parceiro: sem filtro (veem todas as empresas)
            if (in_array($user->perfil, ['master', 'parceiro'])) {
                // Sem filtro, continua sem restrições
            }
            // Empresa e Admin: filtrar apenas pela empresa do usuário logado
            elseif (in_array($user->perfil, ['empresa', 'admin']) && $user->id_empresa) {
                $query->where('id', $user->id_empresa);
            }
        }
        
        $empresas = $query->orderBy('razao_social')
            ->select('id', 'razao_social', 'nome_fantasia', 'cnpj')
            ->get();

        return response()->json($empresas);
    }
}