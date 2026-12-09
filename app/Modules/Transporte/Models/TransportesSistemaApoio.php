<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportesSistemaApoio extends Model
{
    protected $table = 'transportes_sistemas_apoio';

    protected $fillable = [
        'id_empresa',
        'logo_sistema',
        'nome_sistema',
        'link_sistema',
        'login',
        'senha',
        'descricao_sistema',
        'login_usuario',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    public static function rules(?int $id = null): array
    {
        return TelecomSistemaApoio::rules($id);
    }

    public static function messages(): array
    {
        return TelecomSistemaApoio::messages();
    }
}
