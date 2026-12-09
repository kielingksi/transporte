<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $fillable = ['nome', 'documento', 'endereco', 'ativa'];

    protected function casts(): array
    {
        return ['ativa' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::created(function (Empresa $empresa) {
            TipoVeiculo::garantirPadrao($empresa->id);
        });
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
