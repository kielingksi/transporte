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
            $table->string('centro_custo2')->nullable()->after('cc');
            $table->string('centro_custo3')->nullable()->after('centro_custo2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->dropColumn(['centro_custo2', 'centro_custo3']);
        });
    }
};
