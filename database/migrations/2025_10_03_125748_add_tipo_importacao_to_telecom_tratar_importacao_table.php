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
            $table->integer('tipo_importacao')->nullable()->after('descricao');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->dropColumn('tipo_importacao');
        });
    }
};
