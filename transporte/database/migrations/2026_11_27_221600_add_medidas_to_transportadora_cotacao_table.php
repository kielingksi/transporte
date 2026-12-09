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
            if (! Schema::hasColumn('transportadora_cotacao', 'comprimento')) {
                $table->decimal('comprimento', 10, 2)->nullable()->after('valor_nfe');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'largura')) {
                $table->decimal('largura', 10, 2)->nullable()->after('comprimento');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'altura')) {
                $table->decimal('altura', 10, 2)->nullable()->after('largura');
            }
            if (! Schema::hasColumn('transportadora_cotacao', 'peso')) {
                $table->decimal('peso', 10, 3)->nullable()->after('altura');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transportadora_cotacao')) {
            return;
        }

        Schema::table('transportadora_cotacao', function (Blueprint $table) {
            foreach (['peso', 'altura', 'largura', 'comprimento'] as $coluna) {
                if (Schema::hasColumn('transportadora_cotacao', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
