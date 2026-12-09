<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\Telefone;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\Operadora;
use App\Modules\Administrativo\Models\Conta;
use App\Modules\Administrativo\Models\Plano;
use App\Modules\Administrativo\Models\CentroCustoTel;
use App\Modules\Administrativo\Models\TelecomTelefonesTemp;
use App\Shared\Models\Colaborador;
use App\Modules\Administrativo\Actions\TelefonesExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class TelefoneController extends Controller
{
    public function index(Request $request)
    {
        $query = Telefone::with(['empresa', 'operadora', 'conta', 'plano', 'centroCusto1', 'centroCusto2', 'centroCusto3', 'colaborador']);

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

        if ($request->filled('id_empresa')) {
            $query->where('id_empresa', $request->id_empresa);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('numero_telefone', 'like', '%' . $search . '%')
                ->orWhere('chip', 'like', '%' . $search . '%')
                ->orWhereHas('empresa', function($subQ) use ($search) {
                    $subQ->where('nome_fantasia', 'like', '%' . $search . '%');
                })
                ->orWhereHas('operadora', function($subQ) use ($search) {
                    $subQ->where('nome_operadora', 'like', '%' . $search . '%');
                });
            });
        }

        $telefones = $query->orderBy('numero_telefone')->paginate(15);

        // Dados para filtros
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();

        // Estatísticas (aplicar filtro de empresa se necessário)
        $queryStats = Telefone::query();
        if ($user && $user instanceof \App\Shared\Models\Colaborador) {
            // Master e Parceiro: sem filtro (veem todas)
            // Empresa e Admin: filtrar pela empresa do usuário
            if (in_array($user->perfil, ['empresa', 'admin']) && $user->id_empresa) {
                $queryStats->where('id_empresa', $user->id_empresa);
            }
        }
        $totalTelefones = $queryStats->count();
        $ativosCount = (clone $queryStats)->where('status', true)->count();
        $inativosCount = (clone $queryStats)->where('status', false)->count();

        return view('telecom.telefones.index', compact(
            'telefones',
            'empresas',
            'totalTelefones',
            'ativosCount',
            'inativosCount'
        ));
    }

    public function create()
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)->orderBy('nome_conta')->get();
        $planos = Plano::where('status', true)->orderBy('nome_plano')->get();
        $centrosCusto = CentroCustoTel::where('status', true)->orderBy('nome_cc')->get();
        
        return view('telecom.telefones.create', compact('empresas', 'operadoras', 'contas', 'planos', 'centrosCusto'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), Telefone::rules(), Telefone::messages());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;
        $data['status'] = $request->has('status'); // Checkbox

        Telefone::create($data);

        return redirect()->route('telecom-telefones.index')
            ->with('success', 'Telefone criado com sucesso!');
    }

    public function show(Telefone $telefone)
    {
        $telefone->load(['empresa', 'operadora', 'conta', 'plano', 'centroCusto1', 'centroCusto2']);
        return view('telecom.telefones.show', compact('telefone'));
    }

    public function edit(Telefone $telefone)
    {
        $empresas = Empresa::where('status', true)->orderBy('nome_fantasia')->get();
        $operadoras = Operadora::where('status', true)->orderBy('nome_operadora')->get();
        $contas = Conta::where('status', true)->orderBy('nome_conta')->get();
        $planos = Plano::where('status', true)->orderBy('nome_plano')->get();
        $centrosCusto = CentroCustoTel::where('status', true)->orderBy('nome_cc')->get();
        
        return view('telecom.telefones.edit', compact('telefone', 'empresas', 'operadoras', 'contas', 'planos', 'centrosCusto'));
    }

    public function update(Request $request, Telefone $telefone)
    {
        $validator = Validator::make($request->all(), Telefone::rulesUpdate($telefone->id), Telefone::messages());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;
        $data['status'] = $request->has('status'); // Checkbox

        $telefone->update($data);

        return redirect()->route('telecom-telefones.index')
            ->with('success', 'Telefone atualizado com sucesso!');
    }

    public function destroy(Telefone $telefone)
    {
        $telefone->delete();

        return redirect()->route('telecom-telefones.index')
            ->with('success', 'Telefone excluído com sucesso!');
    }

    /**
     * Desvincular telefone de centro de custo (definir id_cc1, id_cc2 ou id_cc3 como null)
     */
    public function desvincularCentroCusto(Request $request, $id)
    {
        try {
            $telefone = Telefone::findOrFail($id);
            $campoCC = $request->input('campo_cc', 'id_cc1'); // id_cc1, id_cc2 ou id_cc3
            
            if (!in_array($campoCC, ['id_cc1', 'id_cc2', 'id_cc3'])) {
                $campoCC = 'id_cc1';
            }
            
            $telefone->$campoCC = null;
            $telefone->save();
            
            \Log::info('Telefone desvinculado do centro de custo', [
                'telefone_id' => $telefone->id,
                'numero_telefone' => $telefone->numero_telefone,
                'campo_cc' => $campoCC
            ]);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => 'Telefone desvinculado do centro de custo com sucesso!'
                ]);
            }
            
            return redirect()->back()
                ->with('success', 'Telefone desvinculado do centro de custo com sucesso!');
                
        } catch (\Exception $e) {
            \Log::error('Erro ao desvincular telefone do centro de custo', [
                'telefone_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao desvincular telefone: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao desvincular telefone: ' . $e->getMessage());
        }
    }

    /**
     * Desvincular telefone de plano (definir id_plano como null)
     */
    public function desvincularPlano(Request $request, $id)
    {
        try {
            $telefone = Telefone::findOrFail($id);
            
            $telefone->id_plano = null;
            $telefone->save();
            
            \Log::info('Telefone desvinculado do plano', [
                'telefone_id' => $telefone->id,
                'numero_telefone' => $telefone->numero_telefone
            ]);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => 'Telefone desvinculado do plano com sucesso!'
                ]);
            }
            
            return redirect()->back()
                ->with('success', 'Telefone desvinculado do plano com sucesso!');
                
        } catch (\Exception $e) {
            \Log::error('Erro ao desvincular telefone do plano', [
                'telefone_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao desvincular telefone: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao desvincular telefone: ' . $e->getMessage());
        }
    }

    /**
     * Desvincular telefone de colaborador (definir id_colaborador como null)
     */
    public function desvincularColaborador(Request $request, $id)
    {
        try {
            $telefone = Telefone::findOrFail($id);
            
            $telefone->id_colaborador = null;
            $telefone->save();
            
            \Log::info('Telefone desvinculado do colaborador', [
                'telefone_id' => $telefone->id,
                'numero_telefone' => $telefone->numero_telefone
            ]);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => 'Telefone desvinculado do colaborador com sucesso!'
                ]);
            }
            
            return redirect()->back()
                ->with('success', 'Telefone desvinculado do colaborador com sucesso!');
                
        } catch (\Exception $e) {
            \Log::error('Erro ao desvincular telefone do colaborador', [
                'telefone_id' => $id,
                'erro' => $e->getMessage()
            ]);
            
            // Se for requisição AJAX, retornar JSON
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao desvincular telefone: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Erro ao desvincular telefone: ' . $e->getMessage());
        }
    }

    public function export()
    {
        try {
            $filename = 'modelo_vinculacao_telefones_' . date('Y-m-d_H-i-s') . '.xlsx';
            
            return Excel::download(new TelefonesExport, $filename);
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erro ao exportar telefones: ' . $e->getMessage());
        }
    }

    // Atualização em lote de telefones
    public function updateBatch(Request $request)
    {
        try {
            $telefones = $request->input('telefones', []);

            if (empty($telefones)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum telefone fornecido para atualização.'
                ], 400);
            }

            $atualizados = 0;
            $erros = [];

            foreach ($telefones as $dados) {
                try {
                    $telefone = Telefone::find($dados['id']);

                    if (!$telefone) {
                        $erros[] = "Telefone ID {$dados['id']} não encontrado.";
                        continue;
                    }

                    // Atualizar apenas campos fornecidos
                    if (isset($dados['id_colaborador'])) {
                        // Se o valor for 0 ou vazio, salvar como null (devido às foreign keys)
                        if ($dados['id_colaborador'] === 0 || $dados['id_colaborador'] === '0' || $dados['id_colaborador'] === '') {
                            $telefone->id_colaborador = null;
                        } else {
                            $telefone->id_colaborador = $dados['id_colaborador'];
                        }
                    }
                    if (isset($dados['id_plano'])) {
                        // Se o valor for 0 ou vazio, salvar como null (devido às foreign keys)
                        if ($dados['id_plano'] === 0 || $dados['id_plano'] === '0' || $dados['id_plano'] === '') {
                            $telefone->id_plano = null;
                        } else {
                            $telefone->id_plano = $dados['id_plano'];
                        }
                    }
                    if (isset($dados['id_cc1'])) {
                        // Se o valor for 0 ou vazio, salvar como null (devido às foreign keys)
                        if ($dados['id_cc1'] === 0 || $dados['id_cc1'] === '0' || $dados['id_cc1'] === '') {
                            $telefone->id_cc1 = null;
                        } else {
                            $telefone->id_cc1 = $dados['id_cc1'];
                        }
                    }
                    if (isset($dados['id_cc2'])) {
                        // Se o valor for 0 ou vazio, salvar como null (devido às foreign keys)
                        if ($dados['id_cc2'] === 0 || $dados['id_cc2'] === '0' || $dados['id_cc2'] === '') {
                            $telefone->id_cc2 = null;
                        } else {
                            $telefone->id_cc2 = $dados['id_cc2'];
                        }
                    }
                    if (isset($dados['id_cc3'])) {
                        // Se o valor for 0 ou vazio, salvar como null (devido às foreign keys)
                        if ($dados['id_cc3'] === 0 || $dados['id_cc3'] === '0' || $dados['id_cc3'] === '') {
                            $telefone->id_cc3 = null;
                        } else {
                            $telefone->id_cc3 = $dados['id_cc3'];
                        }
                    }
                    if (isset($dados['status'])) {
                        $telefone->status = (bool) $dados['status'];
                    }

                    $telefone->save();
                    $atualizados++;

                } catch (\Exception $e) {
                    $erros[] = "Erro ao atualizar telefone ID {$dados['id']}: " . $e->getMessage();
                }
            }

            $response = [
                'success' => true,
                'message' => "{$atualizados} telefone(s) atualizado(s) com sucesso."
            ];

            if (!empty($erros)) {
                $response['warnings'] = $erros;
                $response['message'] .= " Alguns erros ocorreram: " . count($erros) . " erro(s).";
            }

            return response()->json($response);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTableData(Request $request)
    {
        try {
            // Cache para planos e centros de custo por nível
            $planos = cache()->remember('planos_ativos', 300, function() {
                return \App\Modules\Administrativo\Models\Plano::where('status', true)
                    ->select('id', 'nome_plano', 'valor')
                    ->orderBy('nome_plano')
                    ->get();
            });

            // Carregar centros de custo por nível (C1=1, C2=2, C3=3)
            $centrosCustoCC1 = cache()->remember('centros_custo_cc1', 300, function() {
                return \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
                    ->whereHas('categoria', function($query) {
                        $query->where('nivel_cc', 1); // C1 = nivel_cc = 1
                    })
                    ->select('id', 'nome_cc')
                    ->orderBy('nome_cc')
                    ->get();
            });

            $centrosCustoCC2 = cache()->remember('centros_custo_cc2', 300, function() {
                return \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
                    ->whereHas('categoria', function($query) {
                        $query->where('nivel_cc', 2); // C2 = nivel_cc = 2
                    })
                    ->select('id', 'nome_cc')
                    ->orderBy('nome_cc')
                    ->get();
            });

            $centrosCustoCC3 = cache()->remember('centros_custo_cc3', 300, function() {
                return \App\Modules\Administrativo\Models\CentroCustoTel::where('status', true)
                    ->whereHas('categoria', function($query) {
                        $query->where('nivel_cc', 3); // C3 = nivel_cc = 3
                    })
                    ->select('id', 'nome_cc')
                    ->orderBy('nome_cc')
                    ->get();
            });

            // Log para debug dos centros de custo por nível
            \Log::info('Centros de custo carregados por nível:', [
                'CC1 (nivel_cc=1)' => $centrosCustoCC1->count(),
                'CC2 (nivel_cc=2)' => $centrosCustoCC2->count(),
                'CC3 (nivel_cc=3)' => $centrosCustoCC3->count()
            ]);

            // Parâmetros de paginação e filtros
            $page = $request->input('page', 1);
            $perPage = $request->input('per_page', 50);
            $offset = ($page - 1) * $perPage;
            
            // Parâmetros de filtro
            $filtroNome = $request->input('filtro_nome', '');
            $filtroTelefone = $request->input('filtro_telefone', '');
            $filtroPlano = $request->input('filtro_plano', '');
            
            // Log dos filtros recebidos
            \Log::info('Filtros recebidos:', [
                'nome' => $filtroNome,
                'telefone' => $filtroTelefone,
                'plano' => $filtroPlano
            ]);
            
            // Construir query base
            $query = Telefone::select('id', 'numero_telefone', 'id_empresa', 'id_plano', 'id_cc1', 'id_cc2', 'id_cc3', 'id_colaborador', 'status')
                ->with([
                    'empresa:id,nome_fantasia',
                    'plano:id,nome_plano,valor',
                    'centroCusto1:id,nome_cc',
                    'centroCusto2:id,nome_cc', 
                    'centroCusto3:id,nome_cc',
                    'colaborador:id,nome_colaborador'
                ]);
            
            // Aplicar filtros se fornecidos
            if (!empty($filtroNome)) {
                $query->whereHas('colaborador', function($q) use ($filtroNome) {
                    $q->where('nome_colaborador', 'like', '%' . $filtroNome . '%');
                });
            }
            
            if (!empty($filtroTelefone)) {
                $query->where('numero_telefone', 'like', '%' . $filtroTelefone . '%');
            }
            
            if (!empty($filtroPlano)) {
                $query->whereHas('plano', function($q) use ($filtroPlano) {
                    $q->where('nome_plano', 'like', '%' . $filtroPlano . '%');
                });
            }
            
            // Executar consulta com paginação
            $telefones = $query->orderBy('id')
                ->offset($offset)
                ->limit($perPage)
                ->get();
            
            // Contar total de registros para paginação (com filtros aplicados)
            $totalRegistros = $query->count();
            $totalPaginas = ceil($totalRegistros / $perPage);
            
            // Log dos resultados
            \Log::info('Resultados da consulta:', [
                'total_registros' => $totalRegistros,
                'registros_pagina' => $telefones->count(),
                'total_paginas' => $totalPaginas
            ]);

            // Buscar todos os colaboradores de uma vez, agrupados por empresa
            $colaboradoresPorEmpresa = \App\Shared\Models\Colaborador::where('status', true)
                ->select('id', 'nome_colaborador', 'id_empresa')
                ->orderBy('nome_colaborador')
                ->get()
                ->groupBy('id_empresa');

            // Construir HTML de forma otimizada usando arrays
            $htmlRows = [];
            
            // Pré-construir opções dos selects para evitar repetição
            $opcoesCC1 = '<option value="">Selecione CC1...</option>';
            foreach ($centrosCustoCC1 as $cc) {
                $opcoesCC1 .= '<option value="' . $cc->id . '">' . htmlspecialchars($cc->nome_cc) . '</option>';
            }
            
            $opcoesCC2 = '<option value="">Selecione CC2...</option>';
            foreach ($centrosCustoCC2 as $cc) {
                $opcoesCC2 .= '<option value="' . $cc->id . '">' . htmlspecialchars($cc->nome_cc) . '</option>';
            }
            
            $opcoesCC3 = '<option value="">Selecione CC3...</option>';
            foreach ($centrosCustoCC3 as $cc) {
                $opcoesCC3 .= '<option value="' . $cc->id . '">' . htmlspecialchars($cc->nome_cc) . '</option>';
            }
            
            $opcoesPlano = '<option value="">Selecione um plano...</option>';
            foreach ($planos as $plano) {
                $valorFormatado = $plano->valor ? 'R$ ' . number_format($plano->valor, 2, ',', '.') : 'R$ 0,00';
                $nomeComValor = htmlspecialchars($plano->nome_plano) . '=' . $valorFormatado;
                $opcoesPlano .= '<option value="' . $plano->id . '">' . $nomeComValor . '</option>';
            }
            
            
            foreach ($telefones as $telefone) {
                // Obter colaboradores da empresa do telefone (já carregados)
                $colaboradoresEmpresa = $colaboradoresPorEmpresa->get($telefone->id_empresa, collect());
                
                // Construir opções de colaboradores
                $opcoesColaborador = '<option value="">Selecione um colaborador...</option>';
                if ($colaboradoresEmpresa->count() > 0) {
                    foreach ($colaboradoresEmpresa as $colaborador) {
                        $selected = $telefone->id_colaborador == $colaborador->id ? 'selected' : '';
                        $opcoesColaborador .= '<option value="' . $colaborador->id . '" ' . $selected . '>' . htmlspecialchars($colaborador->nome_colaborador) . '</option>';
                    }
                } else {
                    $opcoesColaborador .= '<option value="" disabled>Nenhum colaborador cadastrado para esta empresa</option>';
                }
                
                // Construir selects com valores selecionados
                $cc1Selected = $telefone->id_cc1 ? 'selected' : '';
                $cc2Selected = $telefone->id_cc2 ? 'selected' : '';
                $cc3Selected = $telefone->id_cc3 ? 'selected' : '';
                $planoSelected = $telefone->id_plano ? 'selected' : '';
                $statusSelected = $telefone->status ? 'selected' : '';
                
                $htmlRows[] = sprintf(
                    '<tr class="linha-telefone" data-telefone-id="%d">
                        <td class="py-2 px-2 text-center align-top">
                            <input type="checkbox" class="checkbox-telefone" value="%d" style="display: none;">
                        </td>
                        <td class="py-2 px-2">
                            <div class="linha-telefone-info">
                                <span class="numero-telefone">%s</span>
                                <select name="id_colaborador" class="form-control form-control-sm" disabled data-empresa-id="%d">
                                    %s
                                </select>
                                <select name="id_plano" class="form-control form-control-sm" disabled>
                                    %s
                                </select>
                            </div>
                            <div class="linha-cc">
                                <div class="campo-cc">
                                    <span class="rotulo-cc">CC1</span>
                                    <select name="id_cc1" class="form-control form-control-sm col-cc" disabled>
                                        %s
                                    </select>
                                </div>
                                <div class="campo-cc">
                                    <span class="rotulo-cc">CC2</span>
                                    <select name="id_cc2" class="form-control form-control-sm col-cc" disabled>
                                        %s
                                    </select>
                                </div>
                                <div class="campo-cc">
                                    <span class="rotulo-cc">CC3</span>
                                    <select name="id_cc3" class="form-control form-control-sm col-cc" disabled>
                                        %s
                                    </select>
                                </div>
                            </div>
                        </td>
                    </tr>',
                    $telefone->id,
                    $telefone->id,
                    htmlspecialchars($telefone->numero_telefone),
                    $telefone->id_empresa,
                    $opcoesColaborador,
                    str_replace('value="' . $telefone->id_plano . '"', 'value="' . $telefone->id_plano . '" selected', $opcoesPlano),
                    str_replace('value="' . $telefone->id_cc1 . '"', 'value="' . $telefone->id_cc1 . '" selected', $opcoesCC1),
                    str_replace('value="' . $telefone->id_cc2 . '"', 'value="' . $telefone->id_cc2 . '" selected', $opcoesCC2),
                    str_replace('value="' . $telefone->id_cc3 . '"', 'value="' . $telefone->id_cc3 . '" selected', $opcoesCC3)
                );
            }
            
            $html = implode('', $htmlRows);

            // Retornar HTML com informações de paginação
            return response()->json([
                'html' => $html,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalRegistros,
                    'total_pages' => $totalPaginas,
                    'has_next' => $page < $totalPaginas,
                    'has_prev' => $page > 1
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao carregar telefones: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'html' => '<tr><td colspan="2" class="text-center text-danger">Erro ao carregar telefones: ' . $e->getMessage() . '</td></tr>',
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                    'total_pages' => 0,
                    'has_next' => false,
                    'has_prev' => false
                ],
                'error' => true,
                'message' => 'Erro ao carregar telefones: ' . $e->getMessage()
            ], 500);
        }
    }

    // API para obter telefones ativos
    public function getAtivos()
    {
        $telefones = Telefone::where('status', true)
            ->orderBy('numero_telefone')
            ->get()
            ->map(function($telefone) {
                return [
                    'id' => $telefone->id,
                    'numero_telefone' => $telefone->numero_telefone
                ];
            });

        return response()->json($telefones);
    }

    // Importar dados para tabela temporária e processar colaboradores
    public function vincularColaboradores(Request $request)
    {
        try {
            // Validar arquivo
            $validator = Validator::make($request->all(), [
                'arquivo_vinculacao' => 'required|file|mimes:txt,xlsx|max:5120'
            ], [
                'arquivo_vinculacao.required' => 'Por favor, selecione um arquivo.',
                'arquivo_vinculacao.file' => 'O arquivo deve ser válido.',
                'arquivo_vinculacao.mimes' => 'O arquivo deve ser do tipo TXT ou Excel (.xlsx).',
                'arquivo_vinculacao.max' => 'O arquivo deve ter no máximo 5MB.'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first('arquivo_vinculacao')
                ], 400);
            }

            $arquivo = $request->file('arquivo_vinculacao');
            $extensao = strtolower($arquivo->getClientOriginalExtension());

            // Processar arquivo baseado na extensão
            if ($extensao === 'xlsx') {
                $linhas = $this->processarArquivoExcel($arquivo);
            } else {
                $linhas = $this->processarArquivoTxt($arquivo);
            }
            $dadosTemp = [];
            $erros = [];
            $sucessos = 0;

            // 1. Limpar tabela temporária
            TelecomTelefonesTemp::truncate();

            // 2. Processar arquivo e inserir na tabela temporária
            foreach ($linhas as $numeroLinha => $linha) {
                $linha = trim($linha);
                
                if (empty($linha)) {
                    continue;
                }

                if (strpos($linha, ';') === false) {
                    $erros[] = "Linha " . ($numeroLinha + 1) . ": Formato inválido (deve conter Empresa;CC1;CC2;CC3;Operadora;Telefone;Nome;Plano;Valor)";
                    continue;
                }

                $partes = explode(';', $linha);
                if (count($partes) < 9) {
                    $erros[] = "Linha " . ($numeroLinha + 1) . ": Formato inválido (deve conter Empresa;CC1;CC2;CC3;Operadora;Telefone;Nome;Plano;Valor)";
                    continue;
                }

                $empresa = trim($partes[0]);
                $cc1 = trim($partes[1]);
                $cc2 = trim($partes[2]);
                $cc3 = trim($partes[3]);
                $operadora = trim($partes[4]);
                $telefone = trim($partes[5]);
                $nome = trim($partes[6]);
                $plano = trim($partes[7]);
                $valor = trim($partes[8]);

                if (empty($nome) || empty($telefone)) {
                    $erros[] = "Linha " . ($numeroLinha + 1) . ": Nome e telefone são obrigatórios";
                    continue;
                }

                // Limpar número do telefone
                $telefoneLimpo = preg_replace('/[^0-9]/', '', $telefone);

                if (strlen($telefoneLimpo) < 10) {
                    $erros[] = "Linha " . ($numeroLinha + 1) . ": Telefone inválido (muito curto)";
                    continue;
                }
                
                // Validar valor numérico
                $valorDecimal = null;
                if (!empty($valor)) {
                    if (!is_numeric(str_replace(',', '.', $valor))) {
                        $erros[] = "Linha " . ($numeroLinha + 1) . ": Valor deve ser numérico";
                        continue;
                    }
                    $valorDecimal = (float) str_replace(',', '.', $valor);
                }

                $dadosTemp[] = [
                    'empresa' => $empresa,
                    'cc1' => $cc1,
                    'cc2' => $cc2,
                    'cc3' => $cc3,
                    'operadora' => $operadora,
                    'telefone' => $telefoneLimpo,
                    'nome' => $nome,
                    'plano' => $plano,
                    'valor' => $valorDecimal,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
                $sucessos++;
            }

            if (empty($dadosTemp)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum dado válido encontrado no arquivo.'
                ], 400);
            }

            // Inserir dados na tabela temporária
            TelecomTelefonesTemp::insert($dadosTemp);

            // 3. Verificar nomes existentes e atualizar com IDs
            $registrosTemp = TelecomTelefonesTemp::all();
            $nomesNaoEncontrados = [];
            $colaboradoresEncontrados = 0;
            $detalhesProcessamento = [];

            foreach ($registrosTemp as $registro) {
                $colaborador = Colaborador::where('nome_colaborador', 'like', '%' . $registro->nome . '%')
                    ->where('status', true)
                    ->first();

                if ($colaborador) {
                    // Atualizar registro temporário com ID do colaborador
                    $nomeOriginal = $registro->nome;
                    $registro->nome = $colaborador->id;
                    $registro->save();
                    $colaboradoresEncontrados++;
                    
                    $detalhesProcessamento[] = [
                        'tipo' => 'success',
                        'mensagem' => "Colaborador encontrado: '{$nomeOriginal}' → ID {$colaborador->id}"
                    ];
                } else {
                    $nomesNaoEncontrados[] = $registro->nome;
                    $detalhesProcessamento[] = [
                        'tipo' => 'warning',
                        'mensagem' => "Colaborador não encontrado: '{$registro->nome}'"
                    ];
                }
            }

            // 4. Inserir colaboradores não encontrados
            $colaboradoresInseridos = 0;
            foreach ($nomesNaoEncontrados as $nomeNaoEncontrado) {
                try {
                    // Buscar primeiro telefone para obter empresa
                    $registroTemp = TelecomTelefonesTemp::where('nome', $nomeNaoEncontrado)->first();
                    
                    if (!$registroTemp) {
                        $detalhesProcessamento[] = [
                            'tipo' => 'error',
                            'mensagem' => "Registro temporário não encontrado para: '{$nomeNaoEncontrado}'"
                        ];
                        continue;
                    }
                    
                    $telefoneExemplo = Telefone::where('numero_telefone', $registroTemp->telefone)->first();

                    if ($telefoneExemplo) {
                        // Verificar se já existe centro de custo para a empresa
                        $centroCusto = CentroCustoTel::where('id_empresa', $telefoneExemplo->id_empresa)
                            ->where('status', true)
                            ->first();
                        
                        // Se não encontrar centro de custo para a empresa, buscar qualquer centro de custo ativo
                        if (!$centroCusto) {
                            $centroCusto = CentroCustoTel::where('status', true)->first();
                        }
                        
                        $idCentroCusto = $centroCusto ? $centroCusto->id : null;
                        
                        if ($idCentroCusto) {
                            // Desabilitar foreign key checks temporariamente
                            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                            
                            $novoColaborador = Colaborador::create([
                                'nome_colaborador' => $nomeNaoEncontrado,
                                'id_empresa' => $telefoneExemplo->id_empresa,
                                'id_centro_custo' => $idCentroCusto,
                                'cpf' => null,
                                'status' => true,
                                'login_usuario' => Auth::user()->email
                            ]);
                            
                            // Reabilitar foreign key checks
                            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                        } else {
                            throw new \Exception("Nenhum centro de custo ativo encontrado para a empresa {$telefoneExemplo->id_empresa}");
                        }

                            // Atualizar registros temporários com o novo ID
                            TelecomTelefonesTemp::where('nome', $nomeNaoEncontrado)
                                ->update(['nome' => $novoColaborador->id]);

                            $colaboradoresInseridos++;
                            $detalhesProcessamento[] = [
                                'tipo' => 'success',
                                'mensagem' => "Novo colaborador inserido: '{$nomeNaoEncontrado}' → ID {$novoColaborador->id} (Empresa: {$telefoneExemplo->id_empresa})"
                            ];
                    } else {
                        // Se não encontrar telefone, usar empresa padrão (primeira disponível)
                        $empresaPadrao = Empresa::where('status', true)->first();
                        
                        if ($empresaPadrao) {
                            $centroCusto = CentroCustoTel::where('id_empresa', $empresaPadrao->id)
                                ->where('status', true)
                                ->first();
                            
                            // Se não encontrar centro de custo para a empresa, buscar qualquer centro de custo ativo
                            if (!$centroCusto) {
                                $centroCusto = CentroCustoTel::where('status', true)->first();
                            }
                            
                            $idCentroCusto = $centroCusto ? $centroCusto->id : null;
                            
                            if ($idCentroCusto) {
                                // Desabilitar foreign key checks temporariamente
                                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                                
                                $novoColaborador = Colaborador::create([
                                    'nome_colaborador' => $nomeNaoEncontrado,
                                    'id_empresa' => $empresaPadrao->id,
                                    'id_centro_custo' => $idCentroCusto,
                                    'cpf' => null,
                                    'status' => true,
                                    'login_usuario' => Auth::user()->email
                                ]);
                                
                                // Reabilitar foreign key checks
                                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                            } else {
                                throw new \Exception("Nenhum centro de custo ativo encontrado no sistema");
                            }

                                // Atualizar registros temporários com o novo ID
                                TelecomTelefonesTemp::where('nome', $nomeNaoEncontrado)
                                    ->update(['nome' => $novoColaborador->id]);

                                $colaboradoresInseridos++;
                                $detalhesProcessamento[] = [
                                    'tipo' => 'success',
                                    'mensagem' => "Novo colaborador inserido: '{$nomeNaoEncontrado}' → ID {$novoColaborador->id} (Empresa padrão: {$empresaPadrao->id})"
                                ];
                        } else {
                            $detalhesProcessamento[] = [
                                'tipo' => 'error',
                                'mensagem' => "Não foi possível determinar empresa para: '{$nomeNaoEncontrado}' - Nenhuma empresa ativa encontrada"
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    $erros[] = "Erro ao inserir colaborador '{$nomeNaoEncontrado}': " . $e->getMessage();
                    $detalhesProcessamento[] = [
                        'tipo' => 'error',
                        'mensagem' => "Erro ao inserir colaborador '{$nomeNaoEncontrado}': " . $e->getMessage()
                    ];
                }
            }

            // 5. Cruzar telefones e atualizar id_colaborador
            $telefonesAtualizados = 0;
            $telefonesNaoEncontrados = 0;
            $errosAtualizacao = [];
            
            $registrosTempProcessados = TelecomTelefonesTemp::whereRaw('nome REGEXP "^[0-9]+$"')->get();
            
            foreach ($registrosTempProcessados as $registroTemp) {
                try {
                    $telefone = Telefone::where('numero_telefone', $registroTemp->telefone)->first();
                    
                    if ($telefone) {
                        $telefone->id_colaborador = $registroTemp->nome; // nome já contém o ID do colaborador
                        $telefone->save();
                        $telefonesAtualizados++;
                        
                        $detalhesProcessamento[] = [
                            'tipo' => 'success',
                            'mensagem' => "Telefone {$registroTemp->telefone} vinculado ao colaborador ID {$registroTemp->nome}"
                        ];
                    } else {
                        $telefonesNaoEncontrados++;
                        $detalhesProcessamento[] = [
                            'tipo' => 'warning',
                            'mensagem' => "Telefone {$registroTemp->telefone} não encontrado na tabela telecom_telefones"
                        ];
                    }
                } catch (\Exception $e) {
                    $errosAtualizacao[] = "Erro ao atualizar telefone {$registroTemp->telefone}: " . $e->getMessage();
                    $detalhesProcessamento[] = [
                        'tipo' => 'error',
                        'mensagem' => "Erro ao atualizar telefone {$registroTemp->telefone}: " . $e->getMessage()
                    ];
                }
            }

            // 6. Verificar resultado final
            $registrosProcessados = TelecomTelefonesTemp::whereRaw('nome REGEXP "^[0-9]+$"')->count();
            $registrosComNomes = TelecomTelefonesTemp::whereRaw('nome NOT REGEXP "^[0-9]+$"')->count();

            // Preparar mensagem de resposta
            $mensagem = "Processamento concluído com sucesso! ";
            $mensagem .= "{$sucessos} registro(s) importado(s), ";
            $mensagem .= "{$colaboradoresEncontrados} colaborador(es) existente(s) encontrado(s), ";
            $mensagem .= "{$colaboradoresInseridos} colaborador(es) inserido(s), ";
            $mensagem .= "{$telefonesAtualizados} telefone(s) vinculado(s).";
            
            $totalErros = count($erros) + count($errosAtualizacao);
            if ($totalErros > 0) {
                $mensagem .= " " . $totalErros . " erro(s) ocorreram.";
            }

            $response = [
                'success' => true,
                'message' => $mensagem,
                'importados' => $sucessos,
                'colaboradores_encontrados' => $colaboradoresEncontrados,
                'colaboradores_inseridos' => $colaboradoresInseridos,
                'telefones_atualizados' => $telefonesAtualizados,
                'telefones_nao_encontrados' => $telefonesNaoEncontrados,
                'registros_processados' => $registrosProcessados,
                'registros_com_nomes' => $registrosComNomes,
                'erros' => $totalErros,
                'detalhes_erros' => array_slice(array_merge($erros, $errosAtualizacao), 0, 10),
                'detalhes_processamento' => array_slice($detalhesProcessamento, 0, 30) // Mostrar mais detalhes do processamento
            ];

            return response()->json($response);

        } catch (\Exception $e) {
            // Limpar tabela temporária em caso de erro
            try {
                TelecomTelefonesTemp::truncate();
            } catch (\Exception $e2) {
                // Ignorar erro de limpeza
            }

            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Processar arquivo TXT
     */
    private function processarArquivoTxt($arquivo)
    {
        $conteudo = file_get_contents($arquivo->getPathname());
        
        // Verificar encoding e converter se necessário
        $encoding = mb_detect_encoding($conteudo, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
        if ($encoding !== 'UTF-8') {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', $encoding);
        }

        $linhas = array_filter(array_map('trim', explode("\n", $conteudo)));
        
        // Verificar se é formato antigo (2 campos), médio (6 campos) ou novo (9 campos)
        $primeiraLinha = reset($linhas);
        $campos = explode(';', $primeiraLinha);
        
        if (count($campos) === 2) {
            // Formato antigo: Nome;Telefone - converter para novo formato
            $linhasConvertidas = [];
            foreach ($linhas as $linha) {
                $partes = explode(';', $linha, 2);
                if (count($partes) === 2) {
                    $linhasConvertidas[] = ';;;' . ';' . $partes[1] . ';' . $partes[0] . ';;'; // empresa;cc1;cc2;cc3;operadora;telefone;nome;plano;valor
                }
            }
            return $linhasConvertidas;
        } elseif (count($campos) === 6) {
            // Formato médio: Empresa;Operadora;Telefone;Nome;Plano;Valor - converter para novo formato
            $linhasConvertidas = [];
            foreach ($linhas as $linha) {
                $partes = explode(';', $linha);
                if (count($partes) === 6) {
                    $linhasConvertidas[] = $partes[0] . ';;;' . $partes[1] . ';' . $partes[2] . ';' . $partes[3] . ';' . $partes[4] . ';' . $partes[5]; // empresa;cc1;cc2;cc3;operadora;telefone;nome;plano;valor
                }
            }
            return $linhasConvertidas;
        }
        
        return $linhas;
    }

    /**
     * Processar arquivo Excel
     */
    private function processarArquivoExcel($arquivo)
    {
        try {
            $spreadsheet = IOFactory::load($arquivo->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $highestRow = $worksheet->getHighestRow();
            
            $linhas = [];
            
            // Encontrar colunas necessárias na primeira linha
            $colunas = [
                'empresa' => null,
                'cc1' => null,
                'cc2' => null,
                'cc3' => null,
                'operadora' => null,
                'telefone' => null,
                'nome' => null,
                'plano' => null,
                'valor' => null
            ];
            
            for ($col = 1; $col <= 10; $col++) { // Verificar até 10 colunas
                $cellValue = strtolower(trim($worksheet->getCellByColumnAndRow($col, 1)->getValue()));
                
                if (in_array($cellValue, ['empresa', 'company'])) {
                    $colunas['empresa'] = $col;
                } elseif (in_array($cellValue, ['cc1', 'centro_custo1', 'centro custo 1'])) {
                    $colunas['cc1'] = $col;
                } elseif (in_array($cellValue, ['cc2', 'centro_custo2', 'centro custo 2'])) {
                    $colunas['cc2'] = $col;
                } elseif (in_array($cellValue, ['cc3', 'centro_custo3', 'centro custo 3'])) {
                    $colunas['cc3'] = $col;
                } elseif (in_array($cellValue, ['operadora', 'operator', 'operador'])) {
                    $colunas['operadora'] = $col;
                } elseif (in_array($cellValue, ['telefone', 'telephone', 'numero', 'numero_telefone', 'phone'])) {
                    $colunas['telefone'] = $col;
                } elseif (in_array($cellValue, ['nome', 'colaborador', 'nome_colaborador', 'name'])) {
                    $colunas['nome'] = $col;
                } elseif (in_array($cellValue, ['plano', 'plan'])) {
                    $colunas['plano'] = $col;
                } elseif (in_array($cellValue, ['valor', 'value', 'price', 'preco'])) {
                    $colunas['valor'] = $col;
                }
            }
            
            if (!$colunas['nome'] || !$colunas['telefone']) {
                throw new \Exception('Colunas "nome" e "telefone" são obrigatórias na primeira linha do arquivo Excel.');
            }
            
            // Processar dados a partir da segunda linha (ignorar cabeçalho)
            for ($row = 2; $row <= $highestRow; $row++) {
                $empresa = $colunas['empresa'] ? trim($worksheet->getCellByColumnAndRow($colunas['empresa'], $row)->getValue()) : '';
                $cc1 = $colunas['cc1'] ? trim($worksheet->getCellByColumnAndRow($colunas['cc1'], $row)->getValue()) : '';
                $cc2 = $colunas['cc2'] ? trim($worksheet->getCellByColumnAndRow($colunas['cc2'], $row)->getValue()) : '';
                $cc3 = $colunas['cc3'] ? trim($worksheet->getCellByColumnAndRow($colunas['cc3'], $row)->getValue()) : '';
                $operadora = $colunas['operadora'] ? trim($worksheet->getCellByColumnAndRow($colunas['operadora'], $row)->getValue()) : '';
                $telefone = trim($worksheet->getCellByColumnAndRow($colunas['telefone'], $row)->getValue());
                $nome = trim($worksheet->getCellByColumnAndRow($colunas['nome'], $row)->getValue());
                $plano = $colunas['plano'] ? trim($worksheet->getCellByColumnAndRow($colunas['plano'], $row)->getValue()) : '';
                $valor = $colunas['valor'] ? trim($worksheet->getCellByColumnAndRow($colunas['valor'], $row)->getValue()) : '';
                
                if (!empty($nome) && !empty($telefone)) {
                    $linhas[] = $empresa . ';' . $cc1 . ';' . $cc2 . ';' . $cc3 . ';' . $operadora . ';' . $telefone . ';' . $nome . ';' . $plano . ';' . $valor;
                }
            }
            
            return $linhas;
            
        } catch (\Exception $e) {
            throw new \Exception('Erro ao processar arquivo Excel: ' . $e->getMessage());
        }
    }


}
