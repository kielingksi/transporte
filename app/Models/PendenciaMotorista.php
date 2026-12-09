<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendenciaMotorista extends Model
{
    use PertenceAEmpresa;

    protected $table = 'pendencias_motorista';

    protected $fillable = [
        'empresa_id',
        'motorista_id',
        'tipo',
        'descricao',
        'ocorre_em',
        'situacao',
        'resolucao',
        'resolvido_em',
    ];

    protected function casts(): array
    {
        return [
            'ocorre_em' => 'date',
            'resolvido_em' => 'datetime',
        ];
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'motorista_id');
    }
}
