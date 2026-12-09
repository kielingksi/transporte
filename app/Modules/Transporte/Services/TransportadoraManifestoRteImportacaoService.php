<?php

namespace App\Modules\Transporte\Services;

use App\Modules\Transporte\Models\TransportadoraManifestoRte;
use App\Modules\Transporte\Services\DestinoManifestoRte;
use Illuminate\Support\Facades\Schema;
use Smalot\PdfParser\Parser;

class TransportadoraManifestoRteImportacaoService
{
    /**
     * Posição horizontal (X) do cabeçalho no PDF do manifesto RTE.
     * O texto solto do arquivo não segue essa ordem; a coluna é a posição X.
     *
     * Nr.CTRC ~17 | TIPO ~70 | NOTA ~93 | VOL ~141 | REMETENTE ~183
     * COLETA ~257 (UF ~318) | DESTINATÁRIO ~340 | ENTREGA ~417 (UF ~474)
     * PESO ~496 | VALOR CTRC ~535
     *
     * @var array<int, string>
     */
    private array $campos = [
        'nr_ctrc',
        'tipo',
        'nota',
        'vol',
        'remetente',
        'coleta',
        'destinatario',
        'entrega',
        'peso',
        'valor_ctrc',
    ];

    /**
     * @return array{inseridos: int, ignorados: int, total_lidos: int}
     */
    public function importar(string $caminhoArquivo, string $empresa, string $documentoTomador = '', string $dataChegada = ''): array
    {
        if (!Schema::hasTable('transportadora_manifesto_rte')) {
            throw new \RuntimeException('A tabela transportadora_manifesto_rte ainda não existe. Execute as migrations.');
        }

        $dataChegada = $this->normalizarData($dataChegada);
        if ($dataChegada === null) {
            throw new \RuntimeException('Informe a data de chegada.');
        }

        $empresa = mb_substr(trim($empresa), 0, 255);
        if ($empresa === '') {
            throw new \RuntimeException('Selecione a empresa.');
        }

        $documentoTomador = mb_substr(trim($documentoTomador), 0, 255);

        $registros = $this->extrairRegistros($caminhoArquivo);
        if ($registros === []) {
            throw new \RuntimeException('Não foi possível localizar as colunas Nr.CTRC, NOTA, TIPO, VOL, REMETENTE, COLETA, DESTINATÁRIO, ENTREGA, PESO e VALOR CTRC no PDF.');
        }

        $existentes = $this->chavesExistentes();
        $inseridos = 0;
        $ignorados = 0;

        foreach ($registros as $registro) {
            $registro['empresa'] = $empresa;
            $chave = $this->chaveRegistro($registro);
            if (isset($existentes[$chave])) {
                $ignorados++;
                continue;
            }

            $dados = [
                'empresa' => $empresa,
                'numero_documento_tomador' => $documentoTomador !== '' ? $documentoTomador : null,
                'nr_ctrc' => $registro['nr_ctrc'],
                'nota' => $registro['nota'],
                'tipo' => $registro['tipo'],
                'vol' => $registro['vol'],
                'remetente' => $registro['remetente'],
                'coleta' => $registro['coleta'],
                'destinatario' => $registro['destinatario'],
                'entrega' => self::entregaCorrigida($registro['entrega'] ?? null),
                'peso' => $registro['peso'],
                'valor_ctrc' => $registro['valor_ctrc'],
            ];
            if (Schema::hasColumn('transportadora_manifesto_rte', 'data_chegada')) {
                $dados['data_chegada'] = $dataChegada;
            }
            TransportadoraManifestoRte::create($dados);
            $existentes[$chave] = true;
            $inseridos++;
        }

        if ($inseridos === 0 && $ignorados === 0) {
            throw new \RuntimeException('Nenhum CTRC válido foi encontrado nas colunas do PDF.');
        }

        return [
            'inseridos' => $inseridos,
            'ignorados' => $ignorados,
            'total_lidos' => count($registros),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function extrairRegistros(string $caminhoArquivo): array
    {
        if (!is_file($caminhoArquivo)) {
            throw new \RuntimeException('Arquivo PDF não encontrado.');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($caminhoArquivo);
        $registros = [];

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

            $linhas = $this->agruparLinhas($pontos);
            $colunas = $this->colunasDaPagina($linhas);
            if ($colunas === null) {
                continue;
            }

            foreach ($linhas as $linha) {
                if ($this->detectarColunas($linha) !== null || $this->linhaIgnorada($linha)) {
                    continue;
                }
                $registro = $this->registroDaLinha($linha, $colunas);
                if ($registro !== null) {
                    $registros[] = $registro;
                }
            }
        }

        if ($registros === []) {
            $registros = $this->registrosDoTexto($pdf);
        }

        return $registros;
    }

    /**
     * @param array<int, array<int, array{x: float, y: float, t: string}>> $linhas
     * @return array<string, float>|null
     */
    private function colunasDaPagina(array $linhas): ?array
    {
        $total = count($linhas);
        for ($i = 0; $i < $total; $i++) {
            $candidato = $linhas[$i];
            if (isset($linhas[$i + 1]) && abs($this->yLinha($linhas[$i]) - $this->yLinha($linhas[$i + 1])) <= 8) {
                $candidato = array_merge($linhas[$i], $linhas[$i + 1]);
            }
            $detectadas = $this->detectarColunas($candidato);
            if ($detectadas !== null) {
                return $detectadas;
            }
        }

        foreach ($linhas as $linha) {
            foreach ($linha as $ponto) {
                if (preg_match('/\d{3,}-[A-Za-z]\/\d+/', $ponto['t'])) {
                    return $this->colunasPadrao();
                }
            }
        }

        return null;
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     */
    private function yLinha(array $pontos): float
    {
        if ($pontos === []) {
            return 0.0;
        }
        $soma = 0.0;
        foreach ($pontos as $ponto) {
            $soma += $ponto['y'];
        }

        return $soma / count($pontos);
    }

    /**
     * Posição usada quando o cabeçalho vem em um bloco só, como "PESO -VALOR CTRC".
     *
     * @return array<string, float>
     */
    private function colunasPadrao(): array
    {
        return [
            'nr_ctrc' => 16.8,
            'tipo' => 70.5,
            'nota' => 93.1,
            'vol' => 141.1,
            'remetente' => 183.0,
            'coleta' => 257.3,
            'destinatario' => 339.6,
            'entrega' => 416.8,
            'peso' => 495.5,
            'valor_ctrc' => 535.1,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function registrosDoTexto(object $pdf): array
    {
        $registros = [];
        foreach ($pdf->getPages() as $page) {
            $linhas = preg_split('/\R/', $page->getText()) ?: [];
            foreach ($linhas as $linha) {
                $registro = $this->registroDoTexto((string) $linha);
                if ($registro !== null) {
                    $registros[] = $registro;
                }
            }
        }

        return $registros;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function registroDoTexto(string $linha): ?array
    {
        $linha = trim(preg_replace('/\s+/', ' ', $linha) ?? '');
        if ($linha === '' || !preg_match('/\d{3,}-[A-Za-z]\/\d+/', $linha, $ctrc)) {
            return null;
        }
        if (!preg_match('/\b([A-Z]-[A-Z]{2})\b/', $linha, $tipo)) {
            return null;
        }
        if (!preg_match('/\b(\d{4}\/\d{4})\b/', $linha, $vol)) {
            return null;
        }
        if (!preg_match_all('/\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2}/', $linha, $decimais) || count($decimais[0]) < 1) {
            return null;
        }

        $valorTexto = $decimais[0][count($decimais[0]) - 1];
        $pesoTexto = count($decimais[0]) >= 2 ? $decimais[0][count($decimais[0]) - 2] : '';
        $valor = $this->paraDecimal($valorTexto);
        if ($valor === null) {
            return null;
        }

        $nota = null;
        if (preg_match_all('/(?<!\d)\d{6,}(?!\d)/', $linha, $notas)) {
            foreach ($notas[0] as $candidato) {
                if (!str_contains($ctrc[0], $candidato)) {
                    $nota = $candidato;
                    break;
                }
            }
        }

        $meio = $linha;
        foreach ([$ctrc[0], $tipo[1], $vol[1], $valorTexto, $pesoTexto, (string) $nota, 'C'] as $pedaco) {
            if ($pedaco === '') {
                continue;
            }
            $meio = preg_replace('/' . preg_quote($pedaco, '/') . '/', ' ', $meio, 1) ?? $meio;
        }
        $meio = trim(preg_replace('/\s+/', ' ', $meio) ?? '');
        $remetente = $meio !== '' ? $meio : null;
        $coleta = null;
        $destinatario = null;
        $entrega = DestinoManifestoRte::localizar($linha);
        if (preg_match('/^(.+?)\s+(.+?\s-[A-Z]{2})\s+(.+?)\s+(.+?\s-[A-Z]{2})$/u', $meio, $partes)) {
            $remetente = trim($partes[1]);
            $coleta = trim($partes[2]);
            $destinatario = trim($partes[3]);
            $entrega = $entrega ?? trim($partes[4]);
        }

        return [
            'nr_ctrc' => mb_substr($ctrc[0], 0, 40),
            'nota' => $this->textoOuNulo((string) $nota, 40),
            'tipo' => $tipo[1],
            'vol' => $this->textoOuNulo($vol[1], 20),
            'remetente' => $this->textoOuNulo((string) $remetente, 255),
            'coleta' => $this->textoOuNulo((string) $coleta, 255),
            'destinatario' => $this->textoOuNulo((string) $destinatario, 255),
            'entrega' => $this->textoOuNulo((string) $entrega, 255),
            'peso' => $pesoTexto !== '' ? $this->paraDecimal($pesoTexto) : null,
            'valor_ctrc' => $valor,
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     * @return array<int, array<int, array{x: float, y: float, t: string}>>
     */
    private function agruparLinhas(array $pontos): array
    {
        usort($pontos, function ($a, $b) {
            $dy = $b['y'] <=> $a['y'];

            return $dy !== 0 ? $dy : ($a['x'] <=> $b['x']);
        });

        $linhas = [];
        $atual = [];
        $yAtual = null;
        foreach ($pontos as $ponto) {
            if ($yAtual === null || abs($ponto['y'] - $yAtual) <= 2.2) {
                if ($yAtual === null) {
                    $yAtual = $ponto['y'];
                }
                $atual[] = $ponto;
                continue;
            }
            $linhas[] = $atual;
            $atual = [$ponto];
            $yAtual = $ponto['y'];
        }
        if ($atual !== []) {
            $linhas[] = $atual;
        }

        return $linhas;
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     * @return array<string, float>|null
     */
    private function detectarColunas(array $pontos): ?array
    {
        $pontos = $this->unirFragmentos($pontos);
        if (!$this->linhaPareceCabecalho($pontos)) {
            return null;
        }

        $colunas = [];
        foreach ($pontos as $ponto) {
            $campos = $this->camposDoToken($ponto['t']);
            if (count($campos) !== 1 || isset($colunas[$campos[0]])) {
                continue;
            }
            $colunas[$campos[0]] = $ponto['x'];
        }

        foreach (['nr_ctrc', 'tipo', 'nota', 'vol', 'peso', 'valor_ctrc'] as $obrigatorio) {
            if (!isset($colunas[$obrigatorio])) {
                return $this->colunasPadrao();
            }
        }

        return $colunas;
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     */
    private function linhaPareceCabecalho(array $pontos): bool
    {
        $busca = $this->textoBusca($this->juntar($pontos));
        $temCtrc = str_contains($busca, 'nrctrc') || (str_contains($busca, 'ctrc') && str_contains($busca, 'nota'));
        $temValor = str_contains($busca, 'valor') || str_contains($busca, 'peso');

        return $temCtrc && $temValor && str_contains($busca, 'nota') && str_contains($busca, 'tipo');
    }

    /**
     * @return array<int, string>
     */
    private function camposDoToken(string $texto): array
    {
        $busca = $this->textoBusca($texto);
        if ($busca === '') {
            return [];
        }

        $mapa = [
            'nr_ctrc' => 'nrctrc',
            'nota' => 'nota',
            'tipo' => 'tipo',
            'vol' => 'vol',
            'remetente' => 'remetente',
            'coleta' => 'coleta',
            'destinatario' => 'destinat',
            'entrega' => 'entrega',
            'peso' => 'peso',
            'valor_ctrc' => 'valor',
        ];
        $achados = [];
        foreach ($mapa as $campo => $chave) {
            if (str_contains($busca, $chave)) {
                $achados[] = $campo;
            }
        }

        return $achados;
    }

    /**
     * Junta letras desenhadas separadas, sem colar colunas vizinhas.
     *
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     * @return array<int, array{x: float, y: float, t: string}>
     */
    private function unirFragmentos(array $pontos): array
    {
        if (count($pontos) < 2) {
            return $pontos;
        }

        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        $saida = [];
        foreach ($pontos as $ponto) {
            if ($saida === []) {
                $saida[] = $ponto;
                continue;
            }
            $ultimo = $saida[count($saida) - 1];
            $largura = max(mb_strlen($ultimo['t']), 1) * 3.6;
            $gap = $ponto['x'] - ($ultimo['x'] + $largura);
            if ($gap <= 1.2 && mb_strlen($ultimo['t']) <= 24 && mb_strlen($ponto['t']) <= 24) {
                $saida[count($saida) - 1]['t'] .= ($gap > 0.6 ? ' ' : '') . $ponto['t'];
                continue;
            }
            $saida[] = $ponto;
        }

        return $saida;
    }

    private function textoBusca(string $texto): string
    {
        $texto = $this->semAcento(mb_strtolower($texto));

        return preg_replace('/[^a-z0-9]/', '', $texto) ?? '';
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     */
    private function linhaIgnorada(array $pontos): bool
    {
        $texto = $this->semAcento(mb_strtolower($this->juntar($pontos)));
        foreach (['relacao dos ctrc', 'resumo da carga', 'rptpacking', 'unidade de destino', 'unidade de origem'] as $trecho) {
            if (str_contains($texto, $trecho)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     * @param array<string, float> $colunas
     * @return array<string, mixed>|null
     */
    private function registroDaLinha(array $pontos, array $colunas): ?array
    {
        $ordem = [];
        foreach ($this->campos as $campo) {
            if (isset($colunas[$campo])) {
                $ordem[] = ['campo' => $campo, 'x' => $colunas[$campo]];
            }
        }
        usort($ordem, fn ($a, $b) => $a['x'] <=> $b['x']);

        $textos = [];
        foreach ($ordem as $coluna) {
            $textos[$coluna['campo']] = '';
        }

        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        foreach ($pontos as $ponto) {
            $escolha = $ordem[0]['campo'];
            foreach ($ordem as $coluna) {
                if ($ponto['x'] + 8 >= $coluna['x']) {
                    $escolha = $coluna['campo'];
                }
            }
            $textos[$escolha] = trim($textos[$escolha] . ' ' . $ponto['t']);
        }

        $nrCtrc = trim((string) ($textos['nr_ctrc'] ?? ''));
        if (!preg_match('/^\d{3,}-[A-Za-z]\/\d+/', $nrCtrc)) {
            return null;
        }

        $tipo = mb_strtoupper(trim((string) ($textos['tipo'] ?? '')));
        if (!preg_match('/^[A-Z]-[A-Z]{2}$/', $tipo)) {
            return null;
        }

        $pesoTexto = trim((string) preg_replace('/\s*C$/i', '', (string) ($textos['peso'] ?? '')));
        $valor = $this->paraDecimal((string) ($textos['valor_ctrc'] ?? ''));
        if ($valor === null) {
            return null;
        }

        $entrega = $this->textoOuNulo((string) ($textos['entrega'] ?? ''), 255);
        $cidadeLinha = DestinoManifestoRte::localizar($this->juntar($pontos));
        if ($cidadeLinha !== null) {
            $entrega = $cidadeLinha;
        }

        return [
            'nr_ctrc' => mb_substr($nrCtrc, 0, 40),
            'nota' => $this->textoOuNulo((string) ($textos['nota'] ?? ''), 40),
            'tipo' => $tipo,
            'vol' => $this->textoOuNulo((string) ($textos['vol'] ?? ''), 20),
            'remetente' => $this->textoOuNulo((string) ($textos['remetente'] ?? ''), 255),
            'coleta' => $this->textoOuNulo((string) ($textos['coleta'] ?? ''), 255),
            'destinatario' => $this->textoOuNulo((string) ($textos['destinatario'] ?? ''), 255),
            'entrega' => $entrega,
            'peso' => $this->paraDecimal($pesoTexto),
            'valor_ctrc' => $valor,
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     */
    private function juntar(array $pontos): string
    {
        $textos = array_map(fn ($ponto) => $ponto['t'], $pontos);

        return trim(implode(' ', $textos));
    }

    private function paraDecimal(string $valor): ?float
    {
        $valor = trim($valor);
        if ($valor === '' || !preg_match('/\d/', $valor)) {
            return null;
        }
        $limpo = preg_replace('/[^\d,.-]/', '', $valor) ?? '';
        if ($limpo === '' || $limpo === '-' || $limpo === ',') {
            return null;
        }
        if (str_contains($limpo, ',')) {
            $limpo = str_replace('.', '', $limpo);
            $limpo = str_replace(',', '.', $limpo);
        }

        return is_numeric($limpo) ? round((float) $limpo, 2) : null;
    }

    private static function entregaCorrigida(mixed $entrega): ?string
    {
        $texto = trim((string) ($entrega ?? ''));
        if ($texto === '') {
            return null;
        }
        $cidade = DestinoManifestoRte::localizar($texto);
        if ($cidade !== null) {
            return $cidade;
        }
        $corrigido = DestinoManifestoRte::formatar($texto);

        return $corrigido === 'Sem destino' ? mb_substr($texto, 0, 255) : mb_substr($corrigido, 0, 255);
    }

    private function textoOuNulo(string $valor, int $limite): ?string
    {
        $valor = trim(preg_replace('/\s+/', ' ', $valor) ?? $valor);
        if ($valor === '') {
            return null;
        }

        return mb_substr($valor, 0, $limite);
    }

    private function semAcento(string $texto): string
    {
        $convertido = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $convertido === false ? $texto : $convertido;
    }

    /**
     * @param array<string, mixed> $registro
     */
    private function chaveRegistro(array $registro): string
    {
        return mb_strtoupper((string) ($registro['empresa'] ?? ''))
            . '|' . mb_strtoupper((string) $registro['nr_ctrc'])
            . '|' . (string) ($registro['nota'] ?? '');
    }

    /**
     * @return array<string, bool>
     */
    private function chavesExistentes(): array
    {
        $chaves = [];
        $colunas = ['nr_ctrc', 'nota'];
        if (Schema::hasColumn('transportadora_manifesto_rte', 'empresa')) {
            $colunas[] = 'empresa';
        }
        foreach (TransportadoraManifestoRte::query()->get($colunas) as $item) {
            $chaves[mb_strtoupper((string) ($item->empresa ?? '')) . '|' . mb_strtoupper((string) $item->nr_ctrc) . '|' . (string) ($item->nota ?? '')] = true;
        }

        return $chaves;
    }

    private function normalizarData(string $data): ?string
    {
        $data = trim($data);
        if ($data === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y'] as $formato) {
            $parsed = \DateTime::createFromFormat('!' . $formato, $data);
            if ($parsed instanceof \DateTime && $parsed->format($formato) === $data) {
                return $parsed->format('Y-m-d');
            }
        }

        return null;
    }
}
