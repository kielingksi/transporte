<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_movimentacao')) {
            return;
        }

        if (!Schema::hasColumn('transportadora_movimentacao', 'tipo_evento')) {
            Schema::table('transportadora_movimentacao', function (Blueprint $table) {
                $table->string('tipo_evento')->nullable()->after('descricao');
            });
        }

        $registros = DB::table('transportadora_movimentacao')->get();
        foreach ($registros as $registro) {
            $valorOriginal = (string) ($registro->valor ?? '');
            $descricao = (string) ($registro->descricao ?? '');
            $valorLimpo = preg_replace('/[A-Za-z]/', '', $valorOriginal) ?? $valorOriginal;
            $valorLimpo = trim($valorLimpo);

            DB::table('transportadora_movimentacao')->where('id', $registro->id)->update([
                'tipo_evento' => $this->classificarTipoEvento($descricao, $valorOriginal),
                'valor' => $valorLimpo !== '' ? $valorLimpo : null,
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_movimentacao')) {
            return;
        }
        if (Schema::hasColumn('transportadora_movimentacao', 'tipo_evento')) {
            Schema::table('transportadora_movimentacao', function (Blueprint $table) {
                $table->dropColumn('tipo_evento');
            });
        }
    }

    private function classificarTipoEvento(string $descricao, string $valor): string
    {
        $chave = mb_strtolower($descricao);
        $chave = strtr($chave, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
            'é' => 'e', 'ê' => 'e',
            'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u',
            'ç' => 'c',
        ]);
        $chave = trim(preg_replace('/[^a-z0-9]+/i', ' ', $chave) ?? $chave);

        if (preg_match('/saldo\s+bloq/', $chave)) {
            return 'Saldo Bloq';
        }
        if (preg_match('/saldo\s+do\s+dia/', $chave)) {
            return 'Saldo do dia';
        }
        if (preg_match('/[A-Za-z]/', $valor)) {
            return 'Credito';
        }

        return 'Debito';
    }
};
