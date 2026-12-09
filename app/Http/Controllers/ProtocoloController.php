<?php

namespace App\Http\Controllers;

use App\Models\Protocolo;
use Illuminate\View\View;

class ProtocoloController extends Controller
{
    public function show(Protocolo $protocolo): View
    {
        $protocolo->load([
            'rota.motorista',
            'rota.ajudante',
            'rota.veiculo',
            'origem',
            'pendencia.protocoloNovo',
        ]);
        $irmas = Protocolo::query()
            ->where('rota_id', $protocolo->rota_id)
            ->orderBy('ordem')
            ->orderBy('id')
            ->get();

        return view('protocolos.show', [
            'protocolo' => $protocolo,
            'irmas' => $irmas,
        ]);
    }
}
