<?php

namespace App\Modules\Transporte\Services;

use App\Modules\Transporte\Models\TransportadoraNomePrestador;
use App\Modules\Transporte\Models\TransportadoraNomeTomador;
use App\Modules\Transporte\Models\TransportadoraNotaFiscal;
use App\Modules\Transporte\Models\TransportadoraNotaFiscalHistorico;
use Illuminate\Support\Facades\Schema;
use Smalot\PdfParser\Parser;

class TransportadoraNotaFiscalImportacaoService
{
    /**
     * O PDF é uma tabela: o título fica na linha de cima e o valor
     * gravado é a linha de baixo da mesma coluna.
     *
     * Sempre que aparecer "Número do documento" do prestador, começa um
     * registro. O valor abaixo (ex.: 55123349000102) vai para numero_documento.
     * Os demais campos usam a mesma regra no bloco da nota.
     *
     * @var array<int, string>
     */
    private array $campos = [
        'numero_documento',
        'nome_prestador',
        'nome_tomador',
        'numero_documento_tomador',
        'numero_nfse',
        'data_emissao',
        'valor_total_nfse',
        'descricao',
    ];

    /** @var array<string, array<int, string>> */
    private array $rotulos = [
        'numero_documento' => ['Número do documento', 'Numero do documento'],
        'nome_prestador' => ['Nome do prestador'],
        'nome_tomador' => ['Nome do tomador'],
        'numero_documento_tomador' => ['Número do documento', 'Numero do documento'],
        'numero_nfse' => ['Número da NFS-e', 'Numero da NFS-e', 'Número da NFSe', 'Numero da NFSe'],
        'data_emissao' => ['Data de emissão', 'Data de emissao'],
        'valor_total_nfse' => ['Valor total da NFS-e (R$)', 'Valor total da NFS-e', 'Valor total da NFSe (R$)'],
        'descricao' => ['Descrição', 'Descricao'],
    ];

