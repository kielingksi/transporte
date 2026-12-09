<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_manifestos')) {
            return;
        }

        Schema::table('transportadora_manifestos', function (Blueprint $table) {
            if (!Schema::hasColumn('transportadora_manifestos', 'conhec')) {
                $table->string('conhec')->nullable()->after('numero_documento_tomador');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'orig')) {
                $table->string('orig')->nullable()->after('conhec');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'remetente')) {
                $table->string('remetente')->nullable()->after('orig');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'destinatario')) {
                $table->string('destinatario')->nullable()->after('remetente');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'destino')) {
                $table->string('destino')->nullable()->after('destinatario');
            }
            if (!Schema::hasColumn('transportadora_manifestos', 'cubag')) {
                $table->string('cubag')->nullable()->after('destino');
            }
        });

        if (Schema::hasColumn('transportadora_manifestos', 'conhec') && Schema::hasColumn('transportadora_manifestos', 'frete')) {
            DB::table('transportadora_manifestos')
                ->whereNull('conhec')
                ->whereNotNull('frete')
                ->update(['conhec' => DB::raw('frete')]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_manifestos')) {
            return;
        }

        Schema::table('transportadora_manifestos', function (Blueprint $table) {
            foreach (['cubag', 'destino', 'destinatario', 'remetente', 'orig', 'conhec'] as $coluna) {
                if (Schema::hasColumn('transportadora_manifestos', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
