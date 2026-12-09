<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoEventoTel extends Model
{
    use HasFactory;

    protected $table = 'telecom_tipo_evento';

    protected $fillable = [
        'id_empresa',
        'id_operadora',
        'id_plano',
        'nome_evento',
        'descricao_evento',
        've',
        'pf',
        'te',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        've' => 'integer',
        'pf' => 'integer',
        'te' => 'integer',
        'status' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamentos
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    public function operadora()
    {
        return $this->belongsTo(Operadora::class, 'id_operadora');
    }

    public function plano()
    {
        return $this->belongsTo(Plano::class, 'id_plano');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    // Accessors
    public function getStatusFormatadoAttribute()
    {
        return $this->status ? 'Ativo' : 'Inativo';
    }

    public function getStatusBadgeAttribute()
    {
        if ($this->status) {
            return '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Ativo</span>';
        } else {
            return '<span class="badge bg-secondary"><i class="fas fa-times me-1"></i>Inativo</span>';
        }
    }

    public function getVeFormatadoAttribute()
    {
        return $this->ve ? 'Sim' : 'Não';
    }

    public function getVeBadgeAttribute()
    {
        if ($this->ve) {
            return '<span class="badge bg-success">Sim</span>';
        } else {
            return '<span class="badge bg-secondary">Não</span>';
        }
    }

    public function getPfFormatadoAttribute()
    {
        return $this->pf ? 'Sim' : 'Não';
    }

    public function getPfBadgeAttribute()
    {
        if ($this->pf) {
            return '<span class="badge bg-info">Sim</span>';
        } else {
            return '<span class="badge bg-secondary">Não</span>';
        }
    }

    // Scopes
    public function scopeAtivos($query)
    {
        return $query->where('status', true);
    }

    public function scopeInativos($query)
    {
        return $query->where('status', false);
    }

    public function scopeComVe($query)
    {
        return $query->where('ve', true);
    }

    public function scopeSemVe($query)
    {
        return $query->where('ve', false);
    }

    public function scopePorEmpresa($query, $empresaId)
    {
        return $query->where('id_empresa', $empresaId);
    }

    public function scopePorOperadora($query, $operadoraId)
    {
        return $query->where('id_operadora', $operadoraId);
    }

    public function scopeBuscar($query, $termo)
    {
        return $query->where(function($q) use ($termo) {
            $q->where('nome_evento', 'like', '%' . $termo . '%')
              ->orWhere('descricao_evento', 'like', '%' . $termo . '%');
        });
    }

    // Validações
    public static function rules()
    {
        return [
            'nome_evento' => 'required|string|max:255|unique:telecom_tipo_evento,nome_evento',
            'descricao_evento' => 'nullable|string',
            'id_empresa' => 'nullable|exists:telecom_empresas,id',
            'id_operadora' => 'nullable|exists:telecom_operadoras,id',
            'id_plano' => 'nullable|exists:telecom_planos,id',
            've' => 'boolean',
            'pf' => 'boolean',
            'te' => 'nullable|integer',
            'status' => 'boolean',
        ];
    }

    public static function rulesUpdate($id)
    {
        return [
            'nome_evento' => 'required|string|max:255|unique:telecom_tipo_evento,nome_evento,' . $id,
            'descricao_evento' => 'nullable|string',
            'id_empresa' => 'nullable|exists:telecom_empresas,id',
            'id_operadora' => 'nullable|exists:telecom_operadoras,id',
            'id_plano' => 'nullable|exists:telecom_planos,id',
            've' => 'boolean',
            'pf' => 'boolean',
            'te' => 'nullable|integer',
            'status' => 'boolean',
        ];
    }

    public static function messages()
    {
        return [
            'nome_evento.required' => 'O nome do evento é obrigatório.',
            'nome_evento.unique' => 'Este nome de evento já está sendo usado.',
            'nome_evento.max' => 'O nome do evento não pode ter mais de 255 caracteres.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'id_operadora.exists' => 'A operadora selecionada não existe.',
            'id_plano.exists' => 'O plano selecionado não existe.',
            've.boolean' => 'O campo VE deve ser verdadeiro ou falso.',
            'pf.boolean' => 'O campo PF deve ser verdadeiro ou falso.',
            'te.integer' => 'O campo TE deve ser um número inteiro.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }
}