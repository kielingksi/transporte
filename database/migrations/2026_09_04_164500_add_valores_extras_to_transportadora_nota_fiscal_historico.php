<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_nota_fiscal_historico')) {
            return;
        }

        if (!Schema::hasColumn('transportadora_nota_fiscal_historico', 'valor_deducao_descontos')) {
            Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) {
                $table->string('valor_deducao_descontos')->nullable()->after('valor_total_nfse');
            });
        }
        if (!Schema::hasColumn('transportadora_nota_fiscal_historico', 'valor_base_calculo')) {
            Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) {
                $table->string('valor_base_calculo')->nullable()->after('valor_deducao_descontos');
            });
        }
        if (!Schema::hasColumn('transportadora_nota_fiscal_historico', 'valor_issqn')) {
            Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) {
                $table->string('valor_issqn')->nullable()->after('valor_base_calculo');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_nota_fiscal_historico')) {
            return;
        }

        $colunas = array_values(array_filter(
            ['valor_deducao_descontos', 'valor_base_calculo', 'valor_issqn'],
            fn ($coluna) => Schema::hasColumn('transportadora_nota_fiscal_historico', $coluna)
        ));

        if ($colunas === []) {
            return;
        }

        Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) use ($colunas) {
            $table->dropColumn($colunas);
        });
    }
};
