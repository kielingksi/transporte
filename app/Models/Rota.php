<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Support\Catalogo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rota extends Model
{
    use PertenceAEmpresa;

    protected $fillable = [
        'empresa_id',
        'nome',
        'partida_endereco',
        'partida_lat',
        'partida_lon',
        'motorista_id',
        'ajudante_id',
        'conferente_id',
        'veiculo_id',
        'distancia_km',
        'duracao_min',
        'distancia_m',
        'duracao_s',
        'geometry',
    ];

    protected function casts(): array
    {
        return [
            'partida_lat' => 'float',
            'partida_lon' => 'float',
            'distancia_m' => 'integer',
            'duracao_s' => 'integer',
            'geometry' => 'array',
        ];
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'motorista_id');
    }

    public function ajudante(): BelongsTo
    {
        return $this->belongsTo(Ajudante::class);
    }

    public function conferente(): BelongsTo
    {
        return $this->belongsTo(Conferente::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function protocolos(): HasMany
    {
        return $this->hasMany(Protocolo::class);
    }

    public function trajeto(): string
    {
        if ($this->distancia_m === null) {
            return '—';
        }

        return number_format($this->distancia_m / 1000, 1, ',', '.').' km · cerca de '.(int) round(($this->duracao_s ?? 0) / 60).' min';
    }

    public function equipe(): string
    {
        $texto = $this->motorista?->name ?? 'Sem motorista';
        if ($this->ajudante) {
            $texto .= ' · ajudante '.$this->ajudante->nome;
        }
        if ($this->conferente) {
            $texto .= ' · conferente '.$this->conferente->nome;
        }

        return $texto;
    }

    public function textoCarga(): string
    {
        if ($this->relationLoaded('protocolos')) {
            $informada = $this->protocolos->contains(
                fn (Protocolo $protocolo) => $protocolo->volume !== null || $protocolo->valor_estimado !== null
            );
            if (! $informada) {
                return '—';
            }

            $volume = $this->protocolos->sum(fn (Protocolo $protocolo) => (float) ($protocolo->volume ?? 0));
            $valor = $this->protocolos->sum(fn (Protocolo $protocolo) => (float) ($protocolo->valor_estimado ?? 0));
        } else {
            if ($this->volume_total === null && $this->valor_total === null) {
                return '—';
            }

            $volume = (float) ($this->volume_total ?? 0);
            $valor = (float) ($this->valor_total ?? 0);
        }

        return Catalogo::textoVolume($volume).' '.Catalogo::rotuloVolume($volume).' · '.Catalogo::textoValor($valor);
    }

    public function veiculoTexto(): string
    {
        return $this->veiculo?->descricao() ?? 'não definido';
    }
}
