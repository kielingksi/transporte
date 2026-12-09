<?php

namespace App\Modules\Site\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Site\Models\SiteEmailConta;
use App\Modules\Site\Services\CaixaEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SiteEmailController extends Controller
{
    public function __construct(private CaixaEmail $caixa)
    {
    }

    public function dadosPainel(Request $request): array
    {
        $aba = (string) $request->query('caixa', '');
        if (! in_array($aba, ['entrada', 'saida'], true)) {
            $candidata = (string) $request->query('aba', 'entrada');
            $aba = in_array($candidata, ['entrada', 'saida'], true) ? $candidata : 'entrada';
        }
        $conta = SiteEmailConta::query()->first();

        return [
            'aba' => $aba,
            'conta' => $conta ? [
                'nome' => (string) $conta->nome,
                'email' => (string) $conta->email,
                'usuario' => (string) $conta->usuario,
                'senha' => $this->caixa->senha($conta),
                'tem_senha' => trim((string) $conta->senha) !== '',
                'imap_servidor' => (string) $conta->imap_servidor,
                'imap_porta' => (int) $conta->imap_porta,
                'imap_seguranca' => (string) $conta->imap_seguranca,
                'smtp_servidor' => (string) $conta->smtp_servidor,
                'smtp_porta' => (int) $conta->smtp_porta,
                'smtp_seguranca' => (string) $conta->smtp_seguranca,
            ] : null,
        ];
    }

    public function painel(Request $request): View
    {
        return view('site.email', $this->dadosPainel($request));
    }

    public function salvar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'nome' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'usuario' => ['nullable', 'string', 'max:190'],
            'senha' => ['nullable', 'string', 'max:255'],
            'imap_servidor' => ['required', 'string', 'max:190'],
            'imap_porta' => ['required', 'integer', 'min:1', 'max:65535'],
            'imap_seguranca' => ['required', 'in:ssl,tls,nenhuma'],
            'smtp_servidor' => ['required', 'string', 'max:190'],
            'smtp_porta' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_seguranca' => ['required', 'in:ssl,tls,nenhuma'],
        ], [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'imap_servidor.required' => 'Informe o servidor de entrada.',
            'smtp_servidor.required' => 'Informe o servidor de saída.',
        ]);

        $conta = SiteEmailConta::query()->first() ?? new SiteEmailConta();
        $senha = trim((string) ($dados['senha'] ?? ''));
        if ($senha === '' && trim((string) $conta->senha) === '') {
            return response()->json(['message' => 'Informe a senha do e-mail.'], 422);
        }

        $conta->fill([
            'nome' => trim((string) ($dados['nome'] ?? '')) ?: null,
            'email' => trim($dados['email']),
            'usuario' => trim((string) ($dados['usuario'] ?? '')) ?: null,
            'imap_servidor' => trim($dados['imap_servidor']),
            'imap_porta' => (int) $dados['imap_porta'],
            'imap_seguranca' => $dados['imap_seguranca'],
            'smtp_servidor' => trim($dados['smtp_servidor']),
            'smtp_porta' => (int) $dados['smtp_porta'],
            'smtp_seguranca' => $dados['smtp_seguranca'],
        ]);
        if ($senha !== '') {
            $conta->senha = $this->caixa->guardarSenha($senha);
        }
        $conta->save();

        return response()->json(['message' => 'Dados do e-mail salvos.']);
    }

    public function entrada(): JsonResponse
    {
        return $this->lista('entrada');
    }

    public function saida(): JsonResponse
    {
        return $this->lista('saida');
    }

    public function mensagem(Request $request): JsonResponse
    {
        $conta = $this->conta();
        if (! $conta) {
            return response()->json(['message' => 'Cadastre os dados do e-mail para consultar a caixa.'], 422);
        }
        $pasta = $request->query('pasta') === 'saida' ? 'saida' : 'entrada';
        $resultado = $this->caixa->ler($conta, $pasta, (string) $request->query('numero', ''));

        return response()->json([
            'message' => $resultado['message'],
            'mensagem' => $resultado['mensagem'],
        ], $resultado['ok'] ? 200 : 422);
    }

    public function enviar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'para' => ['required', 'email', 'max:190'],
            'assunto' => ['required', 'string', 'max:180'],
            'corpo' => ['required', 'string', 'max:20000'],
        ], [
            'para.required' => 'Informe o destinatário.',
            'para.email' => 'Informe um destinatário válido.',
            'assunto.required' => 'Informe o assunto.',
            'corpo.required' => 'Escreva a mensagem.',
        ]);
        $conta = $this->conta();
        if (! $conta) {
            return response()->json(['message' => 'Cadastre os dados do e-mail antes de enviar.'], 422);
        }

        try {
            $this->caixa->enviar($conta, trim($dados['para']), trim($dados['assunto']), trim($dados['corpo']));
        } catch (RuntimeException $erro) {
            return response()->json(['message' => $erro->getMessage()], 422);
        } catch (Throwable) {
            return response()->json(['message' => 'Não foi possível enviar o e-mail.'], 422);
        }

        return response()->json(['message' => 'E-mail enviado.']);
    }

    private function lista(string $pasta): JsonResponse
    {
        $conta = $this->conta();
        if (! $conta) {
            return response()->json([
                'message' => 'Cadastre os dados do e-mail para consultar a caixa.',
                'mensagens' => [],
            ], 422);
        }
        $resultado = $this->caixa->listar($conta, $pasta);

        return response()->json([
            'message' => $resultado['message'],
            'mensagens' => $resultado['mensagens'],
        ], $resultado['ok'] ? 200 : 422);
    }

    private function conta(): ?SiteEmailConta
    {
        return SiteEmailConta::query()->first();
    }
}
