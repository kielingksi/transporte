<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Model;

class TelecomSistemaApoio extends Model
{
    protected $table = 'telecom_sistemas_apoio';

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
        return [
            'id_empresa' => 'required|integer|exists:telecom_empresas,id',
            'nome_sistema' => 'required|string|max:255',
            'link_sistema' => 'required|string|max:500',
            'login' => 'nullable|string|max:255',
            'senha' => 'nullable|string|max:255',
            'descricao_sistema' => 'nullable|string|max:2000',
            'logo_sistema' => 'nullable|mimes:jpeg,jpg,png,gif,webp,svg|max:2048',
        ];
    }

    public static function messages(): array
    {
        return [
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não foi encontrada.',
            'nome_sistema.required' => 'O nome do sistema é obrigatório.',
            'nome_sistema.max' => 'O nome do sistema não pode ter mais de 255 caracteres.',
            'link_sistema.required' => 'O link do sistema é obrigatório.',
            'link_sistema.max' => 'O link do sistema não pode ter mais de 500 caracteres.',
            'logo_sistema.mimes' => 'O logo deve ser JPEG, PNG, GIF, WEBP ou SVG.',
            'logo_sistema.max' => 'O logo não pode ter mais de 2 MB.',
        ];
    }
}
