<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_manifesto_rte')) {
            return;
        }

        Schema::table('transportadora_manifesto_rte', function (Blueprint $table) {
            if (!Schema::hasColumn('transportadora_manifesto_rte', 'empresa')) {
                $table->string('empresa')->nullable()->after('id');
            }
            if (!Schema::hasColumn('transportadora_manifesto_rte', 'numero_documento_tomador')) {
                $table->string('numero_documento_tomador')->nullable()->after('empresa');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_manifesto_rte')) {
            return;
        }

        Schema::table('transportadora_manifesto_rte', function (Blueprint $table) {
            foreach (['numero_documento_tomador', 'empresa'] as $coluna) {
                if (Schema::hasColumn('transportadora_manifesto_rte', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
