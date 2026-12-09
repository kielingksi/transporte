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
            if (!Schema::hasColumn('transportadora_manifesto_rte', 'data_chegada')) {
                $table->date('data_chegada')->nullable()->after('id');
                $table->index('data_chegada');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_manifesto_rte')) {
            return;
        }

        Schema::table('transportadora_manifesto_rte', function (Blueprint $table) {
            if (Schema::hasColumn('transportadora_manifesto_rte', 'data_chegada')) {
                $table->dropIndex(['data_chegada']);
                $table->dropColumn('data_chegada');
            }
        });
    }
};
