<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->adicionarColunaBanco('transportadora_movimentacao');
        $this->adicionarColunaBanco('transportadora_movimentacao_historico');
    }

    public function down(): void
    {
        $this->removerColunaBanco('transportadora_movimentacao');
        $this->removerColunaBanco('transportadora_movimentacao_historico');
    }

    private function adicionarColunaBanco(string $tabela): void
    {
        if (!Schema::hasTable($tabela) || Schema::hasColumn($tabela, 'banco')) {
            return;
        }

        Schema::table($tabela, function (Blueprint $table) use ($tabela) {
            if (Schema::hasColumn($tabela, 'tipo_evento')) {
                $table->string('banco', 20)->nullable()->after('tipo_evento');
            } else {
                $table->string('banco', 20)->nullable();
            }
        });

        DB::table($tabela)
            ->where(function ($consulta) {
                $consulta->whereNull('banco')->orWhere('banco', '');
            })
            ->update(['banco' => 'SICOB']);
    }

    private function removerColunaBanco(string $tabela): void
    {
        if (!Schema::hasTable($tabela) || !Schema::hasColumn($tabela, 'banco')) {
            return;
        }

        Schema::table($tabela, function (Blueprint $table) {
            $table->dropColumn('banco');
        });
    }
};
