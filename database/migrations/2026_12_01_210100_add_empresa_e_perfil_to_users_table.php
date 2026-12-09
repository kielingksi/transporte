<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->nullOnDelete();
            $table->string('perfil', 20)->after('email');
            $table->string('telefone', 20)->nullable()->after('perfil');
            $table->date('cnh_validade')->nullable()->after('telefone');
            $table->boolean('ativo')->default(true)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
            $table->dropColumn(['perfil', 'telefone', 'cnh_validade', 'ativo']);
        });
    }
};
