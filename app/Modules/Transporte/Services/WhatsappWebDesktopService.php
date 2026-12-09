<?php

namespace App\Modules\Transporte\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class WhatsappWebDesktopService
{
    public function enviarImagem(string $telefone, string $caminhoImagem, string $legenda): void
    {
        if (!preg_match('/^\d{12,13}$/', $telefone)) {
            throw new RuntimeException('Informe um telefone válido com DDD.');
        }
        if (!is_file($caminhoImagem)) {
            throw new RuntimeException('A imagem do material comercial não foi encontrada.');
        }

        $legendaArquivo = storage_path('app/whatsapp-legenda-' . uniqid('', true) . '.txt');
        file_put_contents($legendaArquivo, mb_substr($legenda, 0, 1000));

        try {
            $resultado = Process::timeout(90)->run([
                'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe',
                '-STA',
                '-NoProfile',
                '-ExecutionPolicy',
                'Bypass',
                '-File',
                base_path('app/Scripts/enviar-whatsapp-web.ps1'),
                '-Telefone',
                $telefone,
                '-Imagem',
                $caminhoImagem,
                '-LegendaArquivo',
                $legendaArquivo,
            ]);
        } finally {
            if (is_file($legendaArquivo)) {
                @unlink($legendaArquivo);
            }
        }

        if ($resultado->exitCode() !== 0) {
            $codigo = strtoupper(trim($resultado->errorOutput() . "\n" . $resultado->output()));
            throw new RuntimeException($this->mensagem($codigo));
        }
    }

    private function mensagem(string $codigo): string
    {
        if (str_contains($codigo, 'NO_WINDOW')) {
            return 'Abra o WhatsApp Web neste computador e tente de novo.';
        }
        if (str_contains($codigo, 'NO_IMAGE')) {
            return 'A imagem do material comercial não foi encontrada.';
        }
        if (str_contains($codigo, 'NO_CHAT')) {
            return 'A conversa desse número não abriu no WhatsApp.';
        }

        return 'Não foi possível enviar a imagem pelo WhatsApp.';
    }
}
