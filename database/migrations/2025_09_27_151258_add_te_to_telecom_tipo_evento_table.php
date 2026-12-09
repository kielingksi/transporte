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
            $table->unsignedBigInteger('te')->nullable()->after('pf');
            $table->foreign('te')->references('id')->on('telecom_posicao_fatura')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            $table->dropForeign(['te']);
            $table->dropColumn('te');
        });
    }
};