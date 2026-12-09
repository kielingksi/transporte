<?php

namespace App\Modules\Transporte\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsappDocumentoService
{
    public function configurado(): bool
    {
        return $this->evolutionConfigurado() || $this->metaConfigurado();
    }

    public function enviarPdf(string $telefone, string $caminhoArquivo, string $nomeArquivo, string $legenda = ''): void
    {
        $this->enviarMidia($telefone, $caminhoArquivo, $nomeArquivo, $legenda, 'application/pdf', 'document', 'Arquivo PDF não encontrado para envio.');
    }

    public function enviarImagem(string $telefone, string $caminhoArquivo, string $nomeArquivo, string $legenda = ''): void
    {
        $this->enviarMidia($telefone, $caminhoArquivo, $nomeArquivo, $legenda, 'image/jpeg', 'image', 'Imagem não encontrada para envio.');
    }

    private function enviarMidia(string $telefone, string $caminhoArquivo, string $nomeArquivo, string $legenda, string $mime, string $tipo, string $mensagemAusente): void
    {
        if (!is_file($caminhoArquivo)) {
            throw new RuntimeException($mensagemAusente);
        }

        if ($this->evolutionConfigurado()) {
            $this->enviarEvolution($telefone, $caminhoArquivo, $nomeArquivo, $legenda, $mime, $tipo);
            return;
        }

        if ($this->metaConfigurado()) {
            $this->enviarMeta($telefone, $caminhoArquivo, $nomeArquivo, $legenda, $mime, $tipo);
            return;
        }

        throw new RuntimeException('Envio de WhatsApp não configurado.');
    }

    private function evolutionConfigurado(): bool
    {
        return filled(config('services.whatsapp.evolution_url'))
            && filled(config('services.whatsapp.evolution_instance'))
            && filled(config('services.whatsapp.evolution_key'));
    }

    private function metaConfigurado(): bool
    {
        return filled(config('services.whatsapp.token'))
            && filled(config('services.whatsapp.phone_number_id'));
    }

    private function enviarEvolution(string $telefone, string $caminhoArquivo, string $nomeArquivo, string $legenda, string $mime, string $tipo): void
    {
        $base = rtrim((string) config('services.whatsapp.evolution_url'), '/');
        $instancia = trim((string) config('services.whatsapp.evolution_instance'));
        $url = $base . '/message/sendMedia/' . rawurlencode($instancia);
        $conteudo = file_get_contents($caminhoArquivo);
        if ($conteudo === false) {
            throw new RuntimeException('Não foi possível ler o arquivo para o WhatsApp.');
        }

        $resposta = Http::timeout(90)
            ->withHeaders(['apikey' => (string) config('services.whatsapp.evolution_key')])
            ->acceptJson()
            ->post($url, [
                'number' => $telefone,
                'mediatype' => $tipo,
                'mimetype' => $mime,
                'caption' => $legenda,
                'fileName' => $nomeArquivo,
                'media' => base64_encode($conteudo),
            ]);

        if ($resposta->failed()) {
            throw new RuntimeException($this->mensagemErroHttp($resposta, 'Evolution API'));
        }
    }

    private function enviarMeta(string $telefone, string $caminhoArquivo, string $nomeArquivo, string $legenda, string $mime, string $tipo): void
    {
        $versao = trim((string) config('services.whatsapp.api_version', 'v21.0')) ?: 'v21.0';
        $phoneId = trim((string) config('services.whatsapp.phone_number_id'));
        $token = (string) config('services.whatsapp.token');
        $base = 'https://graph.facebook.com/' . $versao . '/' . rawurlencode($phoneId);

        $upload = Http::timeout(90)
            ->withToken($token)
            ->attach('file', file_get_contents($caminhoArquivo), $nomeArquivo, ['Content-Type' => $mime])
            ->post($base . '/media', [
                'messaging_product' => 'whatsapp',
                'type' => $mime,
            ]);

        if ($upload->failed()) {
            throw new RuntimeException($this->mensagemErroHttp($upload, 'WhatsApp Cloud API (mídia)'));
        }

        $mediaId = (string) $upload->json('id');
        if ($mediaId === '') {
            throw new RuntimeException('A API do WhatsApp não devolveu o identificador da mídia.');
        }

        $envio = Http::timeout(90)
            ->withToken($token)
            ->acceptJson()
            ->post($base . '/messages', [
                'messaging_product' => 'whatsapp',
                'to' => $telefone,
                'type' => $tipo,
                $tipo => $tipo === 'image'
                    ? [
                        'id' => $mediaId,
                        'caption' => $legenda,
                    ]
                    : [
                        'id' => $mediaId,
                        'filename' => $nomeArquivo,
                        'caption' => $legenda,
                    ],
            ]);

        if ($envio->failed()) {
            throw new RuntimeException($this->mensagemErroHttp($envio, 'WhatsApp Cloud API (mensagem)'));
        }
    }

    private function mensagemErroHttp($resposta, string $origem): string
    {
        $corpo = $resposta->json();
        $detalhe = is_array($corpo)
            ? ($corpo['error']['message'] ?? $corpo['message'] ?? $corpo['error'] ?? null)
            : null;
        if (is_array($detalhe)) {
            $detalhe = $detalhe['message'] ?? json_encode($detalhe);
        }

        return $origem . ' recusou o envio'
            . ($detalhe ? ': ' . $detalhe : ' (HTTP ' . $resposta->status() . ').');
    }
}
