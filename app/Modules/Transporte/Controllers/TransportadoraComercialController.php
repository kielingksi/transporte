<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Services\WhatsappWebDesktopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class TransportadoraComercialController extends Controller
{
    public function enviarMaterialWhatsapp(Request $request, WhatsappWebDesktopService $whatsapp): JsonResponse
    {
        $telefone = preg_replace('/\D+/', '', (string) $request->input('telefone', '')) ?? '';
        if (substr($telefone, 0, 2) !== '55' && (strlen($telefone) === 10 || strlen($telefone) === 11)) {
            $telefone = '55' . $telefone;
        }
        if (strlen($telefone) < 12 || strlen($telefone) > 13) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um telefone válido com DDD.',
            ], 422);
        }

        $caminho = public_path('img/material-comercial-coleta.jpg');
        if (!is_file($caminho)) {
            return response()->json([
                'success' => false,
                'message' => 'A imagem do material comercial não foi encontrada.',
            ], 422);
        }

        $legenda = trim((string) $request->input('mensagem', ''));
        if ($legenda === '') {
            $legenda = 'Material comercial de coleta — KSI Transportes';
        }

        try {
            $whatsapp->enviarImagem($telefone, $caminho, mb_substr($legenda, 0, 1000));
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'configurado' => true,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'configurado' => true,
            'message' => 'Envio realizado com sucesso!',
        ]);
    }

    public function statusMaterialWhatsapp(Request $request): JsonResponse
    {
        $id = (string) $request->query('id', '');
        if (!preg_match('/^[A-Za-z0-9]{8,40}$/', $id)) {
            return response()->json([
                'success' => false,
                'pending' => false,
                'message' => 'Envio inválido.',
            ], 422);
        }

        $arquivo = storage_path('app/whatsapp-envios/' . $id . '.json');
        if (!is_file($arquivo)) {
            return response()->json([
                'success' => false,
                'pending' => true,
            ]);
        }

        $dados = json_decode((string) file_get_contents($arquivo), true);
        @unlink($arquivo);
        if (!is_array($dados)) {
            return response()->json([
                'success' => false,
                'pending' => false,
                'message' => 'Não foi possível enviar a imagem pelo WhatsApp.',
            ], 422);
        }

        $ok = !empty($dados['success']);

        return response()->json([
            'success' => $ok,
            'pending' => false,
            'message' => $ok
                ? 'Envio realizado com sucesso!'
                : (string) ($dados['message'] ?? 'Não foi possível enviar a imagem pelo WhatsApp.'),
        ], $ok ? 200 : 422);
    }

    public function salvarMaterialImagem(Request $request): JsonResponse
    {
        $arquivo = $request->file('imagem');
        if (!$arquivo || !$arquivo->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Envie a imagem do folder em JPG.',
            ], 422);
        }

        $mime = (string) $arquivo->getMimeType();
        if (!in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'A imagem precisa estar em JPG.',
            ], 422);
        }

        if ($arquivo->getSize() > 8 * 1024 * 1024) {
            return response()->json([
                'success' => false,
                'message' => 'A imagem passou de 8 MB.',
            ], 422);
        }

        $qual = in_array($request->input('destino'), ['folder', 'cracha', 'cartao', 'uniforme', 'bone', 'calca', 'jaqueta', 'jaleco', 'veiculo'], true)
            ? (string) $request->input('destino')
            : 'folder';
        $copia = (string) $request->input('copia', 'base');
        if (!preg_match('/^(base|c\d{8,16})$/', $copia)) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível identificar a cópia.',
            ], 422);
        }
        $nome = $this->nomeArquivoMaterial($qual, $copia);
        $destino = public_path('img/' . $nome);
        $conteudo = file_get_contents($arquivo->getRealPath());
        if ($conteudo === false || strlen($conteudo) < 100) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível ler a imagem enviada.',
            ], 422);
        }

        if (file_put_contents($destino, $conteudo) === false) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível gravar a imagem do material comercial.',
            ], 500);
        }

        $versoUrl = null;
        $lateralUrl = null;
        if ($qual === 'cartao' || $qual === 'uniforme' || $qual === 'jaqueta' || $qual === 'jaleco' || $qual === 'veiculo') {
            $arquivoVerso = $request->file('verso');
            $nomeVerso = $this->nomeVersoMaterial($qual, $copia);
            $destinoVerso = public_path('img/' . $nomeVerso);
            if ($arquivoVerso && $arquivoVerso->isValid()) {
                $mimeVerso = (string) $arquivoVerso->getMimeType();
                $conteudoVerso = file_get_contents($arquivoVerso->getRealPath());
                if (in_array($mimeVerso, ['image/jpeg', 'image/jpg'], true) && $conteudoVerso !== false && strlen($conteudoVerso) > 100) {
                    file_put_contents($destinoVerso, $conteudoVerso);
                }
            }
            if (is_file($destinoVerso)) {
                $versoUrl = asset('img/' . $nomeVerso) . '?v=' . filemtime($destinoVerso);
            }
        }

        if ($qual === 'veiculo') {
            $arquivoLateral = $request->file('lateral');
            $nomeLateral = $this->nomeLateralMaterial($copia);
            $destinoLateral = public_path('img/' . $nomeLateral);
            if ($arquivoLateral && $arquivoLateral->isValid()) {
                $mimeLateral = (string) $arquivoLateral->getMimeType();
                $conteudoLateral = file_get_contents($arquivoLateral->getRealPath());
                if (in_array($mimeLateral, ['image/jpeg', 'image/jpg'], true) && $conteudoLateral !== false && strlen($conteudoLateral) > 100) {
                    file_put_contents($destinoLateral, $conteudoLateral);
                }
            }
            if (is_file($destinoLateral)) {
                $lateralUrl = asset('img/' . $nomeLateral) . '?v=' . filemtime($destinoLateral);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Imagem do material comercial atualizada.',
            'id' => $copia,
            'destino' => $qual,
            'url' => asset('img/' . $nome) . '?v=' . filemtime($destino),
            'verso' => $versoUrl,
            'lateral' => $lateralUrl,
        ]);
    }

    public function listarMaterialImagens(): JsonResponse
    {
        return response()->json([
            'folder' => $this->listarCopiasMaterial('folder'),
            'cracha' => $this->listarCopiasMaterial('cracha'),
            'cartao' => $this->anexarVersoMaterial('cartao', $this->listarCopiasMaterial('cartao')),
            'uniforme' => $this->anexarVersoMaterial('uniforme', $this->listarCopiasMaterial('uniforme')),
            'bone' => $this->listarCopiasMaterial('bone'),
            'calca' => $this->listarCopiasMaterial('calca'),
            'jaqueta' => $this->anexarVersoMaterial('jaqueta', $this->listarCopiasMaterial('jaqueta')),
            'jaleco' => $this->anexarVersoMaterial('jaleco', $this->listarCopiasMaterial('jaleco')),
            'veiculo' => $this->anexarLateralMaterial($this->anexarVersoMaterial('veiculo', $this->listarCopiasMaterial('veiculo'))),
        ]);
    }

    public function excluirMaterialImagem(Request $request): JsonResponse
    {
        $qual = in_array($request->input('destino'), ['folder', 'cracha', 'cartao', 'uniforme', 'bone', 'calca', 'jaqueta', 'jaleco', 'veiculo'], true)
            ? (string) $request->input('destino')
            : 'folder';
        $copia = (string) $request->input('copia', '');
        if (!preg_match('/^(base|c\d{8,16})$/', $copia)) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível identificar a imagem.',
            ], 422);
        }

        $caminho = public_path('img/' . $this->nomeArquivoMaterial($qual, $copia));
        if (is_file($caminho) && !unlink($caminho)) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível remover a cópia.',
            ], 500);
        }

        if ($qual === 'cartao' || $qual === 'uniforme' || $qual === 'jaqueta' || $qual === 'jaleco' || $qual === 'veiculo') {
            $verso = public_path('img/' . $this->nomeVersoMaterial($qual, $copia));
            if (is_file($verso)) {
                unlink($verso);
            }
        }

        if ($qual === 'veiculo') {
            $lateral = public_path('img/' . $this->nomeLateralMaterial($copia));
            if (is_file($lateral)) {
                unlink($lateral);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Cópia removida.',
        ]);
    }

    private function nomeArquivoMaterial(string $tipo, string $copia): string
    {
        if ($copia === 'base') {
            if ($tipo === 'cracha') {
                return 'material-comercial-cracha.jpg';
            }
            if ($tipo === 'cartao') {
                return 'material-comercial-cartao.jpg';
            }
            if ($tipo === 'uniforme') {
                return 'material-comercial-uniforme.jpg';
            }
            if ($tipo === 'bone') {
                return 'material-comercial-uniforme-bone.jpg';
            }
            if ($tipo === 'calca') {
                return 'material-comercial-calca.jpg';
            }
            if ($tipo === 'jaqueta') {
                return 'material-comercial-jaqueta.jpg';
            }
            if ($tipo === 'jaleco') {
                return 'material-comercial-jaleco.jpg';
            }
            if ($tipo === 'veiculo') {
                return 'material-comercial-veiculo.jpg';
            }

            return 'material-comercial-coleta.jpg';
        }

        return 'material-comercial-' . $tipo . '-' . $copia . '.jpg';
    }

    private function nomeVersoMaterial(string $tipo, string $copia): string
    {
        if ($tipo === 'uniforme') {
            $prefixo = 'material-comercial-uniforme-verso';
        } elseif ($tipo === 'jaqueta') {
            $prefixo = 'material-comercial-jaqueta-verso';
        } elseif ($tipo === 'jaleco') {
            $prefixo = 'material-comercial-jaleco-verso';
        } elseif ($tipo === 'veiculo') {
            $prefixo = 'material-comercial-veiculo-verso';
        } else {
            $prefixo = 'material-comercial-cartao-verso';
        }
        if ($copia === 'base') {
            return $prefixo . '.jpg';
        }

        return $prefixo . '-' . $copia . '.jpg';
    }

    private function anexarVersoMaterial(string $tipo, array $itens): array
    {
        foreach ($itens as $indice => $item) {
            $nome = $this->nomeVersoMaterial($tipo, (string) ($item['id'] ?? 'base'));
            $caminho = public_path('img/' . $nome);
            if (is_file($caminho)) {
                $itens[$indice]['verso'] = asset('img/' . $nome) . '?v=' . filemtime($caminho);
            }
        }

        return $itens;
    }

    private function nomeLateralMaterial(string $copia): string
    {
        $prefixo = 'material-comercial-veiculo-lateral';
        if ($copia === 'base') {
            return $prefixo . '.jpg';
        }

        return $prefixo . '-' . $copia . '.jpg';
    }

    private function anexarLateralMaterial(array $itens): array
    {
        foreach ($itens as $indice => $item) {
            $nome = $this->nomeLateralMaterial((string) ($item['id'] ?? 'base'));
            $caminho = public_path('img/' . $nome);
            if (is_file($caminho)) {
                $itens[$indice]['lateral'] = asset('img/' . $nome) . '?v=' . filemtime($caminho);
            }
        }

        return $itens;
    }

    private function listarCopiasMaterial(string $tipo): array
    {
        $base = $this->nomeArquivoMaterial($tipo, 'base');
        $caminhoBase = public_path('img/' . $base);
        $itens = [];
        if (is_file($caminhoBase)) {
            $itens[] = [
                'id' => 'base',
                'url' => asset('img/' . $base) . '?v=' . filemtime($caminhoBase),
            ];
        }

        $arquivos = glob(public_path('img/material-comercial-' . $tipo . '-c*.jpg')) ?: [];
        sort($arquivos);
        foreach ($arquivos as $arquivo) {
            $nome = basename($arquivo);
            if (!preg_match('/^material-comercial-' . $tipo . '-(c\d{8,16})\.jpg$/', $nome, $encontrado)) {
                continue;
            }
            $itens[] = [
                'id' => $encontrado[1],
                'url' => asset('img/' . $nome) . '?v=' . filemtime($arquivo),
            ];
        }

        return $itens;
    }
}
