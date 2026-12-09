<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_rh_acordos')) {
            return;
        }

        Schema::create('transportadora_rh_acordos', function (Blueprint $table) {
            $table->id();
            $table->string('reclamante_nome');
            $table->string('reclamante_cpf', 20)->nullable();
            $table->string('numero_processo', 40)->nullable();
            $table->string('valor_total', 30)->nullable();
            $table->string('quantidade_parcelas', 4)->nullable();
            $table->string('dia_vencimento', 2)->nullable();
            $table->string('dia_prorrogacao', 2)->nullable();
            $table->string('dia', 2)->nullable();
            $table->string('mes', 20)->nullable();
            $table->string('ano', 4)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transportadora_rh_acordos');
    }
};
