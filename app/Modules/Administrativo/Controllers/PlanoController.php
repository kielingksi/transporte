<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\Plano;
use App\Modules\Administrativo\Models\TipoEventoTel;
use App\Shared\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class PlanoController extends Controller
{
    public function index(Request $request)
    {
        $query = Plano::with(['empresa'])->withCount('telefones');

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

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nome_plano', 'like', '%' . $search . '%')
                  ->orWhereHas('empresa', function($subQ) use ($search) {
                      $subQ->where('nome_fantasia', 'like', '%' . $search . '%')
                           ->orWhere('razao_social', 'like', '%' . $search . '%');
                  });
            });
        }

        // Se for requisição AJAX/JSON, retornar dados
        if ($request->ajax() || $request->wantsJson() || $request->has('format')) {
            $planosList = $query->orderBy('nome_plano')->get();
            return response()->json([
                'success' => true,
                'planos' => $planosList->map(function($plano) {
                    return [
                        'id' => $plano->id,
                        'nome_plano' => $plano->nome_plano,
                        'valor' => $plano->valor,
                        'empresa' => $plano->empresa ? ($plano->empresa->nome_fantasia ?? $plano->empresa->razao_social) : null,
                        'id_empresa' => $plano->id_empresa,
                        'status' => $plano->status,
                        'qtd_telefones' => (int) ($plano->telefones_count ?? 0),
                    ];
                }),
                'data' => $planosList
            ]);
        }

        $planos = $query->orderBy('nome_plano')->paginate(15);

        // Estatísticas
        $totalPlanos = Plano::count();
        $ativosCount = Plano::where('status', true)->count();
        $inativosCount = Plano::where('status', false)->count();
        $totalTelefones = DB::table('telecom_telefones')
            ->whereNotNull('id_plano')
            ->count();
        $telefonesNaoVinculados = DB::table('telecom_telefones')
            ->whereNull('id_plano')
            ->count();

        // Empresas para filtro
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();

        return view('telecom.planos.index', compact(
            'planos',
            'totalPlanos',
            'ativosCount',
            'inativosCount',
            'totalTelefones',
            'telefonesNaoVinculados',
            'empresas'
        ));
    }

    public function create()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        return view('telecom.planos.create', compact('empresas'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), Plano::rules(), Plano::messages());

        if ($validator->fails()) {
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

        DB::beginTransaction();
        try {
            $data = $request->all();
            $data['login_usuario'] = Auth::user()->email;

            // Criar o plano
            $plano = Plano::create($data);

            // Criar o tipo de evento correspondente
            TipoEventoTel::create([
                'id_plano' => $plano->id,
                'nome_evento' => $plano->nome_plano,
                'descricao_evento' => $plano->nome_plano,
                've' => true,
                'pf' => true,
                'status' => true,
                'login_usuario' => Auth::user()->email,
            ]);

            // Processar números de telefone se fornecidos (para requisições AJAX)
            $telefonesAssociados = 0;
            $erros = [];
            
            if ($request->ajax() && $request->has('telefones_vinculacao') && !empty($request->telefones_vinculacao)) {
                $resultado = $this->associarTelefonesAoPlano($request->telefones_vinculacao, $plano);
                $telefonesAssociados = $resultado['associados'];
                $erros = $resultado['erros'];
            } else {
                // Para requisições não-AJAX, usar campo numeros_telefone
                $numerosTelefone = $request->input('numeros_telefone');
                if (!empty($numerosTelefone)) {
                    $resultado = $this->associarTelefonesAoPlano($numerosTelefone, $plano);
                    $telefonesAssociados = $resultado['associados'];
                    $erros = $resultado['erros'];
                }
            }

            DB::commit();

            $message = 'Plano criado com sucesso!';
            if ($telefonesAssociados > 0) {
                $message .= " {$telefonesAssociados} telefone(s) associado(s).";
            }
            if (!empty($erros)) {
                $message .= " Erros: " . implode(', ', $erros);
            }

            // Retornar JSON para requisições AJAX
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'plano' => $plano,
                    'telefones_associados' => $telefonesAssociados
                ], 200);
            }

            return redirect()->route('telecom-planos.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollback();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao criar o plano: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao criar o plano: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(Plano $plano)
    {
        $plano->load(['empresa']);
        return view('telecom.planos.show', compact('plano'));
    }

    public function edit(Request $request, $id)
    {
        $plano = Plano::findOrFail($id);
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        
        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson()) {
            // Buscar telefones vinculados ao plano
            $telefones = \DB::table('telecom_telefones as tt')
                ->leftJoin('telecom_empresas as te', 'tt.id_empresa', '=', 'te.id')
                ->leftJoin('telecom_operadoras as top', 'tt.id_operadora', '=', 'top.id')
                ->leftJoin('telecom_contas as tc', 'tt.id_conta', '=', 'tc.id')
                ->leftJoin('telecom_colaboradores as tcol', 'tt.id_colaborador', '=', 'tcol.id')
                ->where('tt.id_plano', $plano->id)
                ->select(
                    'tt.id',
                    'tt.numero_telefone',
                    'te.nome_fantasia as empresa',
                    'top.nome_operadora as operadora',
                    'tc.nome_conta as conta',
                    'tcol.nome_colaborador as colaborador'
                )
                ->orderBy('tt.numero_telefone')
                ->get();
            
            return response()->json([
                'success' => true,
                'plano' => [
                    'id' => $plano->id,
                    'nome_plano' => $plano->nome_plano,
                    'id_empresa' => $plano->id_empresa,
                    'valor' => $plano->valor,
                    'status' => $plano->status
                ],
                'telefones' => $telefones->map(function($tel) {
                    return [
                        'id' => $tel->id,
                        'numero_telefone' => $tel->numero_telefone,
                        'empresa' => $tel->empresa ?? '-',
                        'operadora' => $tel->operadora ?? '-',
                        'conta' => $tel->conta ?? '-',
                        'colaborador' => $tel->colaborador ?? '-'
                    ];
                })
            ]);
        }
        
        // Carregar telefones do plano
        $telefones = DB::table('telecom_telefones')
            ->where('id_plano', $plano->id)
            ->orderBy('numero_telefone')
            ->get();
        
        return view('telecom.planos.edit', compact('plano', 'empresas', 'telefones'));
    }

    public function update(Request $request, $id)
    {
        $plano = Plano::findOrFail($id);
        
        // Remover _method e _token se existirem
        $data = $request->except(['_method', '_token']);
        
        $validator = Validator::make($data, Plano::rulesUpdate($plano->id), Plano::messages());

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

        DB::beginTransaction();
        try {
            $data['login_usuario'] = Auth::user()->email;
            
            // Converter status para boolean se necessário
            if (isset($data['status'])) {
                $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
            }

            // Atualizar o plano
            $plano->update($data);

            // Atualizar o tipo de evento correspondente
            $tipoEvento = TipoEventoTel::where('id_plano', $plano->id)->first();
            if ($tipoEvento) {
                $tipoEvento->update([
                    'nome_evento' => $plano->nome_plano,
                    'descricao_evento' => $plano->nome_plano,
                    've' => true,
                    'pf' => true,
                    'status' => true,
                    'login_usuario' => Auth::user()->email,
                ]);
            }

            // Processar telefones para vinculação na edição (se fornecidos)
            $telefonesAssociados = 0;
            $erros = [];
            
            if ($request->has('telefones_vinculacao_edicao') && !empty($request->telefones_vinculacao_edicao)) {
                $resultado = $this->associarTelefonesAoPlano($request->telefones_vinculacao_edicao, $plano);
                $telefonesAssociados = $resultado['associados'];
                $erros = $resultado['erros'];
            }

            DB::commit();

            $message = 'Plano atualizado com sucesso!';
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
                    'plano' => $plano->fresh(),
                    'telefones_associados' => $telefonesAssociados
                ]);
            }

            return redirect()->route('telecom-planos.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao atualizar plano: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao atualizar o plano: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(Request $request, $id)
    {
        $plano = Plano::withCount('telefones')->findOrFail($id);
        $qtdTelefones = (int) ($plano->telefones_count ?? 0);

        if ($qtdTelefones > 0) {
            $message = 'Não é possível excluir o plano "' . $plano->nome_plano . '". Existem ' . $qtdTelefones . ' telefone(s) vinculado(s). Desvincule os telefones antes de excluir.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'qtd_telefones' => $qtdTelefones,
                ], 422);
            }
            return redirect()->back()->with('error', $message);
        }
        
        DB::beginTransaction();
        try {
            $tipoEvento = TipoEventoTel::where('id_plano', $plano->id)->first();
            if ($tipoEvento) {
                $tipoEvento->delete();
            }

            $plano->delete();

            DB::commit();

            $message = 'Plano excluído com sucesso!';
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            }

            return redirect()->route('telecom-planos.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Erro ao excluir plano', [
                'plano_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao excluir plano: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao excluir o plano: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $planos = Plano::with(['empresa'])->orderBy('nome_plano')->get();

        $filename = 'planos_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($planos) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Empresa', 'Nome Plano', 'Valor', 'Status']);
            
            // Dados
            foreach ($planos as $plano) {
                fputcsv($file, [
                    $plano->id,
                    $plano->empresa->nome_fantasia,
                    $plano->nome_plano,
                    $plano->valor ? 'R$ ' . number_format($plano->valor, 2, ',', '.') : '',
                    $plano->status ? 'Ativo' : 'Inativo'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter planos ativos
    public function getAtivos()
    {
        $planos = Plano::where('status', true)
            ->with(['empresa'])
            ->orderBy('nome_plano')
            ->get()
            ->map(function($plano) {
                return [
                    'id' => $plano->id,
                    'nome_plano' => $plano->empresa->nome_fantasia . ' - ' . $plano->nome_plano
                ];
            });

        return response()->json($planos);
    }

    private function associarTelefonesAoPlano($numerosTexto, Plano $plano)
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
                $telefone = DB::table('telecom_telefones')
                    ->where('numero_telefone', $numeroLimpo)
                    ->first();
                
                if ($telefone) {
                    // Atualizar telefone com id do plano
                    DB::table('telecom_telefones')
                        ->where('id', $telefone->id)
                        ->update([
                            'id_plano' => $plano->id,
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
}