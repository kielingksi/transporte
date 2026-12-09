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
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            $table->unsignedBigInteger('id_plano')->nullable()->after('id');
            $table->foreign('id_plano')->references('id')->on('telecom_planos')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            $table->dropForeign(['id_plano']);
            $table->dropColumn('id_plano');
        });
    }
};