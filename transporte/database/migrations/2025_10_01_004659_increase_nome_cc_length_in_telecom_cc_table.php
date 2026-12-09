<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Desabilitar verificação de foreign keys temporariamente
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        Schema::table('telecom_cc', function (Blueprint $table) {
            // Alterar o campo nome_cc para TEXT (sem limite de caracteres)
            $table->text('nome_cc')->change();
        });
        
        // Reabilitar verificação de foreign keys
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_cc', function (Blueprint $table) {
            // Reverter para string com 255 caracteres
            $table->string('nome_cc')->change();
        });
    }
};