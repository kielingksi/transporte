<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('veiculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->string('placa', 7);
            $table->string('vinculo', 20);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->unique(['empresa_id', 'placa']);
        });

        Schema::create('ajudantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nome');
            $table->string('telefone', 20)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('rotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nome');
            $table->foreignId('motorista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ajudante_id')->nullable()->constrained('ajudantes')->nullOnDelete();
            $table->foreignId('veiculo_id')->nullable()->constrained('veiculos')->nullOnDelete();
            $table->decimal('distancia_km', 8, 2)->nullable();
            $table->unsignedInteger('duracao_min')->nullable();
            $table->timestamps();
        });

        Schema::create('protocolos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('rota_id')->constrained('rotas')->cascadeOnDelete();
            $table->foreignId('protocolo_origem_id')->nullable()->constrained('protocolos')->nullOnDelete();
            $table->string('codigo', 20);
            $table->unsignedInteger('ordem');
            $table->string('cliente');
            $table->string('endereco');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('pendente');
            $table->string('ocorrencia', 20)->default('nenhuma');
            $table->string('recebido_por')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamp('entregue_em')->nullable();
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('pendencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('protocolo_id')->unique()->constrained('protocolos')->cascadeOnDelete();
            $table->foreignId('protocolo_novo_id')->nullable()->constrained('protocolos')->nullOnDelete();
            $table->string('tipo', 20);
            $table->string('situacao', 20)->default('aberta');
            $table->string('resolucao', 30)->nullable();
            $table->string('endereco_novo')->nullable();
            $table->text('observacao')->nullable();
            $table->string('retirado_por', 120)->nullable();
            $table->string('entregue_por', 120)->nullable();
            $table->timestamp('resolvido_em')->nullable();
            $table->timestamps();
        });

        Schema::create('pendencias_motorista', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('motorista_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->text('descricao');
            $table->date('ocorre_em')->nullable();
            $table->string('situacao', 20)->default('aberta');
            $table->text('resolucao')->nullable();
            $table->timestamp('resolvido_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendencias_motorista');
        Schema::dropIfExists('pendencias');
        Schema::dropIfExists('protocolos');
        Schema::dropIfExists('rotas');
        Schema::dropIfExists('ajudantes');
        Schema::dropIfExists('veiculos');
    }
};
