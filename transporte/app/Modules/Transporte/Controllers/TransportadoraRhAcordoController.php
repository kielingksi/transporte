<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Models\TransportadoraRhAcordo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TransportadoraRhAcordoController extends Controller
{
    public function listar(): JsonResponse
    {
        if (!Schema::hasTable('transportadora_rh_acordos')) {
            return response()->json(['success' => true, 'dados' => []]);
        }

        $dados = TransportadoraRhAcordo::query()
            ->orderByDesc('id')
            ->get()
            ->map(fn (TransportadoraRhAcordo $item) => $this->serializar($item))
            ->values();

        return response()->json([
            'success' => true,
            'dados' => $dados,
        ]);
    }

    public function salvar(Request $request): JsonResponse
    {
        if (!Schema::hasTable('transportadora_rh_acordos')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de acordos ainda não existe. Execute as migrations.',
            ], 422);
        }

        $dados = $request->validate([
            'reclamante_nome' => ['required', 'string', 'max:120'],
            'reclamante_cpf' => ['nullable', 'string', 'max:20'],
            'numero_processo' => ['nullable', 'string', 'max:40'],
            'dia_vencimento' => ['nullable', 'string', 'max:2'],
            'dia_prorrogacao' => ['nullable', 'string', 'max:2'],
            'dia' => ['nullable', 'string', 'max:2'],
            'mes' => ['nullable', 'string', 'max:20'],
            'ano' => ['nullable', 'string', 'max:4'],
        ], [
            'reclamante_nome.required' => 'Informe o nome do reclamante para salvar o contrato.',
        ]);

        $id = (int) $request->input('id');
        $item = $id > 0 ? TransportadoraRhAcordo::query()->find($id) : null;
        if ($id > 0 && $item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Contrato não encontrado.',
            ], 404);
        }

        if ($item === null) {
            $item = new TransportadoraRhAcordo();
        }

        $item->fill($dados);
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Contrato salvo.',
            'dados' => $this->serializar($item),
        ]);
    }

    private function serializar(TransportadoraRhAcordo $item): array
    {
        return [
            'id' => $item->id,
            'reclamante_nome' => $item->reclamante_nome,
            'reclamante_cpf' => $item->reclamante_cpf,
            'numero_processo' => $item->numero_processo,
            'dia_vencimento' => $item->dia_vencimento,
            'dia_prorrogacao' => $item->dia_prorrogacao,
            'dia' => $item->dia,
            'mes' => $item->mes,
            'ano' => $item->ano,
        ];
    }
}
