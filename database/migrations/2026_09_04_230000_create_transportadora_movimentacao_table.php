<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_movimentacao')) {
            return;
        }

        Schema::create('transportadora_movimentacao', function (Blueprint $table) {
            $table->id();
            $table->string('data')->nullable();
            $table->string('descricao')->nullable();
            $table->string('valor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_movimentacao');
    }
};
