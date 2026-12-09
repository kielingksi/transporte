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
        Schema::table('telecom_telefones', function (Blueprint $table) {
            $table->unsignedBigInteger('id_cc3')->nullable()->after('id_cc2');
            $table->foreign('id_cc3')->references('id')->on('telecom_cc')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_telefones', function (Blueprint $table) {
            $table->dropForeign(['id_cc3']);
            $table->dropColumn('id_cc3');
        });
    }
};