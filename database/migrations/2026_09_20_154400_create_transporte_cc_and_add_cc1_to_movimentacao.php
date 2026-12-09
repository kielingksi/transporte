<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transporte_cc')) {
            Schema::create('transporte_cc', function (Blueprint $table) {
                $table->id();
                $table->string('nome_cc');
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        $nomes = [
            'Combustível',
            'Salário',
            'Mecânico',
            'Verba rescisória',
        ];

        foreach ($nomes as $nome) {
            $existe = DB::table('transporte_cc')
                ->whereRaw('LOWER(nome_cc) = ?', [mb_strtolower($nome)])
                ->exists();
            if ($existe) {
                continue;
            }

            DB::table('transporte_cc')->insert([
                'nome_cc' => $nome,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->adicionarCc1('transportadora_movimentacao');
        $this->adicionarCc1('transportadora_movimentacao_historico');
    }

    public function down(): void
    {
        $this->removerCc1('transportadora_movimentacao');
        $this->removerCc1('transportadora_movimentacao_historico');
        Schema::dropIfExists('transporte_cc');
    }

    private function adicionarCc1(string $tabela): void
    {
        if (!Schema::hasTable($tabela) || Schema::hasColumn($tabela, 'cc1')) {
            return;
        }

        Schema::table($tabela, function (Blueprint $table) {
            $table->unsignedBigInteger('cc1')->nullable()->after('valor');
        });
    }

    private function removerCc1(string $tabela): void
    {
        if (!Schema::hasTable($tabela) || !Schema::hasColumn($tabela, 'cc1')) {
            return;
        }

        Schema::table($tabela, function (Blueprint $table) {
            $table->dropColumn('cc1');
        });
    }
};
