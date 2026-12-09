<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transportadora_rh')) {
            return;
        }

        if (! Schema::hasColumn('transportadora_rh', 'id_empresa')) {
            Schema::table('transportadora_rh', function (Blueprint $table) {
                $table->unsignedBigInteger('id_empresa')->nullable()->after('cpf');
            });
        }

        $linhas = DB::table('transportadora_rh')->whereNull('id_empresa')->get(['id', 'cpf']);
        foreach ($linhas as $linha) {
            $digitos = preg_replace('/\D+/', '', (string) $linha->cpf) ?? '';
            if ($digitos === '') {
                continue;
            }

            $empresaId = DB::table('telecom_colaboradores')
                ->whereRaw('REPLACE(REPLACE(REPLACE(COALESCE(cpf, ""), ".", ""), "-", ""), "/", "") = ?', [$digitos])
                ->whereNotNull('id_empresa')
                ->orderByDesc('id')
                ->value('id_empresa');

            if ($empresaId) {
                DB::table('transportadora_rh')->where('id', $linha->id)->update([
                    'id_empresa' => (int) $empresaId,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transportadora_rh') && Schema::hasColumn('transportadora_rh', 'id_empresa')) {
            Schema::table('transportadora_rh', function (Blueprint $table) {
                $table->dropColumn('id_empresa');
            });
        }
    }
};
