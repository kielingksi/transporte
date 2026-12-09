<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('veiculos')->where('vinculo', 'funcionario')->update(['vinculo' => 'proprietario']);
    }

    public function down(): void
    {
        DB::table('veiculos')->where('vinculo', 'proprietario')->update(['vinculo' => 'funcionario']);
    }
};
