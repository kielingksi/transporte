<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telecom_perfis', function (Blueprint $table) {
            if (! Schema::hasColumn('telecom_perfis', 'menus_site')) {
                $table->json('menus_site')->nullable()->after('nome');
            }
        });
    }

    public function down(): void
    {
        Schema::table('telecom_perfis', function (Blueprint $table) {
            if (Schema::hasColumn('telecom_perfis', 'menus_site')) {
                $table->dropColumn('menus_site');
            }
        });
    }
};
