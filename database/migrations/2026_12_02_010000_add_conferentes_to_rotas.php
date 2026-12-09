<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conferentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nome');
            $table->string('telefone', 20)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::table('rotas', function (Blueprint $table) {
            $table->foreignId('conferente_id')->nullable()->after('ajudante_id')->constrained('conferentes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rotas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('conferente_id');
        });
        Schema::dropIfExists('conferentes');
    }
};
