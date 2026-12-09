<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transportadora_cotacao')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            if (! Schema::hasColumn('transportadora_cotacao', 'transportadora')) {
                $table->string('transportadora', 10)->nullable()->after('status');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'detalhes')) {
                $table->text('detalhes')->nullable()->after('transportadora');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'data_coleta')) {
                $table->date('data_coleta')->nullable()->after('detalhes');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'data_envio')) {
                $table->date('data_envio')->nullable()->after('data_coleta');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'alterado_em')) {
                $table->timestamp('alterado_em')->nullable()->after('data_envio');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'alterado_login')) {
                $table->string('alterado_login', 20)->nullable()->after('alterado_em');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'alterado_por')) {
                $table->unsignedBigInteger('alterado_por')->nullable()->after('alterado_login');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transportadora_cotacao')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            foreach (['alterado_por', 'alterado_login', 'alterado_em', 'data_envio', 'data_coleta', 'detalhes', 'transportadora'] as $coluna) {
                if (Schema::hasColumn('transportadora_cotacao', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
