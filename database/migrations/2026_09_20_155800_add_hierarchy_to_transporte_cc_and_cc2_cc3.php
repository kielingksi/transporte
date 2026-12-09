<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transporte_cc')) {
            Schema::table('transporte_cc', function (Blueprint $table) {
                if (!Schema::hasColumn('transporte_cc', 'nivel')) {
                    $table->unsignedTinyInteger('nivel')->default(1)->after('id');
                }
                if (!Schema::hasColumn('transporte_cc', 'id_pai')) {
                    $table->unsignedBigInteger('id_pai')->nullable()->after('nivel');
                }
            });

            if (Schema::hasColumn('transporte_cc', 'nivel')) {
                DB::table('transporte_cc')->where(function ($query) {
                    $query->whereNull('nivel')->orWhere('nivel', 0);
                })->update(['nivel' => 1]);
            }

            $this->criarIndiceNivelPai();
        }

        $this->adicionarCampo('transportadora_movimentacao', 'cc2', 'cc1');
        $this->adicionarCampo('transportadora_movimentacao', 'cc3', 'cc2');
        $this->adicionarCampo('transportadora_movimentacao_historico', 'cc2', 'cc1');
        $this->adicionarCampo('transportadora_movimentacao_historico', 'cc3', 'cc2');
    }

    public function down(): void
    {
        $this->removerCampo('transportadora_movimentacao', 'cc3');
        $this->removerCampo('transportadora_movimentacao', 'cc2');
        $this->removerCampo('transportadora_movimentacao_historico', 'cc3');
        $this->removerCampo('transportadora_movimentacao_historico', 'cc2');

        if (!Schema::hasTable('transporte_cc')) {
            return;
        }

        Schema::table('transporte_cc', function (Blueprint $table) {
            if (Schema::hasColumn('transporte_cc', 'id_pai')) {
                $table->dropColumn('id_pai');
            }
            if (Schema::hasColumn('transporte_cc', 'nivel')) {
                $table->dropColumn('nivel');
            }
        });
    }

    private function criarIndiceNivelPai(): void
    {
        $indice = collect(DB::select('SHOW INDEX FROM transporte_cc'))
            ->first(fn ($item) => ($item->Key_name ?? '') === 'transporte_cc_nivel_pai_index');
        if ($indice) {
            return;
        }

        Schema::table('transporte_cc', function (Blueprint $table) {
            $table->index(['nivel', 'id_pai'], 'transporte_cc_nivel_pai_index');
        });
    }

    private function adicionarCampo(string $tabela, string $coluna, string $depois): void
    {
        if (!Schema::hasTable($tabela) || Schema::hasColumn($tabela, $coluna)) {
            return;
        }

        Schema::table($tabela, function (Blueprint $table) use ($coluna, $depois, $tabela) {
            if (Schema::hasColumn($tabela, $depois)) {
                $table->unsignedBigInteger($coluna)->nullable()->after($depois);
            } else {
                $table->unsignedBigInteger($coluna)->nullable();
            }
        });
    }

    private function removerCampo(string $tabela, string $coluna): void
    {
        if (!Schema::hasTable($tabela) || !Schema::hasColumn($tabela, $coluna)) {
            return;
        }

        Schema::table($tabela, function (Blueprint $table) use ($coluna) {
            $table->dropColumn($coluna);
        });
    }
};
