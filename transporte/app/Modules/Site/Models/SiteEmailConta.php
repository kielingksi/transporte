<?php

namespace App\Modules\Site\Models;

use Illuminate\Database\Eloquent\Model;

class SiteEmailConta extends Model
{
    protected $table = 'site_email_conta';

    protected $fillable = [
        'nome',
        'email',
        'usuario',
        'senha',
        'imap_servidor',
        'imap_porta',
        'imap_seguranca',
        'smtp_servidor',
        'smtp_porta',
        'smtp_seguranca',
    ];

    protected $hidden = [
        'senha',
    ];
}
