<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\CentroCustoTel;
use App\Shared\Models\Colaborador;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\CategoriaCC;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CentroCustoTelController extends Controller
{
    public function index(Request $request)
    {
        $query = CentroCustoTel::with(['empresa', 'categoria'])
            ->withCount(['telefonesCc1', 'telefonesCc2', 'telefonesCc3']);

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

        if ($request->filled('categoria')) {
            $query->where('id_categoria', $request->categoria);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nome_cc', 'like', '%' . $search . '%')
                  ->orWhereHas('empresa', function($subQ) use ($search) {
                      $subQ->where('nome_fantasia', 'like', '%' . $search . '%')
                           ->orWhere('razao_social', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('categoria', function($subQ) use ($search) {
                      $subQ->where('nome_categoria', 'like', '%' . $search . '%');
                  });
            });
        }

        // Se for requisição AJAX/JSON, retornar dados
        if ($request->ajax() || $request->wantsJson() || $request->has('format')) {
            $centrosCustoList = $query->orderBy('nome_cc')->get();
            return response()->json([
                'success' => true,
                'centros_custo' => $centrosCustoList->map(function($cc) {
                    return [
                        'id' => $cc->id,
                        'nome_cc' => $cc->nome_cc,
                        'empresa' => $cc->empresa ? ($cc->empresa->nome_fantasia ?? $cc->empresa->razao_social) : null,
                        'categoria' => $cc->categoria ? ($cc->categoria->nome_categoria ?? 'N/A') : 'N/A',
                        'nivel_cc' => $cc->categoria ? ($cc->categoria->nivel_cc ?? null) : null,
                        'id_empresa' => $cc->id_empresa,
                        'status' => $cc->status,
                        'qtd_telefones' => (int) (($cc->telefones_cc1_count ?? 0) + ($cc->telefones_cc2_count ?? 0) + ($cc->telefones_cc3_count ?? 0)),
                    ];
                }),
                'data' => $centrosCustoList
            ]);
        }

        $centrosCusto = $query->orderBy('nome_cc')->paginate(15);

        // Estatísticas
        $totalCentrosCusto = CentroCustoTel::count();
        $ativosCount = CentroCustoTel::where('status', true)->count();
        $inativosCount = CentroCustoTel::where('status', false)->count();

        // Empresas e categorias para filtro
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $categorias = CategoriaCC::where('status', true)->orderBy('nome_categoria')->get();

        return view('telecom.centro-custo.index', compact(
            'centrosCusto',
            'totalCentrosCusto',
            'ativosCount',
            'inativosCount',
            'empresas',
            'categorias'
        ));
    }

    public function create()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $categorias = CategoriaCC::where('status', true)->orderBy('nome_categoria')->get();
        return view('telecom.centro-custo.create', compact('empresas', 'categorias'));
    }

    public function getCategoriasPorEmpresa(Request $request)
    {
        $empresaId = $request->input('empresa_id');
        
        if (!$empresaId) {
            return response()->json(['categorias' => []]);
        }

        $categorias = CategoriaCC::where('status', true)
            ->where('id_empresa', $empresaId)
            ->orderBy('nome_categoria')
            ->get(['id', 'nome_categoria']);

        return response()->json(['categorias' => $categorias]);
    }

    public function store(Request $request)
    {
        // Validação - agora aceita id_categoria diretamente ou nivel_cc
        $validator = Validator::make($request->all(), [
            'nome_cc' => 'required|string',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_categoria' => 'required_without:nivel_cc|exists:telecom_categoria_cc,id',
            'nivel_cc' => 'required_without:id_categoria|in:1,2,3',
            'status' => 'boolean',
        ], [
            'nome_cc.required' => 'O nome do centro de custo é obrigatório.',
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'id_categoria.required_without' => 'A categoria é obrigatória.',
            'id_categoria.exists' => 'A categoria selecionada não existe.',
            'nivel_cc.required_without' => 'O nível CC é obrigatório se categoria não for informada.',
            'nivel_cc.in' => 'O nível CC deve ser 1, 2 ou 3.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ]);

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

        $idEmpresa = $request->id_empresa;
        $status = isset($request->status) ? ($request->status == 1 || $request->status === '1' || $request->status === true || $request->status === 'true') : true;
        
        // Se id_categoria foi fornecido, usar diretamente. Caso contrário, buscar por nivel_cc
        if ($request->filled('id_categoria')) {
            $categoria = CategoriaCC::find($request->id_categoria);
        } else {
            $nivelCC = $request->nivel_cc;
            $categoria = CategoriaCC::where('id_empresa', $idEmpresa)
                ->where('nivel_cc', $nivelCC)
                ->first();
        }
        
        if (!$categoria) {
            $errorMsg = 'Não existe categoria cadastrada.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg
                ], 422);
            }
            
            return redirect()->back()
                ->withErrors(['nivel_cc' => $errorMsg])
                ->withInput();
        }

        // Para requisições AJAX, criar apenas um centro de custo (não múltiplos)
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            try {
                $centroCustoTel = CentroCustoTel::create([
                    'nome_cc' => $request->nome_cc,
                    'id_categoria' => $categoria->id,
                    'id_empresa' => $idEmpresa,
                    'status' => $status,
                    'login_usuario' => Auth::user()->email
                ]);
                
                // Processar telefones para vinculação no cadastro (se fornecidos)
                $telefonesAssociados = 0;
                $erros = [];
                
                if ($request->has('telefones_vinculacao') && !empty($request->telefones_vinculacao)) {
                    $resultado = $this->associarTelefonesAoCentroCusto($request->telefones_vinculacao, $centroCustoTel);
                    $telefonesAssociados = $resultado['associados'];
                    $erros = $resultado['erros'];
                }
                
                $message = 'Centro de Custo criado com sucesso!';
                if ($telefonesAssociados > 0) {
                    $message .= " {$telefonesAssociados} telefone(s) vinculado(s).";
                }
                if (!empty($erros)) {
                    $message .= " Erros: " . implode(', ', $erros);
                }
                
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'centro_custo' => $centroCustoTel,
                    'telefones_associados' => $telefonesAssociados
                ], 200);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao criar centro de custo: ' . $e->getMessage()
                ], 500);
            }
        }
        
        // Processar múltiplos nomes de centro de custo (para requisições não-AJAX)
        $nomesCC = $this->processarNomesCentroCusto($request->nome_cc);
        $centrosCustoCriados = 0;
        $erros = [];

        foreach ($nomesCC as $nome) {
            try {
                CentroCustoTel::create([
                    'nome_cc' => $nome,
                    'id_categoria' => $categoria->id,
                    'id_empresa' => $idEmpresa,
                    'status' => $status,
                    'login_usuario' => Auth::user()->email
                ]);
                $centrosCustoCriados++;
            } catch (\Exception $e) {
                $erros[] = "Erro ao criar '{$nome}': " . $e->getMessage();
            }
        }

        $message = "{$centrosCustoCriados} centro(s) de custo criado(s) com sucesso!";
        if (!empty($erros)) {
            $message .= " Erros: " . implode(', ', $erros);
        }

        return redirect()->route('telecom-centro-custo.index')
            ->with('success', $message);
    }

    private function processarNomesCentroCusto($nomesTexto)
    {
        // Separar por quebras de linha e limpar
        $linhas = explode("\n", $nomesTexto);
        $nomes = [];

        foreach ($linhas as $linha) {
            $nome = trim($linha);
            
            // Ignorar linhas vazias
            if (!empty($nome)) {
                $nomes[] = $nome;
            }
        }

        // Remover duplicatas mantendo a ordem
        return array_unique($nomes);
    }

    public function show(CentroCustoTel $centroCustoTel)
    {
        $centroCustoTel->load(['empresa', 'categoria']);
        return view('telecom.centro-custo.show', compact('centroCustoTel'));
    }

    public function edit(Request $request, $id)
    {
        $centroCustoTel = CentroCustoTel::findOrFail($id);
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        
        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson()) {
            // Buscar telefones vinculados ao centro de custo (baseado no nivel_cc da categoria)
            $categoria = $centroCustoTel->categoria;
            $nivelCC = $categoria ? ($categoria->nivel_cc ?? 1) : 1;
            
            // Determinar o campo correto baseado no nível
            $campoCC = match($nivelCC) {
                1 => 'id_cc1',
                2 => 'id_cc2',
                3 => 'id_cc3',
                default => 'id_cc1'
            };
            
            $telefones = \DB::table('telecom_telefones as tt')
                ->leftJoin('telecom_empresas as te', 'tt.id_empresa', '=', 'te.id')
                ->leftJoin('telecom_operadoras as top', 'tt.id_operadora', '=', 'top.id')
                ->leftJoin('telecom_contas as tc', 'tt.id_conta', '=', 'tc.id')
                ->leftJoin('telecom_colaboradores as tcol', 'tt.id_colaborador', '=', 'tcol.id')
                ->where('tt.' . $campoCC, $centroCustoTel->id)
                ->select(
                    'tt.id',
                    'tt.numero_telefone',
                    'te.nome_fantasia as empresa',
                    'top.nome_operadora as operadora',
                    'tc.nome_conta as conta',
                    'tcol.nome_colaborador as colaborador',
                    \DB::raw("'{$campoCC}' as campo_cc")
                )
                ->orderBy('tt.numero_telefone')
                ->get();
            
            // Buscar categorias da empresa
            $categorias = CategoriaCC::where('status', true)
                ->where('id_empresa', $centroCustoTel->id_empresa)
                ->orderBy('nome_categoria')
                ->get();
            
            return response()->json([
                'success' => true,
                'centro_custo' => [
                    'id' => $centroCustoTel->id,
                    'nome_cc' => $centroCustoTel->nome_cc,
                    'id_empresa' => $centroCustoTel->id_empresa,
                    'id_categoria' => $centroCustoTel->id_categoria,
                    'status' => $centroCustoTel->status,
                    'nivel_cc' => $nivelCC,
                    'campo_cc' => $campoCC
                ],
                'categorias' => $categorias->map(function($cat) {
                    return [
                        'id' => $cat->id,
                        'nome_categoria' => $cat->nome_categoria,
                        'nivel_cc' => $cat->nivel_cc
                    ];
                }),
                'telefones' => $telefones->map(function($tel) {
                    return [
                        'id' => $tel->id,
                        'numero_telefone' => $tel->numero_telefone,
                        'empresa' => $tel->empresa ?? '-',
                        'operadora' => $tel->operadora ?? '-',
                        'conta' => $tel->conta ?? '-',
                        'colaborador' => $tel->colaborador ?? '-',
                        'campo_cc' => $tel->campo_cc
                    ];
                })
            ]);
        }
        
        $categorias = CategoriaCC::where('status', true)->orderBy('nome_categoria')->get();
        return view('telecom.centro-custo.edit', compact('centroCustoTel', 'empresas', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $centroCustoTel = CentroCustoTel::findOrFail($id);
        
        // Remover _method e _token se existirem
        $data = $request->except(['_method', '_token', 'telefones_vinculacao_edicao', 'telefones_vinculacao']);
        
        $validator = Validator::make($data, CentroCustoTel::rulesUpdate($centroCustoTel->id), CentroCustoTel::messages());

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
        
        // Converter status para boolean se necessário
        if (isset($data['status'])) {
            $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
        }

        // Atualizar dados do centro de custo
        $centroCustoTel->update($data);

        // Processar telefones para vinculação na edição (se fornecidos)
        $telefonesAssociados = 0;
        $erros = [];
        
        if ($request->has('telefones_vinculacao_edicao') && !empty($request->telefones_vinculacao_edicao)) {
            $resultado = $this->associarTelefonesAoCentroCusto($request->telefones_vinculacao_edicao, $centroCustoTel);
            $telefonesAssociados = $resultado['associados'];
            $erros = $resultado['erros'];
        }

        $message = 'Centro de Custo atualizado com sucesso!';
        if ($telefonesAssociados > 0) {
            $message .= " {$telefonesAssociados} telefone(s) vinculado(s).";
        }
        if (!empty($erros)) {
            $message .= " Erros: " . implode(', ', $erros);
        }
        
        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => $message,
                'centro_custo' => $centroCustoTel->fresh(),
                'telefones_associados' => $telefonesAssociados
            ]);
        }

        return redirect()->route('telecom-centro-custo.index')
            ->with('success', $message);
    }

    private function associarTelefonesAoCentroCusto($numerosTexto, CentroCustoTel $centroCustoTel)
    {
        // Separar números por quebra de linha e limpar
        $linhas = explode("\n", $numerosTexto);
        $numeros = [];
        $associados = 0;
        $erros = [];

        foreach ($linhas as $linha) {
            $numero = trim($linha);
            
            // Ignorar linhas vazias
            if (!empty($numero)) {
                $numeros[] = $numero;
            }
        }

        // Remover duplicatas
        $numeros = array_unique($numeros);

        // Obter o nível da categoria do centro de custo
        $categoria = $centroCustoTel->categoria;
        $nivelCC = $categoria->nivel_cc ?? 1;

        // Determinar o campo correto baseado no nível
        $campoCC = match($nivelCC) {
            1 => 'id_cc1',
            2 => 'id_cc2', 
            3 => 'id_cc3',
            default => 'id_cc1'
        };

        foreach ($numeros as $numero) {
            try {
                // Limpar o número (remover caracteres não numéricos)
                $numeroLimpo = preg_replace('/[^0-9]/', '', $numero);
                
                if (empty($numeroLimpo)) {
                    $erros[] = "Número inválido: '{$numero}'";
                    continue;
                }

                // Buscar telefone na tabela telecom_telefones
                $telefone = \DB::table('telecom_telefones')
                    ->where('numero_telefone', $numeroLimpo)
                    ->first();

                if ($telefone) {
                    // Atualizar o campo correspondente ao nível CC
                    \DB::table('telecom_telefones')
                        ->where('id', $telefone->id)
                        ->update([
                            $campoCC => $centroCustoTel->id,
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

        return [
            'associados' => $associados,
            'erros' => $erros
        ];
    }

    public function destroy(Request $request, $id)
    {
        $centroCustoTel = CentroCustoTel::findOrFail($id);
        
        \DB::beginTransaction();
        try {
            // Obter categoria para determinar o campo CC
            $categoria = $centroCustoTel->categoria;
            $nivelCC = $categoria ? ($categoria->nivel_cc ?? 1) : 1;
            
            // Determinar o campo correto baseado no nível
            $campoCC = match($nivelCC) {
                1 => 'id_cc1',
                2 => 'id_cc2',
                3 => 'id_cc3',
                default => 'id_cc1'
            };
            
            // Atualizar telefones vinculados para null (não excluir, apenas desvincular)
            $telefonesAtualizados = \DB::table('telecom_telefones')
                ->where($campoCC, $centroCustoTel->id)
                ->update([$campoCC => null]);
            
            \Log::info('Telefones desvinculados do centro de custo', [
                'centro_custo_id' => $centroCustoTel->id,
                'telefones_atualizados' => $telefonesAtualizados,
                'campo_cc' => $campoCC
            ]);
            
            // Desativar (não excluir) o centro de custo
            $centroCustoTel->status = false;
            $centroCustoTel->save();

            \DB::commit();

            $message = 'Centro de Custo desativado com sucesso!';
            if ($telefonesAtualizados > 0) {
                $message .= " {$telefonesAtualizados} telefone(s) desvinculado(s).";
            }
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            }

            return redirect()->route('telecom-centro-custo.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            \DB::rollBack();
            
            \Log::error('Erro ao desativar centro de custo', [
                'centro_custo_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao desativar centro de custo: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao desativar centro de custo: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $centrosCusto = CentroCustoTel::with(['empresa', 'categoria'])->orderBy('nome_cc')->get();

        $filename = 'centros_custo_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($centrosCusto) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Empresa', 'Categoria', 'Nome CC', 'Status']);
            
            // Dados
            foreach ($centrosCusto as $cc) {
                fputcsv($file, [
                    $cc->id,
                    $cc->empresa->nome_fantasia,
                    $cc->categoria->nome_categoria,
                    $cc->nome_cc,
                    $cc->status ? 'Ativo' : 'Inativo'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter centros de custo ativos
    public function getAtivos()
    {
        $centrosCusto = CentroCustoTel::where('status', true)
            ->with(['empresa', 'categoria'])
            ->orderBy('nome_cc')
            ->get()
            ->map(function($cc) {
                return [
                    'id' => $cc->id,
                    'nome_cc' => $cc->empresa->nome_fantasia . ' - ' . $cc->categoria->nome_categoria . ' - ' . $cc->nome_cc
                ];
            });

        return response()->json($centrosCusto);
    }

    /**
     * Cadastro múltiplo de centros de custo via AJAX (popup)
     */
    public function storeMultiple(Request $request)
    {
        try {
            \Log::info('🔵 Iniciando cadastro múltiplo de centros de custo', [
                'id_empresa' => $request->id_empresa,
                'nivel_cc' => $request->nivel_cc,
                'nome_cc' => $request->nome_cc
            ]);

            $validator = Validator::make($request->all(), [
                'id_empresa' => 'required|exists:telecom_empresas,id',
                'nivel_cc' => 'required|in:1,2,3',
                'nome_cc' => 'required|string',
                'status' => 'boolean'
            ], [
                'id_empresa.required' => 'Selecione uma empresa.',
                'id_empresa.exists' => 'Empresa não encontrada.',
                'nivel_cc.required' => 'Selecione um nível CC.',
                'nivel_cc.in' => 'O nível CC deve ser 1, 2 ou 3.',
                'nome_cc.required' => 'Informe o nome do centro de custo.',
                'nome_cc.string' => 'Nome do centro de custo deve ser texto.'
            ]);

            if ($validator->fails()) {
                \Log::warning('⚠️ Validação falhou', ['errors' => $validator->errors()->toArray()]);
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $idEmpresa = $request->id_empresa;
            $nivelCC = $request->nivel_cc;
            $nomeCC = $request->nome_cc;
            $status = $request->status ?? true;
            
            // Processar múltiplos nomes (separados por linha)
            $nomesCC = $this->processarNomesCentroCusto($nomeCC);
            
            // Buscar categoria existente para o nível e empresa
            $categoria = CategoriaCC::where('id_empresa', $idEmpresa)
                ->where('nivel_cc', $nivelCC)
                ->first();
            
            if (!$categoria) {
                \Log::error('❌ Categoria não encontrada', [
                    'id_empresa' => $idEmpresa,
                    'nivel_cc' => $nivelCC
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Não existe categoria cadastrada para o Nível ' . $nivelCC . ' nesta empresa. Por favor, cadastre a categoria primeiro.'
                ], 422);
            }
            
            $idCategoria = $categoria->id;
            \Log::info('✅ Categoria encontrada', [
                'id_categoria' => $idCategoria,
                'nome_categoria' => $categoria->nome_categoria,
                'nivel_cc' => $categoria->nivel_cc
            ]);

            $ccCriados = 0;
            $ccExistentes = 0;
            $erros = [];

            foreach ($nomesCC as $nomeCC) {
                $nomeCC = trim($nomeCC);
                
                if (empty($nomeCC)) {
                    continue;
                }

                try {
                    // Verificar se já existe CC com mesmo nome, empresa e categoria
                    $existe = CentroCustoTel::where('nome_cc', $nomeCC)
                        ->where('id_empresa', $idEmpresa)
                        ->where('id_categoria', $idCategoria)
                        ->exists();

                    if (!$existe) {
                        CentroCustoTel::create([
                            'nome_cc' => $nomeCC,
                            'id_empresa' => $idEmpresa,
                            'id_categoria' => $idCategoria,
                            'status' => $status,
                            'login_usuario' => Auth::user()->email ?? 'sistema'
                        ]);
                        $ccCriados++;
                        \Log::info("✅ Centro de Custo criado: {$nomeCC}");
                    } else {
                        $ccExistentes++;
                        \Log::info("ℹ️ Centro de Custo já existe: {$nomeCC}");
                    }
                } catch (\Exception $e) {
                    $erros[] = "Erro ao criar '{$nomeCC}': " . $e->getMessage();
                    \Log::error("❌ Erro ao criar centro de custo: {$nomeCC}", [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            $message = "{$ccCriados} centro(s) de custo cadastrado(s) com sucesso!";
            if ($ccExistentes > 0) {
                $message .= " ({$ccExistentes} já existente(s))";
            }
            if (!empty($erros)) {
                $message .= " Erros: " . implode(', ', $erros);
            }

            \Log::info('✅ Cadastro múltiplo concluído', [
                'criados' => $ccCriados,
                'existentes' => $ccExistentes,
                'erros' => count($erros)
            ]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'total' => $ccCriados,
                'existentes' => $ccExistentes,
                'erros' => $erros
            ], 200);

        } catch (\Exception $e) {
            \Log::error('❌ Erro geral no cadastro múltiplo de centros de custo', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao cadastrar centros de custo: ' . $e->getMessage()
            ], 500);
        }
    }

    public function excluirPermanente(Request $request, $id)
    {
        $centroCustoTel = CentroCustoTel::withCount(['telefonesCc1', 'telefonesCc2', 'telefonesCc3'])->findOrFail($id);
        $qtdTelefones = (int) (($centroCustoTel->telefones_cc1_count ?? 0)
            + ($centroCustoTel->telefones_cc2_count ?? 0)
            + ($centroCustoTel->telefones_cc3_count ?? 0));
        $qtdColaboradores = Colaborador::where('id_centro_custo', $centroCustoTel->id)->count();

        if ($qtdTelefones > 0 || $qtdColaboradores > 0) {
            $detalhes = [];
            if ($qtdTelefones > 0) {
                $detalhes[] = $qtdTelefones . ' telefone(s)';
            }
            if ($qtdColaboradores > 0) {
                $detalhes[] = $qtdColaboradores . ' colaborador(es)';
            }
            $message = 'Não é possível excluir o centro de custo "' . $centroCustoTel->nome_cc . '". Existem vínculos ativos: ' . implode(' e ', $detalhes) . '. Remova os vínculos antes de excluir.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'qtd_telefones' => $qtdTelefones,
                    'qtd_colaboradores' => $qtdColaboradores,
                ], 422);
            }
            return redirect()->back()->with('error', $message);
        }

        $nome = $centroCustoTel->nome_cc;
        $centroCustoTel->delete();

        $message = 'Centro de custo "' . $nome . '" excluído com sucesso.';
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('telecom-centro-custo.index')->with('success', $message);
    }
}