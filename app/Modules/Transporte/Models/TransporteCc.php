<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransporteCc extends Model
{
    protected $table = 'transporte_cc';

    protected $fillable = [
        'nome_cc',
        'nivel',
        'id_pai',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'nivel' => 'integer',
        'id_pai' => 'integer',
    ];

    public function pai()
    {
        return $this->belongsTo(self::class, 'id_pai');
    }

    public function filhos()
    {
        return $this->hasMany(self::class, 'id_pai');
    }
}
