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
        Schema::table('telecom_empresas', function (Blueprint $table) {
            $table->string('nome_contato', 255)->nullable()->after('cnpj');
            $table->string('telefone_contato', 20)->nullable()->after('nome_contato');
            $table->string('email_contato', 255)->nullable()->after('telefone_contato');
            $table->string('endereco', 255)->nullable()->after('email_contato');
            $table->string('bairro', 100)->nullable()->after('endereco');
            $table->string('cep', 10)->nullable()->after('bairro');
            $table->string('cidade', 100)->nullable()->after('cep');
            $table->string('uf', 2)->nullable()->after('cidade');
            $table->decimal('percentual_faturamento', 5, 2)->nullable()->after('uf');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telecom_empresas', function (Blueprint $table) {
            $table->dropColumn([
                'nome_contato',
                'telefone_contato',
                'email_contato',
                'endereco',
                'bairro',
                'cep',
                'cidade',
                'uf',
                'percentual_faturamento'
            ]);
        });
    }
};
