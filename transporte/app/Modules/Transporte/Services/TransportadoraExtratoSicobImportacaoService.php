<?php

namespace App\Modules\Transporte\Services;

use App\Modules\Transporte\Models\TransportadoraMovimentacao;
use Illuminate\Support\Facades\Schema;
use Smalot\PdfParser\Parser;

class TransportadoraExtratoSicobImportacaoService
{
    /**
     * PDF em tabela: títulos DATA, HISTÓRICO e VALOR na linha de cima.
     * Cada linha abaixo vira um registro:
     * DATA → data, HISTÓRICO → descricao, VALOR → valor.
     *
     * Formato típico:
     * DATA    HISTÓRICO                     VALOR
     * 25/06   SALDO ANTERIOR               0,00C
     *
     * @return array{inseridos: int, ignorados: int, total_lidos: int}
     */
    public function importar(string $caminhoArquivo, string $extensao = 'pdf'): array
    {
        if (!Schema::hasTable('transportadora_movimentacao')) {
            throw new \RuntimeException('A tabela transportadora_movimentacao ainda não existe. Execute as migrations.');
        }

        $extensao = strtolower(trim($extensao));
        if ($extensao !== 'pdf') {
            throw new \RuntimeException('Para Importar Extrato SICOB, selecione um arquivo em formato PDF.');
        }

        $registros = $this->extrairRegistrosDoPdf($caminhoArquivo);
        if ($registros === []) {
            throw new \RuntimeException(
                'Não foi possível localizar os títulos DATA, HISTÓRICO e VALOR com os registros na linha de baixo.'
            );
        }

        $ocorrenciasExistentes = $this->ocorrenciasExistentes();
        $ocorrenciasNesteArquivo = [];
        $inseridos = 0;
        $ignorados = 0;

        foreach ($registros as $registro) {
            $data = mb_substr(trim((string) ($registro['data'] ?? '')), 0, 255);
            $descricao = mb_substr(trim((string) ($registro['descricao'] ?? '')), 0, 255);
            $valorOriginal = trim((string) ($registro['valor'] ?? ''));
            if ($data === '' && $descricao === '' && $valorOriginal === '') {
                $ignorados++;
                continue;
            }
            if ($data === '') {
                $ignorados++;
                continue;
            }

            $tipoEvento = $this->classificarTipoEvento(
                $descricao,
                $valorOriginal,
                !empty($registro['lancamento_futuro'])
            );
            $valor = mb_substr($this->removerLetrasDoValor($valorOriginal), 0, 255);
            if ($valor === '' || $this->valorEhNulo($valor)) {
                $ignorados++;
                continue;
            }

            $dataCurta = $this->dataSomenteDiaMes($data);
            $chave = $this->chaveDuplicidade($data, $descricao, $valor);
            $chaveCurta = $dataCurta !== '' && $dataCurta !== $data
                ? $this->chaveDuplicidade($dataCurta, $descricao, $valor)
                : '';
            $ocorrenciasNesteArquivo[$chave] = ($ocorrenciasNesteArquivo[$chave] ?? 0) + 1;
            $jaNoBanco = ($ocorrenciasExistentes[$chave] ?? 0)
                + ($chaveCurta !== '' ? ($ocorrenciasExistentes[$chaveCurta] ?? 0) : 0);

            if ($ocorrenciasNesteArquivo[$chave] <= $jaNoBanco) {
                if ($chaveCurta !== '' && ($ocorrenciasExistentes[$chaveCurta] ?? 0) > 0) {
                    $consulta = TransportadoraMovimentacao::query()
                        ->where('data', $dataCurta)
                        ->where('valor', $valor);
                    if ($descricao === '') {
                        $consulta->where(function ($q) {
                            $q->whereNull('descricao')->orWhere('descricao', '');
                        });
                    } else {
                        $consulta->where('descricao', $descricao);
                    }
                    $consulta->limit(1)->update(['data' => $data]);
                    $ocorrenciasExistentes[$chaveCurta] = max(0, ($ocorrenciasExistentes[$chaveCurta] ?? 1) - 1);
                    $ocorrenciasExistentes[$chave] = ($ocorrenciasExistentes[$chave] ?? 0) + 1;
                }
                if ($this->ehTipoLancamentoFuturo($tipoEvento)) {
                    $this->atualizarTipoEventoExistente($data, $dataCurta, $descricao, $valor, $tipoEvento);
                }
                $ignorados++;
                continue;
            }

            $dados = [
                'data' => $data,
                'descricao' => $descricao !== '' ? $descricao : null,
                'valor' => $valor,
            ];
            if (Schema::hasColumn('transportadora_movimentacao', 'tipo_evento')) {
                $dados['tipo_evento'] = $tipoEvento;
            }
            if (Schema::hasColumn('transportadora_movimentacao', 'banco')) {
                $dados['banco'] = 'SICOB';
            }

            TransportadoraMovimentacao::create($dados);
            $ocorrenciasExistentes[$chave] = ($ocorrenciasExistentes[$chave] ?? 0) + 1;
            $inseridos++;
        }

        $limpeza = $this->limparNulosEDuplicados();

        if ($inseridos === 0 && $limpeza['nulos'] === 0 && $limpeza['duplicados'] === 0) {
            if ($ignorados > 0) {
                throw new \RuntimeException('Todos os lançamentos deste PDF já estavam na tabela ou estavam sem valor. Nenhuma duplicata foi gravada.');
            }
            throw new \RuntimeException('Nenhum registro válido foi encontrado abaixo dos títulos DATA, HISTÓRICO e VALOR.');
        }

        return [
            'inseridos' => $inseridos,
            'ignorados' => $ignorados,
            'total_lidos' => count($registros),
            'removidos_nulos' => $limpeza['nulos'],
            'removidos_duplicados' => $limpeza['duplicados'],
        ];
    }

