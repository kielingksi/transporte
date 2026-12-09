<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_manifestos') || Schema::hasColumn('site_manifestos', 'grupo')) {
            return;
        }

        Schema::table('site_manifestos', function (Blueprint $table) {
            $table->string('grupo', 36)->nullable()->index()->after('id');
        });

        $agrupados = [];
        foreach (DB::table('site_manifestos')->whereNull('grupo')->orderBy('id')->get() as $linha) {
            $chave = $linha->data_manifesto . '|' . $linha->motorista_id . '|' . $linha->transportadora . '|' . $linha->created_at;
            if (! isset($agrupados[$chave])) {
                $agrupados[$chave] = (string) Str::uuid();
            }
            DB::table('site_manifestos')->where('id', $linha->id)->update(['grupo' => $agrupados[$chave]]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('site_manifestos') || ! Schema::hasColumn('site_manifestos', 'grupo')) {
            return;
        }

        Schema::table('site_manifestos', function (Blueprint $table) {
            $table->dropColumn('grupo');
        });
    }
};
