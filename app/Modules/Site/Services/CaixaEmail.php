<?php

namespace App\Modules\Site\Services;

use App\Modules\Site\Models\SiteEmailConta;
use App\Modules\Site\Models\SiteEmailMensagem;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class CaixaEmail
{
    private int $seq = 0;

    public function senha(SiteEmailConta $conta): string
    {
        $guardada = (string) ($conta->senha ?? '');
        if ($guardada === '') {
            return '';
        }

        try {
            return Crypt::decryptString($guardada);
        } catch (Throwable) {
            return '';
        }
    }

    public function guardarSenha(string $senha): string
    {
        return Crypt::encryptString($senha);
    }

    /**
     * @return array{ok: bool, message: string, mensagens: array<int, array<string, mixed>>}
     */
    public function listar(SiteEmailConta $conta, string $pasta): array
    {
        if (trim((string) $conta->imap_servidor) === '' || trim((string) $conta->email) === '') {
            return [
                'ok' => false,
                'message' => 'Cadastre os dados do e-mail para consultar a caixa.',
                'mensagens' => [],
            ];
        }

        try {
            $socket = $this->conectar($conta);
            $this->autenticar($socket, $conta);
            $caixa = $pasta === 'saida' ? $this->pastaSaida($socket) : 'INBOX';
            $mensagens = [];
            if ($caixa !== null) {
                $this->exigirOk($socket, 'SELECT ' . $this->aspas((string) $caixa), 'Não foi possível abrir a caixa.');
                $busca = $this->comando($socket, 'SEARCH ALL');
                $ids = array_slice($this->ids($busca), -25);
                if ($ids !== []) {
                    $fetch = $this->comando($socket, 'FETCH ' . $ids[0] . ':' . $ids[array_key_last($ids)] . ' (BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE)] FLAGS)');
                    $mensagens = $this->interpretar($fetch, $pasta);
                }
            }
            $this->encerrar($socket);
            if ($pasta === 'saida') {
                $mensagens = $this->unirLocais($mensagens);
            }

            return ['ok' => true, 'message' => '', 'mensagens' => array_reverse($mensagens)];
        } catch (Throwable $erro) {
            $locais = $pasta === 'saida' ? $this->locais('saida') : [];

            return [
                'ok' => $locais !== [],
                'message' => $erro instanceof RuntimeException ? $erro->getMessage() : 'Não foi possível consultar o servidor de e-mail.',
                'mensagens' => $locais,
            ];
        }
    }

    /**
     * @return array{ok: bool, message: string, mensagem: ?array<string, mixed>}
     */
    public function ler(SiteEmailConta $conta, string $pasta, string $numero): array
    {
        if (str_starts_with($numero, 'local-')) {
            $item = SiteEmailMensagem::query()
                ->where('pasta', $pasta === 'saida' ? 'saida' : 'entrada')
                ->find((int) substr($numero, 6));
            if (! $item) {
                return ['ok' => false, 'message' => 'Mensagem não encontrada.', 'mensagem' => null];
            }

            return ['ok' => true, 'message' => '', 'mensagem' => $this->deLocal($item)];
        }

        if (! ctype_digit($numero)) {
            return ['ok' => false, 'message' => 'Mensagem não encontrada.', 'mensagem' => null];
        }

        try {
            $socket = $this->conectar($conta);
            $this->autenticar($socket, $conta);
            $caixa = $pasta === 'saida' ? $this->pastaSaida($socket) : 'INBOX';
            if ($caixa === null) {
                $this->encerrar($socket);

                return ['ok' => false, 'message' => 'A caixa de saída não foi encontrada no servidor.', 'mensagem' => null];
            }
            $this->exigirOk($socket, 'SELECT ' . $this->aspas($caixa), 'Não foi possível abrir a caixa.');
            $fetch = $this->comando($socket, 'FETCH ' . $numero . ' (BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE)] BODY.PEEK[TEXT])');
            $this->encerrar($socket);
            $lista = $this->interpretar($fetch, $pasta, true);
            $mensagem = $lista[0] ?? null;
            if (! $mensagem) {
                return ['ok' => false, 'message' => 'Mensagem não encontrada.', 'mensagem' => null];
            }

            return ['ok' => true, 'message' => '', 'mensagem' => $mensagem];
        } catch (Throwable $erro) {
            return [
                'ok' => false,
                'message' => $erro instanceof RuntimeException ? $erro->getMessage() : 'Não foi possível abrir a mensagem.',
                'mensagem' => null,
            ];
        }
    }

    public function enviar(SiteEmailConta $conta, string $para, string $assunto, string $corpo): void
    {
        $senha = $this->senha($conta);
        if ($senha === '' || trim((string) $conta->smtp_servidor) === '') {
            throw new RuntimeException('Cadastre os dados do e-mail antes de enviar.');
        }

        $criptografia = $conta->smtp_seguranca === 'nenhuma' ? null : (string) $conta->smtp_seguranca;
        config([
            'mail.mailers.conta_site' => [
                'transport' => 'smtp',
                'host' => $conta->smtp_servidor,
                'port' => (int) $conta->smtp_porta,
                'encryption' => $criptografia,
                'username' => $this->usuario($conta),
                'password' => $senha,
                'timeout' => 12,
            ],
        ]);

        $de = (string) $conta->email;
        $nome = trim((string) $conta->nome);
        Mail::mailer('conta_site')->raw($corpo, function ($mensagem) use ($de, $nome, $para, $assunto) {
            $mensagem->from($de, $nome !== '' ? $nome : $de)
                ->to($para)
                ->subject($assunto);
        });

        SiteEmailMensagem::query()->create([
            'pasta' => 'saida',
            'de' => $nome !== '' ? $nome . ' <' . $de . '>' : $de,
            'para' => $para,
            'assunto' => $assunto,
            'corpo' => $corpo,
            'data_mensagem' => now(),
        ]);
    }

    /**
     * @return resource
     */
    private function conectar(SiteEmailConta $conta)
    {
        $host = trim((string) $conta->imap_servidor);
        $porta = (int) $conta->imap_porta;
        $seguro = (string) $conta->imap_seguranca === 'ssl';
        $remoto = ($seguro ? 'ssl' : 'tcp') . '://' . $host . ':' . $porta;
        $contexto = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);
        $erro = '';
        $codigo = 0;
        $socket = @stream_socket_client($remoto, $codigo, $erro, 8, STREAM_CLIENT_CONNECT, $contexto);
        if (! is_resource($socket)) {
            throw new RuntimeException('Não foi possível conectar ao servidor de entrada.');
        }
        stream_set_timeout($socket, 8);
        $saudacao = fgets($socket, 8192);
        if ($saudacao === false || ! str_starts_with($saudacao, '*')) {
            fclose($socket);
            throw new RuntimeException('Não foi possível conectar ao servidor de entrada.');
        }
        if ((string) $conta->imap_seguranca === 'tls') {
            $this->exigirOk($socket, 'STARTTLS', 'Não foi possível proteger a conexão com o servidor de entrada.');
            if (! stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                throw new RuntimeException('Não foi possível proteger a conexão com o servidor de entrada.');
            }
        }

        return $socket;
    }

    /**
     * @param resource $socket
     */
    private function autenticar($socket, SiteEmailConta $conta): void
    {
        $senha = $this->senha($conta);
        if ($senha === '') {
            throw new RuntimeException('Cadastre a senha do e-mail.');
        }
        $resposta = $this->comando($socket, 'LOGIN ' . $this->aspas($this->usuario($conta)) . ' ' . $this->aspas($senha));
        if (! $resposta['ok']) {
            throw new RuntimeException('Usuário ou senha do e-mail não conferem.');
        }
    }

    private function usuario(SiteEmailConta $conta): string
    {
        $usuario = trim((string) $conta->usuario);

        return $usuario !== '' ? $usuario : (string) $conta->email;
    }

    /**
     * @param resource $socket
     */
    private function pastaSaida($socket): ?string
    {
        $lista = $this->comando($socket, 'LIST "" "*"');
        $candidata = null;
        foreach ($lista['linhas'] as $item) {
            $linha = $item['linha'];
            if (! str_starts_with($linha, '* LIST ')) {
                continue;
            }
            if (! preg_match('/"((?:\\\\.|[^"])*)"\s*$/u', $linha, $nome) && ! preg_match('/\s(\S+)\s*$/', $linha, $nome)) {
                continue;
            }
            $pasta = stripcslashes($nome[1]);
            if (str_contains($linha, '\\Sent')) {
                return $pasta;
            }
            $comparacao = mb_strtolower($pasta);
            foreach (['sent', 'sent items', 'enviados', 'inbox.sent', 'itens enviados'] as $conhecida) {
                if (str_contains($comparacao, $conhecida)) {
                    $candidata = $pasta;
                }
            }
        }

        return $candidata;
    }

    /**
     * @param resource $socket
     * @return array{ok: bool, linhas: array<int, array{linha: string, literal: ?string}>}
     */
    private function comando($socket, string $comando): array
    {
        $this->seq++;
        $tag = 'K' . $this->seq;
        fwrite($socket, $tag . ' ' . $comando . "\r\n");
        $linhas = [];
        $inicio = time();
        while (! feof($socket)) {
            if (time() - $inicio > 12) {
                throw new RuntimeException('O servidor de e-mail demorou para responder.');
            }
            $meta = stream_get_meta_data($socket);
            if (! empty($meta['timed_out'])) {
                throw new RuntimeException('O servidor de e-mail demorou para responder.');
            }
            $linha = fgets($socket, 8192);
            if ($linha === false) {
                break;
            }
            $literal = null;
            if (preg_match('/\{(\d+)\}\r?\n$/', $linha, $marca)) {
                $literal = $this->lerLiteral($socket, (int) $marca[1]);
            }
            $texto = rtrim($linha, "\r\n");
            $linhas[] = ['linha' => $texto, 'literal' => $literal];
            if (str_starts_with($texto, $tag . ' ')) {
                return ['ok' => str_starts_with($texto, $tag . ' OK'), 'linhas' => $linhas];
            }
            if (count($linhas) > 800) {
                break;
            }
        }

        throw new RuntimeException('O servidor de e-mail encerrou a consulta.');
    }

    /**
     * @param resource $socket
     */
    private function exigirOk($socket, string $comando, string $erro): void
    {
        $resposta = $this->comando($socket, $comando);
        if (! $resposta['ok']) {
            throw new RuntimeException($erro);
        }
    }

    /**
     * @param resource $socket
     */
    private function lerLiteral($socket, int $tamanho): string
    {
        $dados = '';
        $limite = min($tamanho, 150000);
        while (strlen($dados) < $limite) {
            $pedaco = fread($socket, $limite - strlen($dados));
            if ($pedaco === false || $pedaco === '') {
                break;
            }
            $dados .= $pedaco;
        }
        $resto = $tamanho - strlen($dados);
        while ($resto > 0) {
            $pedaco = fread($socket, min($resto, 8192));
            if ($pedaco === false || $pedaco === '') {
                break;
            }
            $resto -= strlen($pedaco);
        }

        return $dados;
    }

    /**
     * @param resource $socket
     */
    private function encerrar($socket): void
    {
        try {
            fwrite($socket, "K999 LOGOUT\r\n");
        } catch (Throwable) {
        }
        fclose($socket);
    }

    /**
     * @param array{ok: bool, linhas: array<int, array{linha: string, literal: ?string}>} $resposta
     * @return array<int, string>
     */
    private function ids(array $resposta): array
    {
        foreach ($resposta['linhas'] as $item) {
            if (preg_match('/^\* SEARCH\s*(.*)$/', $item['linha'], $busca)) {
                $ids = array_values(array_filter(preg_split('/\s+/', trim($busca[1])) ?: []));

                return array_values(array_filter($ids, 'ctype_digit'));
            }
        }

        return [];
    }

    /**
     * @param array{ok: bool, linhas: array<int, array{linha: string, literal: ?string}>} $resposta
     * @return array<int, array<string, mixed>>
     */
    private function interpretar(array $resposta, string $pasta, bool $comCorpo = false): array
    {
        $mensagens = [];
        $atual = null;
        foreach ($resposta['linhas'] as $item) {
            if (preg_match('/^\* (\d+) FETCH /', $item['linha'], $marca)) {
                if ($atual) {
                    $mensagens[] = $atual;
                }
                $atual = [
                    'numero' => $marca[1],
                    'pasta' => $pasta,
                    'de' => '',
                    'para' => '',
                    'assunto' => '(sem assunto)',
                    'data' => '',
                    'lida' => str_contains($item['linha'], '\\Seen'),
                    'corpo' => '',
                    'local' => false,
                ];
            }
            if ($atual && str_contains($item['linha'], '\\Seen')) {
                $atual['lida'] = true;
            }
            if (! $atual || $item['literal'] === null) {
                continue;
            }
            if (str_contains($item['linha'], 'HEADER.FIELDS')) {
                $this->cabecalhos($atual, $item['literal']);
            } elseif ($comCorpo) {
                $atual['corpo'] = $this->texto($item['literal']);
            }
        }
        if ($atual) {
            $mensagens[] = $atual;
        }

        return $mensagens;
    }

    /**
     * @param array<string, mixed> $mensagem
     */
    private function cabecalhos(array &$mensagem, string $literal): void
    {
        $cabecalho = $this->decodificarCabecalho($literal);
        foreach (preg_split("/\r\n|\n|\r/", $cabecalho) ?: [] as $linha) {
            if (preg_match('/^From:\s*(.*)$/i', $linha, $valor)) {
                $mensagem['de'] = trim($valor[1]);
            } elseif (preg_match('/^To:\s*(.*)$/i', $linha, $valor)) {
                $mensagem['para'] = trim($valor[1]);
            } elseif (preg_match('/^Subject:\s*(.*)$/i', $linha, $valor)) {
                $assunto = trim($valor[1]);
                $mensagem['assunto'] = $assunto !== '' ? $assunto : '(sem assunto)';
            } elseif (preg_match('/^Date:\s*(.*)$/i', $linha, $valor)) {
                $momento = strtotime(trim($valor[1]));
                $mensagem['data'] = $momento ? date('d/m/Y H:i', $momento) : trim($valor[1]);
            }
        }
    }

    private function decodificarCabecalho(string $texto): string
    {
        $decodificado = iconv_mime_decode($texto, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return is_string($decodificado) ? $decodificado : $texto;
    }

    private function texto(string $corpo): string
    {
        $limpo = quoted_printable_decode($corpo);
        if (preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $corpo) && strlen(trim($corpo)) > 40) {
            $base = base64_decode(preg_replace('/\s+/', '', $corpo) ?? '', true);
            if (is_string($base) && $base !== '') {
                $limpo = $base;
            }
        }
        $limpo = strip_tags($limpo);
        $limpo = html_entity_decode($limpo, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(mb_substr($limpo, 0, 20000));
    }

    private function aspas(string $valor): string
    {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $valor) . '"';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function locais(string $pasta): array
    {
        return SiteEmailMensagem::query()
            ->where('pasta', $pasta)
            ->orderByDesc('data_mensagem')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (SiteEmailMensagem $item) => $this->deLocal($item))
            ->all();
    }

    /**
     * @param array<int, array<string, mixed>> $mensagens
     * @return array<int, array<string, mixed>>
     */
    private function unirLocais(array $mensagens): array
    {
        $chaves = [];
        foreach ($mensagens as $mensagem) {
            $chaves[$this->chave($mensagem)] = true;
        }
        foreach ($this->locais('saida') as $local) {
            if (! isset($chaves[$this->chave($local)])) {
                $mensagens[] = $local;
            }
        }

        return $mensagens;
    }

    /**
     * @param array<string, mixed> $mensagem
     */
    private function chave(array $mensagem): string
    {
        return mb_strtolower(trim((string) $mensagem['para']) . '|' . trim((string) $mensagem['assunto']));
    }

    /**
     * @return array<string, mixed>
     */
    private function deLocal(SiteEmailMensagem $item): array
    {
        return [
            'numero' => 'local-' . $item->id,
            'pasta' => $item->pasta,
            'de' => (string) $item->de,
            'para' => (string) $item->para,
            'assunto' => (string) ($item->assunto ?: '(sem assunto)'),
            'data' => $item->data_mensagem ? $item->data_mensagem->timezone('America/Sao_Paulo')->format('d/m/Y H:i') : '',
            'lida' => true,
            'corpo' => (string) $item->corpo,
            'local' => true,
        ];
    }
}
