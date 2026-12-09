<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('transportadora_nota_fiscal', 'numero_nfse')) {
            return;
        }

        Schema::table('transportadora_nota_fiscal', function (Blueprint $table) {
            $table->string('numero_nfse')->nullable()->after('numero_documento_tomador');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('transportadora_nota_fiscal', 'numero_nfse')) {
            return;
        }

        Schema::table('transportadora_nota_fiscal', function (Blueprint $table) {
            $table->dropColumn('numero_nfse');
        });
    }
};
