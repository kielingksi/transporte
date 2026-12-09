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
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            $table->string('gb')->nullable()->after('descricao_evento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_tipo_evento', function (Blueprint $table) {
            $table->dropColumn('gb');
        });
    }
};
