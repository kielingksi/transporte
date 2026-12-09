<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_manifestos')) {
            return;
        }

        Schema::create('transportadora_manifestos', function (Blueprint $table) {
            $table->id();
            $table->date('data')->nullable();
            $table->string('frete')->nullable();
            $table->decimal('vlr', 15, 2)->nullable();
            $table->string('servico')->nullable();
            $table->string('vol')->nullable();
            $table->decimal('vlr_2', 15, 2)->nullable();
            $table->string('nota')->nullable();
            $table->string('nota_2')->nullable();
            $table->string('cf', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_manifestos');
    }
};
