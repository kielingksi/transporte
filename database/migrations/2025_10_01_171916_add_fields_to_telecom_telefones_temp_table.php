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
        Schema::table('telecom_telefones_temp', function (Blueprint $table) {
            $table->string('empresa')->nullable()->after('id');
            $table->string('operadora')->nullable()->after('empresa');
            $table->string('plano')->nullable()->after('telefone');
            $table->decimal('valor', 10, 2)->nullable()->after('plano');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_telefones_temp', function (Blueprint $table) {
            $table->dropColumn(['empresa', 'operadora', 'plano', 'valor']);
        });
    }
};