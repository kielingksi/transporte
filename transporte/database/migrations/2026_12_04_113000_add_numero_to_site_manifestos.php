<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_manifestos') || Schema::hasColumn('site_manifestos', 'numero')) {
            return;
        }

        Schema::table('site_manifestos', function (Blueprint $table) {
            $table->unsignedInteger('numero')->nullable()->index()->after('grupo');
        });

        $numero = 0;
        $grupos = DB::table('site_manifestos')
            ->select('grupo', DB::raw('MIN(id) as ordem'))
            ->whereNotNull('grupo')
            ->groupBy('grupo')
            ->orderBy('ordem')
            ->get();
        foreach ($grupos as $grupo) {
            $numero++;
            DB::table('site_manifestos')->where('grupo', $grupo->grupo)->update(['numero' => $numero]);
        }

        $soltos = DB::table('site_manifestos')->whereNull('numero')->orderBy('id')->get();
        foreach ($soltos as $linha) {
            $numero++;
            DB::table('site_manifestos')->where('id', $linha->id)->update(['numero' => $numero]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('site_manifestos') || ! Schema::hasColumn('site_manifestos', 'numero')) {
            return;
        }

        Schema::table('site_manifestos', function (Blueprint $table) {
            $table->dropColumn('numero');
        });
    }
};
