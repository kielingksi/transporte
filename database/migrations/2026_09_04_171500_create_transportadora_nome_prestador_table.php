<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_nome_prestador')) {
            Schema::create('transportadora_nome_prestador', function (Blueprint $table) {
                $table->id();
                $table->string('numero_documento_prestador')->nullable();
                $table->string('nome_prestador')->nullable();
                $table->timestamps();
            });
        }

        $this->preencherPrestadoresExistentes();
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_nome_prestador');
    }

    private function preencherPrestadoresExistentes(): void
    {
        if (!Schema::hasTable('transportadora_nome_prestador')) {
            return;
        }

        $existentes = [];
        foreach (DB::table('transportadora_nome_prestador')->get(['numero_documento_prestador']) as $item) {
            $doc = preg_replace('/\D+/', '', (string) $item->numero_documento_prestador) ?? '';
            if ($doc !== '') {
                $existentes[$doc] = true;
            }
        }

        $agora = now();
        foreach (['transportadora_nota_fiscal_historico', 'transportadora_nota_fiscal'] as $tabela) {
            if (!Schema::hasTable($tabela)) {
                continue;
            }

            $linhas = DB::table($tabela)->get(['nome_prestador', 'numero_documento']);
            foreach ($linhas as $linha) {
                $docBruto = trim((string) ($linha->numero_documento ?? ''));
                $doc = preg_replace('/\D+/', '', $docBruto) ?? '';
                $nome = trim((string) ($linha->nome_prestador ?? ''));
                if ($doc === '' || $nome === '' || isset($existentes[$doc])) {
                    continue;
                }

                DB::table('transportadora_nome_prestador')->insert([
                    'numero_documento_prestador' => mb_substr($docBruto, 0, 255),
                    'nome_prestador' => mb_substr($nome, 0, 255),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
                $existentes[$doc] = true;
            }
        }
    }
};
