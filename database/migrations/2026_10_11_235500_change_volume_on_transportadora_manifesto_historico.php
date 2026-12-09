<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_manifesto_historico')
            || !Schema::hasColumn('transportadora_manifesto_historico', 'volume')
        ) {
            return;
        }

        Schema::table('transportadora_manifesto_historico', function (Blueprint $table) {
            $table->string('volume', 40)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_manifesto_historico')
            || !Schema::hasColumn('transportadora_manifesto_historico', 'volume')
        ) {
            return;
        }

        Schema::table('transportadora_manifesto_historico', function (Blueprint $table) {
            $table->decimal('volume', 12, 2)->nullable()->change();
        });
    }
};
