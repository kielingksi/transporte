<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_previsao_custo')) {
            return;
        }

        if (!Schema::hasColumn('transportadora_previsao_custo', 'valor_pago')) {
            Schema::table('transportadora_previsao_custo', function (Blueprint $table) {
                $table->double('valor_pago')->nullable()->after('valor');
            });
        }

        DB::statement('ALTER TABLE transportadora_previsao_custo MODIFY valor_pago DOUBLE(10,2) NULL');
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_previsao_custo') || !Schema::hasColumn('transportadora_previsao_custo', 'valor_pago')) {
            return;
        }

        Schema::table('transportadora_previsao_custo', function (Blueprint $table) {
            $table->dropColumn('valor_pago');
        });
    }
};
