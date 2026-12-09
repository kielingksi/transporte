<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogisticaComissaoTerceiro extends Model
{
    use HasFactory;

    protected $table = 'logistica_comissao_terceiros';

    protected $fillable = [
        'cte',
        'transportadora',
        'valor',
        'ctie',
        'status',
    ];

    protected $attributes = [
        'status' => 'pendente',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
