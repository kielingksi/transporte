<?php

namespace App\Http\Controllers;

use App\Exceptions\OperacaoException;
use App\Models\Protocolo;
use App\Models\Rota;
use App\Servicos\CondutorServico;
use App\Servicos\EntregaServico;
use App\Support\Catalogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LancamentoController extends Controller
{
    public function index(EntregaServico $entregas, CondutorServico $condutores): View
    {
        $motorista = auth()->user();

        return view('lancamentos', [
            'entregas' => $entregas->doMotorista($motorista),
            'atrasadas' => $entregas->pendentesForaDeHoje($motorista),
            'resumo' => $entregas->resumoDoMes($motorista),
            'alertas' => $condutores->alertas($motorista->id),
            'pendencias' => $condutores->listar('aberta', $motorista->id),
            'ocorrencias' => Catalogo::ocorrencias(),
        ]);
    }

    public function store(Request $request, EntregaServico $entregas): RedirectResponse
    {
        $dados = $request->validate([
            'protocolo_id' => ['required', 'integer'],
            'ocorrencia' => ['required', 'string'],
            'recebido_por' => ['nullable', 'string', 'max:120'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ]);

        $protocolo = Protocolo::query()->findOrFail($dados['protocolo_id']);

        try {
            $protocolo = $entregas->confirmar(
                $protocolo,
                $request->user(),
                $dados['ocorrencia'],
                (string) ($dados['recebido_por'] ?? ''),
                (string) ($dados['observacao'] ?? ''),
            );
        } catch (OperacaoException $excecao) {
            return back()->withErrors(['entrega' => $excecao->getMessage()]);
        }

        return back()->with('ok', 'Lançamento '.$protocolo->codigo.' registrado: '.$protocolo->situacao(false).'.');
    }

    public function rota(Rota $rota, EntregaServico $entregas): View
    {
        return view('lancamentos.rota', [
            'rota' => $entregas->detalheDaRota(auth()->user(), $rota),
            'ocorrencias' => Catalogo::ocorrencias(),
        ]);
    }

    public function status(EntregaServico $entregas): JsonResponse
    {
        $itens = $entregas->doMotorista(auth()->user())
            ->map->paraAcompanhamento()
            ->values();

        return response()->json(['ok' => true, 'itens' => $itens]);
    }
}
