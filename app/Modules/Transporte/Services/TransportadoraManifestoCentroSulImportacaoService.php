<?php

namespace App\Modules\Transporte\Services;

use App\Modules\Transporte\Models\TransportadoraManifesto;
use App\Modules\Transporte\Services\DestinoManifestoRte;
use Illuminate\Support\Facades\Schema;
use Smalot\PdfParser\Parser;

class TransportadoraManifestoCentroSulImportacaoService
{
    /**
     * Ordem das colunas do manifesto Centro Sul.
     *
     * @var array<int, string>
     */
    private array $sequenciaCabecalho = ['frete', 'vlr', 'servico', 'vol', 'vlr', 'nota', 'nota', 'cf'];

    /**
     * @var array<int, string>
     */
    private array $camposCabecalho = ['frete', 'vlr', 'servico', 'vol', 'vlr_2', 'nota', 'nota_2', 'cf'];

    /**
     * @return array{inseridos: int, ignorados: int, total_lidos: int}
     */
    public function importar(string $caminhoArquivo, string $dataChegada, string $empresa, string $documentoTomador = ''): array
    {
        if (!Schema::hasTable('transportadora_manifestos')) {
            throw new \RuntimeException('A tabela transportadora_manifestos ainda não existe. Execute as migrations.');
        }

        $dataChegada = $this->normalizarData($dataChegada);
        if ($dataChegada === null) {
            throw new \RuntimeException('Informe a data de chegada.');
        }

        $empresa = mb_substr(trim($empresa), 0, 255);
        if ($empresa === '') {
            throw new \RuntimeException('Selecione a empresa.');
        }

        $registros = $this->extrairRegistros($caminhoArquivo);
        if ($registros === []) {
            throw new \RuntimeException(
                'Não foi possível localizar as colunas Conhec, Orig, Remetente, Destinatário, Destino, Cubag, Frete, Vlr, Serviço, Vol, Vlr, Nota, Nota e C/F no PDF.'
            );
        }

        $documentoTomador = mb_substr(trim($documentoTomador), 0, 255);
        $existentes = $this->chavesExistentes();
        $nesteArquivo = [];
        $inseridos = 0;
        $ignorados = 0;

        foreach ($registros as $registro) {
            $conhec = mb_substr(trim((string) ($registro['conhec'] ?? $registro['frete'] ?? '')), 0, 255);
            if ($conhec === '' || $this->classeToken($conhec) !== null) {
                $ignorados++;
                continue;
            }

            $vlr = $this->paraDecimal($registro['vlr'] ?? null);
            $destino = $this->destinoCorrigido($this->textoOuNulo((string) ($registro['destino'] ?? ''), 255));
            $dados = [
                'data' => $dataChegada,
                'data_chegada' => $dataChegada,
                'empresa' => $empresa,
                'numero_documento_tomador' => $documentoTomador !== '' ? $documentoTomador : null,
                'conhec' => $conhec,
                'orig' => $this->textoOuNulo((string) ($registro['orig'] ?? ''), 255),
                'remetente' => $this->textoOuNulo((string) ($registro['remetente'] ?? ''), 255),
                'destinatario' => $this->textoOuNulo((string) ($registro['destinatario'] ?? ''), 255),
                'destino' => $destino,
                'cubag' => $this->textoOuNulo((string) ($registro['cubag'] ?? ''), 255),
                'frete' => $conhec,
                'vlr' => $vlr,
                'comissao' => $this->comissaoCentroSul($vlr, $destino),
                'servico' => $this->textoOuNulo($registro['servico'] ?? '', 255),
                'vol' => $this->textoOuNulo($registro['vol'] ?? '', 255),
                'vlr_2' => $this->paraDecimal($registro['vlr_2'] ?? null),
                'nota' => $this->textoOuNulo($registro['nota'] ?? '', 255),
                'nota_2' => $this->textoOuNulo($registro['nota_2'] ?? '', 255),
                'cf' => $this->textoOuNulo($registro['cf'] ?? '', 20),
            ];

            $chave = $this->chaveRegistro($dados);
            $nesteArquivo[$chave] = ($nesteArquivo[$chave] ?? 0) + 1;
            if ($nesteArquivo[$chave] <= ($existentes[$chave] ?? 0)) {
                $this->completarCamposCentroSul($dados);
                $this->atualizarComissaoExistente($dados);
                $ignorados++;
                continue;
            }

            TransportadoraManifesto::create($dados);
            $existentes[$chave] = ($existentes[$chave] ?? 0) + 1;
            $inseridos++;
        }

        if ($inseridos === 0) {
            if ($ignorados > 0) {
                throw new \RuntimeException('Todos os manifestos deste PDF já estavam na tabela. Nenhuma duplicata foi gravada.');
            }
            throw new \RuntimeException('Nenhum manifesto válido foi encontrado nas colunas do PDF.');
        }

        return [
            'inseridos' => $inseridos,
            'ignorados' => $ignorados,
            'total_lidos' => count($registros),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function extrairRegistros(string $caminhoArquivo): array
    {
        if (!is_file($caminhoArquivo)) {
            throw new \RuntimeException('Arquivo PDF não encontrado.');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($caminhoArquivo);
        $textoPosicao = '';
        $textoLivre = '';
        $porPosicao = [];
        try {
            $porPosicao = $this->extrairPorPosicao($pdf);
        } catch (\Throwable $e) {
            $porPosicao = [];
        }
        try {
            $textoPosicao = $this->textoPorLinhasDePosicao($pdf);
        } catch (\Throwable $e) {
            $textoPosicao = '';
        }
        try {
            $textoLivre = $this->normalizarTexto((string) $pdf->getText());
        } catch (\Throwable $e) {
            $textoLivre = '';
        }

        $registros = $porPosicao;
        if ($registros === []) {
            $candidatos = [
                $this->extrairPorTexto($textoPosicao),
                $this->extrairPorTexto($textoLivre),
            ];
            $melhor = -1;
            foreach ($candidatos as $lista) {
                $pontos = count($lista);
                if ($pontos > $melhor) {
                    $melhor = $pontos;
                    $registros = $lista;
                }
            }
        }

        $this->salvarDebug($textoPosicao, $textoLivre, $registros);

        return $registros;
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function extrairPorTexto(string $texto): array
    {
        $linhas = preg_split("/\n+/", $this->normalizarTexto($texto)) ?: [];
        $registros = [];
        $depoisDoCabecalho = false;

        foreach ($linhas as $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            if ($this->linhaEhCabecalho($linha)) {
                $depoisDoCabecalho = true;
                continue;
            }
            $registro = $this->registroDaLinhaTexto($linha);
            if ($registro === null) {
                continue;
            }
            if (!$depoisDoCabecalho && !$this->linhaTemDoisValores($linha)) {
                continue;
            }
            $registros[] = $registro;
        }

        return $registros;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function extrairPorPosicao(\Smalot\PdfParser\Document $pdf): array
    {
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
            $colunas = null;
            foreach ($linhas as $linha) {
                $detectadas = $this->detectarColunas($linha);
                if ($detectadas !== null) {
                    $colunas = $detectadas;
                    continue;
                }
                if ($colunas === null) {
                    $registroTexto = $this->registroDaLinhaTexto($this->juntarPontosNaLinha($linha));
                    if ($registroTexto !== null) {
                        $registros[] = $registroTexto;
                    }
                    continue;
                }
                $registro = $this->registroDaLinhaPosicao($linha, $colunas);
                if ($registro !== null) {
                    $registros[] = $registro;
                }
            }
        }

        return $registros;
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
            if ($yAtual === null || abs($ponto['y'] - $yAtual) <= 3.5) {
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
     * @return array<int, array{campo: string, x: float}>|null
     */
    private function detectarColunas(array $pontos): ?array
    {
        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        $colunas = [];
        $vistos = [];

        foreach ($pontos as $ponto) {
            $campo = $this->campoDoCabecalho($ponto['t']);
            if ($campo !== null && isset($vistos[$campo])) {
                continue;
            }
            if ($campo === null) {
                $campo = 'ignorar_' . count($colunas);
            }
            $vistos[$campo] = true;
            $colunas[] = [
                'campo' => $campo,
                'x' => $ponto['x'],
            ];
        }

        $campos = array_column($colunas, 'campo');
        if (!in_array('vlr', $campos, true) || !in_array('vol', $campos, true) || !in_array('cf', $campos, true)) {
            return null;
        }

        usort($colunas, fn ($a, $b) => $a['x'] <=> $b['x']);

        return $colunas;
    }

    private function campoDoCabecalho(string $texto): ?string
    {
        $normal = $this->semAcento(mb_strtolower(trim($texto)));
        $normal = preg_replace('/[^a-z0-9\/]/', '', $normal) ?? $normal;
        if (in_array($normal, ['conhec', 'conhecimento'], true)) {
            return 'conhec';
        }
        if (in_array($normal, ['orig', 'origem'], true)) {
            return 'orig';
        }
        if ($normal === 'remetente') {
            return 'remetente';
        }
        if ($normal === 'destinatario') {
            return 'destinatario';
        }
        if ($normal === 'destino') {
            return 'destino';
        }
        if (in_array($normal, ['cubag', 'cubagem'], true)) {
            return 'cubag';
        }
        if ($normal === 'frete') {
            return 'vlr';
        }
        if ($normal === 'vlrservico' || $normal === 'servico' || (str_contains($normal, 'vlr') && str_contains($normal, 'servico'))) {
            return 'servico';
        }
        if (in_array($normal, ['vol', 'volume', 'volumes'], true)) {
            return 'vol';
        }
        if ($normal === 'vlrnota' || (str_contains($normal, 'vlr') && str_contains($normal, 'nota'))) {
            return 'vlr_2';
        }
        if (in_array($normal, ['nota', 'nf', 'nfe'], true)) {
            return 'nota';
        }
        if (in_array($normal, ['c/f', 'cf'], true)) {
            return 'cf';
        }

        return null;
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $pontos
     * @param array<int, array{campo: string, x: float}> $colunas
     * @return array<string, string>|null
     */
    private function registroDaLinhaPosicao(array $pontos, array $colunas): ?array
    {
        foreach ($pontos as $ponto) {
            $normal = $this->semAcento(mb_strtolower($ponto['t']));
            if (str_contains($normal, 'totais') || str_contains($normal, 'observac')) {
                return null;
            }
        }

        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        $n = count($colunas);
        $textos = array_fill(0, $n, '');

        foreach ($pontos as $ponto) {
            $escolha = 0;
            $menor = INF;
            for ($i = 0; $i < $n; $i++) {
                $inicio = $i === 0 ? -INF : (($colunas[$i - 1]['x'] + $colunas[$i]['x']) / 2);
                $fim = $i === $n - 1 ? INF : (($colunas[$i]['x'] + $colunas[$i + 1]['x']) / 2);
                if ($ponto['x'] >= $inicio && $ponto['x'] < $fim) {
                    $escolha = $i;
                    $menor = 0;
                    break;
                }
                $dist = abs($ponto['x'] - $colunas[$i]['x']);
                if ($dist < $menor) {
                    $menor = $dist;
                    $escolha = $i;
                }
            }
            $textos[$escolha] = trim($textos[$escolha] . ' ' . $ponto['t']);
        }

        $registro = [];
        foreach ($colunas as $i => $coluna) {
            $registro[$coluna['campo']] = $textos[$i];
        }

        return $this->registroValido($registro) ? $registro : null;
    }

    private function linhaEhCabecalho(string $linha): bool
    {
        $normal = $this->semAcento(mb_strtolower($linha));
        $temFrete = str_contains($normal, 'frete');
        $temServico = str_contains($normal, 'servico');
        $temVol = preg_match('/\bvol\b/', $normal) === 1;

        return $temFrete && $temServico && $temVol;
    }

    /**
     * @return array<string, string>|null
     */
    private function registroDaLinhaTexto(string $linha): ?array
    {
        $linha = trim(preg_replace('/\s+/', ' ', $linha) ?? $linha);
        if ($linha === '' || $this->linhaEhCabecalho($linha)) {
            return null;
        }

        $dinheiro = '(\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2})';
        $padrao = '/^(\S+)\s+' . $dinheiro . '\s+(.+?)\s+(\S+)\s+' . $dinheiro . '(?:\s+(\S+))?(?:\s+(\S+))?(?:\s+(\S+))?\s*$/u';
        if (!preg_match($padrao, $linha, $m)) {
            return null;
        }

        $resto = [];
        foreach ([6, 7, 8] as $grupo) {
            $token = trim((string) ($m[$grupo] ?? ''));
            if ($token !== '') {
                $resto[] = $token;
            }
        }

        $cf = '';
        if ($resto !== [] && $this->tokenEhCf($resto[count($resto) - 1]) && count($resto) >= 2) {
            $cf = array_pop($resto);
        } elseif (count($resto) === 1 && $this->tokenEhCf($resto[0])) {
            $cf = $resto[0];
            $resto = [];
        }

        $registro = [
            'frete' => $m[1],
            'vlr' => $m[2],
            'servico' => trim($m[3]),
            'vol' => $m[4],
            'vlr_2' => $m[5],
            'nota' => $resto[0] ?? '',
            'nota_2' => $resto[1] ?? '',
            'cf' => $cf,
        ];

        return $this->registroValido($registro) ? $registro : null;
    }

    /**
     * @param array<string, string> $registro
     */
    private function registroValido(array $registro): bool
    {
        $frete = trim((string) ($registro['conhec'] ?? $registro['frete'] ?? ''));
        if ($frete === '' || $this->classeToken($frete) !== null) {
            return false;
        }
        $normal = $this->semAcento(mb_strtolower($frete));
        if (preg_match('/^(total|pagina|subtotal)/', $normal) === 1 || str_contains($normal, 'totais')) {
            return false;
        }
        $cf = strtoupper(trim((string) ($registro['cf'] ?? '')));
        if (!in_array($cf, ['C', 'F', 'C/F', 'CF'], true)) {
            return false;
        }

        return $this->paraDecimal($registro['vlr'] ?? null) !== null
            || $this->paraDecimal($registro['vlr_2'] ?? null) !== null;
    }

    private function linhaTemDoisValores(string $linha): bool
    {
        return preg_match_all('/\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2}/', $linha) >= 2;
    }

    private function classeToken(string $texto): ?string
    {
        $normal = $this->semAcento(mb_strtolower(trim($texto)));
        $normal = preg_replace('/[^a-z0-9\/]/', '', $normal) ?? $normal;
        if ($normal === 'frete') {
            return 'frete';
        }
        if (in_array($normal, ['vlr', 'valor', 'vl'], true)) {
            return 'vlr';
        }
        if (in_array($normal, ['servico', 'servicos'], true)) {
            return 'servico';
        }
        if (in_array($normal, ['vol', 'volume', 'volumes'], true)) {
            return 'vol';
        }
        if (in_array($normal, ['nota', 'nf', 'nfe'], true)) {
            return 'nota';
        }
        if (in_array($normal, ['c/f', 'cf', 'cf.'], true)) {
            return 'cf';
        }

        return null;
    }

    private function tokenEhCf(string $token): bool
    {
        return $this->classeToken($token) === 'cf' || preg_match('/^(?:c\/f|cf|c|f)$/i', trim($token)) === 1;
    }

    private function paraDecimal(mixed $texto): ?float
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return null;
        }
        if (!preg_match('/-?\d{1,3}(?:\.\d{3})*,\d{2}|-?\d+,\d{2}|-?\d+\.\d{2}/', $texto, $m)) {
            return null;
        }
        $numero = $m[0];
        if (str_contains($numero, ',')) {
            $numero = str_replace('.', '', $numero);
            $numero = str_replace(',', '.', $numero);
        }

        return round((float) $numero, 2);
    }

    private function comissaoCentroSul(?float $vlr, ?string $destino = null): ?float
    {
        if ($vlr === null) {
            return null;
        }

        $destinoNormal = preg_replace('/\s+/', ' ', $this->semAcento(mb_strtolower(trim((string) $destino)))) ?? '';
        $aliquota = 0.20;
        $minimo = 17.00;
        if (str_contains($destinoNormal, 'manoel vian')) {
            $aliquota = 0.25;
            $minimo = 26.00;
        } elseif (str_contains($destinoNormal, 'quarai')) {
            $aliquota = 0.30;
            $minimo = 26.00;
        }

        $comissao = round($vlr * 0.83 * $aliquota, 2);
        if ($minimo > 0 && $comissao < $minimo) {
            return $minimo;
        }

        return $comissao;
    }

    private function destinoCorrigido(?string $destino): ?string
    {
        if ($destino === null || $destino === '') {
            return $destino;
        }

        $corrigido = DestinoManifestoRte::formatar($destino);
        if (!in_array($corrigido, ['Alegrete', 'Quaraí', 'Manoel Viana'], true)) {
            return $destino;
        }

        return mb_substr($corrigido, 0, 255);
    }

    private function textoOuNulo(string $texto, int $limite): ?string
    {
        $texto = trim($texto);
        if ($texto === '') {
            return null;
        }

        return mb_substr($texto, 0, $limite);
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

    private function valorChave(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        if (!is_numeric($valor)) {
            return trim((string) $valor);
        }

        return number_format((float) $valor, 2, '.', '');
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function completarCamposCentroSul(array $dados): void
    {
        $consulta = TransportadoraManifesto::query()
            ->whereDate('data_chegada', (string) $dados['data_chegada'])
            ->where('empresa', (string) $dados['empresa'])
            ->where('frete', (string) $dados['frete']);
        if (!empty($dados['nota'])) {
            $consulta->where('nota', (string) $dados['nota']);
        }
        $consulta->where(function ($query) {
            $query->whereNull('orig')->orWhere('orig', '');
        })->update([
            'conhec' => $dados['conhec'],
            'orig' => $dados['orig'],
            'remetente' => $dados['remetente'],
            'destinatario' => $dados['destinatario'],
            'destino' => $dados['destino'],
            'cubag' => $dados['cubag'],
        ]);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function atualizarComissaoExistente(array $dados): void
    {
        $consulta = TransportadoraManifesto::query()
            ->whereDate('data_chegada', (string) $dados['data_chegada'])
            ->where('empresa', (string) $dados['empresa'])
            ->where('frete', (string) $dados['frete']);
        if (!empty($dados['nota'])) {
            $consulta->where('nota', (string) $dados['nota']);
        }
        $consulta->update([
            'comissao' => $dados['comissao'],
        ]);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function chaveRegistro(array $dados): string
    {
        return implode('|', [
            (string) ($dados['data_chegada'] ?? ''),
            mb_strtoupper((string) ($dados['empresa'] ?? '')),
            mb_strtoupper((string) ($dados['frete'] ?? '')),
            $this->valorChave($dados['vlr'] ?? null),
            mb_strtoupper((string) ($dados['servico'] ?? '')),
            mb_strtoupper((string) ($dados['vol'] ?? '')),
            $this->valorChave($dados['vlr_2'] ?? null),
            mb_strtoupper((string) ($dados['nota'] ?? '')),
            mb_strtoupper((string) ($dados['nota_2'] ?? '')),
            mb_strtoupper((string) ($dados['cf'] ?? '')),
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function chavesExistentes(): array
    {
        $chaves = [];
        foreach (TransportadoraManifesto::query()->get() as $item) {
            $data = $item->data_chegada ?? $item->data;
            $chave = $this->chaveRegistro([
                'data_chegada' => $data instanceof \DateTimeInterface ? $data->format('Y-m-d') : (string) $data,
                'empresa' => (string) ($item->empresa ?? ''),
                'frete' => (string) ($item->frete ?? ''),
                'vlr' => $item->vlr,
                'servico' => (string) ($item->servico ?? ''),
                'vol' => (string) ($item->vol ?? ''),
                'vlr_2' => $item->vlr_2,
                'nota' => (string) ($item->nota ?? ''),
                'nota_2' => (string) ($item->nota_2 ?? ''),
                'cf' => (string) ($item->cf ?? ''),
            ]);
            $chaves[$chave] = ($chaves[$chave] ?? 0) + 1;
        }

        return $chaves;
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
            foreach ($this->agruparLinhas($pontos) as $linha) {
                $linhas[] = $this->juntarPontosNaLinha($linha);
            }
        }

        return implode("\n", array_filter($linhas));
    }

    /**
     * @param array<int, array{x: float, t: string}> $pontos
     */
    private function juntarPontosNaLinha(array $pontos): string
    {
        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        $linha = '';
        $ultimoX = null;
        $ultimoTexto = '';
        foreach ($pontos as $ponto) {
            if ($linha !== '' && $ultimoX !== null) {
                $largura = max(2.5, mb_strlen($ultimoTexto) * 4.2);
                if (($ponto['x'] - $ultimoX) > ($largura + 1.5)) {
                    $linha .= ' ';
                }
            }
            $linha .= $ponto['t'];
            $ultimoX = $ponto['x'];
            $ultimoTexto = $ponto['t'];
        }

        return trim($linha);
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace("/[ \t]+/", ' ', $texto) ?? $texto;

        return trim($texto);
    }

    private function semAcento(string $texto): string
    {
        $mapa = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'ê' => 'e',
            'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u',
            'ç' => 'c',
        ];

        return strtr($texto, $mapa);
    }

    /**
     * @param array<int, array<string, string>> $registros
     */
    private function salvarDebug(string $textoPosicao, string $textoLivre, array $registros): void
    {
        try {
            $pasta = storage_path('app/manifesto-debug');
            if (!is_dir($pasta)) {
                mkdir($pasta, 0777, true);
            }
            file_put_contents(
                $pasta . DIRECTORY_SEPARATOR . 'ultimo.txt',
                "===== POSICAO =====\n" . $textoPosicao
                . "\n\n===== LIVRE =====\n" . $textoLivre
                . "\n\n===== REGISTROS =====\n" . json_encode($registros, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );
        } catch (\Throwable $e) {
            // debug auxiliar
        }
    }
}
