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
        Schema::table('telecom_categoria_cc', function (Blueprint $table) {
            $table->integer('nivel_cc')->default(1)->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_categoria_cc', function (Blueprint $table) {
            $table->dropColumn('nivel_cc');
        });
    }
};