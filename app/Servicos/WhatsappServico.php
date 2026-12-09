<?php

namespace App\Servicos;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappServico
{
    public function configurado(): bool
    {
        return filled(config('services.whatsapp.token'))
            && filled(config('services.whatsapp.phone_number_id'));
    }

    public function numero(string $telefone): ?string
    {
        $digitos = preg_replace('/\D+/', '', $telefone) ?? '';

        if (str_starts_with($digitos, '55') && strlen($digitos) >= 12 && strlen($digitos) <= 13) {
            return $digitos;
        }

        if (strlen($digitos) >= 10 && strlen($digitos) <= 11) {
            return '55'.$digitos;
        }

        return null;
    }

    public function enviar(string $telefone, string $texto): bool
    {
        $destino = $this->numero($telefone);
        if ($destino === null) {
            Log::warning('WhatsApp ignorado: telefone inválido.', ['telefone' => $telefone]);

            return false;
        }

        if (! $this->configurado()) {
            Log::info('WhatsApp não enviado: token ou número da API ausente.', ['destino' => $destino]);

            return false;
        }

        $versao = (string) config('services.whatsapp.versao', 'v21.0');
        $numeroId = (string) config('services.whatsapp.phone_number_id');

        $resposta = Http::withToken((string) config('services.whatsapp.token'))
            ->acceptJson()
            ->timeout(15)
            ->post("https://graph.facebook.com/{$versao}/{$numeroId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $destino,
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => $texto,
                ],
            ]);

        if ($resposta->failed()) {
            Log::error('WhatsApp recusou o aviso de entrega.', [
                'destino' => $destino,
                'status' => $resposta->status(),
                'corpo' => $resposta->body(),
            ]);

            return false;
        }

        return true;
    }
}
