<?php

namespace App\Core\Permissions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'permissions',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public const AVAILABLE_PERMISSIONS = [
        'view_home',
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
        'view_telecom',
        'view_tratar_telecom',
        'create_tratar_telecom',
        'edit_tratar_telecom',
        'delete_tratar_telecom',
        'view_gestao_parceiro',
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

    public static function todasAsPermissoes(): array
    {
        return self::AVAILABLE_PERMISSIONS;
    }

    public static function nomesComAcessoTotal(): array
    {
        return ['master', 'parceiro'];
    }

    public function ehMaster(): bool
    {
        return strtolower(trim((string) $this->name)) === 'master';
    }

    public function ehAcessoTotal(): bool
    {
        return in_array(strtolower(trim((string) $this->name)), self::nomesComAcessoTotal(), true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function users()
    {
        return $this->hasMany(Colaborador::class, 'perfil', 'name');
    }

    public function getUsersCountAttribute()
    {
        return $this->users()->count();
    }

    public function canBeDeleted()
    {
        return $this->users_count === 0;
    }

    public function getFormattedPermissionsAttribute()
    {
        if (empty($this->permissions)) {
            return 'Nenhuma permissão específica';
        }

        $labels = [
            'view_cadastro' => 'Visualizar Menu Cadastro',
            'view_users' => 'Visualizar Usuários',
            'create_users' => 'Criar Usuários',
            'edit_users' => 'Editar Usuários',
            'delete_users' => 'Excluir Usuários',
            'export_users' => 'Exportar Usuários',
            'view_access_levels' => 'Visualizar Níveis de Acesso',
            'create_access_levels' => 'Criar Níveis de Acesso',
            'edit_access_levels' => 'Editar Níveis de Acesso',
            'delete_access_levels' => 'Excluir Níveis de Acesso',
            'export_access_levels' => 'Exportar Níveis de Acesso',
        ];

        $formatted = [];
        foreach ($this->permissions as $permission) {
            $formatted[] = $labels[$permission] ?? $permission;
        }

        return implode(', ', $formatted);
    }

    public function hasPermission($permission)
    {
        if ($this->ehAcessoTotal()) {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }
}
