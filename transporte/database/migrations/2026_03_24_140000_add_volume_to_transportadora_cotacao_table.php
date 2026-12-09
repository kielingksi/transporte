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
            if (! Schema::hasColumn('transportadora_cotacao', 'volume')) {
                $table->unsignedInteger('volume')->nullable()->after('valor_nfe');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transportadora_cotacao')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            if (Schema::hasColumn('transportadora_cotacao', 'volume')) {
                $table->dropColumn('volume');
            }
        });
    }
};
