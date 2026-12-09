<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Support\Catalogo;
use Illuminate\Database\Eloquent\Model;

class Veiculo extends Model
{
    use PertenceAEmpresa;

    protected $fillable = ['empresa_id', 'tipo', 'placa', 'vinculo', 'ativo', 'motivo_inativo'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Veiculo $veiculo) {
            if ($veiculo->motivo_inativo === null) {
                return;
            }

            $texto = trim((string) $veiculo->motivo_inativo);
            $veiculo->motivo_inativo = $texto === '' ? null : $texto;
        });
    }

    public function rotuloTipo(): string
    {
        return TipoVeiculo::rotulo($this->tipo);
    }

    public function descricao(): string
    {
        return Catalogo::descreverVeiculo($this->rotuloTipo(), $this->placa, $this->vinculo);
    }
}
