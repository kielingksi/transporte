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
        Schema::create('telecom_perfis', function (Blueprint $table) {
            $table->id();
            $table->string('perfil')->unique(); // master, parceiro, empresa, admin, user
            $table->string('nome')->nullable();
            $table->text('descricao')->nullable();
            
            // Controle de Menus
            $table->boolean('menu_cadastro')->default(true);
            $table->boolean('menu_telecom')->default(true);
            $table->boolean('menu_logistica')->default(true);
            $table->boolean('menu_relatorios')->default(true);
            $table->boolean('menu_configuracoes')->default(true);
            
            // Controle de Submenus - Cadastro
            $table->boolean('submenu_usuarios')->default(true);
            $table->boolean('submenu_tipo_eventos')->default(true);
            $table->boolean('submenu_centro_custos')->default(true);
            $table->boolean('submenu_forma_pagamentos')->default(true);
            
            // Controle de Submenus - Telecom
            $table->boolean('submenu_inserir_dados')->default(true);
            $table->boolean('submenu_telecom_cadastro')->default(true);
            $table->boolean('submenu_gestao_contas')->default(true);
            $table->boolean('submenu_gestao_adm')->default(true);
            
            // Controle de Submenus - Logística
            $table->boolean('submenu_financeiro')->default(true);
            
            // Controle de Submenus - Configurações
            $table->boolean('submenu_nivel_acesso')->default(true);
            $table->boolean('submenu_perfis_acesso')->default(true);
            $table->boolean('submenu_restaurar_sistema')->default(true);
            
            // Ações específicas (CRUD)
            $table->boolean('acao_view')->default(true);
            $table->boolean('acao_create')->default(true);
            $table->boolean('acao_edit')->default(true);
            $table->boolean('acao_delete')->default(true);
            $table->boolean('acao_export')->default(true);
            
            // Status
            $table->boolean('ativo')->default(true);
            $table->integer('ordem')->default(0);
            $table->timestamps();
        });
        
        // Inserir perfis padrão
        $this->seed();
    }
    
    /**
     * Inserir dados iniciais
     */
    private function seed(): void
    {
        $perfis = [
            [
                'perfil' => 'master',
                'nome' => 'Master',
                'descricao' => 'Acesso total ao sistema',
                'menu_cadastro' => true,
                'menu_telecom' => true,
                'menu_logistica' => true,
                'menu_relatorios' => true,
                'menu_configuracoes' => true,
                'submenu_usuarios' => true,
                'submenu_tipo_eventos' => true,
                'submenu_centro_custos' => true,
                'submenu_forma_pagamentos' => true,
                'submenu_inserir_dados' => true,
                'submenu_telecom_cadastro' => true,
                'submenu_gestao_contas' => true,
                'submenu_gestao_adm' => true,
                'submenu_financeiro' => true,
                'submenu_nivel_acesso' => true,
                'submenu_perfis_acesso' => true,
                'submenu_restaurar_sistema' => true,
                'acao_view' => true,
                'acao_create' => true,
                'acao_edit' => true,
                'acao_delete' => true,
                'acao_export' => true,
                'ativo' => true,
                'ordem' => 1,
            ],
            [
                'perfil' => 'parceiro',
                'nome' => 'Parceiro',
                'descricao' => 'Acesso total ao sistema (iguais ao master)',
                'menu_cadastro' => true,
                'menu_telecom' => true,
                'menu_logistica' => true,
                'menu_relatorios' => true,
                'menu_configuracoes' => true,
                'submenu_usuarios' => true,
                'submenu_tipo_eventos' => true,
                'submenu_centro_custos' => true,
                'submenu_forma_pagamentos' => true,
                'submenu_inserir_dados' => true,
                'submenu_telecom_cadastro' => true,
                'submenu_gestao_contas' => true,
                'submenu_gestao_adm' => true,
                'submenu_financeiro' => true,
                'submenu_nivel_acesso' => true,
                'submenu_perfis_acesso' => true,
                'submenu_restaurar_sistema' => true,
                'acao_view' => true,
                'acao_create' => true,
                'acao_edit' => true,
                'acao_delete' => true,
                'acao_export' => true,
                'ativo' => true,
                'ordem' => 2,
            ],
            [
                'perfil' => 'empresa',
                'nome' => 'Empresa',
                'descricao' => 'Acesso para empresas',
                'menu_cadastro' => true,
                'menu_telecom' => true,
                'menu_logistica' => true,
                'menu_relatorios' => true,
                'menu_configuracoes' => true,
                'ativo' => true,
                'ordem' => 3,
            ],
            [
                'perfil' => 'admin',
                'nome' => 'Administrador',
                'descricao' => 'Acesso administrativo',
                'menu_cadastro' => true,
                'menu_telecom' => true,
                'menu_logistica' => true,
                'menu_relatorios' => true,
                'menu_configuracoes' => true,
                'ativo' => true,
                'ordem' => 4,
            ],
            [
                'perfil' => 'user',
                'nome' => 'Usuário',
                'descricao' => 'Acesso básico de usuário',
                'menu_cadastro' => true,
                'menu_telecom' => true,
                'menu_logistica' => true,
                'menu_relatorios' => true,
                'menu_configuracoes' => true,
                'ativo' => true,
                'ordem' => 5,
            ],
        ];
        
        foreach ($perfis as $perfil) {
            \Illuminate\Support\Facades\DB::table('telecom_perfis')->insert($perfil);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telecom_perfis');
    }
};

