<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Support\Catalogo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Protocolo extends Model
{
    use PertenceAEmpresa;

    protected $fillable = [
        'empresa_id',
        'rota_id',
        'protocolo_origem_id',
        'codigo',
        'ordem',
        'cliente',
        'endereco',
        'volume',
        'valor_estimado',
        'latitude',
        'longitude',
        'status',
        'ocorrencia',
        'recebido_por',
        'observacao',
        'entregue_em',
    ];

    protected function casts(): array
    {
        return [
            'volume' => 'decimal:3',
            'valor_estimado' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
            'entregue_em' => 'datetime',
        ];
    }

    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }

    public function origem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'protocolo_origem_id');
    }

    public function pendencia(): HasOne
    {
        return $this->hasOne(Pendencia::class);
    }

    public function situacao(bool $comObservacao = true): string
    {
        return Catalogo::textoSituacao($this->status, $this->ocorrencia, $this->recebido_por, $this->observacao, $comObservacao);
    }

    public function classe(): string
    {
        if ($this->status === 'pendente') {
            return 'pendente';
        }
        if ($this->status === 'nao_entregue' || $this->ocorrencia === 'avaria') {
            return 'problema';
        }

        return 'entregue';
    }

    public function linhaDoTempo(): array
    {
        $criado = $this->created_at;
        $passos = [
            [
                'titulo' => 'Selecionado',
                'data' => Catalogo::dataExtenso($criado),
                'hora' => $criado?->format('H:i') ?? '--:--',
                'estado' => 'feito',
            ],
            [
                'titulo' => 'Em trânsito',
                'data' => Catalogo::dataExtenso($criado),
                'hora' => $criado?->format('H:i') ?? '--:--',
                'estado' => $this->status === 'pendente' ? 'atual' : 'feito',
            ],
        ];

        if ($this->status === 'pendente') {
            $passos[] = [
                'titulo' => 'Entregue',
                'data' => '',
                'hora' => '--:--',
                'estado' => 'futuro',
            ];
        } elseif ($this->status === 'entregue') {
            $passos[] = [
                'titulo' => $this->ocorrencia === 'avaria' ? 'Entregue com avaria' : 'Entregue',
                'data' => Catalogo::dataExtenso($this->entregue_em),
                'hora' => $this->entregue_em?->format('H:i') ?? '--:--',
                'estado' => 'feito',
            ];
        } else {
            $passos[] = [
                'titulo' => Catalogo::ocorrencias()[$this->ocorrencia]['rotulo'] ?? 'Não entregue',
                'data' => Catalogo::dataExtenso($this->entregue_em),
                'hora' => $this->entregue_em?->format('H:i') ?? '--:--',
                'estado' => 'problema',
            ];
        }

        return $passos;
    }

    public function etapaAtual(): string
    {
        foreach ($this->linhaDoTempo() as $passo) {
            if ($passo['estado'] === 'atual' || $passo['estado'] === 'problema') {
                return $passo['titulo'];
            }
        }

        $linha = $this->linhaDoTempo();

        return $linha[array_key_last($linha)]['titulo'] ?? 'Selecionado';
    }

    public function paraAcompanhamento(): array
    {
        return [
            'id' => $this->id,
            'protocolo' => $this->codigo,
            'status' => $this->status,
            'ocorrencia' => $this->ocorrencia,
            'observacao' => (string) ($this->observacao ?? ''),
            'situacao' => $this->situacao(),
            'classe' => $this->classe(),
            'veiculo' => $this->rota?->veiculo?->descricao() ?? '',
            'recebido_por' => (string) ($this->recebido_por ?? ''),
            'entregue_em' => $this->entregue_em?->format('d/m/Y H:i') ?? '',
            'ordem' => $this->ordem,
            'cliente' => $this->cliente,
            'endereco' => $this->endereco,
            'etapa' => $this->etapaAtual(),
            'linha' => $this->linhaDoTempo(),
            'rota_id' => $this->rota_id,
            'partida' => (string) ($this->rota?->nome ?? ''),
        ];
    }

    public static function proximoCodigo(): string
    {
        $prefixo = 'PE-'.now()->format('Ymd').'-';
        $ultimo = static::query()
            ->where('codigo', 'like', $prefixo.'%')
            ->orderByDesc('codigo')
            ->lockForUpdate()
            ->value('codigo');
        $numero = 1;
        if (is_string($ultimo) && preg_match('/(\d+)$/', $ultimo, $encontrado)) {
            $numero = ((int) $encontrado[1]) + 1;
        }

        return $prefixo.sprintf('%04d', $numero);
    }
}
