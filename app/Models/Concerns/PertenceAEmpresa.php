<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait PertenceAEmpresa
{
    public static function bootPertenceAEmpresa(): void
    {
        static::addGlobalScope('empresa', function (Builder $consulta) {
            $usuario = auth()->user();
            $tabela = $consulta->getModel()->getTable();

            if ($usuario === null || $usuario->empresa_id === null) {
                $consulta->whereRaw('1 = 0');

                return;
            }

            $consulta->where($tabela.'.empresa_id', $usuario->empresa_id);
        });

        static::creating(function (Model $modelo) {
            if ($modelo->getAttribute('empresa_id') === null && auth()->user()?->empresa_id) {
                $modelo->setAttribute('empresa_id', auth()->user()->empresa_id);
            }
        });
    }
}
