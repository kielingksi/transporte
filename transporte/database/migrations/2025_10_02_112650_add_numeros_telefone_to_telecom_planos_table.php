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
        Schema::table('telecom_planos', function (Blueprint $table) {
            $table->text('numeros_telefone')->nullable()->after('valor')->comment('Números de telefone para associar ao plano (um por linha)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_planos', function (Blueprint $table) {
            $table->dropColumn('numeros_telefone');
        });
    }
};
