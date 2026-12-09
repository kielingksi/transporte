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
            $table->unsignedBigInteger('id_colaborador')->nullable()->after('id_cc3');
            $table->foreign('id_colaborador')->references('id')->on('telecom_colaboradores')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_telefones', function (Blueprint $table) {
            $table->dropForeign(['id_colaborador']);
            $table->dropColumn('id_colaborador');
        });
    }
};
