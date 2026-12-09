<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinanceiroMovimentacao extends Model
{
    use HasFactory;

    protected $table = 'logistica_financeiro_movimentacao';

    protected $fillable = [
        'nf',
        'tipo_evento',
        'nome_emitente',
        'nome_destinatario',
        'valor_nf',
        'juros_atraso',
        'valor_pago',
        'centro_custo',
        'data_emissao',
        'data_pagamento',
        'observacoes',
        'forma_pagamento',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        'valor_nf' => 'decimal:2',
        'juros_atraso' => 'decimal:2',
        'valor_pago' => 'decimal:2',
        'data_emissao' => 'date',
        'data_pagamento' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com usuário (opcional, baseado no login_usuario)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    // Accessors para formatação
    public function getValorNfFormatadoAttribute()
    {
        return $this->valor_nf ? 'R$ ' . number_format($this->valor_nf, 2, ',', '.') : 'R$ 0,00';
    }

    public function getValorPagoFormatadoAttribute()
    {
        return $this->valor_pago ? 'R$ ' . number_format($this->valor_pago, 2, ',', '.') : 'R$ 0,00';
    }

    public function getJurosAtrasoFormatadoAttribute()
    {
        return $this->juros_atraso ? 'R$ ' . number_format($this->juros_atraso, 2, ',', '.') : 'R$ 0,00';
    }

    public function getDataEmissaoFormatadaAttribute()
    {
        return $this->data_emissao ? $this->data_emissao->format('d/m/Y') : '';
    }

    public function getDataPagamentoFormatadaAttribute()
    {
        return $this->data_pagamento ? $this->data_pagamento->format('d/m/Y') : '';
    }

    public function getStatusFormatadoAttribute()
    {
        $statusLabels = [
            'pendente' => 'Pendente',
            'pago' => 'Pago',
            'cancelado' => 'Cancelado',
            'atrasado' => 'Atrasado'
        ];

        return $statusLabels[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'pendente' => 'warning',
            'pago' => 'success',
            'cancelado' => 'danger',
            'atrasado' => 'danger'
        ];

        $icons = [
            'pendente' => 'clock',
            'pago' => 'check',
            'cancelado' => 'times',
            'atrasado' => 'exclamation-triangle'
        ];

        $badgeClass = $badges[$this->status] ?? 'secondary';
        $icon = $icons[$this->status] ?? 'question';

        return "<span class='badge bg-{$badgeClass}'><i class='fas fa-{$icon} me-1'></i>{$this->status_formatado}</span>";
    }

    // Scopes para filtros
    public function scopePorStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePorPeriodo($query, $dataInicio, $dataFim)
    {
        return $query->whereBetween('data_emissao', [$dataInicio, $dataFim]);
    }

    public function scopePorCentroCusto($query, $centroCusto)
    {
        return $query->where('centro_custo', $centroCusto);
    }

    // Validações
    public static function rules()
    {
        return [
            'nf' => 'nullable|string|max:255',
            'tipo_evento' => 'nullable|string|max:255',
            'nome_emitente' => 'nullable|string|max:255',
            'nome_destinatario' => 'nullable|string|max:255',
            'valor_nf' => 'nullable|numeric|min:0',
            'juros_atraso' => 'nullable|numeric|min:0',
            'valor_pago' => 'nullable|numeric|min:0',
            'centro_custo' => 'nullable|string|max:255',
            'data_emissao' => 'nullable|date',
            'data_pagamento' => 'nullable|date|after_or_equal:data_emissao',
            'observacoes' => 'nullable|string',
            'forma_pagamento' => 'nullable|string|max:255',
            'status' => 'required|in:pendente,pago,cancelado,atrasado',
        ];
    }

    public static function messages()
    {
        return [
            'status.required' => 'O status é obrigatório.',
            'status.in' => 'O status deve ser: pendente, pago, cancelado ou atrasado.',
            'valor_nf.numeric' => 'O valor da NF deve ser um número.',
            'valor_nf.min' => 'O valor da NF não pode ser negativo.',
            'juros_atraso.numeric' => 'Os juros por atraso devem ser um número.',
            'juros_atraso.min' => 'Os juros por atraso não podem ser negativos.',
            'valor_pago.numeric' => 'O valor pago deve ser um número.',
            'valor_pago.min' => 'O valor pago não pode ser negativo.',
            'data_emissao.date' => 'A data de emissão deve ser uma data válida.',
            'data_pagamento.date' => 'A data de pagamento deve ser uma data válida.',
            'data_pagamento.after_or_equal' => 'A data de pagamento deve ser igual ou posterior à data de emissão.',
        ];
    }
}
