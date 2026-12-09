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

        Schema::table('transportadora_rh', function (Blueprint $table) {
            if (!Schema::hasColumn('transportadora_rh', 'telefone_contato')) {
                $table->string('telefone_contato', 20)->nullable()->after('endereco');
            }
            if (!Schema::hasColumn('transportadora_rh', 'data_contratacao')) {
                $table->date('data_contratacao')->nullable()->after('valor_diaria');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transportadora_rh')) {
            return;
        }

        Schema::table('transportadora_rh', function (Blueprint $table) {
            if (Schema::hasColumn('transportadora_rh', 'telefone_contato')) {
                $table->dropColumn('telefone_contato');
            }
            if (Schema::hasColumn('transportadora_rh', 'data_contratacao')) {
                $table->dropColumn('data_contratacao');
            }
        });
    }
};
