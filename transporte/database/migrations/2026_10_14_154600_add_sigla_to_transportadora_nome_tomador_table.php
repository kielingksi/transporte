<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_nome_tomador')
            || Schema::hasColumn('transportadora_nome_tomador', 'sigla')
        ) {
            return;
        }

        Schema::table('transportadora_nome_tomador', function (Blueprint $table) {
            $table->string('sigla', 40)->nullable()->after('nome_tomador');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_nome_tomador')
            || !Schema::hasColumn('transportadora_nome_tomador', 'sigla')
        ) {
            return;
        }

        Schema::table('transportadora_nome_tomador', function (Blueprint $table) {
            $table->dropColumn('sigla');
        });
    }
};
