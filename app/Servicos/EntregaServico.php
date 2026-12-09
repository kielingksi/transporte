<?php

namespace App\Servicos;

use App\Enums\Perfil;
use App\Exceptions\OperacaoException;
use App\Models\Protocolo;
use App\Models\Rota;
use App\Models\User;
use App\Support\Catalogo;
use Illuminate\Support\Facades\DB;

class EntregaServico
{
    public function __construct(
        private PendenciaServico $pendencias,
        private AvisoEntregaWhatsapp $avisos,
    ) {}

    public function confirmar(Protocolo $protocolo, User $motorista, string $ocorrencia, string $recebidoPor, string $observacao): Protocolo
    {
        $catalogo = Catalogo::ocorrencias();
        if (! isset($catalogo[$ocorrencia])) {
            throw new OperacaoException('Escolha o resultado da entrega.');
        }
        $regra = $catalogo[$ocorrencia];
        $recebidoPor = Catalogo::texto($recebidoPor, 120);
        $observacao = Catalogo::texto($observacao, 255);
        if ($regra['exige_recebedor'] && $recebidoPor === '') {
            throw new OperacaoException('Informe o nome de quem recebeu.');
        }
        if ($regra['exige_obs'] && $observacao === '') {
            throw new OperacaoException('Descreva o problema na observação. Isso fica na auditoria.');
        }

        $atualizado = DB::transaction(function () use ($protocolo, $motorista, $ocorrencia, $recebidoPor, $observacao, $regra) {
            $atual = Protocolo::query()->whereKey($protocolo->id)->lockForUpdate()->first();
            if (! $atual) {
                throw new OperacaoException('Entrega não encontrada.');
            }
            if ($atual->status !== 'pendente') {
                throw new OperacaoException('Este lançamento já foi registrado.');
            }

            $rota = Rota::query()->whereKey($atual->rota_id)->lockForUpdate()->first();
            if (! $rota) {
                throw new OperacaoException('Entrega não encontrada.');
            }
            $operacao = $motorista->permite(Perfil::Operacional);
            $dono = (int) $rota->motorista_id === (int) $motorista->id;
            if (! $operacao && ! $dono) {
                throw new OperacaoException('Esta entrega não está atribuída a você.');
            }

            $gravou = Protocolo::query()
                ->whereKey($atual->id)
                ->where('status', 'pendente')
                ->update([
                    'status' => $regra['status'],
                    'ocorrencia' => $ocorrencia,
                    'observacao' => $observacao === '' ? null : $observacao,
                    'recebido_por' => $recebidoPor === '' ? null : $recebidoPor,
                    'entregue_em' => now(),
                ]);
            if ($gravou !== 1) {
                throw new OperacaoException('Não foi possível marcar a entrega.');
            }

            $this->pendencias->sincronizar($atual->fresh());

            return $atual->fresh(['rota.veiculo']);
        });

        $this->avisos->notificar($atualizado);

        return $atualizado;
    }

    public function doMotorista(User $motorista)
    {
        $inicio = now()->startOfDay();

        return Protocolo::query()
            ->with('rota.veiculo')
            ->where('status', 'pendente')
            ->whereHas('rota', function ($consulta) use ($motorista, $inicio) {
                $consulta->where('motorista_id', $motorista->id)
                    ->where('created_at', '>=', $inicio)
                    ->where('created_at', '<', $inicio->copy()->addDay());
            })
            ->orderBy('rota_id')
            ->orderBy('ordem')
            ->orderBy('id')
            ->get();
    }

    public function pendentesForaDeHoje(User $motorista)
    {
        $inicio = now()->startOfDay();
        $fim = $inicio->copy()->addDay();

        return Protocolo::query()
            ->with('rota.veiculo')
            ->where('status', 'pendente')
            ->whereHas('rota', function ($consulta) use ($motorista, $inicio, $fim) {
                $consulta->where('motorista_id', $motorista->id)
                    ->where(function ($rota) use ($inicio, $fim) {
                        $rota->where('created_at', '<', $inicio)
                            ->orWhere('created_at', '>=', $fim);
                    });
            })
            ->orderBy('rota_id')
            ->orderBy('ordem')
            ->orderBy('id')
            ->get();
    }

