<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telecom_contas', function (Blueprint $table) {
            if (!Schema::hasColumn('telecom_contas', 'agrupador_conta')) {
                $table->string('agrupador_conta')->nullable()->after('nome_conta');
            }
        });

        Schema::table('telecom_telefones', function (Blueprint $table) {
            if (!Schema::hasColumn('telecom_telefones', 'contrato_oper')) {
                $table->string('contrato_oper')->nullable();
            }
        });

        Schema::table('telecom_tratar_importacao', function (Blueprint $table) {
            if (!Schema::hasColumn('telecom_tratar_importacao', 'id_colaborador')) {
                $table->unsignedBigInteger('id_colaborador')->nullable();
            }
            if (!Schema::hasColumn('telecom_tratar_importacao', 'tipo_processamento')) {
                $table->string('tipo_processamento', 50)->nullable();
            }
            if (!Schema::hasColumn('telecom_tratar_importacao', 've')) {
                $table->string('ve', 50)->nullable();
            }
            if (!Schema::hasColumn('telecom_tratar_importacao', 'pf')) {
                $table->unsignedBigInteger('pf')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
