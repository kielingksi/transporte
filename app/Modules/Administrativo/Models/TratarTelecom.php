<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TratarTelecom extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tratar_telecom';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tel',
        'secao',
        'data',
        'horario',
        'origem_destino',
        'quantidade',
        'tarifa',
        'valor',
        'valor_cobrado',
        'nome',
        'cc',
        'matricula',
        'sub_secao',
        'libera',
        'valor_empresa',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data' => 'date',
        'horario' => 'datetime:H:i:s',
        'quantidade' => 'integer',
        'tarifa' => 'decimal:2',
        'valor' => 'decimal:2',
        'valor_cobrado' => 'decimal:2',
        'valor_empresa' => 'decimal:2',
        'libera' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Boot method to automatically set created_by and updated_by
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->user()->email;
            }
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->user()->email;
            }
        });
    }
}
