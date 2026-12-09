<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rotas', function (Blueprint $table) {
            $table->string('partida_endereco')->nullable();
            $table->decimal('partida_lat', 10, 7)->nullable();
            $table->decimal('partida_lon', 10, 7)->nullable();
            $table->json('geometry')->nullable();
            $table->unsignedInteger('distancia_m')->nullable();
            $table->unsignedInteger('duracao_s')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rotas', function (Blueprint $table) {
            $table->dropColumn([
                'partida_endereco',
                'partida_lat',
                'partida_lon',
                'geometry',
                'distancia_m',
                'duracao_s',
            ]);
        });
    }
};
