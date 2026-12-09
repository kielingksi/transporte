<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\Operadora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class OperadoraController extends Controller
{
    public function index(Request $request)
    {
        $query = Operadora::query();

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
                $q->where('nome_operadora', 'like', '%' . $search . '%');
            });
        }

        $operadoras = $query->orderBy('nome_operadora')->paginate(15);

        if ($request->ajax() || $request->wantsJson() || $request->has('format')) {
            $lista = (clone $query)->withCount('contas')->orderBy('nome_operadora')->get()->map(function ($operadora) {
                return [
                    'id' => $operadora->id,
                    'nome_operadora' => $operadora->nome_operadora,
                    'status' => (bool) $operadora->status,
                    'qtd_contas' => (int) ($operadora->contas_count ?? 0),
                    'qtd_vinculos' => (int) ($operadora->contas_count ?? 0),
                ];
            });

            return response()->json([
                'success' => true,
                'operadoras' => $lista,
                'data' => $lista,
            ]);
        }

        // Estatísticas
        $totalOperadoras = Operadora::count();
        $ativasCount = Operadora::where('status', true)->count();
        $inativasCount = Operadora::where('status', false)->count();

        return view('telecom.operadoras.index', compact(
            'operadoras',
            'totalOperadoras',
            'ativasCount',
            'inativasCount'
        ));
    }

    public function create()
    {
        return view('telecom.operadoras.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), Operadora::rules(), Operadora::messages());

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

        $operadora = Operadora::create($data);

        // Se for requisição AJAX, retornar JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Operadora criada com sucesso!',
                'operadora' => $operadora
            ]);
        }

        return redirect()->route('telecom-operadoras.index')
            ->with('success', 'Operadora criada com sucesso!');
    }

    public function show(Operadora $operadora)
    {
        return view('telecom.operadoras.show', compact('operadora'));
    }

    public function edit(Operadora $operadora)
    {
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'operadora' => $operadora,
            ]);
        }

        return view('telecom.operadoras.edit', compact('operadora'));
    }

    public function update(Request $request, Operadora $operadora)
    {
        $validator = Validator::make($request->all(), Operadora::rulesUpdate($operadora->id), Operadora::messages());

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;
        if (isset($data['status'])) {
            $data['status'] = ($data['status'] == 1 || $data['status'] === '1' || $data['status'] === true || $data['status'] === 'true');
        }

        $operadora->update($data);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Operadora atualizada com sucesso!',
                'operadora' => $operadora->fresh(),
            ]);
        }

        return redirect()->route('telecom-operadoras.index')
            ->with('success', 'Operadora atualizada com sucesso!');
    }

    public function alterarStatus(Request $request, $id)
    {
        $operadora = Operadora::findOrFail($id);
        $novoStatus = $request->has('status')
            ? ($request->input('status') == 1 || $request->input('status') === '1' || $request->boolean('status'))
            : !$operadora->status;
        $operadora->status = $novoStatus;
        $operadora->save();

        return response()->json([
            'success' => true,
            'status' => (bool) $operadora->status,
            'message' => $novoStatus ? 'Operadora ativada com sucesso!' : 'Operadora desativada com sucesso!'
        ]);
    }

    public function destroy(Request $request, Operadora $operadora)
    {
        $qtdContas = $operadora->contas()->count();
        if ($qtdContas > 0) {
            $mensagem = 'Não é possível excluir a operadora "' . $operadora->nome_operadora . '". Existem ' . $qtdContas . ' conta(s) vinculada(s).';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $mensagem], 422);
            }
            return redirect()->route('telecom-operadoras.index')->with('error', $mensagem);
        }

        $operadora->delete();

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => true, 'message' => 'Operadora excluída com sucesso!']);
        }

        return redirect()->route('telecom-operadoras.index')
            ->with('success', 'Operadora excluída com sucesso!');
    }

    public function export()
    {
        $operadoras = Operadora::orderBy('nome_operadora')->get();

        $filename = 'operadoras_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($operadoras) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Nome da Operadora', 'Status', 'Login Usuário', 'Data Criação']);
            
            // Dados
            foreach ($operadoras as $operadora) {
                fputcsv($file, [
                    $operadora->id,
                    $operadora->nome_operadora,
                    $operadora->status ? 'Ativo' : 'Inativo',
                    $operadora->login_usuario,
                    $operadora->created_at->format('d/m/Y H:i:s')
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter operadoras ativas
    public function getAtivos()
    {
        $operadoras = Operadora::where('status', true)
            ->orderBy('nome_operadora')
            ->select('id', 'nome_operadora')
            ->get();

        return response()->json($operadoras);
    }
}