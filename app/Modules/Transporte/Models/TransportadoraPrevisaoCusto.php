<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraPrevisaoCusto extends Model
{
    protected $table = 'transportadora_previsao_custo';

    protected $fillable = [
        'data_pagamento',
        'descricao',
        'valor',
        'valor_pago',
        'cc1',
        'cc2',
        'cc3',
        'status_pagamento',
        'data_previsao',
    ];

    protected $casts = [
        'data_pagamento' => 'date',
        'data_previsao' => 'date',
        'valor' => 'float',
        'valor_pago' => 'float',
    ];
}
