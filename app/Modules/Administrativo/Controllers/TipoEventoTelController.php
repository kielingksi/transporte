<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\TipoEventoTel;
use App\Shared\Models\Empresa;
use App\Modules\Administrativo\Models\Operadora;
use App\Modules\Administrativo\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class TipoEventoTelController extends Controller
{
    public function index(Request $request)
    {
        $query = TipoEventoTel::with(['empresa', 'operadora', 'plano']);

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

        if ($request->filled('ve')) {
            if ($request->ve === 'sim') {
                $query->where('ve', true);
            } elseif ($request->ve === 'nao') {
                $query->where('ve', false);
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
                $q->where('nome_evento', 'like', '%' . $search . '%')
                  ->orWhere('descricao_evento', 'like', '%' . $search . '%');
            });
        }

        $tipoEventos = $query->orderBy('nome_evento')->paginate(15);

        // Buscar descrições agrupadas da tabela telecom_tratar_importacao
        $descricoesAgrupadas = \DB::table('telecom_tratar_importacao')
            ->select('secao', \DB::raw('GROUP_CONCAT(DISTINCT descricao ORDER BY descricao SEPARATOR " | ") as descricoes'))
            ->whereNotNull('secao')
            ->where('secao', '!=', '')
            ->whereNotNull('descricao')
            ->where('descricao', '!=', '')
            ->groupBy('secao')
            ->pluck('descricoes', 'secao')
            ->toArray();

        // Estatísticas
        $totalTipoEventos = TipoEventoTel::count();
        $ativosCount = TipoEventoTel::where('status', true)->count();
        $inativosCount = TipoEventoTel::where('status', false)->count();
        $comVeCount = TipoEventoTel::where('ve', true)->count();
        $semVeCount = TipoEventoTel::where('ve', false)->count();

        // Para filtros
        $empresas = Empresa::orderBy('nome_fantasia')->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();

        return view('telecom.tipo-evento.index', compact(
            'tipoEventos',
            'totalTipoEventos',
            'ativosCount',
            'inativosCount',
            'comVeCount',
            'semVeCount',
            'empresas',
            'operadoras',
            'descricoesAgrupadas'
        ));
    }

    public function create()
    {
        $empresas = Empresa::orderBy('nome_fantasia')->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $planos = Plano::orderBy('nome_plano')->get();

        return view('telecom.tipo-evento.create', compact('empresas', 'operadoras', 'planos'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), TipoEventoTel::rules(), TipoEventoTel::messages());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;

        TipoEventoTel::create($data);

        return redirect()->route('telecom.tipo-eventos.index')
            ->with('success', 'Tipo de evento criado com sucesso!');
    }

    public function show(TipoEventoTel $tipoEvento)
    {
        return view('telecom.tipo-evento.show', compact('tipoEvento'));
    }

    public function edit(TipoEventoTel $tipoEvento)
    {
        $empresas = Empresa::orderBy('nome_fantasia')->get();
        $operadoras = Operadora::orderBy('nome_operadora')->get();
        $planos = Plano::orderBy('nome_plano')->get();

        return view('telecom.tipo-evento.edit', compact('tipoEvento', 'empresas', 'operadoras', 'planos'));
    }

    public function update(Request $request, TipoEventoTel $tipoEvento)
    {
        $validator = Validator::make($request->all(), TipoEventoTel::rulesUpdate($tipoEvento->id), TipoEventoTel::messages());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;
        
        $tipoEvento->update($data);

        return redirect()->route('telecom.tipo-eventos.index')
            ->with('success', 'Tipo de evento atualizado com sucesso!');
    }

    public function destroy(TipoEventoTel $tipoEvento)
    {
        $tipoEvento->delete();

        return redirect()->route('telecom.tipo-eventos.index')
            ->with('success', 'Tipo de evento excluído com sucesso!');
    }

    public function updateInline(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:telecom_tipo_eventos,id',
            'field' => 'required|in:ve,pf',
            'value' => 'nullable'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $tipoEvento = TipoEventoTel::findOrFail($request->id);
            
            if ($request->field === 've') {
                $tipoEvento->ve = $request->value;
            } elseif ($request->field === 'pf') {
                $tipoEvento->pf = $request->value ?: null;
            }
            
            $tipoEvento->save();

            $response = [
                'success' => true,
                'message' => 'Campo atualizado com sucesso!'
            ];

            // Se for PF, retornar o nome da posição fatura
            if ($request->field === 'pf' && $request->value) {
                $posicaoFatura = \App\Modules\Administrativo\Models\PosicaoFatura::find($request->value);
                if ($posicaoFatura) {
                    $response['pf_nome'] = $posicaoFatura->nome_agrupador;
                }
            }

            return response()->json($response);

        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar tipo de evento inline:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar campo: ' . $e->getMessage()
            ], 500);
        }
    }

    // API para obter tipos ativos (para uso em AJAX)
    public function getAtivos()
    {
        $tipos = TipoEventoTel::ativos()
            ->orderBy('nome_evento')
            ->pluck('nome_evento', 'id')
            ->toArray();
        
        return response()->json($tipos);
    }

    // API para obter dados via AJAX
    public function getData(Request $request)
    {
        try {
            $query = TipoEventoTel::query();

            // Filtros (só aplica se valores não estiverem vazios)
            if ($request->filled('status') && $request->status !== '') {
                if ($request->status === 'ativo') {
                    $query->where('status', true);
                } elseif ($request->status === 'inativo') {
                    $query->where('status', false);
                }
            }

            if ($request->filled('ve') && $request->ve !== '') {
                if ($request->ve === 'sim') {
                    $query->where('ve', true);
                } elseif ($request->ve === 'nao') {
                    $query->where('ve', false);
                }
            }

            if ($request->filled('empresa') && $request->empresa !== '') {
                $query->where('id_empresa', $request->empresa);
            }

            if ($request->filled('operadora') && $request->operadora !== '') {
                $query->where('id_operadora', $request->operadora);
            }

            if ($request->filled('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('nome_evento', 'like', '%' . $search . '%')
                      ->orWhere('descricao_evento', 'like', '%' . $search . '%');
                });
            }

            $tipoEventos = $query->orderBy('nome_evento')->get();
            
            \Log::info('Tipos de eventos carregados: ' . $tipoEventos->count() . ' registros');

            return response()->json([
                'success' => true,
                'data' => $tipoEventos,
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $tipoEventos->count(),
                    'total' => $tipoEventos->count(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar dados: ' . $e->getMessage()
            ], 500);
        }
    }

    // Atualização em massa de tipos de eventos
    public function bulkUpdate(Request $request)
    {
        try {
            $eventos = $request->input('eventos', []);
            $atualizados = 0;

            foreach ($eventos as $eventoData) {
                $tipoEvento = TipoEventoTel::find($eventoData['id']);
                if ($tipoEvento) {
                    $tipoEvento->update([
                        've' => $eventoData['ve'] == '1',
                        'pf' => $eventoData['pf'] == '1',
                        'login_usuario' => Auth::user()->email
                    ]);
                    $atualizados++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "{$atualizados} tipos de evento atualizados com sucesso!"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar tipos de evento: ' . $e->getMessage()
            ], 500);
        }
    }
}