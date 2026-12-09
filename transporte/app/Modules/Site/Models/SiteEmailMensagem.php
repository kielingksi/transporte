<?php

namespace App\Modules\Site\Models;

use Illuminate\Database\Eloquent\Model;

class SiteEmailMensagem extends Model
{
    protected $table = 'site_email_mensagem';

    protected $fillable = [
        'pasta',
        'de',
        'para',
        'assunto',
        'corpo',
        'data_mensagem',
    ];

    protected $casts = [
        'data_mensagem' => 'datetime',
    ];
}
