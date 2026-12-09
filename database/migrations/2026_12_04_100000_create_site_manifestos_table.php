<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transportadora_rh') && ! Schema::hasColumn('transportadora_rh', 'veiculo')) {
            Schema::table('transportadora_rh', function (Blueprint $table) {
                $table->string('veiculo', 40)->nullable()->after('funcao');
            });
        }

        if (! Schema::hasTable('site_manifestos')) {
            Schema::create('site_manifestos', function (Blueprint $table) {
                $table->id();
                $table->date('data_manifesto');
                $table->unsignedBigInteger('motorista_id')->nullable()->index();
                $table->string('motorista_nome', 160);
                $table->string('veiculo', 40);
                $table->string('transportadora', 20);
                $table->string('numero_cte', 40);
                $table->string('status', 12)->default('pendente')->index();
                $table->date('data_conclusao')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_manifestos');

        if (Schema::hasTable('transportadora_rh') && Schema::hasColumn('transportadora_rh', 'veiculo')) {
            Schema::table('transportadora_rh', function (Blueprint $table) {
                $table->dropColumn('veiculo');
            });
        }
    }
};
