<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportadoraRhArquivo extends Model
{
    protected $table = 'transportadora_rh_arquivos';

    protected $fillable = [
        'transportadora_rh_id',
        'nome_original',
        'caminho',
        'mime',
        'tamanho',
    ];

    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(TransportadoraRh::class, 'transportadora_rh_id');
    }
};
