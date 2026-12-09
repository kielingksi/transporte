<?php

namespace App\Http\Controllers;

use App\Exceptions\OperacaoException;
use App\Models\Pendencia;
use App\Servicos\PendenciaServico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendenciaController extends Controller
{
    public function index(): View
    {
        return view('pendencias', [
            'abertas' => Pendencia::query()
                ->with(['protocolo', 'protocoloNovo'])
                ->where('situacao', 'aberta')
                ->orderByDesc('id')
                ->get(),
            'resolvidas' => Pendencia::query()
                ->with(['protocolo', 'protocoloNovo'])
                ->where('situacao', 'resolvida')
                ->orderByDesc('resolvido_em')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function resolver(Request $request, Pendencia $pendencia, PendenciaServico $servico): RedirectResponse
    {
        $dados = $request->validate([
            'resolucao' => ['required', 'string'],
            'observacao' => ['nullable', 'string', 'max:255'],
            'endereco_novo' => ['nullable', 'string', 'max:255'],
            'retirado_por' => ['nullable', 'string', 'max:120'],
            'entregue_por' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $mensagem = $servico->resolver(
                $pendencia,
                $dados['resolucao'],
                (string) ($dados['observacao'] ?? ''),
                (string) ($dados['endereco_novo'] ?? ''),
                (string) ($dados['retirado_por'] ?? ''),
                (string) ($dados['entregue_por'] ?? ''),
            );
        } catch (OperacaoException $excecao) {
            return back()->withErrors(['pendencia' => $excecao->getMessage()]);
        }

        return redirect()->route('pendencias.index')->with('ok', $mensagem);
    }
}
