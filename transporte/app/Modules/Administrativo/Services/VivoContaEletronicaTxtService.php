<?php

namespace App\Modules\Administrativo\Services;

class VivoContaEletronicaTxtService
{
    /**
     * Lê a conta eletrônica Vivo (VIVO_1_conta_MMAA.TXT) e devolve os lançamentos
     * que a grade de tratamento exibe.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ler(string $caminho): array
    {
        $fh = fopen($caminho, 'rb');
        if ($fh === false) {
            throw new \RuntimeException('Não foi possível abrir o arquivo TXT da Vivo.');
        }

        $registros = [];
        $viuCabecalho = false;

        try {
            while (($bruta = fgets($fh)) !== false) {
                $linha = rtrim($bruta, "\r\n");
                if (strlen($linha) < 114) {
                    continue;
                }

                $tipo = substr($linha, 110, 4);
                $familia = substr($linha, 84, 4);

                if ($tipo === '010D') {
                    $viuCabecalho = true;
                    $item = $this->cabecalho($linha);
                    if ($item) {
                        $registros[] = $item;
                    }
                    continue;
                }

                if ($tipo === '011D') {
                    $item = $this->cliente($linha);
                    if ($item) {
                        $registros[] = $item;
                    }
                    continue;
                }

                if ($tipo === '110D' && $familia === '060B') {
                    $item = $this->resumoLinha($linha);
                    if ($item) {
                        $registros[] = $item;
                    }
                    continue;
                }

                if ($tipo === '225D' || $tipo === '510D') {
                    $item = $this->cobranca($linha, $tipo);
                    if ($item) {
                        $registros[] = $item;
                    }
                    continue;
                }

                if ($familia === '150V' || $familia === '150C' || $familia === '150M') {
                    $item = $this->uso($linha, $familia);
                    if ($item) {
                        $registros[] = $item;
                    }
                    continue;
                }

                if ($tipo === '052D') {
                    $item = $this->lancamentoConta($linha);
                    if ($item) {
                        $registros[] = $item;
                    }
                }
            }
        } finally {
            fclose($fh);
        }

        if (!$viuCabecalho || count($registros) < 2) {
            throw new \RuntimeException('O arquivo não está no layout da conta eletrônica Vivo (registro 010D não encontrado).');
        }

        return $registros;
    }

    private function cabecalho(string $linha): ?array
    {
        $total = $this->decimal(substr($linha, 543, 14));
        $emissao = $this->data(substr($linha, 205, 8));
        $vencimento = $this->data(substr($linha, 247, 8));

        return $this->base('010D', 'cabecalho', [
            'conta_arquivo' => trim(substr($linha, 0, 10)),
            'secao' => 'Total da fatura',
            'periodo_inicio' => $emissao,
            'periodo_fim' => $vencimento,
            'valor' => $total,
        ]);
    }

    private function cliente(string $linha): ?array
    {
        $nome = $this->texto(substr($linha, 178, 80));
        if ($nome === '') {
            return null;
        }

        $cnpj = null;
        if (preg_match('/\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}/', $linha, $m)) {
            $cnpj = $m[0];
        }

        return $this->base('011D', 'cabecalho', [
            'conta_arquivo' => trim(substr($linha, 0, 10)),
            'secao' => $nome,
            'destino' => $cnpj,
        ]);
    }

    private function resumoLinha(string $linha): ?array
    {
        $telefone = trim(substr($linha, 178, 16));
        if (!preg_match('/\d{2}-\d{4,5}-\d{4}/', $telefone)) {
            return null;
        }

        $plano = $this->texto(substr($linha, 248, 60));
        $valor = null;
        if (preg_match('/(-?\d+\.\d{2})/', substr($linha, 300), $m)) {
            $valor = (float) $m[1];
        }

        return $this->base('110D', 'resumo', [
            'conta_arquivo' => trim(substr($linha, 0, 10)),
            'telefone' => $telefone,
            'secao' => $plano,
            'valor' => $valor ?? 0,
        ]);
    }

    private function cobranca(string $linha, string $tipo): ?array
    {
        $telefone = $this->formatarTelefone(substr($linha, 30, 11));
        $trecho = substr($linha, 170);
        if (preg_match('/(-?\d+\.\d{2})\s+(-?\d+\.\d{2})\s+\d+([A-Z0-9].+?)\s{2,}(20\d{6})(20\d{6})/', $trecho, $m)) {
            return $this->base($tipo, 'cobranca', [
                'conta_arquivo' => trim(substr($linha, 0, 10)),
                'telefone' => $telefone,
                'secao' => $this->texto($m[3]),
                'valor' => (float) $m[1],
                'quantidade' => 1,
                'unidade' => 'UN',
                'periodo_inicio' => $this->data($m[4]),
                'periodo_fim' => $this->data($m[5]),
            ]);
        }

        if (!preg_match('/(-?\d+\.\d{2})\s+(-?\d+\.\d{2})\s+\d+([A-Z0-9].+?)\s{2,}/', $trecho, $m)) {
            return null;
        }

        return $this->base($tipo, 'cobranca', [
            'conta_arquivo' => trim(substr($linha, 0, 10)),
            'telefone' => $telefone,
            'secao' => $this->texto($m[3]),
            'valor' => (float) $m[1],
            'quantidade' => 1,
            'unidade' => 'UN',
        ]);
    }

    private function uso(string $linha, string $familia): ?array
    {
        $dataHora = substr($linha, 212, 14);
        if (!preg_match('/^20\d{12}$/', $dataHora)) {
            return null;
        }

        $tipo = $familia === '150V' ? '150V' : ($familia === '150C' ? '150C' : '150M');
        $secao = $familia === '150V'
            ? $this->ateEspacos(substr($linha, 64, 24))
            : $this->ateEspacos(substr($linha, 274, 28));

        return $this->base($tipo, 'uso', [
            'conta_arquivo' => trim(substr($linha, 0, 10)),
            'telefone' => $this->formatarTelefone(substr($linha, 30, 11)),
            'data_evento' => $this->dataHora($dataHora),
            'secao' => $secao !== '' ? $secao : $tipo,
            'destino' => $this->texto(substr($linha, 361, 16)) ?: null,
            'quantidade' => $this->decimal(substr($linha, 229, 12)),
            'unidade' => $this->texto(substr($linha, 242, 16)) ?: null,
            'valor' => $this->decimal(substr($linha, 294, 12)) ?? 0,
        ]);
    }

    private function lancamentoConta(string $linha): ?array
    {
        $resto = substr($linha, 114);
        if (!preg_match('/\s{2,}(-?\d+\.\d{2})\s+(-?\d+\.\d{2})([A-Z])?/', $resto, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $descricao = $this->texto(substr($resto, 0, $m[0][1]));
        if ($descricao === '') {
            return null;
        }

        $primeiro = (float) $m[1][0];
        $segundo = (float) $m[2][0];
        $marca = $m[3][0] ?? '';
        $quantidade = $primeiro;
        $valor = $segundo;
        $unidade = null;

        if ($marca === 'N') {
            $quantidade = null;
            $valor = $primeiro;
        }

        return $this->base('052D', 'conta', [
            'conta_arquivo' => trim(substr($linha, 0, 10)),
            'telefone' => null,
            'secao' => $descricao,
            'quantidade' => $quantidade,
            'unidade' => $unidade,
            'valor' => $valor,
        ]);
    }

    private function base(string $tipo, string $grupo, array $dados): array
    {
        return array_merge([
            'tipo_registro' => $tipo,
            'grupo' => $grupo,
            'conta_arquivo' => null,
            'telefone' => null,
            'data_evento' => null,
            'periodo_inicio' => null,
            'periodo_fim' => null,
            'secao' => null,
            'destino' => null,
            'quantidade' => null,
            'unidade' => null,
            'valor' => 0,
        ], $dados);
    }

    private function formatarTelefone(string $bruto): ?string
    {
        $digitos = preg_replace('/\D/', '', $bruto);
        if (strlen($digitos) === 11) {
            return substr($digitos, 0, 2) . '-' . substr($digitos, 2, 5) . '-' . substr($digitos, 7, 4);
        }
        if (strlen($digitos) === 10) {
            return substr($digitos, 0, 2) . '-' . substr($digitos, 2, 4) . '-' . substr($digitos, 6, 4);
        }

        return null;
    }

    private function data(string $ymd): ?string
    {
        if (!preg_match('/^20\d{6}$/', $ymd)) {
            return null;
        }
        $dt = \DateTime::createFromFormat('Ymd', $ymd);

        return $dt ? $dt->format('Y-m-d') : null;
    }

    private function dataHora(string $valor): ?string
    {
        $dt = \DateTime::createFromFormat('YmdHis', $valor);

        return $dt ? $dt->format('Y-m-d H:i:s') : null;
    }

    private function decimal(string $valor): ?float
    {
        $valor = trim($valor);
        if ($valor === '' || !is_numeric($valor)) {
            return null;
        }

        return (float) $valor;
    }

    private function ateEspacos(string $valor): string
    {
        $partes = preg_split('/\s{2,}/', $this->texto($valor));

        return trim($partes[0] ?? '');
    }

    private function texto(string $valor): string
    {
        $valor = trim($valor);
        if ($valor === '') {
            return '';
        }
        $utf = @mb_convert_encoding($valor, 'UTF-8', 'Windows-1252');

        return $utf !== false ? $utf : $valor;
    }
}
