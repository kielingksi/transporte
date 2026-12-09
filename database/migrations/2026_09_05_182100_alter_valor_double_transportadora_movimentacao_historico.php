<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transportadora_movimentacao_historico')) {
            return;
        }

        DB::statement('ALTER TABLE transportadora_movimentacao_historico MODIFY valor DOUBLE(10,2) NULL');
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_movimentacao_historico')) {
            return;
        }

        DB::statement('ALTER TABLE transportadora_movimentacao_historico MODIFY valor DOUBLE NULL');
    }
};
