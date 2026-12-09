<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Catalogo
{
    public static function tiposVeiculo(): array
    {
        return [
            'fiorino' => 'Fiorino',
            'caminhao' => 'Caminhão',
            'carro' => 'Carro',
            'motocicleta' => 'Motocicleta',
        ];
    }

    public static function vinculos(): array
    {
        return [
            'proprietario' => 'Proprietário',
            'terceirizado' => 'Terceirizado',
        ];
    }

    public static function ocorrencias(): array
    {
        return [
            'nenhuma' => ['rotulo' => 'Entrega normal', 'status' => 'entregue', 'exige_recebedor' => true, 'exige_obs' => false],
            'avaria' => ['rotulo' => 'Entregue com avaria', 'status' => 'entregue', 'exige_recebedor' => true, 'exige_obs' => true],
            'recusa' => ['rotulo' => 'Recusa do cliente', 'status' => 'nao_entregue', 'exige_recebedor' => false, 'exige_obs' => true],
            'ausente' => ['rotulo' => 'Destinatário ausente', 'status' => 'nao_entregue', 'exige_recebedor' => false, 'exige_obs' => false],
            'endereco' => ['rotulo' => 'Endereço não localizado', 'status' => 'nao_entregue', 'exige_recebedor' => false, 'exige_obs' => false],
            'outro' => ['rotulo' => 'Outro problema', 'status' => 'nao_entregue', 'exige_recebedor' => false, 'exige_obs' => true],
        ];
    }

    public static function rotulosResolucao(): array
    {
        return [
            'nova_entrega' => 'Nova entrega',
            'cliente_retirou' => 'Cliente retirou',
            'troca' => 'Troca',
            'acordo' => 'Acordo',
            'devolucao' => 'Devolução conferida',
            'cancelada' => 'Cancelada',
        ];
    }

    public static function resolucoes(string $tipo): array
    {
        $permitidas = [
            'ausente' => ['nova_entrega', 'cliente_retirou', 'cancelada'],
            'endereco' => ['nova_entrega', 'cancelada'],
            'avaria' => ['troca', 'acordo', 'cancelada'],
            'recusa' => ['troca', 'devolucao', 'cancelada'],
        ];
        $lista = [];
        foreach ($permitidas[$tipo] ?? [] as $chave) {
            $lista[$chave] = self::rotulosResolucao()[$chave];
        }

        return $lista;
    }

    public static function rotuloTipoPendencia(string $tipo): string
    {
        return [
            'ausente' => 'Destinatário ausente',
            'endereco' => 'Endereço não localizado',
            'avaria' => 'Avaria',
            'recusa' => 'Recusa do cliente',
        ][$tipo] ?? $tipo;
    }

    public static function tiposPendenciaMotorista(): array
    {
        return [
            'multa' => 'Multa',
            'toxicologico' => 'Exame toxicológico',
            'pontuacao' => 'Pontuação ou suspensão',
            'curso' => 'Curso de atualização',
            'outro' => 'Outra situação',
        ];
    }

    public static function texto(string $valor, int $max): string
    {
        $valor = trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
        if (mb_strlen($valor) > $max) {
            return mb_substr($valor, 0, $max);
        }

        return $valor;
    }

    public static function formatarPlaca(string $placa): string
    {
        $placa = strtoupper($placa);
        if (preg_match('/^[A-Z]{3}[0-9]{4}$/', $placa)) {
            return substr($placa, 0, 3).'-'.substr($placa, 3);
        }

        return $placa;
    }

    public static function numeroInformado(mixed $valor): ?string
    {
        $texto = trim(str_replace(' ', '', (string) $valor));
        if ($texto === '') {
            return null;
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }

        return $texto;
    }

    public static function dataExtenso(mixed $data): string
    {
        if ($data === null || $data === '') {
            return '';
        }

        $momento = $data instanceof Carbon ? $data : Carbon::parse($data);
        $meses = [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
        ];

        return $momento->day.' de '.$meses[$momento->month].' de '.$momento->year;
    }

    public static function textoVolume(mixed $volume): string
    {
        if ($volume === null || $volume === '') {
            return '—';
        }

        $texto = number_format((float) $volume, 3, ',', '.');

        return rtrim(rtrim($texto, '0'), ',');
    }

    public static function rotuloVolume(mixed $volume): string
    {
        return abs((float) $volume - 1) < 0.0005 ? 'volume' : 'volumes';
    }

    public static function textoValor(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }

    public static function descreverVeiculo(?string $tipo, ?string $placa, ?string $vinculo): string
    {
        if ($tipo === null || $placa === null || $placa === '') {
            return 'não definido';
        }

        return (self::tiposVeiculo()[$tipo] ?? $tipo)
            .' · '.self::formatarPlaca($placa)
            .' · '.(self::vinculos()[$vinculo ?? ''] ?? 'vínculo não informado');
    }

    public static function textoSituacao(string $status, string $ocorrencia, ?string $recebido, ?string $observacao, bool $comObservacao = true): string
    {
        if ($status === 'pendente') {
            return 'Pendente';
        }

        $rotulo = self::ocorrencias()[$ocorrencia]['rotulo'] ?? 'Registrado';
        if ($status === 'entregue' && $ocorrencia === 'nenhuma') {
            $rotulo = 'Entregue';
        }

        $nome = trim((string) $recebido);
        if ($nome !== '') {
            $rotulo .= ' · '.$nome;
        }

        $obs = trim((string) $observacao);
        if ($comObservacao && $obs !== '') {
            if (mb_strlen($obs) > 80) {
                $obs = mb_substr($obs, 0, 80).'…';
            }
            $rotulo .= ' — '.$obs;
        }

        return $rotulo;
    }

    public static function situacaoCnh(mixed $validade): array
    {
        if ($validade === null || $validade === '') {
            return ['aberta' => true, 'texto' => 'Validade da CNH não informada'];
        }

        $data = $validade instanceof Carbon
            ? $validade->copy()->startOfDay()
            : Carbon::parse(substr((string) $validade, 0, 10))->startOfDay();

        if ($data->lt(now()->startOfDay())) {
            return ['aberta' => true, 'texto' => 'CNH vencida em '.$data->format('d/m/Y')];
        }

        return ['aberta' => false, 'texto' => 'CNH válida até '.$data->format('d/m/Y')];
    }

    public static function textoRetirada(?string $retiradoPor, ?string $entreguePor): string
    {
        $retiradoPor = trim((string) $retiradoPor);
        $entreguePor = trim((string) $entreguePor);
        $partes = [];
        if ($retiradoPor !== '') {
            $partes[] = 'Retirado por '.$retiradoPor;
        }
        if ($entreguePor !== '') {
            $partes[] = 'Entregue no balcão por '.$entreguePor;
        }

        return $partes === [] ? '' : implode('. ', $partes).'.';
    }
}
