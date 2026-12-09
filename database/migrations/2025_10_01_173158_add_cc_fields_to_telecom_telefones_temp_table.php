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
            $table->string('cc1')->nullable()->after('empresa');
            $table->string('cc2')->nullable()->after('cc1');
            $table->string('cc3')->nullable()->after('cc2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_telefones_temp', function (Blueprint $table) {
            $table->dropColumn(['cc1', 'cc2', 'cc3']);
        });
    }
};