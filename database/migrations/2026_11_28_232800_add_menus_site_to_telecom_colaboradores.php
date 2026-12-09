<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('telecom_colaboradores') || Schema::hasColumn('telecom_colaboradores', 'menus_site')) {
            return;
        }

        Schema::table('telecom_colaboradores', function (Blueprint $table) {
            $table->json('menus_site')->nullable()->after('perfil');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('telecom_colaboradores', 'menus_site')) {
            return;
        }

        Schema::table('telecom_colaboradores', function (Blueprint $table) {
            $table->dropColumn('menus_site');
        });
    }
};
