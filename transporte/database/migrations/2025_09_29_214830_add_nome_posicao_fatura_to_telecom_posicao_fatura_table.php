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
        Schema::table('telecom_posicao_fatura', function (Blueprint $table) {
            $table->string('nome_posicao_fatura')->nullable()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_posicao_fatura', function (Blueprint $table) {
            $table->dropColumn('nome_posicao_fatura');
        });
    }
};
