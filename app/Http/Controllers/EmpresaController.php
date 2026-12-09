<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmpresaController extends Controller
{
    public function index(): View
    {
        return view('empresas', [
            'empresas' => Empresa::query()->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'documento' => ['nullable', 'string', 'max:20'],
            'endereco' => ['required', 'string', 'max:255'],
        ], [
            'nome.required' => 'Informe o nome da empresa.',
            'endereco.required' => 'Informe o endereço da empresa. Ele é o ponto de partida das rotas.',
        ]);

        Empresa::query()->create($dados);

        return redirect()->route('empresas.index')->with('ok', 'Empresa cadastrada.');
    }

    public function atualizar(Request $request, Empresa $empresa): RedirectResponse
    {
        $dados = $request->validate([
            'endereco' => ['required', 'string', 'max:255'],
        ], [
            'endereco.required' => 'Informe o endereço da empresa. Ele é o ponto de partida das rotas.',
        ]);
        $empresa->update($dados);

        return redirect()->route('empresas.index')->with('ok', 'Endereço da empresa atualizado.');
    }

    public function situacao(Empresa $empresa): RedirectResponse
    {
        $empresa->update(['ativa' => ! $empresa->ativa]);

        return redirect()->route('empresas.index')->with('ok', $empresa->ativa ? 'Empresa ativada.' : 'Empresa desativada.');
    }
}
