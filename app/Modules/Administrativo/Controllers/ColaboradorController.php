<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Shared\Models\Colaborador;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\CentroCustoTel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ColaboradorController extends Controller
{
    public function index(Request $request)
    {
        $query = Colaborador::query();

        $user = Auth::user();
        $this->restringirColaboradoresDaEmpresa($query, $user);

        // Filtros
        if ($request->filled('status')) {
            if ($request->status === 'ativo') {
                $query->where('status', true);
            } elseif ($request->status === 'inativo') {
                $query->where('status', false);
            }
        }

        if ($request->filled('id_empresa')) {
            $query->where('id_empresa', $request->id_empresa);
        }

        if ($request->filled('empresa')) {
            $query->where('id_empresa', $request->empresa);
        }

        if ($request->filled('search')) {
            $this->aplicarBuscaAproximadaColaborador($query, (string) $request->search);
        }

        // Se for requisição AJAX/JSON, retornar dados
        if ($request->ajax() || $request->wantsJson() || $request->has('format')) {
            try {
                $colaboradoresList = $query
                    ->with('empresa:id,nome_fantasia,razao_social')
                    ->withCount('telefones')
                    ->orderBy('nome_colaborador')
                    ->limit(400)
                    ->get(['id', 'nome_colaborador', 'cpf', 'id_empresa', 'status']);

                return response()->json([
                    'success' => true,
                    'colaboradores' => $colaboradoresList->map(function ($colaborador) {
                        return [
                            'id' => $colaborador->id,
                            'nome_colaborador' => $colaborador->nome_colaborador,
                            'cpf' => $colaborador->cpf,
                            'empresa' => $colaborador->empresa
                                ? ($colaborador->empresa->nome_fantasia ?? $colaborador->empresa->razao_social)
                                : null,
                            'id_empresa' => $colaborador->id_empresa,
                            'status' => (bool) $colaborador->status,
                            'qtd_telefones' => (int) ($colaborador->telefones_count ?? 0),
                        ];
                    })->values(),
                ]);
            } catch (\Throwable $e) {
                Log::error('Erro ao carregar colaboradores (JSON)', [
                    'erro' => $e->getMessage(),
                    'arquivo' => $e->getFile(),
                    'linha' => $e->getLine(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao carregar colaboradores: ' . $e->getMessage(),
                    'colaboradores' => [],
                ], 500);
            }
        }

        $colaboradores = $query->orderBy('nome_colaborador')->paginate(15);

        // Dados para filtros
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia');
        if ($user instanceof Colaborador && ! $user->isMaster()) {
            $empresas->whereKey($user->id_empresa ?: 0);
        }
        $empresas = $empresas->get();
        $centrosCusto = CentroCustoTel::where('status', true)->orderBy('nome_cc')->get();

        // Estatísticas (aplicar filtro de empresa se necessário)
        $queryStats = Colaborador::query();
        $this->restringirColaboradoresDaEmpresa($queryStats, $user);
        $totalColaboradores = $queryStats->count();
        $ativosCount = (clone $queryStats)->where('status', true)->count();
        $inativosCount = (clone $queryStats)->where('status', false)->count();

        return view('telecom.colaboradores.index', compact(
            'colaboradores',
            'empresas',
            'centrosCusto',
            'totalColaboradores',
            'ativosCount',
            'inativosCount'
        ));
    }

    public function create()
    {
        $empresas = $this->empresasVisiveis();
        $centrosCusto = CentroCustoTel::where('status', true)->orderBy('nome_cc')->get();
        return view('telecom.colaboradores.create', compact('empresas', 'centrosCusto'));
    }

    public function store(Request $request)
    {
        $this->garantirEnumPerfilAtualizado();

        $validator = Validator::make($request->all(), Colaborador::rules(), Colaborador::messages());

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

        $data = $request->all();
        
        // Remover campos que não devem ser inseridos no banco de dados
        unset($data['_token']);
        unset($data['telefones_vinculacao']);
        
        // Garantir que login_usuario seja sempre preenchido
        if (Auth::check() && Auth::user() && Auth::user()->email) {
            $data['login_usuario'] = Auth::user()->email;
        } else {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        // Validar que login_usuario não seja vazio
        if (empty($data['login_usuario']) || $data['login_usuario'] === null) {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        $data['status'] = $request->has('status') || true; // Default true
        unset($data['ativar_login'], $data['tipo_documento']);
        if (! isset($data['perfil']) || trim((string) $data['perfil']) === '') {
            $data['perfil'] = null;
        }
        if (isset($data['senha']) && trim((string) $data['senha']) !== '') {
            if (! preg_match('/^\$2[ayb]\$/', (string) $data['senha'])) {
                $data['senha'] = bcrypt(trim((string) $data['senha']));
            }
        } else {
            unset($data['senha']);
        }

        $this->garantirColaboradorDaEmpresa($data['id_empresa'] ?? null);
        
        // Se for requisição AJAX dos subformulários (Gestão Master/Parceiro), permitir id_centro_custo vazio/NULL
        $isAjaxRequest = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
        
        // Se for AJAX e não tiver id_centro_custo, remover do array (permitir NULL no banco)
        if ($isAjaxRequest) {
            if (empty($data['id_centro_custo']) || $data['id_centro_custo'] === null || $data['id_centro_custo'] === '' || !isset($data['id_centro_custo'])) {
                unset($data['id_centro_custo']); // Remove do array para permitir NULL no banco
            }
        }
        
        // Apenas se NÃO for AJAX (requisições normais de formulário completo), garantir preenchimento
        if (!$isAjaxRequest && (empty($data['id_centro_custo']) || $data['id_centro_custo'] === null || $data['id_centro_custo'] === '')) {
            // Buscar ou criar o CC "NÃO IDENTIFICADO"
            $centroCustoNaoIdentificado = CentroCustoTel::where('id_empresa', $data['id_empresa'])
                ->where(function($q) {
                    $q->where('nome_cc', 'LIKE', '%NÃO IDENTIFICADO%')
                      ->orWhere('nome_cc', 'LIKE', '%NAO IDENTIFICADO%')
                      ->orWhere('nome_cc', '=', 'NÃO IDENTIFICADO')
                      ->orWhere('nome_cc', '=', 'NAO IDENTIFICADO');
                })
                ->first();

            if (!$centroCustoNaoIdentificado) {
                $idCategoria = \DB::table('telecom_categoria_cc')
                    ->where('id_empresa', $data['id_empresa'])
                    ->where('nivel_cc', 1)
                    ->value('id');
                
                if ($idCategoria) {
                    $centroCustoNaoIdentificado = CentroCustoTel::create([
                        'nome_cc' => 'NÃO IDENTIFICADO',
                        'id_empresa' => $data['id_empresa'],
                        'id_categoria' => $idCategoria,
                        'status' => true,
                        'login_usuario' => $data['login_usuario']
                    ]);
                } else {
                    // Se não encontrar categoria, usar o primeiro centro de custo da empresa ou criar um padrão
                    $primeiroCC = CentroCustoTel::where('id_empresa', $data['id_empresa'])->first();
                    if ($primeiroCC) {
                        $centroCustoNaoIdentificado = $primeiroCC;
                    } else {
                        // Última tentativa: criar sem categoria (pode causar erro de FK, mas melhor que erro de campo obrigatório)
                        \Log::warning('Tentando criar CC sem categoria válida', ['id_empresa' => $data['id_empresa']]);
                    }
                }
            }
            
            if ($centroCustoNaoIdentificado) {
                $data['id_centro_custo'] = $centroCustoNaoIdentificado->id;
            } else {
                // Se ainda não tiver id_centro_custo, retornar erro
                return response()->json([
                    'success' => false,
                    'message' => 'Não foi possível definir o Centro de Custo. Verifique se a empresa possui Centros de Custo cadastrados.'
                ], 422);
            }
        }

        // Se for AJAX, processar apenas um colaborador (não múltiplos)
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            try {
                if ($this->colaboradorJaExiste(
                    $data['nome_colaborador'] ?? '',
                    $data['id_empresa'] ?? null,
                    $data['cpf'] ?? null
                )) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Já existe um colaborador com este nome e CPF para esta empresa.'
                    ], 422);
                }
                
                // Se id_centro_custo não foi fornecido em requisição AJAX, usar DB::table para garantir que não seja inserido
                if (!isset($data['id_centro_custo'])) {
                    // Garantir que timestamps estejam presentes
                    if (!isset($data['created_at'])) {
                        $data['created_at'] = now();
                    }
                    if (!isset($data['updated_at'])) {
                        $data['updated_at'] = now();
                    }
                    
                    // Filtrar apenas campos válidos do model (fillable + timestamps)
                    $fillable = (new Colaborador)->getFillable();
                    $camposValidos = array_merge($fillable, ['created_at', 'updated_at']);
                    $dataFiltrada = array_intersect_key($data, array_flip($camposValidos));
                    
                    // Usar DB::table para ter controle total sobre quais campos são inseridos
                    $idInserido = \DB::table('telecom_colaboradores')->insertGetId($dataFiltrada);
                    $novoColaborador = Colaborador::find($idInserido);
                } else {
                    // Se id_centro_custo foi fornecido, usar create normalmente (já filtra automaticamente pelos fillable)
                    $novoColaborador = Colaborador::create($data);
                }
                
                // Vincular telefones se fornecidos
                $telefonesVinculados = 0;
                if ($request->has('telefones_vinculacao') && !empty($request->telefones_vinculacao)) {
                    $resultado = $this->associarTelefonesAoColaborador($request->telefones_vinculacao, $novoColaborador);
                    $telefonesVinculados = $resultado['associados'];
                }
                
                $message = "Colaborador cadastrado com sucesso!";
                if ($telefonesVinculados > 0) {
                    $message .= " {$telefonesVinculados} telefone(s) vinculado(s).";
                }
                
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'total' => 1
                ]);
                
            } catch (\Exception $e) {
                \Log::error('Erro ao cadastrar colaborador via AJAX', [
                    'erro' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao cadastrar colaborador: ' . $e->getMessage()
                ], 500);
            }
        }

        // Processar múltiplos nomes de colaborador (para requisições não-AJAX)
        $nomesColaborador = $this->processarNomesColaborador($data['nome_colaborador']);
        $colaboradoresCriados = 0;
        $erros = [];

        foreach ($nomesColaborador as $nomeData) {
            try {
                $dadosColaborador = $data;
                $dadosColaborador['nome_colaborador'] = $nomeData['nome'];
                $dadosColaborador['cpf'] = $nomeData['cpf'];
                
                // Se id_centro_custo não foi informado, buscar ou criar o CC "NÃO IDENTIFICADO"
                if (empty($dadosColaborador['id_centro_custo']) || $dadosColaborador['id_centro_custo'] === null || $dadosColaborador['id_centro_custo'] === '') {
                    $centroCustoNaoIdentificado = CentroCustoTel::where('id_empresa', $dadosColaborador['id_empresa'])
                        ->where(function($q) {
                            $q->where('nome_cc', 'LIKE', '%NÃO IDENTIFICADO%')
                              ->orWhere('nome_cc', 'LIKE', '%NAO IDENTIFICADO%')
                              ->orWhere('nome_cc', '=', 'NÃO IDENTIFICADO')
                              ->orWhere('nome_cc', '=', 'NAO IDENTIFICADO');
                        })
                        ->first();

                    if (!$centroCustoNaoIdentificado) {
                        $idCategoria = \DB::table('telecom_categoria_cc')
                            ->where('id_empresa', $dadosColaborador['id_empresa'])
                            ->where('nivel_cc', 1)
                            ->value('id');
                        
                        if ($idCategoria) {
                            $centroCustoNaoIdentificado = CentroCustoTel::create([
                                'nome_cc' => 'NÃO IDENTIFICADO',
                                'id_empresa' => $dadosColaborador['id_empresa'],
                                'id_categoria' => $idCategoria,
                                'status' => true,
                                'login_usuario' => $data['login_usuario']
                            ]);
                        } else {
                            // Se não encontrar categoria, usar o primeiro centro de custo da empresa
                            $primeiroCC = CentroCustoTel::where('id_empresa', $dadosColaborador['id_empresa'])->first();
                            if ($primeiroCC) {
                                $centroCustoNaoIdentificado = $primeiroCC;
                            }
                        }
                    }
                    
                    if ($centroCustoNaoIdentificado) {
                        $dadosColaborador['id_centro_custo'] = $centroCustoNaoIdentificado->id;
                    } else {
                        // Se ainda não tiver id_centro_custo, pular este colaborador
                        $erros[] = "Não foi possível definir o Centro de Custo para '{$nomeData['nome']}'. Verifique se a empresa possui Centros de Custo cadastrados.";
                        continue;
                    }
                }
                
                // Verificar se já existe colaborador com mesmo nome e CPF
                $existe = Colaborador::where('nome_colaborador', $nomeData['nome'])
                    ->where('cpf', $nomeData['cpf'])
                    ->where('id_empresa', $data['id_empresa'])
                    ->exists();
                
                if (!$existe) {
                    $novoColaborador = Colaborador::create($dadosColaborador);
                    $colaboradoresCriados++;
                    
                } else {
                    $erros[] = "Colaborador já existe: '{$nomeData['nome']}' (CPF: {$nomeData['cpf']})";
                }
            } catch (\Exception $e) {
                $erros[] = "Erro ao criar '{$nomeData['nome']}': " . $e->getMessage();
            }
        }

        $message = "{$colaboradoresCriados} colaborador(es) criado(s) com sucesso!";
        if (!empty($erros)) {
            $message .= " Erros: " . implode(', ', $erros);
        }

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => $message,
                'total' => $colaboradoresCriados
            ]);
        }

        return redirect()->route('telecom-colaboradores.index')
            ->with('success', $message);
    }

    public function show(Colaborador $colaborador)
    {
        $this->garantirColaboradorDaEmpresa($colaborador->id_empresa);
        $colaborador->load(['empresa', 'centroCusto']);
        return view('telecom.colaboradores.show', compact('colaborador'));
    }

    public function edit(Request $request, $id)
    {
        $colaborador = Colaborador::findOrFail($id);
        $this->garantirColaboradorDaEmpresa($colaborador->id_empresa);
        $empresas = $this->empresasVisiveis();
        $centrosCusto = CentroCustoTel::where('status', true)->orderBy('nome_cc')->get();
        
        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson()) {
            // Buscar telefones vinculados ao colaborador
            $telefones = \DB::table('telecom_telefones as tt')
                ->leftJoin('telecom_empresas as te', 'tt.id_empresa', '=', 'te.id')
                ->leftJoin('telecom_operadoras as top', 'tt.id_operadora', '=', 'top.id')
                ->leftJoin('telecom_contas as tc', 'tt.id_conta', '=', 'tc.id')
                ->leftJoin('telecom_planos as tp', 'tt.id_plano', '=', 'tp.id')
                ->where('tt.id_colaborador', $colaborador->id)
                ->select(
                    'tt.id',
                    'tt.numero_telefone',
                    'te.nome_fantasia as empresa',
                    'top.nome_operadora as operadora',
                    'tc.nome_conta as conta',
                    'tp.nome_plano as plano',
                    'tp.valor as valor_plano'
                )
                ->orderBy('tt.numero_telefone')
                ->get();
            
            return response()->json([
                'success' => true,
                'colaborador' => [
                    'id' => $colaborador->id,
                    'nome_colaborador' => $colaborador->nome_colaborador,
                    'cpf' => $colaborador->cpf,
                    'id_empresa' => $colaborador->id_empresa,
                    'id_centro_custo' => $colaborador->id_centro_custo,
                    'status' => $colaborador->status,
                    'login' => $colaborador->login,
                    'senha' => $colaborador->senha,
                    'perfil' => $colaborador->perfil,
                    'login_ativo' => $colaborador->login_ativo ?? false,
                    'cidade' => $colaborador->cidade,
                    'uf' => $colaborador->uf,
                    'cep' => $colaborador->cep,
                    'endereco' => $colaborador->endereco,
                    'bairro' => $colaborador->bairro,
                    'cargo' => $colaborador->cargo,
                    'email_contato' => $colaborador->email_contato,
                ],
                'telefones' => $telefones->map(function($tel) {
                    $planoInfo = '';
                    if ($tel->plano) {
                        $planoInfo = $tel->plano;
                        if ($tel->valor_plano) {
                            $valorFormatado = number_format($tel->valor_plano, 2, ',', '.');
                            $planoInfo .= ' - R$ ' . $valorFormatado;
                        }
                    } else {
                        $planoInfo = '-';
                    }
                    
                    return [
                        'id' => $tel->id,
                        'numero_telefone' => $tel->numero_telefone,
                        'empresa' => $tel->empresa ?? '-',
                        'operadora' => $tel->operadora ?? '-',
                        'conta' => $tel->conta ?? '-',
                        'plano' => $planoInfo
                    ];
                })
            ]);
        }
        
        // Carregar telefones do colaborador com planos
        $telefones = $colaborador->telefones()->with('plano')->orderBy('numero_telefone')->get();
        
        return view('telecom.colaboradores.edit', compact('colaborador', 'empresas', 'centrosCusto', 'telefones'));
    }

    public function update(Request $request, $id)
    {
        $colaborador = Colaborador::findOrFail($id);
        $this->garantirColaboradorDaEmpresa($colaborador->id_empresa);
        $this->garantirEnumPerfilAtualizado();
        
        // Remover _method e _token se existirem
        $data = $request->except(['_method', '_token']);
        
        if (array_key_exists('perfil', $data) && trim((string) $data['perfil']) === '') {
            $data['perfil'] = null;
        }
        if (array_key_exists('id_empresa', $data)) {
            $this->garantirColaboradorDaEmpresa($data['id_empresa']);
        }
        unset($data['ativar_login'], $data['tipo_documento']);

        // Remover senha do array de dados se estiver vazia ou null
        // Isso evita atualizar a senha na tabela quando o campo não foi preenchido
        if (isset($data['senha']) && (empty($data['senha']) || trim($data['senha']) === '' || $data['senha'] === null)) {
            unset($data['senha']);
        } else if (isset($data['senha']) && !empty($data['senha'])) {
            // Se a senha foi fornecida, criptografá-la
            $data['senha'] = bcrypt(trim($data['senha']));
        }
        
        $validator = Validator::make($data, Colaborador::rulesUpdate($colaborador->id), Colaborador::messages());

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

        // Garantir que login_usuario seja sempre preenchido
        if (Auth::check() && Auth::user() && Auth::user()->email) {
            $data['login_usuario'] = Auth::user()->email;
        } else {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        // Validar que login_usuario não seja vazio
        if (empty($data['login_usuario']) || $data['login_usuario'] === null) {
            $data['login_usuario'] = 'sistema@gestaoempresa.com';
        }
        
        // Converter status para boolean se necessário
        if (isset($data['status'])) {
            $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
        }
        
        // Se id_centro_custo não foi informado, buscar ou criar o CC "NÃO IDENTIFICADO"
        if (empty($data['id_centro_custo'])) {
            $centroCustoNaoIdentificado = CentroCustoTel::where('id_empresa', $data['id_empresa'])
                ->where(function($q) {
                    $q->where('nome_cc', 'LIKE', '%NÃO IDENTIFICADO%')
                      ->orWhere('nome_cc', 'LIKE', '%NAO IDENTIFICADO%')
                      ->orWhere('nome_cc', '=', 'NÃO IDENTIFICADO')
                      ->orWhere('nome_cc', '=', 'NAO IDENTIFICADO');
                })
                ->first();

            if (!$centroCustoNaoIdentificado) {
                // Criar o CC "NÃO IDENTIFICADO" se não existir
                $idCategoria = \DB::table('telecom_categoria_cc')
                    ->where('id_empresa', $data['id_empresa'])
                    ->where('nivel_cc', 1)
                    ->value('id');
                
                if ($idCategoria) {
                    $centroCustoNaoIdentificado = CentroCustoTel::create([
                        'nome_cc' => 'NÃO IDENTIFICADO',
                        'id_empresa' => $data['id_empresa'],
                        'id_categoria' => $idCategoria,
                        'status' => true,
                        'login_usuario' => $data['login_usuario']
                    ]);
                }
            }
            
            if ($centroCustoNaoIdentificado) {
                $data['id_centro_custo'] = $centroCustoNaoIdentificado->id;
            }
        }

        try {
        // Atualizar dados básicos do colaborador
        $colaborador->update($data);

            // Processar números de telefone se fornecidos (apenas para requisições não-AJAX ou com números)
        $numerosTelefone = $request->input('numeros_telefone');
        $telefonesAssociados = 0;
        $erros = [];

        if (!empty($numerosTelefone)) {
            $resultado = $this->associarTelefonesAoColaborador($numerosTelefone, $colaborador);
            $telefonesAssociados = $resultado['associados'];
            $erros = $resultado['erros'];
        }

        $message = 'Colaborador atualizado com sucesso!';
        if ($telefonesAssociados > 0) {
            $message .= " {$telefonesAssociados} telefone(s) associado(s).";
        }
        if (!empty($erros)) {
            $message .= " Erros: " . implode(', ', $erros);
        }
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'colaborador' => $colaborador->fresh()
                ]);
        }

        return redirect()->route('telecom-colaboradores.index')
            ->with('success', $message);
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar colaborador', [
                'colaborador_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao atualizar colaborador: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao atualizar colaborador.')
                ->withInput();
        }
    }

    public function destroy(Request $request, $id)
    {
        // Converter ID para inteiro se necessário
        $id = (int)$id;
        
        \Log::info('=== ETAPA 1: INÍCIO ALTERAÇÃO STATUS COLABORADOR ===', [
            'colaborador_id' => $id,
            'request_method' => $request->method(),
            'is_ajax' => $request->ajax(),
            'status_solicitado' => $request->input('status')
        ]);
        
        try {
            // ETAPA 2: Validar se o colaborador existe
            $colaborador = \DB::table('telecom_colaboradores')
                ->leftJoin('telecom_empresas', 'telecom_colaboradores.id_empresa', '=', 'telecom_empresas.id')
                ->where('telecom_colaboradores.id', $id)
                ->select('telecom_colaboradores.*', 'telecom_empresas.nome_fantasia', 'telecom_empresas.razao_social')
                ->first();
            
            if (!$colaborador) {
                \Log::warning('Colaborador não encontrado', ['id' => $id]);
                throw new \Exception('Colaborador não encontrado com ID: ' . $id);
            }
            
            $nomeColaborador = $colaborador->nome_colaborador ?? 'ID: ' . $id;
            $statusAtual = $colaborador->status;
            
            // Determinar novo status: se status foi enviado na requisição, usar; senão, inverter o atual
            $novoStatus = $request->has('status') 
                ? ($request->input('status') == 1 || $request->input('status') === '1' || $request->input('status') === true)
                : !$statusAtual;
            
            \Log::info('=== ETAPA 2: Colaborador encontrado ===', [
                'id' => $id,
                'nome_colaborador' => $nomeColaborador,
                'status_atual' => $statusAtual ? 'Ativo' : 'Inativo',
                'novo_status' => $novoStatus ? 'Ativo' : 'Inativo'
            ]);
            
            // Iniciar transação
            \DB::beginTransaction();
            
            try {
                // ETAPA 3: Atualizar apenas o status do colaborador (NÃO excluir)
                $atualizado = \DB::table('telecom_colaboradores')
                    ->where('id', $id)
                    ->update([
                        'status' => $novoStatus,
                        'updated_at' => now()
                    ]);
                
                if ($atualizado === 0) {
                    throw new \Exception('Não foi possível atualizar o status do colaborador.');
                }
                
                \Log::info('=== ETAPA 3: Status do colaborador atualizado ===', [
                    'count' => $atualizado,
                    'novo_status' => $novoStatus ? 'Ativo' : 'Inativo'
                ]);
                
                // Confirmar transação
                \DB::commit();
                
                \Log::info('=== TRANSACTION COMMIT REALIZADO ===');
                
                // Montar mensagem de sucesso
                $acao = $novoStatus ? 'ativado' : 'desativado';
                $mensagemSucesso = "Colaborador '{$nomeColaborador}' {$acao} com sucesso!";
                
                \Log::info('=== ALTERAÇÃO DE STATUS CONCLUÍDA COM SUCESSO ===', [
                    'colaborador_id' => $id,
                    'colaborador_nome' => $nomeColaborador,
                    'status_anterior' => $statusAtual ? 'Ativo' : 'Inativo',
                    'status_novo' => $novoStatus ? 'Ativo' : 'Inativo'
                ]);
                
                // Retornar sucesso
                $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
                
                if ($isAjax) {
                    return response()->json([
                        'success' => true,
                        'message' => $mensagemSucesso,
                        'status_anterior' => $statusAtual,
                        'status_novo' => $novoStatus
                    ]);
                }
                
                return redirect()->route('telecom-colaboradores.index')
                    ->with('success', $mensagemSucesso);
                    
            } catch (\Exception $e) {
                // Reverter transação
                \DB::rollBack();
                
                \Log::error('=== ERRO DENTRO DA TRANSAÇÃO ===', [
                    'colaborador_id' => $id,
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
            
            \Log::error('=== ERRO NA ALTERAÇÃO DE STATUS ===', [
                'colaborador_id' => $id,
                'erro' => $erroCompleto,
                'codigo' => $codigoErro,
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 2000)
            ]);
            
            // Mensagem de erro mais amigável
            $mensagemErro = 'Erro ao alterar status do colaborador: ' . $erroCompleto;
            
            $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
            
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $mensagemErro,
                    'erro_detalhado' => config('app.debug') ? $erroCompleto : null
                ], 500);
            }

        return redirect()->route('telecom-colaboradores.index')
                ->with('error', $mensagemErro);
        }
    }

    public function excluirPermanente(Request $request, $id)
    {
        $id = (int) $id;
        $colaborador = Colaborador::withCount('telefones')->find($id);

        if (!$colaborador) {
            $mensagem = 'Colaborador não encontrado.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $mensagem], 404);
            }
            return redirect()->back()->with('error', $mensagem);
        }

        if (Auth::id() && (int) Auth::id() === (int) $colaborador->id) {
            $mensagem = 'Não é possível excluir o colaborador logado.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $mensagem], 422);
            }
            return redirect()->back()->with('error', $mensagem);
        }

        $qtdTelefones = (int) ($colaborador->telefones_count ?? 0);
        if ($qtdTelefones > 0) {
            $mensagem = 'Não é possível excluir o colaborador "' . $colaborador->nome_colaborador . '". Existem ' . $qtdTelefones . ' telefone(s) vinculado(s). Desvincule os telefones antes de excluir.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $mensagem, 'qtd_telefones' => $qtdTelefones], 422);
            }
            return redirect()->back()->with('error', $mensagem);
        }

        $nome = $colaborador->nome_colaborador;
        $colaborador->delete();

        $mensagem = 'Colaborador "' . $nome . '" excluído com sucesso.';
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => true, 'message' => $mensagem]);
        }

        return redirect()->route('telecom-colaboradores.index')->with('success', $mensagem);
    }

    public function export()
    {
        $consulta = Colaborador::with(['empresa', 'centroCusto']);
        $this->restringirColaboradoresDaEmpresa($consulta, Auth::user());
        $colaboradores = $consulta->orderBy('nome_colaborador')->get();

        $filename = 'colaboradores_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($colaboradores) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Nome Colaborador', 'CPF', 'Empresa', 'Centro de Custo', 'Status']);
            
            // Dados
            foreach ($colaboradores as $colaborador) {
                fputcsv($file, [
                    $colaborador->id,
                    $colaborador->nome_colaborador,
                    $colaborador->cpf,
                    $colaborador->empresa ? $colaborador->empresa->nome_fantasia : '-',
                    $colaborador->centroCusto ? $colaborador->centroCusto->nome_cc : '-',
                    $colaborador->status ? 'Ativo' : 'Inativo'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter colaboradores ativos
    public function getAtivos()
    {
        $query = Colaborador::where('status', true);
        $this->restringirColaboradoresDaEmpresa($query, Auth::user());
        
        $colaboradores = $query->orderBy('nome_colaborador')
            ->get()
            ->map(function($colaborador) {
                return [
                    'id' => $colaborador->id,
                    'nome_colaborador' => $colaborador->nome_colaborador
                ];
            });

        return response()->json($colaboradores);
    }

    private function processarNomesColaborador($nomesTexto)
    {
        // Separar por quebras de linha e limpar
        $linhas = explode("\n", $nomesTexto);
        $nomes = [];

        foreach ($linhas as $linha) {
            $linha = trim($linha);
            
            // Ignorar linhas vazias
            if (!empty($linha)) {
                // Verificar se tem ponto e vírgula na linha (nome;cpf)
                if (strpos($linha, ';') !== false) {
                    $partes = explode(';', $linha, 2);
                    $nome = trim($partes[0]);
                    $cpf = isset($partes[1]) ? trim($partes[1]) : null;
                    
                    if (!empty($nome)) {
                        $nomes[] = ['nome' => $nome, 'cpf' => $cpf];
                    }
                } else {
                    // Linha sem ponto e vírgula - apenas nome
                    $nomes[] = ['nome' => $linha, 'cpf' => null];
                }
            }
        }

        // Remover duplicatas baseado em nome + cpf
        $nomesUnicos = [];
        foreach ($nomes as $item) {
            $chave = $item['nome'] . '|' . ($item['cpf'] ?? '');
            if (!isset($nomesUnicos[$chave])) {
                $nomesUnicos[$chave] = $item;
            }
        }

        return array_values($nomesUnicos);
    }

    private function associarTelefonesAoColaborador($numerosTexto, Colaborador $colaborador)
    {
        $linhas = explode("\n", $numerosTexto);
        $numeros = [];
        
        foreach ($linhas as $linha) {
            $linha = trim($linha);
            if (!empty($linha)) {
                $numeros[] = $linha;
            }
        }
        
        // Remover duplicatas
        $numeros = array_unique($numeros);
        
        $associados = 0;
        $erros = [];
        
        foreach ($numeros as $numero) {
            try {
                // Limpar número (remover caracteres não numéricos)
                $numeroLimpo = preg_replace('/[^0-9]/', '', $numero);
                
                if (empty($numeroLimpo)) {
                    $erros[] = "Número inválido: '{$numero}'";
                    continue;
                }
                
                // Buscar telefone na tabela
                $telefone = \DB::table('telecom_telefones')
                    ->where('numero_telefone', $numeroLimpo)
                    ->first();
                
                if ($telefone) {
                    // Atualizar telefone com id do colaborador
                    \DB::table('telecom_telefones')
                        ->where('id', $telefone->id)
                        ->update([
                            'id_colaborador' => $colaborador->id,
                            'updated_at' => now()
                        ]);
                    $associados++;
                } else {
                    $erros[] = "Telefone não encontrado: '{$numeroLimpo}'";
                }
            } catch (\Exception $e) {
                $erros[] = "Erro ao processar '{$numero}': " . $e->getMessage();
            }
        }
        
        return ['associados' => $associados, 'erros' => $erros];
    }

    /**
     * Cadastro múltiplo de colaboradores via AJAX (popup)
     */
    public function storeMultiple(Request $request)
    {
        $this->garantirEnumPerfilAtualizado();

        try {
            \Log::info('🔵 Iniciando cadastro múltiplo de colaboradores', [
                'id_empresa' => $request->id_empresa,
                'nomes_count' => count($request->nomes_colaboradores ?? [])
            ]);

            $validator = Validator::make($request->all(), [
                'id_empresa' => 'required|exists:telecom_empresas,id',
                'nomes_colaboradores' => 'required|array|min:1',
                'nomes_colaboradores.*' => 'required|string|max:255'
            ], [
                'id_empresa.required' => 'Selecione uma empresa.',
                'id_empresa.exists' => 'Empresa não encontrada.',
                'nomes_colaboradores.required' => 'Informe pelo menos um nome.',
                'nomes_colaboradores.array' => 'Formato de nomes inválido.',
                'nomes_colaboradores.min' => 'Informe pelo menos um nome.',
                'nomes_colaboradores.*.required' => 'Nome do colaborador não pode estar vazio.',
                'nomes_colaboradores.*.string' => 'Nome do colaborador deve ser texto.',
                'nomes_colaboradores.*.max' => 'Nome do colaborador muito longo (máx: 255 caracteres).'
            ]);

            if ($validator->fails()) {
                \Log::warning('⚠️ Validação falhou', ['errors' => $validator->errors()->toArray()]);
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $this->garantirColaboradorDaEmpresa($request->id_empresa);

            $idEmpresa = $request->id_empresa;
            $nomesColaboradores = $request->nomes_colaboradores;

            // Buscar ou criar o centro de custo "NÃO IDENTIFICADO" para a empresa
            $centroCustoNaoIdentificado = CentroCustoTel::where('id_empresa', $idEmpresa)
                ->where(function($q) {
                    $q->where('nome_cc', 'LIKE', '%NÃO IDENTIFICADO%')
                      ->orWhere('nome_cc', 'LIKE', '%NAO IDENTIFICADO%')
                      ->orWhere('nome_cc', '=', 'NÃO IDENTIFICADO')
                      ->orWhere('nome_cc', '=', 'NAO IDENTIFICADO');
                })
                ->first();

            if (!$centroCustoNaoIdentificado) {
                // Criar o CC "NÃO IDENTIFICADO" se não existir
                $idCategoria = \DB::table('telecom_categoria_cc')
                    ->where('id_empresa', $idEmpresa)
                    ->where('nivel_cc', 1)
                    ->value('id');
                
                $centroCustoNaoIdentificado = CentroCustoTel::create([
                    'nome_cc' => 'NÃO IDENTIFICADO',
                    'id_empresa' => $idEmpresa,
                    'id_categoria' => $idCategoria,
                    'status' => true,
                    'login_usuario' => Auth::user()->email ?? 'sistema'
                ]);
                \Log::info('✅ Centro de Custo "NÃO IDENTIFICADO" criado', ['id' => $centroCustoNaoIdentificado->id]);
            }

            $colaboradoresCriados = 0;
            $colaboradoresExistentes = 0;
            $erros = [];

            foreach ($nomesColaboradores as $nomeColaborador) {
                $nomeColaborador = trim($nomeColaborador);
                
                if (empty($nomeColaborador)) {
                    continue;
                }

                try {
                    // Verificar se já existe colaborador com mesmo nome e empresa
                    if (!$this->colaboradorJaExiste($nomeColaborador, $idEmpresa)) {
                        // Gerar um CPF temporário único (formato: TEMP-timestamp-random)
                        // Isso evita conflito com o campo unique do CPF
                        $cpfTemporario = 'TEMP-' . time() . '-' . rand(1000, 9999);
                        
                        // Garantir que o CPF temporário seja único
                        while (Colaborador::where('cpf', $cpfTemporario)->exists()) {
                            $cpfTemporario = 'TEMP-' . time() . '-' . rand(1000, 9999);
                        }
                        
                        Colaborador::create([
                            'nome_colaborador' => $nomeColaborador,
                            'cpf' => $cpfTemporario,
                            'id_empresa' => $idEmpresa,
                            'id_centro_custo' => $centroCustoNaoIdentificado->id,
                            'status' => true,
                            'login_usuario' => Auth::user()->email ?? 'sistema'
                        ]);
                        $colaboradoresCriados++;
                        \Log::info("✅ Colaborador criado: {$nomeColaborador} (CPF temp: {$cpfTemporario}, CC: NÃO IDENTIFICADO)");
                    } else {
                        $colaboradoresExistentes++;
                        \Log::info("ℹ️ Colaborador já existe: {$nomeColaborador}");
                    }
                } catch (\Exception $e) {
                    $erros[] = "Erro ao criar '{$nomeColaborador}': " . $e->getMessage();
                    \Log::error("❌ Erro ao criar colaborador: {$nomeColaborador}", [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            $message = "{$colaboradoresCriados} colaborador(es) cadastrado(s) com sucesso!";
            if ($colaboradoresExistentes > 0) {
                $message .= " ({$colaboradoresExistentes} já existente(s))";
            }
            if (!empty($erros)) {
                $message .= " Erros: " . implode(', ', $erros);
            }

            \Log::info('✅ Cadastro múltiplo concluído', [
                'criados' => $colaboradoresCriados,
                'existentes' => $colaboradoresExistentes,
                'erros' => count($erros)
            ]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'total' => $colaboradoresCriados,
                'existentes' => $colaboradoresExistentes,
                'erros' => $erros
            ], 200);

        } catch (\Exception $e) {
            \Log::error('❌ Erro geral no cadastro múltiplo de colaboradores', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao cadastrar colaboradores: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Listar colaboradores para gerenciamento de acessos
     */
    public function acessos(Request $request)
    {
        // Log da requisição para debug
        \Log::info('Requisição para acessos recebida:', [
            'request_all' => $request->all(),
            'user' => Auth::check() ? Auth::user()->email : 'Não autenticado'
        ]);
        
        try {
            $query = Colaborador::with(['empresa']);
            
            // Verificar perfil do usuário logado
            $user = Auth::user();
            
            $this->restringirColaboradoresDaEmpresa($query, $user);
            
            // Filtros
            if ($request->filled('empresa') && $request->empresa !== '') {
                $query->where('id_empresa', $request->empresa);
            }
            
            if ($request->filled('search') && trim($request->search) !== '') {
                $search = trim($request->search);
                $query->where(function($q) use ($search) {
                    $q->where('nome_colaborador', 'like', '%' . $search . '%')
                      ->orWhere('cpf', 'like', '%' . $search . '%');
                });
            }
            
            // Filtro por status do login
            if ($request->filled('status_login') && $request->status_login !== '') {
                if ($request->status_login === 'ativo') {
                    $query->whereNotNull('login')->where('login', '!=', '');
                } elseif ($request->status_login === 'inativo') {
                    $query->where(function($q) {
                        $q->whereNull('login')->orWhere('login', '');
                    });
                } elseif ($request->status_login === 'sem_cpf') {
                    $query->where(function($q) {
                        $q->whereNull('cpf')->orWhere('cpf', '');
                    });
                }
            }
            
            $colaboradores = $query->orderBy('nome_colaborador', 'asc')->get();
            
            $colaboradoresFormatados = $colaboradores->map(function($colaborador) {
                $loginAtivo = !empty($colaborador->login) && $colaborador->login !== '';
                
                return [
                    'id' => $colaborador->id,
                    'empresa' => $colaborador->empresa ? $colaborador->empresa->nome_fantasia : 'N/A',
                    'nome_colaborador' => $colaborador->nome_colaborador,
                    'cpf' => $colaborador->cpf,
                    'login' => $colaborador->login,
                    'perfil' => $colaborador->perfil,
                    'login_ativo' => $loginAtivo
                ];
            })->values(); // values() para garantir que retorna array indexado
            
            \Log::info('Colaboradores para acessos:', [
                'total' => $colaboradoresFormatados->count(),
                'filtros' => $request->all()
            ]);
            
            return response()->json([
                'success' => true,
                'colaboradores' => $colaboradoresFormatados
            ]);
        } catch (\Exception $e) {
            \Log::error('Erro ao listar acessos:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar colaboradores: ' . $e->getMessage(),
                'colaboradores' => []
            ], 500);
        }
    }
    
    /**
     * Ativar/Desativar login do colaborador
     */
    public function toggleLogin(Request $request, $id)
    {
        try {
            $colaborador = Colaborador::findOrFail($id);
            $this->garantirEnumPerfilAtualizado();
            
            // Verificar se tem CPF
            if (empty($colaborador->cpf) || trim($colaborador->cpf) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Não é possível ativar login para colaborador sem CPF cadastrado.'
                ], 400);
            }
            
            $temLogin = !empty($colaborador->login) && $colaborador->login !== '';
            
            if ($temLogin) {
                // Desativar: limpar login e senha
                $colaborador->login = null;
                $colaborador->senha = null;
                $mensagem = 'Login desativado com sucesso!';
            } else {
                // Ativar: gerar login (baseado no nome), senha (5 primeiros dígitos do CPF) e perfil padrão "user"
                $login = $this->gerarLogin($colaborador->nome_colaborador, $colaborador->id);
                $cpfLimpo = preg_replace('/[^0-9]/', '', $colaborador->cpf);
                $senha = substr($cpfLimpo, 0, 5);
                
                $colaborador->login = $login;
                $colaborador->senha = bcrypt($senha); // Criptografar senha
                // Se não tiver perfil, definir como "user" por padrão
                if (empty($colaborador->perfil)) {
                    $colaborador->perfil = 'user';
                }
                $mensagem = 'Login ativado com sucesso! Senha: ' . $senha . ' | Perfil: ' . ucfirst($colaborador->perfil);
            }
            
            $colaborador->save();
            
            return response()->json([
                'success' => true,
                'message' => $mensagem,
                'colaborador' => [
                    'id' => $colaborador->id,
                    'login' => $colaborador->login,
                    'login_ativo' => !empty($colaborador->login)
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao toggle login do colaborador: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar login: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Busca por trecho do nome (aproximação): não exige o nome completo.
     * Cada palavra digitada precisa aparecer em alguma parte do nome.
     */
    private function aplicarBuscaAproximadaColaborador($query, string $termo): void
    {
        $termo = trim($termo);
        if ($termo === '') {
            return;
        }

        $tokens = preg_split('/\s+/u', $termo, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $nomeNormalizadoSql = $this->sqlNomeColaboradorNormalizado();

        $query->where(function ($q) use ($tokens, $termo, $nomeNormalizadoSql) {
            $q->where(function ($qNome) use ($tokens, $nomeNormalizadoSql) {
                foreach ($tokens as $token) {
                    if (mb_strlen($token) < 1) {
                        continue;
                    }
                    $normalizado = $this->normalizarTextoBusca($token);
                    if ($normalizado === '') {
                        continue;
                    }
                    $qNome->whereRaw($nomeNormalizadoSql . ' LIKE ?', ['%' . $normalizado . '%']);
                }
            });

            $q->orWhere('cpf', 'like', '%' . $termo . '%');
        });
    }

    private function sqlNomeColaboradorNormalizado(): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(nome_colaborador),'á','a'),'à','a'),'ã','a'),'â','a'),'é','e'),'ê','e'),'í','i'),'ó','o'),'ô','o'),'õ','o'),'ú','u'),'ü','u'),'ç','c')";
    }

    private function normalizarTextoBusca(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $acentos = ['á','à','ã','â','ä','é','è','ê','ë','í','ì','î','ï','ó','ò','ô','õ','ö','ú','ù','û','ü','ç','ñ'];
        $semAcento = ['a','a','a','a','a','e','e','e','e','i','i','i','i','o','o','o','o','o','u','u','u','u','c','n'];

        return str_replace($acentos, $semAcento, $texto);
    }

    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $texto);
    }

    /**
     * Verifica duplicidade de colaborador sem quebrar quando CPF está vazio.
     */
    private function colaboradorJaExiste($nome, $idEmpresa, $cpf = null, $excetoId = null): bool
    {
        $nome = trim((string) $nome);
        if ($nome === '' || empty($idEmpresa)) {
            return false;
        }

        try {
            $query = Colaborador::query()
                ->where('id_empresa', $idEmpresa)
                ->whereRaw('LOWER(TRIM(nome_colaborador)) = ?', [mb_strtolower($nome)]);

            $cpfLimpo = preg_replace('/\D+/', '', (string) $cpf);
            if ($cpfLimpo !== '') {
                $query->where(function ($q) use ($cpf, $cpfLimpo) {
                    $q->where('cpf', $cpf)
                        ->orWhere('cpf', $cpfLimpo);
                });
            }

            if (!empty($excetoId)) {
                $query->where('id', '!=', $excetoId);
            }

            return $query->exists();
        } catch (\Throwable $e) {
            Log::error('Erro ao verificar se o colaborador existe', [
                'nome' => $nome,
                'id_empresa' => $idEmpresa,
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Garante que o ENUM da coluna perfil aceite o valor "empresa"
     */
    private function garantirEnumPerfilAtualizado(): void
    {
        static $verificado = false;

        if ($verificado) {
            return;
        }

        try {
            $coluna = DB::select("SHOW COLUMNS FROM telecom_colaboradores LIKE 'perfil'");

            if (!empty($coluna) && isset($coluna[0]->Type)) {
                $tipo = $coluna[0]->Type;

                if (str_contains($tipo, 'enum(') && !str_contains($tipo, "'empresa'")) {
                    DB::statement("
                        ALTER TABLE telecom_colaboradores
                        MODIFY COLUMN perfil ENUM('master','parceiro','empresa','admin','user') NULL
                    ");

                    Log::info('Coluna perfil atualizada automaticamente para incluir o valor empresa.');
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Falha ao garantir enum perfil atualizado', [
                'erro' => $e->getMessage()
            ]);
        }

        $verificado = true;
    }
    
    /**
     * Gerar login baseado no nome do colaborador
     */
    private function gerarLogin($nome, $id)
    {
        // Remove acentos e caracteres especiais
        $nome = $this->removeAcentos($nome);
        
        // Converte para minúsculas
        $nome = strtolower($nome);
        
        // Remove espaços e caracteres especiais
        $nome = preg_replace('/[^a-z0-9]/', '', $nome);
        
        // Pega as primeiras letras de cada palavra ou o nome completo se for uma palavra
        $palavras = explode(' ', trim($nome));
        if (count($palavras) > 1) {
            $login = '';
            foreach ($palavras as $palavra) {
                if (!empty($palavra)) {
                    $login .= substr($palavra, 0, 1);
                }
            }
            // Adiciona as últimas letras se necessário
            if (strlen($login) < 3) {
                $login .= substr(end($palavras), 1, 2);
            }
        } else {
            $login = substr($nome, 0, 6);
        }
        
        // Adiciona ID se o login for muito curto ou se já existir
        $loginExistente = Colaborador::where('login', $login)
            ->where('id', '!=', $id)
            ->exists();
        
        if ($loginExistente || strlen($login) < 3) {
            $login .= $id;
        }
        
        return $login;
    }
    
    /**
     * Remove acentos de uma string
     */
    private function removeAcentos($string)
    {
        $acentos = ['à', 'á', 'â', 'ã', 'ä', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ò', 'ó', 'ô', 'õ', 'ö', 'ù', 'ú', 'û', 'ü', 'ç', 'ñ'];
        $semAcentos = ['a', 'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'c', 'n'];
        return str_replace($acentos, $semAcentos, $string);
    }
    
    /**
     * Atualizar acesso do colaborador (CPF, Login, Perfil, Senha)
     */
    public function atualizarAcesso(Request $request, $id)
    {
        try {
            $colaborador = Colaborador::findOrFail($id);
            
            // Validar CPF
            if (empty($request->cpf) || trim($request->cpf) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'CPF é obrigatório.'
                ], 400);
            }
            
            // Verificar se o CPF já existe em outro colaborador
            $cpfNovo = trim($request->cpf);
            $cpfExistente = Colaborador::where('cpf', $cpfNovo)
                ->where('id', '!=', $colaborador->id)
                ->first();
            
            if ($cpfExistente) {
                return response()->json([
                    'success' => false,
                    'message' => "Este CPF já está cadastrado para o colaborador: {$cpfExistente->nome_colaborador}"
                ], 400);
            }
            
            // Atualizar CPF
            $colaborador->cpf = $cpfNovo;
            
            // Preparar dados para atualização usando DB::table para garantir tipos corretos
            $updateData = [
                'cpf' => $cpfNovo,
                'updated_at' => now()
            ];
            
            // Atualizar Perfil (pode ser null/empty)
            if ($request->filled('perfil')) {
                $updateData['perfil'] = trim($request->perfil);
            } else {
                $updateData['perfil'] = null;
            }
            
            // Atualizar Login baseado no checkbox login_ativo
            // Se login_ativo = true: ativar login (gerar se não existir)
            // Se login_ativo = false: desativar login (remover)
            if ($request->has('login_ativo')) {
                $loginAtivo = $request->login_ativo == 1 || $request->login_ativo === '1' || $request->login_ativo === true || $request->login_ativo === 'true';
                
                if ($loginAtivo) {
                    // Ativar login: verificar se já tem login válido
                    $loginAtual = $colaborador->login;
                    
                    // Se login está vazio, é numérico ou contém apenas números, gerar novo
                    if (empty($loginAtual) || 
                        (is_numeric($loginAtual) && intval($loginAtual) > 0) || 
                        ctype_digit((string)$loginAtual)) {
                        $novoLogin = $this->gerarLogin($colaborador->nome_colaborador, $colaborador->id);
                        // Garantir que é uma string explícita
                        $updateData['login'] = (string) $novoLogin;
                        \Log::info('Login gerado para colaborador', [
                            'id' => $colaborador->id,
                            'login_gerado' => $novoLogin
                        ]);
                    } else {
                        // Se já tem login válido (não numérico), garantir que é string
                        $updateData['login'] = (string) $loginAtual;
                    }
                } else {
                    // Desativar login: remover (setar como null)
                    $updateData['login'] = null;
                }
            }
            
            // Atualizar Senha (somente se fornecida)
            if ($request->filled('senha') && trim($request->senha) !== '') {
                // Se marcou para gerar senha do CPF
                if ($request->filled('gerar_senha_cpf') && $request->gerar_senha_cpf) {
                    $cpfLimpo = preg_replace('/[^0-9]/', '', trim($request->cpf));
                    $senha = substr($cpfLimpo, 0, 6);
                    $updateData['senha'] = bcrypt($senha);
                } else {
                    // Usar senha fornecida
                    $updateData['senha'] = bcrypt(trim($request->senha));
                }
            }
            
            // Atualizar usando DB::table para garantir tipos corretos
            \DB::table('telecom_colaboradores')
                ->where('id', $colaborador->id)
                ->update($updateData);
            
            // Recarregar modelo para ter dados atualizados
            $colaborador->refresh();
            
            \Log::info('Acesso do colaborador atualizado:', [
                'colaborador_id' => $colaborador->id,
                'cpf' => $colaborador->cpf,
                'login' => $colaborador->login ? 'Definido: ' . $colaborador->login : 'Removido',
                'perfil' => $colaborador->perfil
            ]);
            
            return response()->json([
                'success' => true,
                'message' => '✓ Acesso do colaborador atualizado com sucesso!',
                'colaborador' => [
                    'id' => $colaborador->id,
                    'nome_colaborador' => $colaborador->nome_colaborador,
                    'cpf' => $colaborador->cpf,
                    'login' => $colaborador->login,
                    'perfil' => $colaborador->perfil
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar acesso do colaborador: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar acesso: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Ativar login em lote para colaboradores com base nos filtros
     */
    public function ativarLote(Request $request)
    {
        try {
            $query = Colaborador::query();
            
            // Aplicar os mesmos filtros do método acessos
            if ($request->filled('empresa') && $request->empresa !== '') {
                $query->where('id_empresa', $request->empresa);
            }
            
            if ($request->filled('colaborador') && trim($request->colaborador) !== '') {
                $search = trim($request->colaborador);
                $query->where(function($q) use ($search) {
                    $q->where('nome_colaborador', 'like', '%' . $search . '%')
                      ->orWhere('cpf', 'like', '%' . $search . '%');
                });
            }
            
            // Filtro por status do login
            if ($request->filled('status') && $request->status !== '') {
                if ($request->status === 'ativo') {
                    $query->whereNotNull('login')->where('login', '!=', '');
                } elseif ($request->status === 'inativo') {
                    $query->where(function($q) {
                        $q->whereNull('login')->orWhere('login', '');
                    });
                } elseif ($request->status === 'sem_cpf') {
                    $query->where(function($q) {
                        $q->whereNull('cpf')->orWhere('cpf', '');
                    });
                }
            }
            
            $colaboradores = $query->get();
            
            $total = 0;
            $ativados = 0;
            $semCpf = 0;
            $erros = 0;
            
            foreach ($colaboradores as $colaborador) {
                $total++;
                
                // Verificar se tem CPF
                if (empty($colaborador->cpf) || trim($colaborador->cpf) === '') {
                    $semCpf++;
                    continue;
                }
                
                // Verificar se já tem login ativo
                $temLogin = !empty($colaborador->login) && $colaborador->login !== '';
                
                if (!$temLogin) {
                    try {
                        // Gerar login
                        $login = $this->gerarLogin($colaborador->nome_colaborador, $colaborador->id);
                        
                        // Gerar senha (5 primeiros dígitos do CPF)
                        $cpfLimpo = preg_replace('/[^0-9]/', '', $colaborador->cpf);
                        $senha = substr($cpfLimpo, 0, 5);
                        
                        // Definir perfil padrão se não tiver
                        $perfil = $colaborador->perfil ?? 'user';
                        
                        // Atualizar usando DB::table para garantir tipos corretos
                        \DB::table('telecom_colaboradores')
                            ->where('id', $colaborador->id)
                            ->update([
                                'login' => $login,
                                'senha' => bcrypt($senha),
                                'perfil' => $perfil,
                                'updated_at' => now()
                            ]);
                        
                        $ativados++;
                        
                        \Log::info('Login ativado em lote:', [
                            'colaborador_id' => $colaborador->id,
                            'nome' => $colaborador->nome_colaborador,
                            'login' => $login,
                            'perfil' => $perfil
                        ]);
                    } catch (\Exception $e) {
                        $erros++;
                        \Log::error('Erro ao ativar login em lote para colaborador: ' . $colaborador->id, [
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
            
            return response()->json([
                'success' => true,
                'total' => $total,
                'ativados' => $ativados,
                'sem_cpf' => $semCpf,
                'erros' => $erros
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao ativar lote de logins: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao processar ativação em lote: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Desativar login em lote para colaboradores com base nos filtros
     */
    public function desativarLote(Request $request)
    {
        try {
            $query = Colaborador::query();
            
            // Aplicar os mesmos filtros do método acessos
            if ($request->filled('empresa') && $request->empresa !== '') {
                $query->where('id_empresa', $request->empresa);
            }
            
            if ($request->filled('colaborador') && trim($request->colaborador) !== '') {
                $search = trim($request->colaborador);
                $query->where(function($q) use ($search) {
                    $q->where('nome_colaborador', 'like', '%' . $search . '%')
                      ->orWhere('cpf', 'like', '%' . $search . '%');
                });
            }
            
            // Filtro por status do login
            if ($request->filled('status') && $request->status !== '') {
                if ($request->status === 'ativo') {
                    $query->whereNotNull('login')->where('login', '!=', '');
                } elseif ($request->status === 'inativo') {
                    $query->where(function($q) {
                        $q->whereNull('login')->orWhere('login', '');
                    });
                } elseif ($request->status === 'sem_cpf') {
                    $query->where(function($q) {
                        $q->whereNull('cpf')->orWhere('cpf', '');
                    });
                }
            }
            
            $colaboradores = $query->whereNotNull('login')->where('login', '!=', '')->get();
            
            $total = 0;
            
            foreach ($colaboradores as $colaborador) {
                try {
                    // Atualizar usando DB::table
                    \DB::table('telecom_colaboradores')
                        ->where('id', $colaborador->id)
                        ->update([
                            'login' => null,
                            'senha' => null,
                            'updated_at' => now()
                        ]);
                    
                    $total++;
                    
                    \Log::info('Login desativado em lote:', [
                        'colaborador_id' => $colaborador->id,
                        'nome' => $colaborador->nome_colaborador
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Erro ao desativar login em lote para colaborador: ' . $colaborador->id, [
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            return response()->json([
                'success' => true,
                'total' => $total
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erro ao desativar lote de logins: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao processar desativação em lote: ' . $e->getMessage()
            ], 500);
        }
    }

    private function empresasVisiveis()
    {
        $consulta = Empresa::where('status', true)->orderBy('nome_fantasia');
        $user = Auth::user();
        if ($user instanceof Colaborador && ! $user->isMaster()) {
            $consulta->whereKey($user->id_empresa ?: 0);
        }

        return $consulta->get();
    }

    private function restringirColaboradoresDaEmpresa($query, mixed $user): void
    {
        if (! $user instanceof Colaborador || $user->isMaster()) {
            return;
        }

        if ($user->id_empresa) {
            $query->where('id_empresa', $user->id_empresa);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    private function garantirColaboradorDaEmpresa(mixed $idEmpresa): void
    {
        $user = Auth::user();
        if (! $user instanceof Colaborador || $user->isMaster()) {
            return;
        }

        if ($user->id_empresa && (int) $user->id_empresa === (int) $idEmpresa) {
            return;
        }

        abort(403, 'Seu perfil só visualiza colaboradores da própria empresa.');
    }
}
