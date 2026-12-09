<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renomearSeExistir('valor_deducao_descontos', 'desconto_inadimplencia');
        $this->renomearSeExistir('valor_base_calculo', 'desconto_avarias');
        $this->renomearSeExistir('valor_issqn', 'desconto_compras');
    }

    public function down(): void
    {
        $this->renomearSeExistir('desconto_inadimplencia', 'valor_deducao_descontos');
        $this->renomearSeExistir('desconto_avarias', 'valor_base_calculo');
        $this->renomearSeExistir('desconto_compras', 'valor_issqn');
    }

    private function renomearSeExistir(string $de, string $para): void
    {
        if (!Schema::hasTable('transportadora_nota_fiscal_historico')) {
            return;
        }
        if (!Schema::hasColumn('transportadora_nota_fiscal_historico', $de)) {
            return;
        }
        if (Schema::hasColumn('transportadora_nota_fiscal_historico', $para)) {
            return;
        }

        Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) use ($de, $para) {
            $table->renameColumn($de, $para);
        });
    }
};
