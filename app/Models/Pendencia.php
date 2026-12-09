<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Support\Catalogo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendencia extends Model
{
    use PertenceAEmpresa;

    protected $table = 'pendencias';

    protected $fillable = [
        'empresa_id',
        'protocolo_id',
        'protocolo_novo_id',
        'tipo',
        'situacao',
        'resolucao',
        'endereco_novo',
        'observacao',
        'retirado_por',
        'entregue_por',
        'resolvido_em',
    ];

    protected function casts(): array
    {
        return ['resolvido_em' => 'datetime'];
    }

    public function protocolo(): BelongsTo
    {
        return $this->belongsTo(Protocolo::class);
    }

    public function protocoloNovo(): BelongsTo
    {
        return $this->belongsTo(Protocolo::class, 'protocolo_novo_id');
    }

    public function resumo(): string
    {
        $novo = $this->protocoloNovo;
        if ($this->situacao === 'aberta') {
            if ($novo === null) {
                return 'Pendência aberta';
            }
            if ($novo->status === 'pendente') {
                return 'Pendência aberta · aguardando '.$novo->codigo;
            }

            return 'Pendência aberta · a tentativa '.$novo->codigo.' não foi concluída';
        }

        $texto = 'Pendência resolvida · '.(Catalogo::rotulosResolucao()[$this->resolucao] ?? 'Resolvida');
        if ($novo) {
            $texto .= ' '.$novo->codigo;
        }

        return $texto;
    }

    public function retirada(): string
    {
        return Catalogo::textoRetirada($this->retirado_por, $this->entregue_por);
    }
}