    /**
     * @return array{inseridos: int, ignorados: int, registros: array<int, array<string, string>>}
     */
    public function importarPdf(string $caminhoArquivo): array
    {
        $this->salvarCopiaPdf($caminhoArquivo);

        $textos = $this->extrairTextosCandidatos($caminhoArquivo);
        $registros = [];
        $textoUsado = $textos[0] ?? '';

        foreach ($textos as $texto) {
            $encontrados = $this->extrairRegistrosDoTexto($texto);
            if ($encontrados !== []) {
                $registros = $encontrados;
                $textoUsado = $texto;
                break;
            }
        }

        if ($registros === []) {
            $this->salvarDebugTexto($textos);
            \Log::warning('Nota fiscal: nenhum registro localizado no PDF', [
                'preview' => mb_substr($textoUsado, 0, 4000),
            ]);
            throw new \RuntimeException(
                'Não foi possível localizar o título "Número do documento" com o valor na linha de baixo.'
            );
        }

        $inseridos = 0;
        $ignorados = 0;
        $atualizados = 0;
        $chavesExistentes = $this->chavesExistentes();
        $notasSemNumeroNfse = $this->notasSemNumeroNfsePorChave();
        $chavesNesteArquivo = [];
        $nomesPadraoPorDoc = [];

        foreach ($registros as $registro) {
            if ($this->registroVazio($registro)) {
                $ignorados++;
                continue;
            }

            $chave = $this->chaveDuplicidade($registro['data_emissao'] ?? '', $registro['valor_total_nfse'] ?? '');
            if ($chave !== '|' && (isset($chavesExistentes[$chave]) || isset($chavesNesteArquivo[$chave]))) {
                $numeroNfse = trim((string) ($registro['numero_nfse'] ?? ''));
                if ($numeroNfse !== '' && isset($notasSemNumeroNfse[$chave])) {
                    $notasSemNumeroNfse[$chave]->update(['numero_nfse' => mb_substr($numeroNfse, 0, 255)]);
                    unset($notasSemNumeroNfse[$chave]);
                    $atualizados++;
                } else {
                    $ignorados++;
                }
                $chavesNesteArquivo[$chave] = true;
                continue;
            }

            $docTomador = trim((string) ($registro['numero_documento_tomador'] ?? ''));
            if ($docTomador !== '') {
                $nomePadrao = $this->primeiroNomeTomadorDoDocumento($docTomador, $nomesPadraoPorDoc);
                if ($nomePadrao !== '') {
                    $registro['nome_tomador'] = $nomePadrao;
                } elseif (trim((string) ($registro['nome_tomador'] ?? '')) !== '') {
                    $nomesPadraoPorDoc[$docTomador] = trim((string) $registro['nome_tomador']);
                }
                $grupo = $this->grupoEconomicoDoDocumento($docTomador);
                if ($grupo !== null) {
                    $registro['grupo_economico'] = $grupo;
                }
            }

            TransportadoraNotaFiscal::create($registro);
            $inseridos++;
            if ($chave !== '|') {
                $chavesExistentes[$chave] = true;
                $chavesNesteArquivo[$chave] = true;
            }
        }

        if ($inseridos === 0 && $atualizados === 0) {
            if ($ignorados > 0) {
                throw new \RuntimeException('Todas as notas deste PDF já estavam na tabela. Nenhuma duplicata foi gravada.');
            }
            throw new \RuntimeException('Nenhum registro válido foi encontrado no PDF para gravar.');
        }

        $this->padronizarNomeTomadorPorDocumento();
        $this->sincronizarTabelaNomeTomador($registros);
        $this->sincronizarTabelaNomePrestador($registros);
        $this->cruzarGrupoEconomicoComNomeTomador();

        return [
            'inseridos' => $inseridos,
            'ignorados' => $ignorados,
            'atualizados' => $atualizados,
            'registros' => $registros,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function extrairTextosCandidatos(string $caminhoArquivo): array
    {
        if (!is_file($caminhoArquivo)) {
            throw new \RuntimeException('Arquivo PDF não encontrado.');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($caminhoArquivo);
        $bases = [
            $this->normalizarTexto((string) $pdf->getText()),
            $this->normalizarTexto($this->textoPorLinhasDePosicao($pdf)),
        ];

        $candidatos = [];
        foreach ($bases as $base) {
            if (trim($base) === '') {
                continue;
            }
            $candidatos[] = $base;
            $quebrado = $this->quebrarTextoNosTitulos($base);
            if ($quebrado !== $base) {
                $candidatos[] = $quebrado;
            }
        }

        if ($candidatos === []) {
            throw new \RuntimeException(
                'O PDF não possui texto extraível. Envie um PDF com texto selecionável, não uma imagem digitalizada.'
            );
        }

        return array_values(array_unique($candidatos));
    }

    public function extrairTexto(string $caminhoArquivo): string
    {
        return $this->extrairTextosCandidatos($caminhoArquivo)[0];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function extrairRegistrosDoTexto(string $texto): array
    {
        $linhas = $this->linhasDoArquivo($this->normalizarTexto($texto));
        $inicios = $this->indicesInicioPrestador($linhas);

        if ($inicios === []) {
            return [];
        }

        $registros = [];
        $total = count($inicios);

        for ($n = 0; $n < $total; $n++) {
            $inicio = $inicios[$n];
            $fim = $inicios[$n + 1] ?? count($linhas);
            $registro = $this->extrairRegistroDoBloco($linhas, $inicio, $fim);
            if (!$this->registroVazio($registro)) {
                $registros[] = $registro;
            }
        }

        return $registros;
    }

    /**
     * @param array<int, string> $linhas
     * @return array<int, int>
     */
    private function indicesInicioPrestador(array $linhas): array
    {
        $inicios = [];

        foreach ($linhas as $indice => $linha) {
            if (!$this->linhaTemTitulo($linha, 'numero_documento')) {
                continue;
            }
            if ($this->linhaTemTitulo($linha, 'nome_tomador')) {
                continue;
            }
            if ($this->ehNumeroDocumentoDoTomador($linhas, $indice)) {
                continue;
            }
            $inicios[] = $indice;
        }

        return $inicios;
    }

    /**
     * @param array<int, string> $linhas
     */
    private function ehNumeroDocumentoDoTomador(array $linhas, int $indice): bool
    {
        if ($this->linhaTemTitulo($linhas[$indice], 'nome_prestador')) {
            return false;
        }

        for ($k = $indice - 1; $k >= 0 && $k >= $indice - 5; $k--) {
            if ($this->linhaTemTitulo($linhas[$k], 'nome_tomador')
                || str_contains($this->normalizarChave($linhas[$k]), 'informacoes do tomador')
            ) {
                return true;
            }
            if ($this->linhaTemTitulo($linhas[$k], 'nome_prestador')
                || str_contains($this->normalizarChave($linhas[$k]), 'informacoes do prestador')
            ) {
                return false;
            }
        }

        return false;
    }

    /**
     * @param array<int, string> $linhas
     * @return array<string, string>
     */
    private function extrairRegistroDoBloco(array $linhas, int $inicio, int $fim): array
    {
        $linhaDocumento = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'numero_documento');
        $linhaPrestador = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'nome_prestador');
        $linhaTomador = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'nome_tomador');
        $docPrestador = $this->parsearNumeroDocumento((string) $linhaDocumento);
        $docTomador = $this->parsearNumeroDocumentoTomador($linhas, $inicio, $fim, (string) $linhaTomador, $docPrestador);
        $linhaNfse = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'data_emissao');
        if ($linhaNfse === null) {
            $linhaNfse = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'valor_total_nfse');
        }
        $linhaDescricao = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'descricao');
        $linhaNumeroNfse = $this->linhaDeDadosAbaixoDoTitulo($linhas, $inicio, $fim, 'numero_nfse');
        if ($linhaNumeroNfse === null) {
            $linhaNumeroNfse = (string) $linhaNfse;
        }

        [$data, $valor] = $this->parsearDataEValor((string) $linhaNfse);

        return $this->montarRegistro(
            $docPrestador,
            $this->parsearNomePrestador((string) $linhaPrestador, (string) $linhaDocumento),
            $this->parsearNomeTomador((string) $linhaTomador),
            $docTomador,
            $this->parsearNumeroNfse((string) $linhaNumeroNfse),
            $data,
            $valor,
            (string) $linhaDescricao
        );
    }

    /**
     * Grava em numero_documento_tomador o valor da linha abaixo do título
     * "Número do documento" que fica antes de "Nome do tomador".
     * Se essa linha for o CNPJ do prestador, usa o "Número do documento"
     * da seção do tomador (mesmo título após "Nome do tomador").
     *
     * @param array<int, string> $linhas
     */
    private function parsearNumeroDocumentoTomador(
        array $linhas,
        int $inicio,
        int $fim,
        string $linhaTomador,
        string $docPrestador
    ): string {
        $idxNomeTomador = $this->indiceTituloNoBloco($linhas, $inicio, $fim, 'nome_tomador');
        $linhasCandidatas = [];

        if ($idxNomeTomador !== null) {
            $idxDocAntes = $this->indiceTituloAnterior($linhas, $inicio, $idxNomeTomador, 'numero_documento');
            if ($idxDocAntes !== null) {
                $linhasCandidatas[] = $this->primeiraLinhaDados($linhas, $idxDocAntes + 1, $idxNomeTomador);
            }

            if ($this->linhaTemTitulo($linhas[$idxNomeTomador], 'numero_documento')) {
                $linhasCandidatas[] = $this->primeiraLinhaDados($linhas, $idxNomeTomador + 1, $fim);
            }

            $idxDocDepois = $this->indiceTituloNoBloco($linhas, $idxNomeTomador + 1, $fim, 'numero_documento');
            if ($idxDocDepois !== null) {
                $linhasCandidatas[] = $this->primeiraLinhaDados($linhas, $idxDocDepois + 1, $fim);
            }
        }

        $linhasCandidatas[] = $linhaTomador;

        foreach ($linhasCandidatas as $linha) {
            $cnpj = $this->parsearNumeroDocumento((string) $linha);
            if ($cnpj !== '' && $cnpj !== $docPrestador) {
                return $cnpj;
            }
        }

        return '';
    }

    /**
     * @param array<int, string> $linhas
     */
    private function indiceTituloNoBloco(array $linhas, int $inicio, int $fim, string $campo): ?int
    {
        for ($i = $inicio; $i < $fim; $i++) {
            if ($this->linhaTemTitulo($linhas[$i], $campo)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @param array<int, string> $linhas
     */
    private function indiceTituloAnterior(array $linhas, int $inicio, int $antesDe, string $campo): ?int
    {
        for ($i = $antesDe - 1; $i >= $inicio; $i--) {
            if ($this->linhaTemTitulo($linhas[$i], $campo) && !$this->linhaTemTitulo($linhas[$i], 'nome_tomador')) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @param array<int, string> $linhas
     */
    private function primeiraLinhaDados(array $linhas, int $inicio, int $fim): ?string
    {
        for ($j = $inicio; $j < $fim; $j++) {
            if ($this->ehLinhaIrrelevante($linhas[$j]) || $this->ehLinhaSoCabecalho($linhas[$j])) {
                continue;
            }

            return $this->limparValor($linhas[$j]);
        }

        return null;
    }

    /**
     * Título na linha de cima; valor = primeira linha de dados abaixo,
     * ignorando outros títulos da mesma tabela (Bairro, Logradouro, etc.).
     *
     * @param array<int, string> $linhas
     */
    private function linhaDeDadosAbaixoDoTitulo(array $linhas, int $inicio, int $fim, string $campo): ?string
    {
        for ($i = $inicio; $i < $fim; $i++) {
            if (!$this->linhaTemTitulo($linhas[$i], $campo)) {
                continue;
            }

            for ($j = $i + 1; $j < $fim; $j++) {
                if ($this->ehLinhaIrrelevante($linhas[$j]) || $this->ehLinhaSoCabecalho($linhas[$j])) {
                    continue;
                }

                return $this->limparValor($linhas[$j]);
            }
        }

        return null;
    }

    private function parsearNumeroNfse(string $linha): string
    {
        $linha = trim($linha);
        if ($linha === '') {
            return '';
        }

        if (preg_match('/(?:^|[^\d])(\d{1,20})\s+(\d{2}\/\d{2}\/\d{4})/', $linha, $match)) {
            return $match[1];
        }

        $linha = preg_replace('/^(tradicional|normal|nacional|tipo)\s+/iu', '', $linha) ?? $linha;
        if (preg_match('/^(\d{1,20})\b/', $linha, $match)) {
            $numero = $match[1];
            if (strlen($numero) === 11 || strlen($numero) === 14) {
                return '';
            }

            return $numero;
        }

        return '';
    }

    private function parsearNumeroDocumento(string $linha): string
    {
        if (preg_match('/(\d{14})/', $linha, $match)) {
            return $match[1];
        }

        if (preg_match('/(?<!\d)(\d{11})(?!\d)/', $linha, $match)) {
            return $match[1];
        }

        if (preg_match('/^(\d{8,20})\b/', $linha, $match)) {
            return $match[1];
        }

        return '';
    }

    private function parsearNomePrestador(string $linhaPrestador, string $linhaDocumento): string
    {
        $nome = $this->extrairNomeDeLinha($linhaPrestador);
        if ($nome !== '') {
            return $nome;
        }

        return $this->extrairNomeDeLinha($linhaDocumento);
    }

    private function parsearNomeTomador(string $linha): string
    {
        return $this->extrairNomeDeLinha($linha);
    }

    private function extrairNomeDeLinha(string $linha): string
    {
        $linha = trim($linha);
        if ($linha === '') {
            return '';
        }

        if (preg_match('/^(.*?)\s*(\d{14})/u', $linha, $match) && trim($match[1]) !== '') {
            return $this->limparValor($match[1]);
        }

        $resto = $linha;
        if (preg_match('/^\d{14}\s+(.+)$/u', $linha, $match)) {
            $resto = $match[1];
        }

        if (preg_match('/^(.+?)\b(LTDA\.?|S\/A|S\.A\.?|EIRELI|ME)\b/iu', $resto, $match)) {
            return $this->limparValor(trim($match[1] . ' ' . $match[2]));
        }

        if (preg_match('/^(.+?)\s+(?:RUA |AV\.|AVENIDA |TRAVESSA |ALAMEDA )/iu', $resto, $match)) {
            $nome = trim($match[1]);
            $nome = preg_replace('/\s+\S+$/u', '', $nome) ?? $nome;

            return $this->limparValor($nome);
        }

        if ($this->ehLinhaSoCabecalho($resto) || preg_match('/^\d{14}/', $resto)) {
            return '';
        }

        return $this->limparValor($resto);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parsearDataEValor(string $linha): array
    {
        if (preg_match(
            '/(\d{2}\/\d{2}\/\d{4}(?:\s+\d{2}:\d{2}:\d{2})?)\s*(?:Exig[ií]vel)?\s*(\d{1,3}(?:\.\d{3})*,\d{2})/iu',
            $linha,
            $match
        )) {
            return [$match[1], $match[2]];
        }

        $data = '';
        $valor = '';
        if (preg_match('/(\d{2}\/\d{2}\/\d{4}(?:\s+\d{2}:\d{2}:\d{2})?)/', $linha, $match)) {
            $data = $match[1];
        }
        if (preg_match('/(\d{1,3}(?:\.\d{3})*,\d{2})/', $linha, $match)) {
            $valor = $match[1];
        }

        return [$data, $valor];
    }

    private function linhaTemTitulo(string $linha, string $campo): bool
    {
        $normal = $this->normalizarChave($linha);
        foreach ($this->rotulos[$campo] as $rotulo) {
            if (str_contains($normal, $this->normalizarChave($rotulo))) {
                return true;
            }
        }

        return false;
    }

    private function ehLinhaSoCabecalho(string $linha): bool
    {
        if (preg_match('/\d{14}/', $linha) || preg_match('/\d{2}\/\d{2}\/\d{4}/', $linha)) {
            return false;
        }
        if (preg_match('/\d{1,3}(?:\.\d{3})*,\d{2}/', $linha)) {
            return false;
        }

        foreach ($this->campos as $campo) {
            if ($this->linhaTemTitulo($linha, $campo)) {
                return true;
            }
        }

        $normal = $this->normalizarChave($linha);
        $cabecalhos = [
            'bairro', 'logradouro', 'exigibilidade', 'deducao', 'descontos',
            'base de calculo', 'issqn', 'numero da nfs', 'informacoes do',
            'numero da dps', 'serie da dps', 'chave de acesso', 'aliquota',
        ];
        foreach ($cabecalhos as $cabecalho) {
            if (str_contains($normal, $cabecalho)) {
                return true;
            }
        }

        return $normal === 'numero' || $normal === 'tipo' || $normal === 'serie';
    }

    private function quebrarTextoNosTitulos(string $texto): string
    {
        $titulos = [];
        foreach ($this->rotulos as $lista) {
            foreach ($lista as $rotulo) {
                $titulos[] = $rotulo;
            }
        }
        usort($titulos, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        $encontrados = [];
        foreach ($titulos as $idx => $rotulo) {
            $token = "\n{{NF_TITULO_{$idx}}}\n";
            $count = 0;
            $novo = preg_replace('/' . $this->regexTituloFlexivel($rotulo) . '/iu', $token, $texto, -1, $count);
            if ($count > 0 && is_string($novo)) {
                $texto = $novo;
                $encontrados[$token] = "\n{$rotulo}\n";
            }
        }

        if ($encontrados !== []) {
            $texto = str_replace(array_keys($encontrados), array_values($encontrados), $texto);
        }

        return $this->normalizarTexto($texto);
    }

    private function regexTituloFlexivel(string $rotulo): string
    {
        $rotulo = preg_quote($rotulo, '/');
        $rotulo = str_replace(' ', '\\s+', $rotulo);
        $rotulo = str_replace('\\-e', '[\\-–—]?e', $rotulo);
        $mapa = [
            'ç' => '[cç]', 'Ç' => '[CÇ]',
            'á' => '[aáàâã]', 'é' => '[eéê]', 'í' => '[ií]',
            'ó' => '[oóôõ]', 'ú' => '[uú]', 'ã' => '[aã]',
            'Á' => '[AÁÀÂÃ]', 'É' => '[EÉÊ]', 'Í' => '[IÍ]',
            'Ó' => '[OÓÔÕ]', 'Ú' => '[UÚ]',
        ];

        return strtr($rotulo, $mapa);
    }

    private function textoPorLinhasDePosicao(\Smalot\PdfParser\Document $pdf): string
    {
        $linhas = [];

        foreach ($pdf->getPages() as $page) {
            try {
                $data = $page->getDataTm();
            } catch (\Throwable $e) {
                continue;
            }

            $pontos = [];
            foreach ($data as $item) {
                $tm = $item[0] ?? [];
                $texto = trim((string) ($item[1] ?? ''));
                if ($texto === '') {
                    continue;
                }
                $pontos[] = [
                    'x' => (float) ($tm[4] ?? 0),
                    'y' => (float) ($tm[5] ?? 0),
                    't' => $texto,
                ];
            }

            usort($pontos, function ($a, $b) {
                $dy = $b['y'] <=> $a['y'];

                return $dy !== 0 ? $dy : ($a['x'] <=> $b['x']);
            });

            $atualY = null;
            $atual = [];
            foreach ($pontos as $ponto) {
                if ($atualY === null || abs($ponto['y'] - $atualY) <= 6) {
                    if ($atualY === null) {
                        $atualY = $ponto['y'];
                    }
                    $atual[] = $ponto;
                    continue;
                }
                $linhas[] = $this->juntarPontosNaLinha($atual);
                $atual = [$ponto];
                $atualY = $ponto['y'];
            }
            if ($atual !== []) {
                $linhas[] = $this->juntarPontosNaLinha($atual);
            }
        }

        return implode("\n", array_filter($linhas));
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     */
    private function juntarPontosNaLinha(array $pontos): string
    {
        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);

        $linha = '';
        $ultimoX = null;
        $ultimoTexto = '';
        foreach ($pontos as $ponto) {
            if ($linha !== '' && $ultimoX !== null) {
                $larguraAprox = max(2.5, mb_strlen($ultimoTexto) * 4.2);
                if (($ponto['x'] - $ultimoX) > ($larguraAprox + 1.5)) {
                    $linha .= ' ';
                }
            }
            $linha .= $ponto['t'];
            $ultimoX = $ponto['x'];
            $ultimoTexto = $ponto['t'];
        }

        return trim($linha);
    }

    private function pastaDebug(): string
    {
        $pasta = storage_path('app/nf-debug');
        if (!is_dir($pasta)) {
            mkdir($pasta, 0777, true);
        }

        return $pasta;
    }

    private function salvarCopiaPdf(string $caminhoArquivo): void
    {
        try {
            @copy($caminhoArquivo, $this->pastaDebug() . DIRECTORY_SEPARATOR . 'ultimo.pdf');
        } catch (\Throwable $e) {
            // debug auxiliar
        }
    }

    /**
     * @param array<int, string> $textos
     */
    private function salvarDebugTexto(array $textos): void
    {
        try {
            file_put_contents(
                $this->pastaDebug() . DIRECTORY_SEPARATOR . 'ultimo.txt',
                implode("\n\n===== CANDIDATO =====\n\n", $textos)
            );
        } catch (\Throwable $e) {
            // debug auxiliar
        }
    }

    /**
     * @return array<int, string>
     */
    private function linhasDoArquivo(string $texto): array
    {
        $linhas = preg_split("/\n+/", $texto) ?: [];
        $linhas = array_map(fn ($linha) => trim($linha), $linhas);

        return array_values(array_filter($linhas, fn ($linha) => $linha !== ''));
    }

    private function normalizarChave(string $texto): string
    {
        $texto = $this->semAcento(mb_strtolower($texto));
        $texto = str_replace(['nfs-e', 'nfs – e', 'nfs –e', 'nfs–e'], 'nfse', $texto);
        $texto = preg_replace('/\(r\s*\$\)/i', '', $texto) ?? $texto;
        $texto = preg_replace('/[^a-z0-9]+/i', ' ', $texto) ?? $texto;

        return trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
    }

    /**
     * @return array<string, string>
     */
    private function montarRegistro(
        string $numero,
        string $prestador,
        string $tomador,
        string $numeroDocumentoTomador,
        string $numeroNfse,
        string $data,
        string $valor,
        string $descricao
    ): array {
        return [
            'numero_documento' => mb_substr($this->limparValor($numero), 0, 255),
            'nome_prestador' => mb_substr($this->limparValor($prestador), 0, 255),
            'nome_tomador' => mb_substr($this->limparValor($tomador), 0, 255),
            'numero_documento_tomador' => mb_substr($this->limparValor($numeroDocumentoTomador), 0, 255),
            'numero_nfse' => mb_substr($this->limparValor($numeroNfse), 0, 255),
            'data_emissao' => mb_substr($this->limparValor($data), 0, 255),
            'valor_total_nfse' => mb_substr($this->limparValor($valor), 0, 255),
            'descricao' => mb_substr($this->limparValor($descricao), 0, 255),
        ];
    }

    private function ehLinhaIrrelevante(string $linha): bool
    {
        $normal = $this->normalizarChave($linha);

        return (bool) preg_match('/^(pagina|página)\s*\d+/iu', $linha)
            || (bool) preg_match('/^\d+\s*\/\s*\d+$/', $linha)
            || str_starts_with($normal, 'municipio de')
            || str_starts_with($normal, 'notas pagina');
    }

    private function semAcento(string $texto): string
    {
        $convertido = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $convertido !== false ? $convertido : $texto;
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace("/[ \t]+/", ' ', $texto) ?? $texto;
        $texto = preg_replace("/\n{3,}/", "\n\n", $texto) ?? $texto;

        return trim($texto);
    }

    private function limparValor(string $valor): string
    {
        $valor = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $valor);
        $linhas = preg_split("/\n+/", $valor) ?: [];
        $linhas = array_map(fn ($linha) => trim($linha), $linhas);
        $linhas = array_values(array_filter($linhas, fn ($linha) => $linha !== ''));
        $valor = trim(implode(' ', $linhas));
        $valor = preg_replace('/\s{2,}/', ' ', $valor) ?? $valor;

        return $valor;
    }

    /**
     * Inclui na tabela transportadora_nome_tomador o documento e o nome
     * do tomador extraídos da nota, se ainda não existirem.
     *
     * @param array<int, array<string, string>> $registros
     */
    private function sincronizarTabelaNomeTomador(array $registros): int
    {
        $existentes = [];
        foreach (TransportadoraNomeTomador::query()->get(['numero_documento_tomador']) as $item) {
            $doc = preg_replace('/\D+/', '', (string) $item->numero_documento_tomador) ?? '';
            if ($doc !== '') {
                $existentes[$doc] = true;
            }
        }

        $inseridos = 0;
        foreach ($registros as $registro) {
            $docBruto = trim((string) ($registro['numero_documento_tomador'] ?? ''));
            $doc = preg_replace('/\D+/', '', $docBruto) ?? '';
            $nome = trim((string) ($registro['nome_tomador'] ?? ''));
            if ($doc === '' || $nome === '' || $this->nomeTomadorInvalido($nome)) {
                continue;
            }
            if (isset($existentes[$doc])) {
                continue;
            }

            TransportadoraNomeTomador::create([
                'numero_documento_tomador' => mb_substr($docBruto, 0, 255),
                'nome_tomador' => mb_substr($nome, 0, 255),
                'grupo_economico' => null,
            ]);
            $existentes[$doc] = true;
            $inseridos++;
        }

        return $inseridos;
    }

    /**
     * Inclui na tabela transportadora_nome_prestador o documento e o nome
     * do prestador extraídos da nota, se ainda não existirem.
     *
     * @param array<int, array<string, string>> $registros
     */
    private function sincronizarTabelaNomePrestador(array $registros): int
    {
        if (!Schema::hasTable('transportadora_nome_prestador')) {
            return 0;
        }

        $existentes = [];
        foreach (TransportadoraNomePrestador::query()->get(['numero_documento_prestador']) as $item) {
            $doc = preg_replace('/\D+/', '', (string) $item->numero_documento_prestador) ?? '';
            if ($doc !== '') {
                $existentes[$doc] = true;
            }
        }

        $inseridos = 0;
        foreach ($registros as $registro) {
            $docBruto = trim((string) ($registro['numero_documento'] ?? ''));
            $doc = preg_replace('/\D+/', '', $docBruto) ?? '';
            $nome = trim((string) ($registro['nome_prestador'] ?? ''));
            if ($doc === '' || $nome === '' || $this->nomePrestadorInvalido($nome)) {
                continue;
            }
            if (isset($existentes[$doc])) {
                continue;
            }

            TransportadoraNomePrestador::create([
                'numero_documento_prestador' => mb_substr($docBruto, 0, 255),
                'nome_prestador' => mb_substr($nome, 0, 255),
            ]);
            $existentes[$doc] = true;
            $inseridos++;
        }

        return $inseridos;
    }

    /**
     * Cruza transportadora_nome_tomador com as notas (histórico e atual)
     * pelo documento/nome do tomador e grava o grupo_economico do cadastro (id).
     */
    public function cruzarGrupoEconomicoComNomeTomador(): int
    {
        $porDocumento = [];
        $porNome = [];

        foreach (TransportadoraNomeTomador::query()->orderBy('id')->get() as $tomador) {
            $grupo = trim((string) ($tomador->grupo_economico ?? '')) ?: null;
            $doc = preg_replace('/\D+/', '', (string) $tomador->numero_documento_tomador) ?? '';
            if ($doc !== '') {
                $porDocumento[$doc] = $grupo;
            }
            $nome = mb_strtoupper(trim((string) $tomador->nome_tomador));
            if ($nome !== '' && !isset($porNome[$nome])) {
                $porNome[$nome] = $grupo;
            }
        }

        $atualizados = 0;
        foreach ([new TransportadoraNotaFiscal(), new TransportadoraNotaFiscalHistorico()] as $modelo) {
            if (!Schema::hasTable($modelo->getTable()) || !Schema::hasColumn($modelo->getTable(), 'grupo_economico')) {
                continue;
            }

            $modelo->newQuery()
                ->orderBy('id')
                ->get(['id', 'numero_documento_tomador', 'nome_tomador', 'grupo_economico'])
                ->each(function ($nota) use ($porDocumento, $porNome, &$atualizados) {
                    $doc = preg_replace('/\D+/', '', (string) $nota->numero_documento_tomador) ?? '';
                    $grupo = null;
                    $encontrou = false;
                    if ($doc !== '' && array_key_exists($doc, $porDocumento)) {
                        $grupo = $porDocumento[$doc];
                        $encontrou = true;
                    } else {
                        $nome = mb_strtoupper(trim((string) $nota->nome_tomador));
                        if ($nome !== '' && array_key_exists($nome, $porNome)) {
                            $grupo = $porNome[$nome];
                            $encontrou = true;
                        }
                    }
                    if (!$encontrou || $grupo === null) {
                        return;
                    }
                    if ((string) ($nota->grupo_economico ?? '') === (string) ($grupo ?? '')) {
                        return;
                    }
                    $nota->grupo_economico = $grupo;
                    $nota->save();
                    $atualizados++;
                });
        }

        return $atualizados;
    }

    /**
     * Cada numero_documento_tomador fica sempre com o nome_tomador
     * do primeiro registro gravado para aquele documento.
     */
    public function padronizarNomeTomadorPorDocumento(): int
    {
        $notas = TransportadoraNotaFiscal::query()
            ->whereNotNull('numero_documento_tomador')
            ->where('numero_documento_tomador', '!=', '')
            ->orderBy('id')
            ->get(['id', 'numero_documento_tomador', 'nome_tomador']);

        $nomePorDoc = [];
        foreach ($notas as $nota) {
            $doc = trim((string) $nota->numero_documento_tomador);
            $nome = trim((string) $nota->nome_tomador);
            if ($doc === '' || $nome === '' || $this->nomeTomadorInvalido($nome)) {
                continue;
            }
            if (!isset($nomePorDoc[$doc])) {
                $nomePorDoc[$doc] = $nome;
            }
        }

        $atualizados = 0;
        foreach ($nomePorDoc as $doc => $nome) {
            $doc = (string) $doc;
            $nome = (string) $nome;
            $atualizados += (int) TransportadoraNotaFiscal::query()
                ->where('numero_documento_tomador', $doc)
                ->whereRaw('TRIM(IFNULL(nome_tomador, ?)) <> ?', ['', $nome])
                ->update(['nome_tomador' => $nome]);
        }

        return $atualizados;
    }

    private function grupoEconomicoDoDocumento(string $documento): ?string
    {
        $doc = preg_replace('/\D+/', '', $documento) ?? '';
        if ($doc === '') {
            return null;
        }

        foreach (TransportadoraNomeTomador::query()->get(['numero_documento_tomador', 'grupo_economico']) as $item) {
            $itemDoc = preg_replace('/\D+/', '', (string) $item->numero_documento_tomador) ?? '';
            if ($itemDoc !== $doc) {
                continue;
            }
            $grupo = trim((string) ($item->grupo_economico ?? ''));

            return $grupo !== '' ? mb_substr($grupo, 0, 255) : null;
        }

        return null;
    }

    /**
     * @param array<string, string> $cache
     */
    private function primeiroNomeTomadorDoDocumento(string $documento, array &$cache): string
    {
        if (array_key_exists($documento, $cache)) {
            return $cache[$documento];
        }

        $nome = TransportadoraNotaFiscal::query()
            ->where('numero_documento_tomador', $documento)
            ->whereNotNull('nome_tomador')
            ->where('nome_tomador', '!=', '')
            ->orderBy('id')
            ->value('nome_tomador');

        $nome = trim((string) $nome);
        if ($nome === '' || $this->nomeTomadorInvalido($nome)) {
            $cache[$documento] = '';

            return '';
        }

        $cache[$documento] = $nome;

        return $nome;
    }

    private function nomePrestadorInvalido(string $nome): bool
    {
        $normal = $this->normalizarChave($nome);

        return str_contains($normal, 'informacoes do prestador')
            || str_contains($normal, 'nome do prestador')
            || str_contains($normal, 'numero do documento')
            || str_contains($normal, 'municipio do servico')
            || str_contains($normal, 'estado do servico');
    }

    private function nomeTomadorInvalido(string $nome): bool
    {
        $normal = $this->normalizarChave($nome);

        return str_contains($normal, 'municipio do servico')
            || str_contains($normal, 'estado do servico')
            || str_contains($normal, 'informacoes do tomador');
    }

    /**
     * @return array<string, true>
     */
    private function chavesExistentes(): array
    {
        $chaves = [];
        foreach (TransportadoraNotaFiscal::query()->get(['data_emissao', 'valor_total_nfse']) as $nota) {
            $chave = $this->chaveDuplicidade((string) $nota->data_emissao, (string) $nota->valor_total_nfse);
            if ($chave !== '|') {
                $chaves[$chave] = true;
            }
        }

        return $chaves;
    }

    /**
     * @return array<string, TransportadoraNotaFiscal>
     */
    private function notasSemNumeroNfsePorChave(): array
    {
        $mapa = [];
        foreach (TransportadoraNotaFiscal::query()->get(['id', 'data_emissao', 'valor_total_nfse', 'numero_nfse']) as $nota) {
            if (trim((string) $nota->numero_nfse) !== '') {
                continue;
            }
            $chave = $this->chaveDuplicidade((string) $nota->data_emissao, (string) $nota->valor_total_nfse);
            if ($chave !== '|' && !isset($mapa[$chave])) {
                $mapa[$chave] = $nota;
            }
        }

        return $mapa;
    }

    private function chaveDuplicidade(string $dataEmissao, string $valorTotal): string
    {
        return $this->limparValor($dataEmissao) . '|' . $this->limparValor($valorTotal);
    }

    /**
     * @param array<string, string> $registro
     */
    private function registroVazio(array $registro): bool
    {
        $numero = trim((string) ($registro['numero_documento'] ?? ''));
        $prestador = trim((string) ($registro['nome_prestador'] ?? ''));
        $tomador = trim((string) ($registro['nome_tomador'] ?? ''));

        return $numero === '' && $prestador === '' && $tomador === '';
    }
}
