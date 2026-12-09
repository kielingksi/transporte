<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('transportadora_nota_fiscal', 'grupo_economico')) {
            Schema::table('transportadora_nota_fiscal', function (Blueprint $table) {
                $table->string('grupo_economico')->nullable()->after('numero_documento_tomador');
            });
        }

        if (Schema::hasTable('transportadora_nota_fiscal_historico')
            && !Schema::hasColumn('transportadora_nota_fiscal_historico', 'grupo_economico')) {
            Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) {
                $table->string('grupo_economico')->nullable()->after('numero_documento_tomador');
            });
        }

        $this->preencherGrupoEconomicoExistente();
    }

    public function down(): void
    {
        if (Schema::hasColumn('transportadora_nota_fiscal', 'grupo_economico')) {
            Schema::table('transportadora_nota_fiscal', function (Blueprint $table) {
                $table->dropColumn('grupo_economico');
            });
        }

        if (Schema::hasTable('transportadora_nota_fiscal_historico')
            && Schema::hasColumn('transportadora_nota_fiscal_historico', 'grupo_economico')) {
            Schema::table('transportadora_nota_fiscal_historico', function (Blueprint $table) {
                $table->dropColumn('grupo_economico');
            });
        }
    }

    private function preencherGrupoEconomicoExistente(): void
    {
        if (!Schema::hasTable('transportadora_nome_tomador')) {
            return;
        }

        $mapa = [];
        foreach (DB::table('transportadora_nome_tomador')->get(['numero_documento_tomador', 'grupo_economico']) as $item) {
            $doc = preg_replace('/\D+/', '', (string) $item->numero_documento_tomador) ?? '';
            $grupo = trim((string) ($item->grupo_economico ?? ''));
            if ($doc !== '' && $grupo !== '' && !isset($mapa[$doc])) {
                $mapa[$doc] = $grupo;
            }
        }

        if ($mapa === []) {
            return;
        }

        foreach (['transportadora_nota_fiscal', 'transportadora_nota_fiscal_historico'] as $tabela) {
            if (!Schema::hasTable($tabela) || !Schema::hasColumn($tabela, 'grupo_economico')) {
                continue;
            }

            foreach (DB::table($tabela)->select(['id', 'numero_documento_tomador', 'grupo_economico'])->get() as $nota) {
                if (trim((string) ($nota->grupo_economico ?? '')) !== '') {
                    continue;
                }
                $doc = preg_replace('/\D+/', '', (string) $nota->numero_documento_tomador) ?? '';
                if ($doc !== '' && isset($mapa[$doc])) {
                    DB::table($tabela)->where('id', $nota->id)->update([
                        'grupo_economico' => $mapa[$doc],
                    ]);
                }
            }
        }
    }
};
