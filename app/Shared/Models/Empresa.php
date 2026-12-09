<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    use HasFactory;

    protected $table = 'telecom_empresas';

    protected $fillable = [
        'razao_social',
        'nome_fantasia',
        'cnpj',
        'nome_contato',
        'telefone_contato',
        'email_contato',
        'endereco',
        'bairro',
        'cep',
        'cidade',
        'uf',
        'percentual_faturamento',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        'status' => 'boolean',
        'percentual_faturamento' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com usuário (opcional, baseado no login_usuario)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    // Relacionamento com contas
    public function contas()
    {
        return $this->hasMany(Conta::class, 'id_empresa');
    }

    public function telefones()
    {
        return $this->hasMany(Telefone::class, 'id_empresa');
    }
    
    // Relacionamento com colaboradores
    public function colaboradores()
    {
        return $this->hasMany(\App\Shared\Models\Colaborador::class, 'id_empresa');
    }

    // Método para obter empresas ativas para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->orderBy('razao_social')
            ->pluck('razao_social', 'id')
            ->toArray();
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'razao_social' => 'required|string|max:255',
            'nome_fantasia' => 'nullable|string|max:255',
            'cnpj' => 'required|string|max:18|unique:telecom_empresas,cnpj',
            'nome_contato' => 'nullable|string|max:255',
            'telefone_contato' => 'nullable|string|max:20',
            'email_contato' => 'nullable|email|max:255',
            'endereco' => 'nullable|string|max:255',
            'bairro' => 'nullable|string|max:100',
            'cep' => 'nullable|string|max:10',
            'cidade' => 'nullable|string|max:100',
            'uf' => 'nullable|string|max:2',
            'percentual_faturamento' => 'nullable|numeric|min:0|max:100',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'razao_social' => 'required|string|max:255',
            'nome_fantasia' => 'nullable|string|max:255',
            'cnpj' => 'required|string|max:18|unique:telecom_empresas,cnpj,' . $id,
            'nome_contato' => 'nullable|string|max:255',
            'telefone_contato' => 'nullable|string|max:20',
            'email_contato' => 'nullable|email|max:255',
            'endereco' => 'nullable|string|max:255',
            'bairro' => 'nullable|string|max:100',
            'cep' => 'nullable|string|max:10',
            'cidade' => 'nullable|string|max:100',
            'uf' => 'nullable|string|max:2',
            'percentual_faturamento' => 'nullable|numeric|min:0|max:100',
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'razao_social.required' => 'A razão social é obrigatória.',
            'razao_social.max' => 'A razão social não pode ter mais de 255 caracteres.',
            'nome_fantasia.max' => 'O nome fantasia não pode ter mais de 255 caracteres.',
            'cnpj.required' => 'O CNPJ é obrigatório.',
            'cnpj.unique' => 'Este CNPJ já está cadastrado.',
            'cnpj.max' => 'O CNPJ não pode ter mais de 18 caracteres.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }

    // Accessor para formatar CNPJ
    public function getCnpjFormatadoAttribute()
    {
        $cnpj = preg_replace('/\D/', '', $this->cnpj);
        return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $cnpj);
    }

    // Mutator para limpar CNPJ
    public function setCnpjAttribute($value)
    {
        $this->attributes['cnpj'] = preg_replace('/\D/', '', $value);
    }
}