<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('telecom_historico_contas_backup')) {
            return;
        }

        if (Schema::hasTable('telecom_historico_contas')) {
            DB::statement('CREATE TABLE telecom_historico_contas_backup LIKE telecom_historico_contas');

            $fks = DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'telecom_historico_contas_backup'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ");

            foreach ($fks as $fk) {
                DB::statement('ALTER TABLE telecom_historico_contas_backup DROP FOREIGN KEY `' . $fk->CONSTRAINT_NAME . '`');
            }

            return;
        }

        Schema::create('telecom_historico_contas_backup', function (Blueprint $table) {
            $table->id();
            $table->string('tel')->nullable();
            $table->string('secao')->nullable();
            $table->string('periodo')->nullable();
            $table->string('data')->nullable()->index();
            $table->string('hora')->nullable();
            $table->string('origem_uf_destino')->nullable();
            $table->string('origem_destino')->nullable();
            $table->string('numero')->nullable()->index();
            $table->string('duracao_quantidade')->nullable();
            $table->string('tarifa')->nullable();
            $table->string('valor')->nullable()->index();
            $table->string('valor_empresa')->nullable();
            $table->string('valor_cobrado')->nullable();
            $table->string('nome')->nullable();
            $table->string('cc')->nullable();
            $table->string('centro_custo2')->nullable();
            $table->string('centro_custo3')->nullable();
            $table->string('matricula')->nullable();
            $table->string('sub_secao')->nullable();
            $table->string('tipo_imposto')->nullable();
            $table->text('descricao')->nullable();
            $table->integer('tipo_importacao')->nullable();
            $table->string('cargo')->nullable();
            $table->string('nome_local_origem')->nullable();
            $table->string('nome_local_destino')->nullable();
            $table->string('codigo_local_origem')->nullable();
            $table->string('codigo_local_destino')->nullable();
            $table->unsignedBigInteger('id_empresa')->index();
            $table->unsignedBigInteger('id_operadora')->index();
            $table->unsignedBigInteger('id_conta')->index();
            $table->date('data_vencimento')->index();
            $table->string('login_usuario');
            $table->string('login_alteracao')->nullable();
            $table->string('tipo_processamento', 10)->nullable();
            $table->string('ve', 10)->default('1');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telecom_historico_contas_backup');
    }
};
