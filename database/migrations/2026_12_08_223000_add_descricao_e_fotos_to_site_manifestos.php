<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_manifestos')) {
            return;
        }

        Schema::table('site_manifestos', function (Blueprint $table) {
            if (! Schema::hasColumn('site_manifestos', 'descricao')) {
                $table->text('descricao')->nullable()->after('numero_cte');
            }
            foreach ([1, 2, 3] as $slot) {
                if (! Schema::hasColumn('site_manifestos', 'foto_' . $slot)) {
                    $table->string('foto_' . $slot, 255)->nullable();
                }
                if (! Schema::hasColumn('site_manifestos', 'avaria_' . $slot)) {
                    $table->boolean('avaria_' . $slot)->default(false);
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('site_manifestos')) {
            return;
        }

        Schema::table('site_manifestos', function (Blueprint $table) {
            $colunas = ['descricao'];
            foreach ([1, 2, 3] as $slot) {
                $colunas[] = 'foto_' . $slot;
                $colunas[] = 'avaria_' . $slot;
            }
            $existentes = array_values(array_filter($colunas, fn (string $coluna) => Schema::hasColumn('site_manifestos', $coluna)));
            if ($existentes !== []) {
                $table->dropColumn($existentes);
            }
        });
    }
};
