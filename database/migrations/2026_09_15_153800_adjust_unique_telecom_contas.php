<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telecom_contas', function (Blueprint $table) {
            $table->index('id_operadora', 'telecom_contas_id_operadora_index');
        });

        Schema::table('telecom_contas', function (Blueprint $table) {
            $table->dropUnique('unique_conta_por_operadora');
        });

        Schema::table('telecom_contas', function (Blueprint $table) {
            $table->unique(
                ['id_empresa', 'id_operadora', 'nome_conta'],
                'unique_conta_por_empresa_operadora'
            );
        });
    }

    public function down(): void
    {
        Schema::table('telecom_contas', function (Blueprint $table) {
            $table->dropUnique('unique_conta_por_empresa_operadora');
        });

        Schema::table('telecom_contas', function (Blueprint $table) {
            $table->unique(['id_operadora', 'nome_conta'], 'unique_conta_por_operadora');
        });

        Schema::table('telecom_contas', function (Blueprint $table) {
            $table->dropIndex('telecom_contas_id_operadora_index');
        });
    }
};
