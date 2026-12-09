<?php

namespace Database\Seeders;

use App\Core\Permissions\AccessLevel;
use Illuminate\Database\Seeder;

class AccessLevelSeeder extends Seeder
{
    public function run(): void
    {
        $convenosPermissions = [
            'view_telecom',
            'view_tratar_telecom',
            'create_tratar_telecom',
            'edit_tratar_telecom',
            'delete_tratar_telecom',
            'view_telecom_importacao',
            'create_telecom_importacao',
            'edit_telecom_importacao',
            'delete_telecom_importacao',
            'export_telecom_importacao',
            'view_telecom_cadastro',
            'view_telecom_empresas',
            'create_telecom_empresas',
            'edit_telecom_empresas',
            'delete_telecom_empresas',
            'export_telecom_empresas',
            'view_telecom_operadoras',
            'create_telecom_operadoras',
            'edit_telecom_operadoras',
            'delete_telecom_operadoras',
            'export_telecom_operadoras',
            'view_telecom_contas',
            'create_telecom_contas',
            'edit_telecom_contas',
            'delete_telecom_contas',
            'export_telecom_contas',
            'view_telecom_colaboradores',
            'create_telecom_colaboradores',
            'edit_telecom_colaboradores',
            'delete_telecom_colaboradores',
            'export_telecom_colaboradores',
            'view_telecom_telefones',
            'create_telecom_telefones',
            'edit_telecom_telefones',
            'delete_telecom_telefones',
            'export_telecom_telefones',
            'view_telecom_planos',
            'create_telecom_planos',
            'edit_telecom_planos',
            'delete_telecom_planos',
            'export_telecom_planos',
            'view_telecom_tipo_evento',
            'create_telecom_tipo_evento',
            'edit_telecom_tipo_evento',
            'delete_telecom_tipo_evento',
            'export_telecom_tipo_evento',
            'view_telecom_posicao_fatura',
            'create_telecom_posicao_fatura',
            'edit_telecom_posicao_fatura',
            'delete_telecom_posicao_fatura',
            'export_telecom_posicao_fatura',
            'view_telecom_centro_custo',
            'create_telecom_centro_custo',
            'edit_telecom_centro_custo',
            'delete_telecom_centro_custo',
            'export_telecom_centro_custo',
            'view_telecom_categoria_cc',
            'create_telecom_categoria_cc',
            'edit_telecom_categoria_cc',
            'delete_telecom_categoria_cc',
            'export_telecom_categoria_cc',
            'view_telecom_vinculos',
            'create_telecom_vinculos',
            'view_import',
        ];

        $cadastroPermissions = [
            'view_cadastro',
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            'export_users',
            'view_access_levels',
            'create_access_levels',
            'edit_access_levels',
            'delete_access_levels',
            'export_access_levels',
        ];

        $allPermissions = AccessLevel::todasAsPermissoes();

        AccessLevel::updateOrCreate(
            ['name' => 'master'],
            [
                'description' => 'Acesso total ao sistema',
                'permissions' => $allPermissions,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        AccessLevel::updateOrCreate(
            ['name' => 'parceiro'],
            [
                'description' => 'Acesso total ao sistema (iguais ao master)',
                'permissions' => $allPermissions,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        AccessLevel::updateOrCreate(
            ['name' => 'admin'],
            [
                'description' => 'Administrador com permissões completas de cadastro e convenos',
                'permissions' => $allPermissions,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        AccessLevel::updateOrCreate(
            ['name' => 'manager'],
            [
                'description' => 'Gerente com permissões de visualização e edição',
                'permissions' => [
                    'view_cadastro',
                    'view_users',
                    'create_users',
                    'edit_users',
                    'export_users',
                    'view_access_levels',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        AccessLevel::updateOrCreate(
            ['name' => 'user'],
            [
                'description' => 'Usuário com acesso básico',
                'permissions' => [
                    'view_cadastro',
                    'view_users',
                ],
                'is_active' => true,
                'sort_order' => 3,
            ]
        );
    }
}
