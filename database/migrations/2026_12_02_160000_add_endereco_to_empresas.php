<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('endereco')->nullable()->after('documento');
        });

        DB::table('empresas')->where('nome', 'Alfa Transportes')->update([
            'endereco' => 'Rua Nilo Milano, 122, Alegrete/RS',
        ]);
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn('endereco');
        });
    }
};
