<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\CategoriaCC;
use App\Shared\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CategoriaCCController extends Controller
{
    public function index(Request $request)
    {
        $query = CategoriaCC::with('empresa');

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

        if ($request->filled('centro_custo')) {
            $query->whereHas('centrosCusto', function($q) use ($request) {
                $q->where('telecom_cc.id', $request->centro_custo);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nome_categoria', 'like', '%' . $search . '%')
                  ->orWhere('nivel_cc', 'like', '%' . $search . '%')
                  ->orWhereHas('empresa', function($subQ) use ($search) {
                      $subQ->where('nome_fantasia', 'like', '%' . $search . '%')
                           ->orWhere('razao_social', 'like', '%' . $search . '%');
                  });
            });
        }

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            $categorias = $query->with('empresa')
                ->orderBy('id_empresa')
                ->orderBy('nivel_cc')
                ->orderBy('nome_categoria')
                ->get();

            $categoriasList = $categorias->map(function($categoria) {
                return [
                    'id' => $categoria->id,
                    'empresa' => $categoria->empresa ? $categoria->empresa->nome_fantasia : 'N/A',
                    'nome_categoria' => $categoria->nome_categoria,
                    'nivel_cc' => $categoria->nivel_cc,
                    'nivel_cc_nome' => $categoria->nivel_cc_nome,
                    'status' => $categoria->status
                ];
            });

            return response()->json([
                'success' => true,
                'categorias' => $categoriasList
            ]);
        }

        $categorias = $query->with('empresa')
            ->join('telecom_empresas', 'telecom_categoria_cc.id_empresa', '=', 'telecom_empresas.id')
            ->orderBy('telecom_empresas.nome_fantasia')
            ->orderBy('telecom_categoria_cc.nivel_cc')
            ->orderBy('telecom_categoria_cc.nome_categoria')
            ->select('telecom_categoria_cc.*')
            ->paginate(15);

        // Estatísticas
        $totalCategorias = CategoriaCC::count();
        $ativasCount = CategoriaCC::where('status', true)->count();
        $inativasCount = CategoriaCC::where('status', false)->count();

        // Empresas para filtro
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();

        return view('telecom.categoria-cc.index', compact(
            'categorias',
            'totalCategorias',
            'ativasCount',
            'inativasCount',
            'empresas'
        ));
    }

    public function create()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $niveisCC = CategoriaCC::getNiveisCC();
        return view('telecom.categoria-cc.create', compact('empresas', 'niveisCC'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), CategoriaCC::rules(), CategoriaCC::messages());

        if ($validator->fails()) {
            // Se for AJAX, retornar JSON
            if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro de validação',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;

        $categoriaCC = CategoriaCC::create($data);

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Categoria CC criada com sucesso!',
                'categoria' => [
                    'id' => $categoriaCC->id,
                    'empresa' => $categoriaCC->empresa ? $categoriaCC->empresa->nome_fantasia : 'N/A',
                    'nome_categoria' => $categoriaCC->nome_categoria,
                    'nivel_cc' => $categoriaCC->nivel_cc,
                    'nivel_cc_nome' => $categoriaCC->nivel_cc_nome,
                    'status' => $categoriaCC->status
                ]
            ]);
        }

        return redirect()->route('telecom-categoria-cc.index')
            ->with('success', 'Categoria CC criada com sucesso!');
    }

    public function show(CategoriaCC $categoriaCC)
    {
        $categoriaCC->load('empresa');
        return view('telecom.categoria-cc.show', compact('categoriaCC'));
    }

    public function edit(Request $request, $id)
    {
        $categoriaCC = CategoriaCC::findOrFail($id);
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $niveisCC = CategoriaCC::getNiveisCC();
        
        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'categoria' => [
                    'id' => $categoriaCC->id,
                    'id_empresa' => $categoriaCC->id_empresa,
                    'nome_categoria' => $categoriaCC->nome_categoria,
                    'nivel_cc' => $categoriaCC->nivel_cc,
                    'status' => $categoriaCC->status,
                    'empresa' => $categoriaCC->empresa ? $categoriaCC->empresa->nome_fantasia : null
                ],
                'empresas' => $empresas->map(function($e) {
                    return ['id' => $e->id, 'nome_fantasia' => $e->nome_fantasia];
                })
            ]);
        }
        
        return view('telecom.categoria-cc.edit', compact('categoriaCC', 'empresas', 'niveisCC'));
    }

    public function update(Request $request, $id)
    {
        $categoriaCC = CategoriaCC::findOrFail($id);
        $validator = Validator::make($request->all(), CategoriaCC::rulesUpdate($categoriaCC->id), CategoriaCC::messages());

        if ($validator->fails()) {
            // Se for AJAX, retornar JSON
            if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro de validação',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;

        $categoriaCC->update($data);

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            $categoriaCC->refresh();
            return response()->json([
                'success' => true,
                'message' => 'Categoria CC atualizada com sucesso!',
                'categoria' => [
                    'id' => $categoriaCC->id,
                    'empresa' => $categoriaCC->empresa ? $categoriaCC->empresa->nome_fantasia : 'N/A',
                    'nome_categoria' => $categoriaCC->nome_categoria,
                    'nivel_cc' => $categoriaCC->nivel_cc,
                    'nivel_cc_nome' => $categoriaCC->nivel_cc_nome,
                    'status' => $categoriaCC->status
                ]
            ]);
        }

        return redirect()->route('telecom-categoria-cc.index')
            ->with('success', 'Categoria CC atualizada com sucesso!');
    }

    public function destroy(Request $request, $id)
    {
        $categoriaCC = CategoriaCC::findOrFail($id);
        
        // Verificar se há centros de custo vinculados
        $centrosCustoVinculados = \DB::table('telecom_cc')
            ->where('id_categoria', $categoriaCC->id)
            ->count();
        
        if ($centrosCustoVinculados > 0) {
            $mensagem = "Não é possível excluir a categoria pois há {$centrosCustoVinculados} centro(s) de custo vinculado(s).";
            
            if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $mensagem
                ], 422);
            }
            
            return redirect()->back()->with('error', $mensagem);
        }
        
        $categoriaCC->delete();

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Categoria CC excluída com sucesso!'
            ]);
        }

        return redirect()->route('telecom-categoria-cc.index')
            ->with('success', 'Categoria CC excluída com sucesso!');
    }

    public function export()
    {
        $categorias = CategoriaCC::with('empresa')
            ->join('telecom_empresas', 'telecom_categoria_cc.id_empresa', '=', 'telecom_empresas.id')
            ->orderBy('telecom_empresas.nome_fantasia')
            ->orderBy('telecom_categoria_cc.nivel_cc')
            ->orderBy('telecom_categoria_cc.nome_categoria')
            ->select('telecom_categoria_cc.*')
            ->get();

        $filename = 'categorias_cc_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($categorias) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Empresa', 'Nível CC', 'Categoria CC', 'Status']);
            
            // Dados
            foreach ($categorias as $categoria) {
                fputcsv($file, [
                    $categoria->id,
                    $categoria->empresa->nome_fantasia,
                    $categoria->nivel_cc_nome,
                    $categoria->nome_categoria,
                    $categoria->status ? 'Ativo' : 'Inativo'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter categorias ativas
    public function getAtivos()
    {
        $categorias = CategoriaCC::where('status', true)
            ->with('empresa')
            ->orderBy('nome_categoria')
            ->get()
            ->map(function($categoria) {
                return [
                    'id' => $categoria->id,
                    'nome_categoria' => $categoria->empresa->nome_fantasia . ' - ' . $categoria->nome_categoria
                ];
            });

        return response()->json($categorias);
    }

    /**
     * Filtrar categorias por empresa (para AJAX)
     */
    public function filtrar(Request $request)
    {
        try {
            \Log::info('🔍 Filtrar Categorias - Requisição recebida', [
                'id_empresa' => $request->id_empresa,
                'all_params' => $request->all(),
                'method' => $request->method(),
                'url' => $request->fullUrl()
            ]);

            $query = CategoriaCC::where('status', true);

            // Filtrar por empresa (obrigatório)
            if ($request->filled('id_empresa')) {
                $idEmpresa = $request->id_empresa;
                $query->where('id_empresa', $idEmpresa);
                \Log::info('✅ Filtro por empresa aplicado: ' . $idEmpresa);
                
                // Verificar se a empresa existe
                $empresaExiste = \DB::table('telecom_empresas')->where('id', $idEmpresa)->exists();
                \Log::info('🏢 Empresa existe no banco: ' . ($empresaExiste ? 'SIM' : 'NÃO'));
            } else {
                \Log::warning('⚠️ Empresa não informada na requisição');
                // Se não tiver empresa, retornar vazio
                return response()->json([
                    'success' => true,
                    'categorias' => [],
                    'total' => 0,
                    'message' => 'Empresa não informada'
                ]);
            }

            $categorias = $query->orderBy('nivel_cc')->orderBy('nome_categoria')->get();

            \Log::info('📋 Total de categorias encontradas: ' . $categorias->count());
            
            if ($categorias->count() > 0) {
                \Log::info('📋 Categorias encontradas:', $categorias->map(function($cat) {
                    return [
                        'id' => $cat->id,
                        'nome' => $cat->nome_categoria,
                        'nivel' => $cat->nivel_cc,
                        'id_empresa' => $cat->id_empresa
                    ];
                })->toArray());
            } else {
                \Log::warning('⚠️ Nenhuma categoria encontrada para empresa: ' . $request->id_empresa);
            }

            return response()->json([
                'success' => true,
                'categorias' => $categorias,
                'total' => $categorias->count()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('❌ Erro ao filtrar categorias', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'categorias' => [],
                'total' => 0,
                'message' => 'Erro ao buscar categorias: ' . $e->getMessage()
            ], 500);
        }
    }
}