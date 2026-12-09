<?php

namespace App\Modules\Site\Models;

use Illuminate\Database\Eloquent\Model;

class SiteConteudo extends Model
{
    protected $table = 'site_conteudo';

    protected $primaryKey = 'chave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'chave',
        'valor',
    ];
}