    public function resumoDoMes(User $motorista): array
    {
        $inicio = now()->startOfMonth();
        $fim = $inicio->copy()->addMonth();
        $meses = [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
        ];

        $paradas = Protocolo::query()
            ->with('rota')
            ->whereHas('rota', fn ($consulta) => $consulta->where('motorista_id', $motorista->id))
            ->where(function ($consulta) use ($inicio, $fim) {
                $consulta->where(function ($concluida) use ($inicio, $fim) {
                    $concluida->whereNotNull('entregue_em')
                        ->where('entregue_em', '>=', $inicio)
                        ->where('entregue_em', '<', $fim);
                })->orWhereHas('rota', function ($rota) use ($inicio, $fim) {
                    $rota->where('created_at', '>=', $inicio)
                        ->where('created_at', '<', $fim);
                });
            })
            ->get();

        $tempos = [];
        $historico = [];
        $rotas = $paradas->pluck('rota_id')->unique()->filter();
        $porRota = $rotas->isEmpty()
            ? collect()
            : Protocolo::query()
                ->with('rota.veiculo')
                ->whereIn('rota_id', $rotas)
                ->orderBy('ordem')
                ->orderBy('id')
                ->get()
                ->groupBy('rota_id');

        foreach ($porRota as $grupo) {
            $rota = $grupo->first()?->rota;
            $anterior = $rota?->created_at;
            $temposRota = [];
            foreach ($grupo as $parada) {
                if ($parada->entregue_em === null || $anterior === null) {
                    continue;
                }

                $segundos = (int) round($anterior->diffInSeconds($parada->entregue_em, false));
                $noMes = $parada->entregue_em->gte($inicio) && $parada->entregue_em->lt($fim);
                if ($noMes && $segundos >= 0) {
                    $tempos[] = $segundos;
                    $temposRota[] = $segundos;
                }

                $anterior = $parada->entregue_em;
            }

            if ($rota === null) {
                continue;
            }

            $mediaRota = $temposRota === [] ? null : (int) round(array_sum($temposRota) / count($temposRota));
            $historico[] = [
                'id' => $rota->id,
                'nome' => $rota->nome ?: 'Rota '.$rota->id,
                'quando' => $rota->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—',
                'ordenacao' => $rota->created_at?->getTimestamp() ?? 0,
                'paradas' => $grupo->count(),
                'entregues' => $grupo->where('status', 'entregue')->count(),
                'nao_entregues' => $grupo->where('status', 'nao_entregue')->count(),
                'pendentes' => $grupo->where('status', 'pendente')->count(),
                'veiculo' => $rota->veiculoTexto(),
                'tempo' => $mediaRota === null ? '—' : $this->formatarDuracao($mediaRota),
            ];
        }

        usort($historico, fn (array $a, array $b) => $b['ordenacao'] <=> $a['ordenacao']);
        $historico = array_map(function (array $item) {
            unset($item['ordenacao']);

            return $item;
        }, $historico);

        $media = $tempos === [] ? null : (int) round(array_sum($tempos) / count($tempos));

        return [
            'mes' => $meses[$inicio->month].' de '.$inicio->year,
            'total' => $paradas->count(),
            'entregues' => $paradas->where('status', 'entregue')->count(),
            'avarias' => $paradas->where('ocorrencia', 'avaria')->count(),
            'nao_entregues' => $paradas->where('status', 'nao_entregue')->count(),
            'pendentes' => $paradas->where('status', 'pendente')->count(),
            'tempo_medio' => $media === null ? '—' : $this->formatarDuracao($media),
            'rotas' => $historico,
        ];
    }

    public function detalheDaRota(User $motorista, Rota $rota): array
    {
        if ((int) $rota->motorista_id !== (int) $motorista->id) {
            abort(404);
        }

        $rota->load([
            'veiculo',
            'ajudante',
            'conferente',
            'protocolos' => fn ($consulta) => $consulta->orderBy('ordem')->orderBy('id'),
        ]);

        $anterior = $rota->created_at;
        $paradas = [];
        $tempos = [];
        foreach ($rota->protocolos as $parada) {
            $tempo = null;
            if ($parada->entregue_em !== null && $anterior !== null) {
                $segundos = (int) round($anterior->diffInSeconds($parada->entregue_em, false));
                if ($segundos >= 0) {
                    $tempo = $this->formatarDuracao($segundos);
                    $tempos[] = $segundos;
                }
            }
            if ($parada->entregue_em !== null) {
                $anterior = $parada->entregue_em;
            }

            $paradas[] = [
                'id' => $parada->id,
                'pendente' => $parada->status === 'pendente',
                'ordem' => $parada->ordem,
                'cliente' => $parada->cliente,
                'endereco' => $parada->endereco,
                'codigo' => $parada->codigo,
                'resultado' => $parada->situacao(false),
                'classe' => $parada->classe(),
                'quando' => $parada->entregue_em?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Ainda não lançada',
                'tempo' => $tempo ?? '—',
                'recebido_por' => $parada->recebido_por,
                'observacao' => $parada->observacao,
                'volume' => $parada->volume !== null ? Catalogo::textoVolume($parada->volume).' '.Catalogo::rotuloVolume($parada->volume) : null,
                'valor' => $parada->valor_estimado !== null ? Catalogo::textoValor($parada->valor_estimado) : null,
                'linha' => $parada->linhaDoTempo(),
            ];
        }

        $media = $tempos === [] ? null : (int) round(array_sum($tempos) / count($tempos));

        return [
            'id' => $rota->id,
            'nome' => $rota->nome ?: 'Rota '.$rota->id,
            'quando' => $rota->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—',
            'partida' => $rota->partida_endereco,
            'trajeto' => $rota->trajeto(),
            'equipe' => $rota->equipe(),
            'veiculo' => $rota->veiculoTexto(),
            'carga' => $rota->textoCarga(),
            'paradas' => $paradas,
            'total' => count($paradas),
            'entregues' => $rota->protocolos->where('status', 'entregue')->count(),
            'nao_entregues' => $rota->protocolos->where('status', 'nao_entregue')->count(),
            'pendentes' => $rota->protocolos->where('status', 'pendente')->count(),
            'tempo_medio' => $media === null ? '—' : $this->formatarDuracao($media),
        ];
    }

    private function formatarDuracao(int $segundos): string
    {
        $minutos = (int) round($segundos / 60);
        if ($minutos < 1) {
            return 'menos de 1 min';
        }
        if ($minutos < 60) {
            return $minutos.' min';
        }

        $horas = intdiv($minutos, 60);
        $resto = $minutos % 60;

        return $resto === 0 ? $horas.' h' : $horas.' h '.sprintf('%02d', $resto).' min';
    }
}
