<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Model;

class TelecomTelefonesTemp extends Model
{
    protected $table = 'telecom_telefones_temp';
    
    protected $fillable = [
        'empresa',
        'cc1',
        'cc2',
        'cc3',
        'operadora', 
        'telefone',
        'nome',
        'plano',
        'valor'
    ];
    
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}
