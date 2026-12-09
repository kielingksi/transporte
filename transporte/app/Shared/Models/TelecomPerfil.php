<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelecomPerfil extends Model
{
    use HasFactory;

    protected $table = 'telecom_perfis';

    protected $fillable = [
        'perfil',
        'nome',
        'menus_site',
        'descricao',
        'menu_cadastro',
        'menu_telecom',
        'menu_logistica',
        'menu_relatorios',
        'menu_configuracoes',
        'submenu_usuarios',
        'submenu_tipo_eventos',
        'submenu_centro_custos',
        'submenu_forma_pagamentos',
        'submenu_inserir_dados',
        'submenu_telecom_cadastro',
        'submenu_gestao_contas',
        'submenu_gestao_adm',
        'submenu_financeiro',
        'submenu_nivel_acesso',
        'submenu_perfis_acesso',
        'submenu_restaurar_sistema',
        'acao_view',
        'acao_create',
        'acao_edit',
        'acao_delete',
        'acao_export',
        'aba_importar',
        'aba_eventos',
        'aba_cadastro',
        'aba_processar',
        'aba_analisar',
        'aba_historico',
        'aba_acessos',
        'ativo',
        'ordem',
    ];

    protected $casts = [
        'menus_site' => 'array',
        'menu_cadastro' => 'boolean',
        'menu_telecom' => 'boolean',
        'menu_logistica' => 'boolean',
        'menu_relatorios' => 'boolean',
        'menu_configuracoes' => 'boolean',
        'submenu_usuarios' => 'boolean',
        'submenu_tipo_eventos' => 'boolean',
        'submenu_centro_custos' => 'boolean',
        'submenu_forma_pagamentos' => 'boolean',
        'submenu_inserir_dados' => 'boolean',
        'submenu_telecom_cadastro' => 'boolean',
        'submenu_gestao_contas' => 'boolean',
        'submenu_gestao_adm' => 'boolean',
        'submenu_financeiro' => 'boolean',
        'submenu_nivel_acesso' => 'boolean',
        'submenu_perfis_acesso' => 'boolean',
        'submenu_restaurar_sistema' => 'boolean',
        'acao_view' => 'boolean',
        'acao_create' => 'boolean',
        'acao_edit' => 'boolean',
        'acao_delete' => 'boolean',
        'acao_export' => 'boolean',
        'aba_importar' => 'boolean',
        'aba_eventos' => 'boolean',
        'aba_cadastro' => 'boolean',
        'aba_processar' => 'boolean',
        'aba_analisar' => 'boolean',
        'aba_historico' => 'boolean',
        'aba_acessos' => 'boolean',
        'ativo' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Verificar se o perfil tem acesso a um menu específico
     */
    public function temAcessoMenu($menu)
    {
        $menuMap = [
            'cadastro' => 'menu_cadastro',
            'telecom' => 'menu_telecom',
            'logistica' => 'menu_logistica',
            'relatorios' => 'menu_relatorios',
            'configuracoes' => 'menu_configuracoes',
        ];

        $campo = $menuMap[$menu] ?? null;
        
        if (!$campo) {
            return false;
        }

        return $this->{$campo} ?? false;
    }

    /**
     * Verificar se o perfil tem acesso a um submenu específico
     */
    public function temAcessoSubmenu($submenu)
    {
        $submenuMap = [
            'usuarios' => 'submenu_usuarios',
            'tipo_eventos' => 'submenu_tipo_eventos',
            'centro_custos' => 'submenu_centro_custos',
            'forma_pagamentos' => 'submenu_forma_pagamentos',
            'inserir_dados' => 'submenu_inserir_dados',
            'telecom_cadastro' => 'submenu_telecom_cadastro',
            'gestao_contas' => 'submenu_gestao_contas',
            'gestao_adm' => 'submenu_gestao_adm',
            'financeiro' => 'submenu_financeiro',
            'nivel_acesso' => 'submenu_nivel_acesso',
            'perfis_acesso' => 'submenu_perfis_acesso',
            'restaurar_sistema' => 'submenu_restaurar_sistema',
        ];

        $campo = $submenuMap[$submenu] ?? null;
        
        if (!$campo) {
            return false;
        }

        return $this->{$campo} ?? false;
    }

    /**
     * Verificar se o perfil tem acesso a uma ação específica
     */
    public function temAcessoAcao($acao)
    {
        $acaoMap = [
            'view' => 'acao_view',
            'create' => 'acao_create',
            'edit' => 'acao_edit',
            'delete' => 'acao_delete',
            'export' => 'acao_export',
        ];

        $campo = $acaoMap[$acao] ?? null;
        
        if (!$campo) {
            return false;
        }

        return $this->{$campo} ?? false;
    }
}

