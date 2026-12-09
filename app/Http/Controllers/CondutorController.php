<?php

namespace App\Http\Controllers;

use App\Exceptions\OperacaoException;
use App\Models\PendenciaMotorista;
use App\Servicos\CondutorServico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CondutorController extends Controller
{
    public function index(CondutorServico $condutores): View
    {
        return view('condutor', [
            'motoristas' => $condutores->motoristas(),
            'alertas' => $condutores->alertas(),
            'abertas' => $condutores->listar('aberta'),
            'resolvidas' => $condutores->listar('resolvida'),
        ]);
    }

    public function store(Request $request, CondutorServico $condutores): RedirectResponse
    {
        $dados = $request->validate([
            'motorista_id' => ['required', 'integer'],
            'tipo' => ['required', 'string'],
            'descricao' => ['required', 'string', 'max:255'],
            'ocorre_em' => ['nullable', 'date'],
        ], [
            'motorista_id.required' => 'Escolha o motorista.',
            'descricao.required' => 'Descreva a multa ou a situação.',
        ]);

        try {
            $condutores->salvar(
                (int) $dados['motorista_id'],
                $dados['tipo'],
                $dados['descricao'],
                $dados['ocorre_em'] ?? null,
            );
        } catch (OperacaoException $excecao) {
            return back()->withInput()->withErrors(['condutor' => $excecao->getMessage()]);
        }

        return redirect()->route('condutor.index')->with('ok', 'Pendência do motorista registrada.');
    }

    public function resolver(Request $request, PendenciaMotorista $pendencia, CondutorServico $condutores): RedirectResponse
    {
        $dados = $request->validate([
            'resolucao' => ['required', 'string', 'max:255'],
        ], [
            'resolucao.required' => 'Descreva como a pendência do motorista foi resolvida.',
        ]);

        try {
            $condutores->resolver($pendencia, $dados['resolucao']);
        } catch (OperacaoException $excecao) {
            return back()->withErrors(['condutor' => $excecao->getMessage()]);
        }

        return redirect()->route('condutor.index')->with('ok', 'Pendência do motorista resolvida.');
    }
}
