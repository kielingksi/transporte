<?php

use App\Modules\Transporte\Services\TransportadoraNotaFiscalImportacaoService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new TransportadoraNotaFiscalImportacaoService())->cruzarGrupoEconomicoComNomeTomador();
    }

    public function down(): void
    {
        //
    }
};
