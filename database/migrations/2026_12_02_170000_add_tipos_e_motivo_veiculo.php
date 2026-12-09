<?php

use App\Support\Catalogo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_veiculo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('chave', 60);
            $table->string('nome', 60);
            $table->timestamps();
            $table->unique(['empresa_id', 'chave']);
        });

        Schema::table('veiculos', function (Blueprint $table) {
            $table->string('tipo', 60)->change();
            $table->string('motivo_inativo', 200)->nullable()->after('ativo');
        });

        $agora = now();
        foreach (DB::table('empresas')->pluck('id') as $empresaId) {
            foreach (Catalogo::tiposVeiculo() as $chave => $nome) {
                DB::table('tipos_veiculo')->insert([
                    'empresa_id' => $empresaId,
                    'chave' => $chave,
                    'nome' => $nome,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('veiculos', function (Blueprint $table) {
            $table->dropColumn('motivo_inativo');
        });

        Schema::dropIfExists('tipos_veiculo');
    }
};
