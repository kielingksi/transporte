<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_movimentacao_historico')) {
            return;
        }

        Schema::create('transportadora_movimentacao_historico', function (Blueprint $table) {
            $table->id();
            $table->string('data')->nullable();
            $table->string('descricao')->nullable();
            $table->string('tipo_evento')->nullable();
            $table->double('valor')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE transportadora_movimentacao_historico MODIFY valor DOUBLE(10,2) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_movimentacao_historico');
    }
};
