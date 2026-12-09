<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transportadora_cotacao') || Schema::hasColumn('transportadora_cotacao', 'status')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            $table->string('status', 20)->default('pendente')->after('telefone_contato');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('transportadora_cotacao', 'status')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
