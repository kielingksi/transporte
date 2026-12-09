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
            // Alterar campos que podem causar problemas de validação para string
            $table->string('data')->nullable()->change();
            $table->string('hora')->nullable()->change();
            $table->string('tarifa')->nullable()->change();
            $table->string('valor')->nullable()->change();
            $table->string('valor_cobrado')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            // Reverter para os tipos originais
            $table->date('data')->nullable()->change();
            $table->time('hora')->nullable()->change();
            $table->decimal('tarifa', 10, 2)->nullable()->change();
            $table->decimal('valor', 10, 2)->nullable()->change();
            $table->decimal('valor_cobrado', 10, 2)->nullable()->change();
        });
    }
};