    /**
     * @return array<int, array{data: string, descricao: string, valor: string}>
     */
    private function extrairRegistrosDoPdf(string $caminhoArquivo): array
    {
        if (!is_file($caminhoArquivo)) {
            throw new \RuntimeException('Arquivo PDF não encontrado.');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($caminhoArquivo);
        $texto = $this->normalizarTexto((string) $pdf->getText());

        $candidatos = [
            $this->extrairPorColunasDePosicao($pdf),
            $this->extrairPorLinhasTabuladas($texto),
            $this->extrairPorColunasEmpilhadas($texto),
        ];

        $registros = [];
        $melhorPontuacao = -1;
        foreach ($candidatos as $lista) {
            $pontuacao = $this->pontuarRegistros($lista);
            if ($pontuacao > $melhorPontuacao) {
                $melhorPontuacao = $pontuacao;
                $registros = $lista;
            }
        }

        $periodo = $this->extrairPeriodoDoPdf($pdf, $texto);
        $registros = $this->completarDatasDosRegistros($registros, $periodo);
        $registros = $this->aplicarLancamentosFuturosDoTexto($registros, $texto, $periodo);
        $this->salvarDebugTexto($texto, $registros, $periodo);

        return $registros;
    }

    /**
     * @param  array<int, array{data: string, descricao: string, valor: string}>  $registros
     */
    private function pontuarRegistros(array $registros): int
    {
        $pontos = 0;
        foreach ($registros as $registro) {
            $temData = trim((string) ($registro['data'] ?? '')) !== '';
            $temDescricao = trim((string) ($registro['descricao'] ?? '')) !== '';
            $temValor = trim((string) ($registro['valor'] ?? '')) !== '';
            if (!$temData) {
                continue;
            }
            $pontos += 2;
            if ($temDescricao) {
                $pontos += 3;
            }
            if ($temValor) {
                $pontos += 2;
            }
        }

        return $pontos;
    }

    /**
     * @return array<int, array{data: string, descricao: string, valor: string}>
     */
    private function extrairPorColunasDePosicao(\Smalot\PdfParser\Document $pdf): array
    {
        $linhasCelulas = [];
        $colunas = null;
        $emLancamentosFuturos = false;

        foreach ($pdf->getPages() as $page) {
            $linhas = $this->agruparPontosEmLinhas($this->pontosDaPagina($page));
            foreach ($linhas as $indice => $pontos) {
                $textoLinha = $this->juntarPontosNaLinha($pontos);
                if ($this->ehTituloLancamentosFuturos($textoLinha)) {
                    $emLancamentosFuturos = true;
                    continue;
                }
                $cabecalho = $this->detectarCabecalhoColunas($pontos);
                if ($cabecalho === null && isset($linhas[$indice + 1])) {
                    $cabecalho = $this->detectarCabecalhoColunas(array_merge($pontos, $linhas[$indice + 1]));
                }
                if ($cabecalho !== null) {
                    $colunas = $cabecalho;
                    continue;
                }
                if ($colunas === null) {
                    continue;
                }
                if ($this->ehLinhaRodape($textoLinha) || $this->linhaEhCabecalho($textoLinha)) {
                    continue;
                }
                $celulas = $this->celulasDaLinha($pontos, $colunas);
                if ($emLancamentosFuturos) {
                    $celulas['lancamento_futuro'] = true;
                }
                $linhasCelulas[] = $celulas;
            }
        }

        return $this->consolidarCelulasEmRegistros($linhasCelulas);
    }

    /**
     * @return array<int, array{x: float, y: float, t: string}>
     */
    private function pontosDaPagina(\Smalot\PdfParser\Page $page): array
    {
        try {
            $data = $page->getDataTm();
        } catch (\Throwable $e) {
            return [];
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

        return $pontos;
    }

    /**
     * @param  array<int, array{x: float, y: float, t: string}>  $pontos
     * @return array<int, array<int, array{x: float, y: float, t: string}>>
     */
    private function agruparPontosEmLinhas(array $pontos): array
    {
        $linhas = [];
        $atualY = null;
        $atual = [];
        foreach ($pontos as $ponto) {
            if ($atualY === null || abs($ponto['y'] - $atualY) <= 8) {
                if ($atualY === null) {
                    $atualY = $ponto['y'];
                }
                $atual[] = $ponto;
                continue;
            }
            $linhas[] = $atual;
            $atual = [$ponto];
            $atualY = $ponto['y'];
        }
        if ($atual !== []) {
            $linhas[] = $atual;
        }

        return $linhas;
    }

    /**
     * @param  array<int, array{x: float, y: float, t: string}>  $pontos
     * @return array{data: float, historico: float, valor: float}|null
     */
    private function detectarCabecalhoColunas(array $pontos): ?array
    {
        $texto = $this->juntarPontosNaLinha($pontos);
        if (!$this->linhaEhCabecalho($texto)) {
            return null;
        }

        $xs = [
            'data' => $this->xDoRotulo($pontos, ['data']),
            'historico' => $this->xDoRotulo($pontos, ['historico', 'histórico']),
            'valor' => $this->xDoRotulo($pontos, ['valor']),
        ];

        if ($xs['data'] === null || $xs['valor'] === null) {
            return null;
        }
        if ($xs['historico'] === null) {
            $xs['historico'] = $xs['data'] + (($xs['valor'] - $xs['data']) * 0.35);
        }

        return $xs;
    }

    /**
     * @param  array<int, array{x: float, y: float, t: string}>  $pontos
     * @param  array<int, string>  $rotulos
     */
    private function xDoRotulo(array $pontos, array $rotulos): ?float
    {
        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        $alvos = array_map(fn ($rotulo) => $this->normalizarChave($rotulo), $rotulos);

        foreach ($pontos as $ponto) {
            $token = $this->normalizarChave($ponto['t']);
            $compacto = str_replace(' ', '', $token);
            foreach ($alvos as $alvo) {
                if ($token === $alvo || $compacto === $alvo || str_starts_with($token, $alvo) || str_starts_with($compacto, $alvo)) {
                    return $ponto['x'];
                }
            }
        }

        $n = count($pontos);
        for ($i = 0; $i < $n; $i++) {
            $token = $this->normalizarChave($pontos[$i]['t']);
            if (mb_strlen($token) < 3) {
                continue;
            }
            foreach ($alvos as $alvo) {
                if (!str_starts_with($alvo, $token) && !str_starts_with($token, $alvo)) {
                    continue;
                }
                $acc = '';
                for ($j = $i; $j < $n; $j++) {
                    $acc .= $pontos[$j]['t'];
                    $accNorm = str_replace(' ', '', $this->normalizarChave($acc));
                    if ($accNorm === $alvo || str_starts_with($accNorm, $alvo)) {
                        return $pontos[$i]['x'];
                    }
                    if (mb_strlen($accNorm) > mb_strlen($alvo) + 8) {
                        break;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{x: float, y: float, t: string}>  $pontos
     * @param  array{data: float, historico: float, valor: float}  $colunas
     * @return array{data: string, descricao: string, valor: string}
     */
    private function celulasDaLinha(array $pontos, array $colunas): array
    {
        $celulas = ['data' => '', 'descricao' => '', 'valor' => ''];
        $meioDataHist = ($colunas['data'] + $colunas['historico']) / 2;
        $meioHistValor = ($colunas['historico'] + $colunas['valor']) / 2;

        usort($pontos, fn ($a, $b) => $a['x'] <=> $b['x']);
        foreach ($pontos as $ponto) {
            $textoPonto = trim($ponto['t']);
            if ($this->pareceData($textoPonto)) {
                $celulas['data'] = trim($celulas['data'] . ' ' . $textoPonto);
                continue;
            }
            if ($this->pareceValor($textoPonto) && $ponto['x'] >= $meioHistValor - 20) {
                $celulas['valor'] = trim($celulas['valor'] . ' ' . $textoPonto);
                continue;
            }
            if ($ponto['x'] < $meioDataHist) {
                $celulas['data'] = trim($celulas['data'] . ' ' . $textoPonto);
            } elseif ($ponto['x'] < $meioHistValor) {
                $celulas['descricao'] = trim($celulas['descricao'] . ' ' . $textoPonto);
            } else {
                $celulas['valor'] = trim($celulas['valor'] . ' ' . $textoPonto);
            }
        }

        return $this->normalizarCelulas($celulas);
    }

    /**
     * @param  array{data: string, descricao: string, valor: string}  $celulas
     * @return array{data: string, descricao: string, valor: string}
     */
    private function normalizarCelulas(array $celulas): array
    {
        $data = $this->extrairData($celulas['data'] ?? '');
        $descricao = trim((string) ($celulas['descricao'] ?? ''));
        $valor = $this->extrairValor($celulas['valor'] ?? '');

        if ($data === '') {
            $data = $this->extrairData($descricao);
            if ($data !== '') {
                $descricao = trim(preg_replace('/' . preg_quote($data, '/') . '/', '', $descricao, 1) ?? $descricao);
            }
        }
        if ($valor === '') {
            $valor = $this->extrairValor($descricao);
            if ($valor !== '') {
                $descricao = trim(preg_replace('/' . preg_quote($valor, '/') . '/', '', $descricao, 1) ?? $descricao);
            }
        }
        if ($descricao === '' && ($celulas['valor'] ?? '') !== '') {
            $resto = trim(str_replace($valor, '', (string) $celulas['valor']));
            if ($resto !== '' && !$this->pareceValor($resto)) {
                $descricao = $resto;
            }
        }

        return [
            'data' => $data,
            'descricao' => trim(preg_replace('/\s+/', ' ', $descricao) ?? $descricao),
            'valor' => $valor,
        ];
    }

    /**
     * @param  array<int, array{data: string, descricao: string, valor: string}>  $linhas
     * @return array<int, array{data: string, descricao: string, valor: string}>
     */
    private function consolidarCelulasEmRegistros(array $linhas): array
    {
        $registros = [];
        $aberto = null;
        $emLancamentosFuturos = false;
        foreach ($linhas as $linha) {
            $celulas = $this->normalizarCelulas($linha);
            $data = $celulas['data'];
            $descricao = $celulas['descricao'];
            $valor = $celulas['valor'];
            $textoLinha = trim(implode(' ', array_filter([$data, $descricao, $valor], fn ($parte) => trim((string) $parte) !== '')));
            if ($this->ehTituloLancamentosFuturos($descricao) || $this->ehTituloLancamentosFuturos($textoLinha)) {
                if ($aberto !== null) {
                    $registros[] = $aberto;
                    $aberto = null;
                }
                $emLancamentosFuturos = true;
                continue;
            }
            if ($this->ehLinhaIrrelevante($data, $descricao, $valor)) {
                continue;
            }

            $ehFuturo = $emLancamentosFuturos || !empty($linha['lancamento_futuro']);
            if ($data !== '') {
                if ($aberto !== null) {
                    $registros[] = $aberto;
                }
                $aberto = [
                    'data' => $data,
                    'descricao' => $descricao,
                    'valor' => $valor,
                    'lancamento_futuro' => $ehFuturo,
                ];
                continue;
            }

            if ($aberto === null) {
                continue;
            }
            if ($descricao !== '') {
                $aberto['descricao'] = trim($aberto['descricao'] . ' ' . $descricao);
            }
            if ($valor !== '' && $aberto['valor'] === '') {
                $aberto['valor'] = $valor;
            }
            if ($ehFuturo) {
                $aberto['lancamento_futuro'] = true;
            }
        }
        if ($aberto !== null) {
            $registros[] = $aberto;
        }

        return array_values(array_filter($registros, function ($item) {
            return trim((string) ($item['data'] ?? '')) !== '';
        }));
    }

    /**
     * Lê a tabulação (tab ou vários espaços) abaixo dos títulos DATA / HISTÓRICO / VALOR.
     *
     * @return array<int, array{data: string, descricao: string, valor: string}>
     */
    private function extrairPorLinhasTabuladas(string $texto): array
    {
        $linhas = preg_split("/\n+/", $texto) ?: [];
        $linhas = array_values(array_filter(array_map('trim', $linhas), fn ($linha) => $linha !== ''));
        $coletando = false;
        $celulas = [];
        $linhasComPadrao = 0;
        $emLancamentosFuturos = false;

        foreach ($linhas as $indice => $linha) {
            if ($this->ehTituloLancamentosFuturos($linha)) {
                $emLancamentosFuturos = true;
                $coletando = true;
                continue;
            }
            if ($this->linhaEhCabecalho($linha)) {
                $coletando = true;
                continue;
            }
            if (!$coletando && $this->titulosSeparados($linhas, $indice)) {
                $coletando = true;
                continue;
            }

            $parsed = $this->parsearLinhaTabulada($linha);
            if ($parsed !== null && $parsed['data'] !== '') {
                $linhasComPadrao++;
                $coletando = true;
                if ($emLancamentosFuturos) {
                    $parsed['lancamento_futuro'] = true;
                }
                $celulas[] = $parsed;
                continue;
            }

            if (!$coletando || $this->ehLinhaRodape($linha)) {
                continue;
            }

            $celula = [
                'data' => $this->extrairData($linha),
                'descricao' => $linha,
                'valor' => $this->extrairValor($linha),
            ];
            if ($emLancamentosFuturos) {
                $celula['lancamento_futuro'] = true;
            }
            $celulas[] = $celula;
        }

        $registros = $this->consolidarCelulasEmRegistros($celulas);
        if ($linhasComPadrao === 0 && $registros === []) {
            return [];
        }

        return $registros;
    }

    /**
     * Quando o PDF devolve uma coluna por vez: todos os valores abaixo de DATA,
     * depois os abaixo de HISTÓRICO, depois os abaixo de VALOR.
     *
     * @return array<int, array{data: string, descricao: string, valor: string}>
     */
    private function extrairPorColunasEmpilhadas(string $texto): array
    {
        $linhas = preg_split("/\n+/", $texto) ?: [];
        $linhas = array_values(array_filter(array_map('trim', $linhas), fn ($linha) => $linha !== ''));

        $indiceData = $indiceHistorico = $indiceValor = null;
        foreach ($linhas as $indice => $linha) {
            $chave = str_replace(' ', '', $this->normalizarChave($linha));
            if ($indiceData === null && ($chave === 'data' || $chave === 'dat')) {
                $indiceData = $indice;
            } elseif ($indiceHistorico === null && (str_starts_with($chave, 'historico') || $chave === 'historico')) {
                $indiceHistorico = $indice;
            } elseif ($indiceValor === null && (str_starts_with($chave, 'valor') || $chave === 'valor')) {
                $indiceValor = $indice;
            }
        }
        if ($indiceData === null || $indiceHistorico === null || $indiceValor === null) {
            return [];
        }
        if ($indiceData === $indiceHistorico || $indiceHistorico === $indiceValor || $indiceData === $indiceValor) {
            return [];
        }

        $datas = $this->coletarValoresAbaixoDoTitulo($linhas, $indiceData, [$indiceHistorico, $indiceValor]);
        $historicos = $this->coletarValoresAbaixoDoTitulo($linhas, $indiceHistorico, [$indiceData, $indiceValor]);
        $valores = $this->coletarValoresAbaixoDoTitulo($linhas, $indiceValor, [$indiceData, $indiceHistorico]);

        $datas = array_values(array_filter($datas, fn ($item) => $this->pareceData($item) || $this->extrairData($item) !== ''));
        $valores = array_values(array_filter($valores, fn ($item) => $this->pareceValor($item) || $this->extrairValor($item) !== ''));
        $historicos = array_values(array_filter($historicos, function ($item) {
            return !$this->linhaEhCabecalho($item) && !$this->ehLinhaRodape($item);
        }));

        $total = max(count($datas), count($historicos), count($valores));
        if ($total === 0) {
            return [];
        }

        $registros = [];
        for ($i = 0; $i < $total; $i++) {
            $data = $this->extrairData((string) ($datas[$i] ?? ''));
            $descricao = trim((string) ($historicos[$i] ?? ''));
            $valor = $this->extrairValor((string) ($valores[$i] ?? ''));
            if ($data === '' && $descricao === '' && $valor === '') {
                continue;
            }
            $registros[] = [
                'data' => $data,
                'descricao' => $descricao,
                'valor' => $valor,
            ];
        }

        return array_values(array_filter($registros, fn ($item) => $item['data'] !== ''));
    }

    /**
     * @param  array<int, string>  $linhas
     * @param  array<int, int>  $outrosTitulos
     * @return array<int, string>
     */
    private function coletarValoresAbaixoDoTitulo(array $linhas, int $indiceTitulo, array $outrosTitulos): array
    {
        $valores = [];
        $fim = count($linhas);
        foreach ($outrosTitulos as $outro) {
            if ($outro > $indiceTitulo && $outro < $fim) {
                $fim = $outro;
            }
        }
        for ($i = $indiceTitulo + 1; $i < $fim; $i++) {
            $linha = trim($linhas[$i]);
            if ($linha === '' || $this->linhaEhCabecalho($linha) || $this->ehLinhaRodape($linha)) {
                continue;
            }
            if ($this->ehTituloAvulso($linha)) {
                break;
            }
            $valores[] = $linha;
        }

        return $valores;
    }

    private function ehTituloAvulso(string $texto): bool
    {
        $chave = str_replace(' ', '', $this->normalizarChave($texto));

        return in_array($chave, ['data', 'historico', 'valor', 'documento', 'doc', 'lancamento'], true)
            || str_starts_with($chave, 'historico')
            || str_starts_with($chave, 'valor');
    }

    /**
     * @param  array<int, string>  $linhas
     */
    private function titulosSeparados(array $linhas, int $indice): bool
    {
        $bloco = [];
        for ($i = $indice; $i < $indice + 5 && $i < count($linhas); $i++) {
            $bloco[] = $linhas[$i];
        }

        return $this->linhaEhCabecalho(implode(' ', $bloco));
    }

    /**
     * @return array{data: string, descricao: string, valor: string}|null
     */
    private function parsearLinhaTabulada(string $linha): ?array
    {
        $linha = trim($linha);
        if ($linha === '' || $this->linhaEhCabecalho($linha)) {
            return null;
        }

        $partes = [];
        if (str_contains($linha, "\t")) {
            $partes = preg_split("/\t+/", $linha) ?: [];
        }
        if (count($partes) < 2) {
            $partes = preg_split('/\s{2,}/', $linha) ?: [];
        }
        $partes = array_values(array_filter(array_map('trim', $partes), fn ($parte) => $parte !== ''));
        if (count($partes) >= 2) {
            $montado = $this->montarRegistroDePartes($partes);
            if ($montado !== null) {
                return $montado;
            }
        }

        if (preg_match(
            '/^(\d{1,2}\/\d{1,2}(?:\/\d{2,4})?)\s+(.+?)\s+(\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2})\s*([CD*])?\s*$/iu',
            $linha,
            $match
        )) {
            return [
                'data' => $match[1],
                'descricao' => trim($match[2]),
                'valor' => $this->juntarValorSufixo($match[3], $match[4] ?? ''),
            ];
        }

        if (preg_match(
            '/^(\d{1,2}\/\d{1,2}(?:\/\d{2,4})?)(.+?)(\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2})\s*([CD*])?\s*$/iu',
            $linha,
            $match
        )) {
            $descricao = trim($match[2]);
            if ($descricao !== '') {
                return [
                    'data' => $match[1],
                    'descricao' => $descricao,
                    'valor' => $this->juntarValorSufixo($match[3], $match[4] ?? ''),
                ];
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $partes
     * @return array{data: string, descricao: string, valor: string}|null
     */
    private function montarRegistroDePartes(array $partes): ?array
    {
        $data = '';
        $valor = '';
        $descricaoPartes = [];
        foreach ($partes as $indice => $parte) {
            if ($data === '' && $this->pareceData($parte)) {
                $data = $this->extrairData($parte);
                continue;
            }
            if ($this->pareceValor($parte) && ($indice === count($partes) - 1 || $valor === '')) {
                $valor = $this->extrairValor($parte);
                continue;
            }
            $descricaoPartes[] = $parte;
        }
        if ($data === '') {
            return null;
        }

        return [
            'data' => $data,
            'descricao' => trim(implode(' ', $descricaoPartes)),
            'valor' => $valor,
        ];
    }

    private function juntarValorSufixo(string $numero, string $sufixo): string
    {
        $numero = trim($numero);
        $sufixo = trim($sufixo);

        return $sufixo !== '' ? $numero . $sufixo : $numero;
    }

    /**
     * @param  array<int, array{x: float, y: float, t: string}>  $pontos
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
                    $linha .= '  ';
                }
            }
            $linha .= $ponto['t'];
            $ultimoX = $ponto['x'];
            $ultimoTexto = $ponto['t'];
        }

        return trim($linha);
    }

    private function linhaEhCabecalho(string $texto): bool
    {
        if ($this->extrairData($texto) !== '') {
            return false;
        }
        $compacta = str_replace(' ', '', $this->normalizarChave($texto));

        return str_contains($compacta, 'data')
            && str_contains($compacta, 'historico')
            && str_contains($compacta, 'valor');
    }

    private function ehLinhaIrrelevante(string $data, string $descricao, string $valor): bool
    {
        if ($data !== '' || $valor !== '') {
            return false;
        }
        $chave = $this->normalizarChave($descricao);
        if ($chave === '') {
            return true;
        }
        if ($this->ehTituloLancamentosFuturos($descricao)) {
            return true;
        }

        return (bool) preg_match('/(sicoob|sicob|cooperativa|agencia|conta corrente|cnpj|cpf|pagina|www\.|http)/u', $chave);
    }

    private function ehLinhaRodape(string $texto): bool
    {
        $chave = $this->normalizarChave($texto);
        if ($chave === '') {
            return true;
        }
        if ($this->linhaEhCabecalho($texto) || $this->pareceData($texto) || $this->parsearLinhaTabulada($texto) !== null) {
            return false;
        }

        return (bool) preg_match('/^(pagina|page|sicob|sicoob|agencia|conta corrente|www\.|http)/u', $chave);
    }

    private function pareceData(string $texto): bool
    {
        return (bool) preg_match('/^\d{1,2}\/\d{1,2}(?:\/\d{2,4})?$/', trim($texto));
    }

    private function pareceValor(string $texto): bool
    {
        $texto = trim(str_replace(['R$', 'r$'], '', $texto));

        return (bool) preg_match('/^\(?[+-]?\d{1,3}(?:\.\d{3})*,\d{2}\)?\s*[CD*]?$/i', $texto)
            || (bool) preg_match('/^\(?[+-]?\d+,\d{2}\)?\s*[CD*]?$/i', $texto);
    }

    private function extrairData(string $texto): string
    {
        if (preg_match('/\b(\d{1,2}\/\d{1,2}\/\d{4})\b/', $texto, $match)) {
            return $match[1];
        }
        if (preg_match('/\b(\d{1,2}\/\d{1,2}\/\d{2})\b/', $texto, $match)) {
            $partes = explode('/', $match[1]);

            return sprintf('%s/%s/20%s', $partes[0], $partes[1], $partes[2]);
        }
        if (preg_match('/(?<![\d])(\d{1,2}\/\d{1,2})(?![\d\/])/', $texto, $match)) {
            return $match[1];
        }

        return '';
    }

    private function extrairValor(string $texto): string
    {
        $texto = trim(str_replace(['R$', 'r$'], '', $texto));
        if (preg_match('/\(([+-]?\d{1,3}(?:\.\d{3})*,\d{2}|[+-]?\d+,\d{2})\)\s*([CD*])?/i', $texto, $match)) {
            return $this->juntarValorSufixo($match[1], $match[2] ?? '');
        }
        if (preg_match('/([+-]?\d{1,3}(?:\.\d{3})*,\d{2})\s*([CD*])?/i', $texto, $match)) {
            return $this->juntarValorSufixo($match[1], $match[2] ?? '');
        }
        if (preg_match('/([+-]?\d+,\d{2})\s*([CD*])?/i', $texto, $match)) {
            return $this->juntarValorSufixo($match[1], $match[2] ?? '');
        }

        return '';
    }

    private function normalizarChave(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $texto = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
            'é' => 'e', 'ê' => 'e',
            'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
        $texto = preg_replace('/[^a-z0-9]+/i', ' ', $texto) ?? $texto;

        return trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace("/\n{3,}/", "\n\n", $texto) ?? $texto;

        return trim($texto);
    }

    /**
     * Lê o título PERÍODO que fica antes de DATA / HISTÓRICO / VALOR
     * e devolve o intervalo de datas para completar o ano.
     *
     * @return array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}|null
     */
    private function extrairPeriodoDoPdf(\Smalot\PdfParser\Document $pdf, string $texto): ?array
    {
        $doTexto = $this->extrairPeriodoDoTexto($texto);
        if ($doTexto !== null) {
            return $doTexto;
        }

        foreach ($pdf->getPages() as $page) {
            $linhas = $this->agruparPontosEmLinhas($this->pontosDaPagina($page));
            foreach ($linhas as $indice => $pontos) {
                $linha = $this->juntarPontosNaLinha($pontos);
                if ($this->linhaEhCabecalho($linha)) {
                    break 2;
                }
                if (!$this->linhaTemTituloPeriodo($linha)) {
                    continue;
                }
                $periodo = $this->parsearLinhaPeriodo($linha);
                if ($periodo !== null) {
                    return $periodo;
                }
                if (isset($linhas[$indice + 1])) {
                    $periodo = $this->parsearLinhaPeriodo($this->juntarPontosNaLinha($linhas[$indice + 1]));
                    if ($periodo !== null) {
                        return $periodo;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @return array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}|null
     */
    private function extrairPeriodoDoTexto(string $texto): ?array
    {
        $linhas = preg_split("/\n+/", $texto) ?: [];
        $antesDoCabecalho = [];
        foreach ($linhas as $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            if ($this->linhaEhCabecalho($linha)) {
                break;
            }
            $antesDoCabecalho[] = $linha;
        }

        $bloco = implode("\n", $antesDoCabecalho);
        if (preg_match('/per[iíì]odo\s*:?\s*(.+)$/iu', $bloco, $match)) {
            $periodo = $this->parsearLinhaPeriodo($match[1]);
            if ($periodo !== null) {
                return $periodo;
            }
        }

        foreach ($antesDoCabecalho as $indice => $linha) {
            if (!$this->linhaTemTituloPeriodo($linha)) {
                continue;
            }
            $periodo = $this->parsearLinhaPeriodo($linha);
            if ($periodo !== null) {
                return $periodo;
            }
            if (isset($antesDoCabecalho[$indice + 1])) {
                $periodo = $this->parsearLinhaPeriodo($antesDoCabecalho[$indice + 1]);
                if ($periodo !== null) {
                    return $periodo;
                }
            }
        }

        return null;
    }

    private function linhaTemTituloPeriodo(string $texto): bool
    {
        $chave = str_replace(' ', '', $this->normalizarChave($texto));

        return str_contains($chave, 'periodo');
    }

    /**
     * @return array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}|null
     */
    private function parsearLinhaPeriodo(string $texto): ?array
    {
        if (preg_match(
            '/(\d{1,2}\/\d{1,2}\/\d{2,4})\s*(?:[-–—]|a|à|ate|até)\s*(\d{1,2}\/\d{1,2}\/\d{2,4})/iu',
            $texto,
            $match
        )) {
            $inicio = $this->parsearPartesData($match[1]);
            $fim = $this->parsearPartesData($match[2]);
            if ($inicio !== null && $fim !== null && $inicio['ano'] !== null && $fim['ano'] !== null) {
                return ['inicio' => $inicio, 'fim' => $fim];
            }
        }

        if (preg_match('/(\d{1,2}\/\d{1,2}\/\d{2,4})/', $texto, $match)) {
            $unica = $this->parsearPartesData($match[1]);
            if ($unica !== null && $unica['ano'] !== null) {
                return ['inicio' => $unica, 'fim' => $unica];
            }
        }

        return null;
    }

    /**
     * @return array{dia: int, mes: int, ano: int|null}|null
     */
    private function parsearPartesData(string $data): ?array
    {
        if (!preg_match('/^(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?$/', trim($data), $match)) {
            return null;
        }

        $dia = (int) $match[1];
        $mes = (int) $match[2];
        if ($dia < 1 || $dia > 31 || $mes < 1 || $mes > 12) {
            return null;
        }

        $ano = null;
        if (isset($match[3]) && $match[3] !== '') {
            $ano = (int) $match[3];
            if ($ano < 100) {
                $ano += 2000;
            }
        }

        return ['dia' => $dia, 'mes' => $mes, 'ano' => $ano];
    }

    /**
     * @param  array<int, array{data: string, descricao: string, valor: string}>  $registros
     * @param  array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}|null  $periodo
     * @return array<int, array{data: string, descricao: string, valor: string}>
     */
    private function completarDatasDosRegistros(array $registros, ?array $periodo): array
    {
        if ($periodo === null) {
            return $registros;
        }

        foreach ($registros as $indice => $registro) {
            $registros[$indice]['data'] = $this->completarDataComAno((string) ($registro['data'] ?? ''), $periodo);
        }

        return $registros;
    }

    /**
     * @param  array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}  $periodo
     */
    private function completarDataComAno(string $data, array $periodo): string
    {
        $partes = $this->parsearPartesData($data);
        if ($partes === null) {
            return $data;
        }
        if ($partes['ano'] !== null) {
            return sprintf('%02d/%02d/%04d', $partes['dia'], $partes['mes'], $partes['ano']);
        }

        $ano = (int) $periodo['inicio']['ano'];
        $anoFim = (int) $periodo['fim']['ano'];
        if ($ano !== $anoFim) {
            $ano = $partes['mes'] >= (int) $periodo['inicio']['mes'] ? $ano : $anoFim;
        }

        return sprintf('%02d/%02d/%04d', $partes['dia'], $partes['mes'], $ano);
    }

    private function dataSomenteDiaMes(string $data): string
    {
        $partes = $this->parsearPartesData($data);
        if ($partes === null) {
            return '';
        }

        return sprintf('%02d/%02d', $partes['dia'], $partes['mes']);
    }

    private function ehTituloLancamentosFuturos(string $texto): bool
    {
        $chave = str_replace(' ', '', $this->normalizarChave($texto));

        return $chave !== '' && str_contains($chave, 'lancamentosfuturos');
    }

    private function ehFimTrechoLancamentosFuturos(string $texto): bool
    {
        $chave = $this->normalizarChave($texto);
        if ($chave === '') {
            return false;
        }

        return (bool) preg_match('/(extratos emitidos|ouvidoria|sac |www\.|http)/u', $chave);
    }

    private function ehTipoLancamentoFuturo(string $tipo): bool
    {
        $tipo = str_replace(' ', '', $this->normalizarChave($tipo));

        return $tipo === 'lancfuturo' || str_contains($tipo, 'lancfuturo');
    }

    /**
     * @param  array<int, array{data: string, descricao: string, valor: string, lancamento_futuro?: bool}>  $registros
     * @param  array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}|null  $periodo
     * @return array<int, array{data: string, descricao: string, valor: string, lancamento_futuro?: bool}>
     */
    private function aplicarLancamentosFuturosDoTexto(array $registros, string $texto, ?array $periodo): array
    {
        $trecho = $this->trechoAposLancamentosFuturos($texto);
        if ($trecho === '') {
            return $registros;
        }

        $futuros = $this->extrairPorLinhasTabuladas($trecho);
        $futuros = $this->completarDatasDosRegistros($futuros, $periodo);
        foreach ($futuros as $futuro) {
            $valor = $this->removerLetrasDoValor((string) ($futuro['valor'] ?? ''));
            if ($valor === '' || $this->valorEhNulo($valor)) {
                continue;
            }
            $indice = $this->indiceRegistroCorrespondente($registros, $futuro);
            if ($indice !== null) {
                $registros[$indice]['lancamento_futuro'] = true;
                continue;
            }
            $futuro['lancamento_futuro'] = true;
            $registros[] = $futuro;
        }

        return $registros;
    }

    private function trechoAposLancamentosFuturos(string $texto): string
    {
        $linhas = preg_split("/\n+/", $texto) ?: [];
        $depois = [];
        $pegou = false;
        foreach ($linhas as $linha) {
            $linha = trim((string) $linha);
            if ($linha === '') {
                continue;
            }
            if (!$pegou) {
                if ($this->ehTituloLancamentosFuturos($linha)) {
                    $pegou = true;
                }
                continue;
            }
            if ($this->ehFimTrechoLancamentosFuturos($linha)) {
                break;
            }
            $depois[] = $linha;
        }

        return implode("\n", $depois);
    }

    /**
     * @param  array<int, array{data: string, descricao: string, valor: string, lancamento_futuro?: bool}>  $registros
     * @param  array{data: string, descricao: string, valor: string}  $alvo
     */
    private function indiceRegistroCorrespondente(array $registros, array $alvo): ?int
    {
        $dataAlvo = $this->dataSomenteDiaMes((string) ($alvo['data'] ?? ''));
        $valorAlvo = $this->removerLetrasDoValor((string) ($alvo['valor'] ?? ''));
        $assinaturaAlvo = $this->assinaturaHistorico((string) ($alvo['descricao'] ?? ''));
        $encontrado = null;

        foreach ($registros as $indice => $registro) {
            $data = $this->dataSomenteDiaMes((string) ($registro['data'] ?? ''));
            $valor = $this->removerLetrasDoValor((string) ($registro['valor'] ?? ''));
            $assinatura = $this->assinaturaHistorico((string) ($registro['descricao'] ?? ''));
            if ($dataAlvo !== '' && $data !== $dataAlvo) {
                continue;
            }
            if ($valorAlvo !== '' && $valor !== $valorAlvo) {
                continue;
            }
            if ($assinaturaAlvo !== '' && $assinatura !== '' && !$this->assinaturasHistoricoCompativeis($assinaturaAlvo, $assinatura)) {
                continue;
            }
            $encontrado = $indice;
        }

        return $encontrado;
    }

    private function assinaturaHistorico(string $descricao): string
    {
        $partes = preg_split('/\s+/', $this->normalizarChave($descricao)) ?: [];
        $partes = array_values(array_filter($partes, function ($parte) {
            return $parte !== '' && $parte !== 'doc' && !preg_match('/^\d+$/', $parte);
        }));

        return trim(implode(' ', array_slice($partes, 0, 3)));
    }

    private function assinaturasHistoricoCompativeis(string $a, string $b): bool
    {
        return str_contains($a, $b) || str_contains($b, $a);
    }

    private function atualizarTipoEventoExistente(string $data, string $dataCurta, string $descricao, string $valor, string $tipoEvento): void
    {
        if (!Schema::hasColumn('transportadora_movimentacao', 'tipo_evento')) {
            return;
        }

        $consulta = TransportadoraMovimentacao::query()->where('valor', $valor);
        $consulta->where(function ($q) use ($data, $dataCurta) {
            $q->where('data', $data);
            if ($dataCurta !== '' && $dataCurta !== $data) {
                $q->orWhere('data', $dataCurta);
            }
        });
        if ($descricao === '') {
            $consulta->where(function ($q) {
                $q->whereNull('descricao')->orWhere('descricao', '');
            });
        } else {
            $consulta->where('descricao', $descricao);
        }
        $consulta->where(function ($q) use ($tipoEvento) {
            $q->whereNull('tipo_evento')->orWhere('tipo_evento', '!=', $tipoEvento);
        });
        $consulta->limit(1)->update(['tipo_evento' => $tipoEvento]);
    }

    /**
     * @param  array<int, array{data: string, descricao: string, valor: string}>  $registros
     * @param  array{inicio: array{dia: int, mes: int, ano: int}, fim: array{dia: int, mes: int, ano: int}}|null  $periodo
     */
    private function salvarDebugTexto(string $texto, array $registros = [], ?array $periodo = null): void
    {
        $pasta = storage_path('app/sicob-debug');
        if (!is_dir($pasta)) {
            mkdir($pasta, 0777, true);
        }
        file_put_contents($pasta . '/ultimo-texto.txt', $texto);
        file_put_contents(
            $pasta . '/ultimo-registros.json',
            json_encode([
                'periodo' => $periodo,
                'registros' => $registros,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * @return array{nulos: int, duplicados: int}
     */
    public function limparNulosEDuplicados(): array
    {
        $nulos = TransportadoraMovimentacao::query()
            ->where(function ($query) {
                $query->whereNull('valor')
                    ->orWhere('valor', '')
                    ->orWhereRaw('TRIM(valor) = ?', [''])
                    ->orWhereRaw('UPPER(TRIM(valor)) = ?', ['NULL'])
                    ->orWhereRaw('UPPER(TRIM(valor)) = ?', ['(NULL)']);
            })
            ->delete();

        return [
            'nulos' => (int) $nulos,
            'duplicados' => 0,
        ];
    }

    private function valorEhNulo(string $valor): bool
    {
        $valor = strtoupper(trim($valor));

        return $valor === '' || $valor === 'NULL' || $valor === '(NULL)';
    }

    /**
     * @return array<string, int>
     */
    private function ocorrenciasExistentes(): array
    {
        $ocorrencias = [];
        foreach (TransportadoraMovimentacao::query()->get(['data', 'descricao', 'valor']) as $item) {
            $chave = $this->chaveDuplicidade(
                (string) $item->data,
                (string) $item->descricao,
                (string) $item->valor
            );
            $ocorrencias[$chave] = ($ocorrencias[$chave] ?? 0) + 1;
        }

        return $ocorrencias;
    }

    private function classificarTipoEvento(string $descricao, string $valor, bool $lancamentoFuturo = false): string
    {
        if ($lancamentoFuturo) {
            return 'Lanc futuro';
        }
        $chave = $this->normalizarChave($descricao);
        if (preg_match('/saldo\s+bloq/', $chave)) {
            return 'Saldo Bloq';
        }
        if (preg_match('/saldo\s+do\s+dia/', $chave)) {
            return 'Saldo do dia';
        }
        if (preg_match('/est\s+pix\s+emit/', $chave)) {
            return 'Credito';
        }
        if (preg_match('/pix\s*receb\s*outra/', $chave)) {
            return 'Credito';
        }
        if (preg_match('/pix\s+emit\s+outra/', $chave)) {
            return 'Debito';
        }
        if ($this->descricaoIndicaCredito($chave)) {
            return 'Credito';
        }

        $valorSufixo = strtoupper(trim($valor));
        if (preg_match('/D\s*$/', $valorSufixo)) {
            return 'Debito';
        }
        if (preg_match('/C\s*$/', $valorSufixo)) {
            return 'Credito';
        }

        if (preg_match('/(pix emit|pagamento pix|deb |deb\.|saq |tarifa|comp visa|visa electro|ted emit|pagto)/', $chave)) {
            return 'Debito';
        }
        if (preg_match('/(pix receb|recebimento pix)/', $chave)) {
            return 'Credito';
        }

        if (preg_match('/[A-Za-z]/', $valor)) {
            return 'Credito';
        }

        return 'Debito';
    }

    private function descricaoIndicaCredito(string $chave): bool
    {
        return (bool) preg_match('/\bcreditos?\b/', $chave)
            || (bool) preg_match('/\bcreds?\b/', $chave)
            || (bool) preg_match('/\bcre\b/', $chave)
            || (bool) preg_match('/saldo\s+anterior/', $chave)
            || (bool) preg_match('/devolucao\s+pix/', $chave)
            || (bool) preg_match('/transf\s+receb\s+pix/', $chave)
            || (bool) preg_match('/pix\s*receb\s*outra/', $chave)
            || (bool) preg_match('/receb\s+pix/', $chave);
    }

    public function reclassificarTiposEventoExistentes(): int
    {
        return $this->reclassificarTiposEventoTabela(TransportadoraMovimentacao::query());
    }

    private function reclassificarTiposEventoTabela($consulta): int
    {
        $atualizados = 0;
        foreach ($consulta->get() as $item) {
            if ($this->ehTipoLancamentoFuturo((string) $item->tipo_evento)) {
                continue;
            }
            $tipo = $this->classificarTipoEvento(
                (string) $item->descricao,
                (string) $item->valor
            );
            if ((string) $item->tipo_evento === $tipo) {
                continue;
            }
            $item->tipo_evento = $tipo;
            $item->save();
            $atualizados++;
        }

        return $atualizados;
    }

    private function removerLetrasDoValor(string $valor): string
    {
        $valor = preg_replace('/[A-Za-z]/', '', $valor) ?? $valor;

        return trim($valor);
    }

    private function chaveDuplicidade(string $data, string $descricao, string $valor): string
    {
        return mb_strtolower(trim($data) . '|' . trim($descricao) . '|' . trim($valor));
    }
}
