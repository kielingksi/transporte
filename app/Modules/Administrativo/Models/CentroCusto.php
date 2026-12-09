<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CentroCusto extends Model
{
    use HasFactory;

    protected $table = 'logistica_financeiro_centro_custos';

    protected $fillable = [
        'nome',
        'descricao',
        'ativo',
        'cor',
        'ordem',
        'login_usuario',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'ordem' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com usuário (opcional, baseado no login_usuario)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    // Relacionamento com movimentações financeiras
    public function movimentacoesFinanceiras()
    {
        return $this->hasMany(FinanceiroMovimentacao::class, 'centro_custo', 'nome');
    }

    // Accessors
    public function getStatusFormatadoAttribute()
    {
        return $this->ativo ? 'Ativo' : 'Inativo';
    }

    public function getStatusBadgeAttribute()
    {
        if ($this->ativo) {
            return '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Ativo</span>';
        } else {
            return '<span class="badge bg-secondary"><i class="fas fa-times me-1"></i>Inativo</span>';
        }
    }

    public function getCorBadgeAttribute()
    {
        return '<span class="badge" style="background-color: ' . $this->cor . '; color: white;"><i class="fas fa-circle me-1"></i>' . $this->nome . '</span>';
    }

    // Scopes
    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeOrdenados($query)
    {
        return $query->orderBy('ordem')->orderBy('nome');
    }

    // Validações
    public static function rules()
    {
        return [
            'nome' => 'required|string|max:255|unique:logistica_financeiro_centro_custos,nome',
            'descricao' => 'nullable|string',
            'ativo' => 'boolean',
            'cor' => 'required|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'ordem' => 'integer|min:0',
        ];
    }

    public static function rulesUpdate($id)
    {
        return [
            'nome' => 'required|string|max:255|unique:logistica_financeiro_centro_custos,nome,' . $id,
            'descricao' => 'nullable|string',
            'ativo' => 'boolean',
            'cor' => 'required|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'ordem' => 'integer|min:0',
        ];
    }

    public static function messages()
    {
        return [
            'nome.required' => 'O nome é obrigatório.',
            'nome.unique' => 'Este nome já está sendo usado.',
            'nome.max' => 'O nome não pode ter mais de 255 caracteres.',
            'cor.required' => 'A cor é obrigatória.',
            'cor.regex' => 'A cor deve estar no formato hexadecimal (#RRGGBB).',
            'ordem.integer' => 'A ordem deve ser um número inteiro.',
            'ordem.min' => 'A ordem não pode ser negativa.',
        ];
    }

    // Método para obter centros ativos para select
    public static function getAtivosParaSelect()
    {
        return self::ativos()
            ->ordenados()
            ->pluck('nome', 'id')
            ->toArray();
    }

    // Método para obter centros ativos com nomes
    public static function getAtivosParaSelectNome()
    {
        return self::ativos()
            ->ordenados()
            ->pluck('nome', 'nome')
            ->toArray();
    }
}
