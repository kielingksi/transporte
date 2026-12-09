<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Administrativo\Models\PosicaoFatura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PosicaoFaturaController extends Controller
{
    public function index(Request $request)
    {
        $query = PosicaoFatura::query();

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
                $q->where('nome_posicao_fatura', 'like', '%' . $search . '%')
                  ->orWhere('nome_agrupador', 'like', '%' . $search . '%')
                  ->orWhere('posicao', 'like', '%' . $search . '%');
            });
        }

        $posicoesFatura = $query->orderBy('nome_agrupador')->paginate(15);

        // Estatísticas
        $totalPosicoesFatura = PosicaoFatura::count();
        $ativasCount = PosicaoFatura::where('status', true)->count();
        $inativasCount = PosicaoFatura::where('status', false)->count();

        return view('telecom.posicao-fatura.index', compact(
            'posicoesFatura',
            'totalPosicoesFatura',
            'ativasCount',
            'inativasCount'
        ));
    }

    public function create()
    {
        return view('telecom.posicao-fatura.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), PosicaoFatura::rules(), PosicaoFatura::messages());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;

        PosicaoFatura::create($data);

        return redirect()->route('telecom-posicao-fatura.index')
            ->with('success', 'Posição de Fatura criada com sucesso!');
    }

    public function show(PosicaoFatura $posicaoFatura)
    {
        return view('telecom.posicao-fatura.show', compact('posicaoFatura'));
    }

    public function edit(PosicaoFatura $posicaoFatura)
    {
        return view('telecom.posicao-fatura.edit', compact('posicaoFatura'));
    }

    public function update(Request $request, PosicaoFatura $posicaoFatura)
    {
        $validator = Validator::make($request->all(), PosicaoFatura::rulesUpdate($posicaoFatura->id), PosicaoFatura::messages());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $request->all();
        $data['login_usuario'] = Auth::user()->email;

        $posicaoFatura->update($data);

        return redirect()->route('telecom-posicao-fatura.index')
            ->with('success', 'Posição de Fatura atualizada com sucesso!');
    }

    public function destroy(PosicaoFatura $posicaoFatura)
    {
        $posicaoFatura->delete();

        return redirect()->route('telecom-posicao-fatura.index')
            ->with('success', 'Posição de Fatura excluída com sucesso!');
    }

    public function export()
    {
        $posicoesFatura = PosicaoFatura::orderBy('nome_agrupador')->get();

        $filename = 'posicoes_fatura_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($posicoesFatura) {
            $file = fopen('php://output', 'w');
            
            // Cabeçalho
            fputcsv($file, ['ID', 'Nome Posição Fatura', 'Nome Agrupador', 'Posição', 'Status', 'Login Usuário', 'Data Criação']);
            
            // Dados
            foreach ($posicoesFatura as $posicaoFatura) {
                fputcsv($file, [
                    $posicaoFatura->id,
                    $posicaoFatura->nome_posicao_fatura,
                    $posicaoFatura->nome_agrupador,
                    $posicaoFatura->posicao,
                    $posicaoFatura->status ? 'Ativo' : 'Inativo',
                    $posicaoFatura->login_usuario,
                    $posicaoFatura->created_at->format('d/m/Y H:i:s')
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // API para obter posições de fatura ativas
    public function getAtivos()
    {
        $posicoesFatura = PosicaoFatura::where('status', true)
            ->orderBy('nome_agrupador')
            ->get()
            ->map(function($posicaoFatura) {
                return [
                    'id' => $posicaoFatura->id,
                    'nome_agrupador' => $posicaoFatura->nome_agrupador . ' - ' . $posicaoFatura->posicao
                ];
            });

        return response()->json($posicoesFatura);
    }
}