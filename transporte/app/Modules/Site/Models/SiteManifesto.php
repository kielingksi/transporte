<?php

namespace App\Modules\Site\Models;

use Illuminate\Database\Eloquent\Model;

class SiteManifesto extends Model
{
    protected $table = 'site_manifestos';

    protected $fillable = [
        'grupo',
        'numero',
        'data_manifesto',
        'motorista_id',
        'motorista_nome',
        'veiculo',
        'transportadora',
        'numero_cte',
        'descricao',
        'foto_1',
        'foto_2',
        'foto_3',
        'avaria_1',
        'avaria_2',
        'avaria_3',
        'status',
        'data_conclusao',
    ];

    protected $casts = [
        'numero' => 'integer',
        'avaria_1' => 'boolean',
        'avaria_2' => 'boolean',
        'avaria_3' => 'boolean',
        'data_manifesto' => 'datetime',
        'data_conclusao' => 'datetime',
    ];
}
