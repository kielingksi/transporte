<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\SistemaApoioBaseController;

use App\Modules\Administrativo\Models\TelecomSistemaApoio;

class TelecomSistemaApoioController extends SistemaApoioBaseController
{
    protected function classeModelo(): string
    {
        return TelecomSistemaApoio::class;
    }

    protected function pastaLogo(): string
    {
        return 'uploads/sistemas-apoio';
    }
}
