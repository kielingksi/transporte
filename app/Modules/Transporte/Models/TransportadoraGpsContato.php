<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraGpsContato extends Model
{
    protected $table = 'transportadora_gps_contatos';

    protected $fillable = [
        'cidade_id',
        'nome',
        'bairro',
        'nome_contato',
        'telefone',
        'email',
        'endereco',
    ];
}
