<?php

namespace App\Servicos;

use App\Exceptions\OperacaoException;
use App\Models\Pendencia;
use App\Models\Protocolo;
use App\Models\Rota;
use App\Support\Catalogo;
use Illuminate\Support\Facades\DB;

class PendenciaServico
{
    public function __construct(private MapaServico $mapas) {}

    public function sincronizar(Protocolo $protocolo): void
    {
        $ehReentrega = Pendencia::query()
            ->where('protocolo_novo_id', $protocolo->id)
            ->where('situacao', 'aberta')
            ->lockForUpdate()
            ->exists();

        if ($protocolo->status === 'entregue') {
            Pendencia::query()
                ->where('protocolo_novo_id', $protocolo->id)
                ->where('situacao', 'aberta')
                ->update([
                    'situacao' => 'resolvida',
                    'resolvido_em' => now(),
                ]);
            if ($protocolo->ocorrencia === 'avaria') {
                $this->abrirSeNova($protocolo, 'avaria');
            }

            return;
        }

        if ($ehReentrega) {
            return;
        }
        if (Catalogo::resolucoes($protocolo->ocorrencia) !== []) {
            $this->abrirSeNova($protocolo, $protocolo->ocorrencia);
        }
    }

    public function resolver(Pendencia $pendencia, string $resolucao, string $observacao, string $enderecoNovo, string $retiradoPor, string $entreguePor): string
    {
        $observacao = Catalogo::texto($observacao, 255);
        $enderecoNovo = Catalogo::texto($enderecoNovo, 255);
        $retiradoPor = Catalogo::texto($retiradoPor, 120);
        $entreguePor = Catalogo::texto($entreguePor, 120);

        $pendencia->load('protocolo.rota', 'protocoloNovo');
        if ($pendencia->situacao !== 'aberta') {
            throw new OperacaoException('Esta pendência já foi resolvida.');
        }
        $opcoes = Catalogo::resolucoes($pendencia->tipo);
        if (! isset($opcoes[$resolucao])) {
            throw new OperacaoException('Escolha como esta pendência foi resolvida.');
        }
        if ($resolucao === 'cancelada' && $observacao === '') {
            throw new OperacaoException('Descreva por que a pendência foi cancelada.');
        }
        if ($resolucao === 'cliente_retirou' && $retiradoPor === '') {
            throw new OperacaoException('Informe o nome de quem retirou a encomenda.');
        }
        if ($resolucao === 'cliente_retirou' && $entreguePor === '') {
            throw new OperacaoException('Informe quem entregou a encomenda no balcão.');
        }

        $pontoNovo = null;
        if ($resolucao === 'nova_entrega' && $pendencia->tipo === 'endereco') {
            if ($enderecoNovo === '') {
                throw new OperacaoException('Informe o endereço corrigido para a nova entrega.');
            }
            $pontoNovo = $this->mapas->localizar($enderecoNovo);
        }

        return DB::transaction(function () use ($pendencia, $resolucao, $observacao, $enderecoNovo, $retiradoPor, $entreguePor, $pontoNovo, $opcoes) {
            $atual = Pendencia::query()->whereKey($pendencia->id)->lockForUpdate()->first();
            if (! $atual || $atual->situacao !== 'aberta') {
                throw new OperacaoException('Esta pendência já foi resolvida.');
            }
            $atual->load('protocolo.rota', 'protocoloNovo');
            $novoAberto = $atual->protocoloNovo && $atual->protocoloNovo->status === 'pendente';

            if (in_array($resolucao, ['nova_entrega', 'troca'], true)) {
                if ($novoAberto) {
                    throw new OperacaoException('A entrega '.$atual->protocoloNovo->codigo.' ainda está pendente.');
                }
                $nova = $this->criarReentrega($atual, $enderecoNovo, $pontoNovo);
                $atual->update([
                    'resolucao' => $resolucao,
                    'observacao' => $observacao === '' ? null : $observacao,
                    'endereco_novo' => $enderecoNovo === '' ? null : $enderecoNovo,
                    'protocolo_novo_id' => $nova->id,
                ]);

                return 'Nova entrega '.$nova->codigo.' gerada. A pendência fecha quando ela for entregue.';
            }

            if ($novoAberto) {
                $detalhe = 'Pendência encerrada: '.$opcoes[$resolucao];
                if ($resolucao === 'cliente_retirou') {
                    $detalhe .= '. '.Catalogo::textoRetirada($retiradoPor, $entreguePor);
                }
                $atual->protocoloNovo->update([
                    'status' => 'nao_entregue',
                    'ocorrencia' => 'outro',
                    'observacao' => Catalogo::texto($detalhe, 255),
                    'entregue_em' => now(),
                ]);
            }

            $gravou = Pendencia::query()
                ->whereKey($atual->id)
                ->where('situacao', 'aberta')
                ->update([
                    'situacao' => 'resolvida',
                    'resolucao' => $resolucao,
                    'observacao' => $observacao === '' ? null : $observacao,
                    'retirado_por' => $resolucao === 'cliente_retirou' ? $retiradoPor : null,
                    'entregue_por' => $resolucao === 'cliente_retirou' ? $entreguePor : null,
                    'resolvido_em' => now(),
                ]);
            if ($gravou !== 1) {
                throw new OperacaoException('Não foi possível resolver a pendência.');
            }

            $mensagem = 'Pendência de '.$atual->protocolo->codigo.' resolvida: '.$opcoes[$resolucao].'.';
            if ($resolucao === 'cliente_retirou') {
                $mensagem .= ' '.Catalogo::textoRetirada($retiradoPor, $entreguePor);
            }

            return $mensagem;
        });
    }

    private function abrirSeNova(Protocolo $protocolo, string $tipo): void
    {
        if (Catalogo::resolucoes($tipo) === []) {
            return;
        }
        if (Pendencia::query()->where('protocolo_id', $protocolo->id)->exists()) {
            return;
        }
        Pendencia::query()->create([
            'empresa_id' => $protocolo->empresa_id,
            'protocolo_id' => $protocolo->id,
            'tipo' => $tipo,
        ]);
    }

    private function criarReentrega(Pendencia $pendencia, string $enderecoNovo, ?array $pontoNovo): Protocolo
    {
        $origem = $pendencia->protocolo;
        $rotaOrigem = $origem->rota;
        $endereco = $pontoNovo !== null ? $enderecoNovo : $origem->endereco;
        $lat = $pontoNovo['lat'] ?? $origem->latitude;
        $lon = $pontoNovo['lon'] ?? $origem->longitude;

        $rota = Rota::query()->create([
            'empresa_id' => $rotaOrigem->empresa_id,
            'nome' => 'Reentrega',
            'partida_endereco' => $rotaOrigem->partida_endereco,
            'partida_lat' => $rotaOrigem->partida_lat,
            'partida_lon' => $rotaOrigem->partida_lon,
            'motorista_id' => $rotaOrigem->motorista_id,
            'ajudante_id' => $rotaOrigem->ajudante_id,
            'conferente_id' => $rotaOrigem->conferente_id,
            'veiculo_id' => $rotaOrigem->veiculo_id,
        ]);

        return Protocolo::query()->create([
            'empresa_id' => $origem->empresa_id,
            'rota_id' => $rota->id,
            'protocolo_origem_id' => $origem->id,
            'codigo' => Protocolo::proximoCodigo(),
            'ordem' => 1,
            'cliente' => $origem->cliente,
            'endereco' => $endereco,
            'volume' => $origem->volume,
            'valor_estimado' => $origem->valor_estimado,
            'latitude' => $lat,
            'longitude' => $lon,
        ]);
    }
}
