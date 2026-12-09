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
            // Adicionar campo login_alteracao
            $table->string('login_alteracao')->nullable()->after('login_usuario');
            
            // Adicionar campo periodo
            $table->string('periodo')->nullable()->after('secao');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            $table->dropColumn(['login_alteracao', 'periodo']);
        });
    }
};