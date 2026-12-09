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
        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->string('valor_empresa')->nullable()->after('valor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->dropColumn('valor_empresa');
        });
    }
};
