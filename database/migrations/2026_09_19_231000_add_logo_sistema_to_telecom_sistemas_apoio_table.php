<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telecom_sistemas_apoio', function (Blueprint $table) {
            $table->string('logo_sistema', 500)->nullable()->after('id_empresa');
        });
    }

    public function down(): void
    {
        Schema::table('telecom_sistemas_apoio', function (Blueprint $table) {
            $table->dropColumn('logo_sistema');
        });
    }
};
