<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transportadora_cotacao') || Schema::hasColumn('transportadora_cotacao', 'alterado_nome')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            $table->string('alterado_nome', 255)->nullable()->after('alterado_login');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('transportadora_cotacao', 'alterado_nome')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            $table->dropColumn('alterado_nome');
        });
    }
};
