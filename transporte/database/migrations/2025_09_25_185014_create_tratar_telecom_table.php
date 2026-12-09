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
        Schema::create('tratar_telecom', function (Blueprint $table) {
            $table->id();
            $table->string('tel')->nullable();
            $table->string('secao')->nullable();
            $table->date('data')->nullable();
            $table->time('horario')->nullable();
            $table->string('origem_destino')->nullable();
            $table->integer('quantidade')->nullable();
            $table->decimal('tarifa', 10, 2)->nullable();
            $table->decimal('valor', 10, 2)->nullable();
            $table->decimal('valor_cobrado', 10, 2)->nullable();
            $table->string('nome')->nullable();
            $table->string('cc')->nullable();
            $table->string('matricula')->nullable();
            $table->string('sub_secao')->nullable();
            $table->boolean('libera')->default(false);
            $table->decimal('valor_empresa', 10, 2)->nullable();
            
            // Campos de auditoria
            $table->string('created_by')->nullable(); // Login do usuário que criou
            $table->string('updated_by')->nullable(); // Login do usuário que atualizou
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tratar_telecom');
    }
};
