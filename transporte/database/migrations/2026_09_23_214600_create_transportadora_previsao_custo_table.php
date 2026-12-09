<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_previsao_custo')) {
            return;
        }

        Schema::create('transportadora_previsao_custo', function (Blueprint $table) {
            $table->id();
            $table->date('data_pagamento');
            $table->string('descricao')->nullable();
            $table->double('valor')->nullable();
            $table->unsignedBigInteger('cc1')->nullable();
            $table->unsignedBigInteger('cc2')->nullable();
            $table->unsignedBigInteger('cc3')->nullable();
            $table->string('status_pagamento', 20)->default('pendente');
            $table->date('data_previsao')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE transportadora_previsao_custo MODIFY valor DOUBLE(10,2) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_previsao_custo');
    }
};
