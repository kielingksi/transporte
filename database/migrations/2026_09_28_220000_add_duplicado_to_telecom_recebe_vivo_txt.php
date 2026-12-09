<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('telecom_recebe_vivo_txt') || Schema::hasColumn('telecom_recebe_vivo_txt', 'duplicado')) {
            return;
        }

        Schema::table('telecom_recebe_vivo_txt', function (Blueprint $table) {
            $table->boolean('duplicado')->default(false)->after('valor');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('telecom_recebe_vivo_txt') && Schema::hasColumn('telecom_recebe_vivo_txt', 'duplicado')) {
            Schema::table('telecom_recebe_vivo_txt', function (Blueprint $table) {
                $table->dropColumn('duplicado');
            });
        }
    }
};
