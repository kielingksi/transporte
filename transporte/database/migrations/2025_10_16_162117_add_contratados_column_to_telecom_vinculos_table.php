<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('telecom_vinculos', function (Blueprint $table) {
            if (!Schema::hasColumn('telecom_vinculos', 'contratados')) {
                $table->string('contratados', 255)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_vinculos', function (Blueprint $table) {
            if (Schema::hasColumn('telecom_vinculos', 'contratados')) {
                $table->dropColumn('contratados');
            }
        });
    }
};

