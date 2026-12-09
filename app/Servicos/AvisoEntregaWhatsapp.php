<?php

namespace App\Servicos;

use App\Enums\Perfil;
use App\Models\Protocolo;
use App\Models\User;
use App\Support\Catalogo;
use Illuminate\Support\Facades\Log;
use Throwable;

class AvisoEntregaWhatsapp
{
    public function __construct(private WhatsappServico $whatsapp) {}

    public function notificar(Protocolo $protocolo): void
    {
        if ($protocolo->status !== 'entregue') {
            return;
        }

        try {
            $protocolo->loadMissing('rota.motorista');
            $texto = $this->texto($protocolo);

            $administradores = User::query()
                ->where('empresa_id', $protocolo->empresa_id)
                ->where('perfil', Perfil::Administrador)
                ->where('ativo', true)
                ->whereNotNull('telefone')
                ->where('telefone', '!=', '')
                ->get();

            if ($administradores->isEmpty()) {
                Log::info('WhatsApp de entrega sem administrador com telefone.', [
                    'protocolo' => $protocolo->codigo,
                    'empresa_id' => $protocolo->empresa_id,
                ]);

                return;
            }

            foreach ($administradores as $administrador) {
                $this->whatsapp->enviar((string) $administrador->telefone, $texto);
            }
        } catch (Throwable $falha) {
            Log::error('Falha ao avisar o administrador no WhatsApp.', [
                'protocolo' => $protocolo->codigo,
                'erro' => $falha->getMessage(),
            ]);
        }
    }

    private function texto(Protocolo $protocolo): string
    {
        $resultado = $protocolo->ocorrencia === 'avaria'
            ? 'Entregue com avaria'
            : 'Entregue';
        $linhas = [
            'Entrega confirmada',
            'Protocolo: '.$protocolo->codigo,
            'Cliente: '.$protocolo->cliente,
            'Endereço: '.$protocolo->endereco,
            'Resultado: '.$resultado,
        ];

        $recebido = trim((string) $protocolo->recebido_por);
        if ($recebido !== '') {
            $linhas[] = 'Recebido por: '.$recebido;
        }

        $motorista = trim((string) $protocolo->rota?->motorista?->name);
        if ($motorista !== '') {
            $linhas[] = 'Motorista: '.$motorista;
        }

        if ($protocolo->entregue_em) {
            $linhas[] = 'Quando: '.$protocolo->entregue_em->timezone(config('app.timezone'))->format('d/m/Y H:i');
        }

        $observacao = trim((string) $protocolo->observacao);
        if ($observacao !== '') {
            $linhas[] = 'Observação: '.Catalogo::texto($observacao, 180);
        }

        return implode("\n", $linhas);
    }
}
