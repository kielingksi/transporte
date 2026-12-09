<?php

namespace App\Servicos;

use App\Enums\Perfil;
use App\Exceptions\OperacaoException;
use App\Models\Ajudante;
use App\Models\Conferente;
use App\Models\Protocolo;
use App\Models\Rota;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Support\Facades\DB;

class RotaServico
{
    public function __construct(private MapaServico $mapas) {}

    /**
     * @param  list<string>  $clientes
     * @param  list<string>  $enderecos
     * @param  list<string|null>  $volumes
     * @param  list<string|null>  $valores
     */
    public function criar(string $nome, string $enderecoPartida, int $motoristaId, ?int $ajudanteId, ?int $conferenteId, int $veiculoId, array $clientes, array $enderecos, array $volumes = [], array $valores = []): Rota
    {
        $nome = trim($nome);
        $enderecoPartida = trim($enderecoPartida);
        if ($nome === '' || $enderecoPartida === '') {
            throw new OperacaoException('Informe o nome e o endereço do ponto de partida.');
        }

        $validas = [];
        $total = max(count($clientes), count($enderecos));
        for ($i = 0; $i < $total; $i++) {
            $cliente = trim((string) ($clientes[$i] ?? ''));
            $endereco = trim((string) ($enderecos[$i] ?? ''));
            $volume = $volumes[$i] ?? null;
            $valor = $valores[$i] ?? null;
            $volumeVazio = $volume === null || $volume === '';
            $valorVazio = $valor === null || $valor === '';
            if ($cliente === '' && $endereco === '' && $volumeVazio && $valorVazio) {
                continue;
            }
            if ($cliente === '' || $endereco === '' || $volumeVazio || $valorVazio) {
                throw new OperacaoException('A parada '.($i + 1).' está incompleta. Informe o cliente, o endereço, o volume e o valor estimado, ou apague a linha.');
            }
            $validas[] = [
                'cliente' => $cliente,
                'endereco' => $endereco,
                'volume' => round((float) $volume, 3),
                'valor' => round((float) $valor, 2),
                'posicao' => $i + 1,
            ];
        }

        if ($validas === []) {
            throw new OperacaoException('Informe ao menos um ponto de parada.');
        }
        if (count($validas) > 12) {
            throw new OperacaoException('Use no máximo 12 paradas por rota.');
        }

        $this->validarEquipe($motoristaId, $ajudanteId, $conferenteId, $veiculoId);

        try {
            $origem = $this->mapas->localizar($enderecoPartida);
        } catch (OperacaoException $excecao) {
            throw new OperacaoException('Ponto de partida: '.$excecao->getMessage(), 0, $excecao);
        }

        $paradas = [];
        foreach ($validas as $valida) {
            try {
                $local = $this->mapas->localizar($valida['endereco']);
            } catch (OperacaoException $excecao) {
                throw new OperacaoException('Parada '.$valida['posicao'].' ('.$valida['cliente'].'): '.$excecao->getMessage(), 0, $excecao);
            }
            $paradas[] = [
                'cliente' => $valida['cliente'],
                'endereco' => $valida['endereco'],
                'volume' => $valida['volume'],
                'valor' => $valida['valor'],
                'lat' => $local['lat'],
                'lon' => $local['lon'],
            ];
        }

        $otimizada = $this->mapas->otimizar($origem, $paradas);

        return DB::transaction(function () use ($nome, $enderecoPartida, $origem, $otimizada, $motoristaId, $ajudanteId, $conferenteId, $veiculoId) {
            $rota = Rota::query()->create([
                'nome' => $nome,
                'partida_endereco' => $enderecoPartida,
                'partida_lat' => $origem['lat'],
                'partida_lon' => $origem['lon'],
                'motorista_id' => $motoristaId,
                'ajudante_id' => $ajudanteId ?: null,
                'conferente_id' => $conferenteId ?: null,
                'veiculo_id' => $veiculoId,
                'distancia_m' => $otimizada['distancia_m'],
                'duracao_s' => $otimizada['duracao_s'],
                'distancia_km' => round($otimizada['distancia_m'] / 1000, 2),
                'duracao_min' => (int) round($otimizada['duracao_s'] / 60),
                'geometry' => $otimizada['geometry'],
            ]);

            foreach ($otimizada['paradas'] as $parada) {
                Protocolo::query()->create([
                    'rota_id' => $rota->id,
                    'codigo' => Protocolo::proximoCodigo(),
                    'ordem' => $parada['ordem'],
                    'cliente' => $parada['cliente'],
                    'endereco' => $parada['endereco'],
                    'volume' => $parada['volume'],
                    'valor_estimado' => $parada['valor'],
                    'latitude' => $parada['lat'],
                    'longitude' => $parada['lon'],
                ]);
            }

            $gravados = $rota->protocolos()->count();
            if ($gravados !== count($otimizada['paradas'])) {
                throw new OperacaoException('Nem todos os protocolos foram gravados.');
            }

            return $rota;
        });
    }

    public function definirEquipe(Rota $rota, int $motoristaId, ?int $ajudanteId, ?int $conferenteId, int $veiculoId): void
    {
        $this->validarEquipe($motoristaId, $ajudanteId, $conferenteId, $veiculoId);
        $rota->update([
            'motorista_id' => $motoristaId,
            'ajudante_id' => $ajudanteId ?: null,
            'conferente_id' => $conferenteId ?: null,
            'veiculo_id' => $veiculoId,
        ]);
    }

    private function validarEquipe(int $motoristaId, ?int $ajudanteId, ?int $conferenteId, int $veiculoId): void
    {
        $this->motoristaAtivo($motoristaId);
        if ($ajudanteId && ! Ajudante::query()->where('ativo', true)->whereKey($ajudanteId)->exists()) {
            throw new OperacaoException('O ajudante escolhido não está ativo.');
        }
        if ($conferenteId && ! Conferente::query()->where('ativo', true)->whereKey($conferenteId)->exists()) {
            throw new OperacaoException('O conferente escolhido não está ativo.');
        }
        if (! Veiculo::query()->where('ativo', true)->whereKey($veiculoId)->exists()) {
            throw new OperacaoException('Escolha um veículo ativo.');
        }
    }

    private function motoristaAtivo(int $id): User
    {
        $motorista = User::query()
            ->where('empresa_id', auth()->user()->empresa_id)
            ->where('perfil', Perfil::Motorista)
            ->where('ativo', true)
            ->find($id);

        if (! $motorista) {
            throw new OperacaoException('Escolha um motorista ativo.');
        }

        return $motorista;
    }
}
