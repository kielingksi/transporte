<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_manifestos')) {
            return;
        }

        if (!Schema::hasColumn('transportadora_manifestos', 'comissao')) {
            Schema::table('transportadora_manifestos', function (Blueprint $table) {
                $table->decimal('comissao', 15, 2)->nullable()->after('vlr');
            });
        }

        DB::table('transportadora_manifestos')
            ->whereNull('comissao')
            ->update([
                'comissao' => DB::raw('ROUND(COALESCE(vlr, 0) * 0.20, 2)'),
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_manifestos') || !Schema::hasColumn('transportadora_manifestos', 'comissao')) {
            return;
        }

        Schema::table('transportadora_manifestos', function (Blueprint $table) {
            $table->dropColumn('comissao');
        });
    }
};
