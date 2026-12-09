<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_rh')) {
            return;
        }

        if (!Schema::hasColumn('transportadora_rh', 'perfil')) {
            Schema::table('transportadora_rh', function (Blueprint $table) {
                $table->string('perfil', 30)->nullable()->after('funcao');
            });
        }

        if (!Schema::hasColumn('transportadora_rh', 'senha')) {
            Schema::table('transportadora_rh', function (Blueprint $table) {
                $table->string('senha')->nullable()->after('perfil');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_rh')) {
            return;
        }

        Schema::table('transportadora_rh', function (Blueprint $table) {
            if (Schema::hasColumn('transportadora_rh', 'senha')) {
                $table->dropColumn('senha');
            }
            if (Schema::hasColumn('transportadora_rh', 'perfil')) {
                $table->dropColumn('perfil');
            }
        });
    }
};
