<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_manifestos')) {
            return;
        }

        Schema::table('transportadora_manifestos', function (Blueprint $table) {
            if (!Schema::hasColumn('transportadora_manifestos', 'data_chegada')) {
                $table->date('data_chegada')->nullable()->after('data');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'empresa')) {
                $table->string('empresa')->nullable()->after('data_chegada');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'numero_documento_tomador')) {
                $table->string('numero_documento_tomador')->nullable()->after('empresa');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_manifestos')) {
            return;
        }

        Schema::table('transportadora_manifestos', function (Blueprint $table) {
            foreach (['numero_documento_tomador', 'empresa', 'data_chegada'] as $coluna) {
                if (Schema::hasColumn('transportadora_manifestos', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
