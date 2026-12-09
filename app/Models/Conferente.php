<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;

class Conferente extends Model
{
    use PertenceAEmpresa;

    protected $fillable = ['empresa_id', 'nome', 'telefone', 'ativo'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }
}
