<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('protocolos', function (Blueprint $table) {
            $table->decimal('volume', 12, 3)->nullable()->after('endereco');
            $table->decimal('valor_estimado', 12, 2)->nullable()->after('volume');
        });
    }

    public function down(): void
    {
        Schema::table('protocolos', function (Blueprint $table) {
            $table->dropColumn(['volume', 'valor_estimado']);
        });
    }
};
