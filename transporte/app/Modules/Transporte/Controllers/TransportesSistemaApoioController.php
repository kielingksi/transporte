<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\SistemaApoioBaseController;

use App\Modules\Transporte\Models\TransportesSistemaApoio;

class TransportesSistemaApoioController extends SistemaApoioBaseController
{
    protected function classeModelo(): string
    {
        return TransportesSistemaApoio::class;
    }

    protected function pastaLogo(): string
    {
        return 'uploads/sistemas-apoio-transportes';
    }
}
