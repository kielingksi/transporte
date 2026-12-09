<?php

use App\Core\Permissions\AccessLevel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $todasPermissoes = class_exists(AccessLevel::class)
            ? AccessLevel::todasAsPermissoes()
            : [];

        $master = DB::table('access_levels')->where('name', 'master')->first();
        $permissions = $master && $master->permissions
            ? $master->permissions
            : json_encode($todasPermissoes);

        $parceiroAccessLevel = [
            'description' => 'Acesso total ao sistema (iguais ao master)',
            'permissions' => $permissions,
            'is_active' => true,
            'updated_at' => now(),
        ];

        if (DB::table('access_levels')->where('name', 'parceiro')->exists()) {
            DB::table('access_levels')->where('name', 'parceiro')->update($parceiroAccessLevel);
        } else {
            $parceiroAccessLevel['name'] = 'parceiro';
            $parceiroAccessLevel['sort_order'] = 1;
            $parceiroAccessLevel['created_at'] = now();
            DB::table('access_levels')->insert($parceiroAccessLevel);
        }

        if (Schema::hasTable('telecom_perfis')) {
            $masterPerfil = DB::table('telecom_perfis')->where('perfil', 'master')->first();
            if ($masterPerfil) {
                $dados = (array) $masterPerfil;
                unset(
                    $dados['id'],
                    $dados['perfil'],
                    $dados['nome'],
                    $dados['descricao'],
                    $dados['ordem'],
                    $dados['created_at']
                );
                $dados['descricao'] = 'Acesso total ao sistema (iguais ao master)';
                $dados['updated_at'] = now();

                if (DB::table('telecom_perfis')->where('perfil', 'parceiro')->exists()) {
                    DB::table('telecom_perfis')->where('perfil', 'parceiro')->update($dados);
                } else {
                    $dados['perfil'] = 'parceiro';
                    $dados['nome'] = 'Parceiro';
                    $dados['ordem'] = $masterPerfil->ordem ?? 2;
                    $dados['created_at'] = now();
                    DB::table('telecom_perfis')->insert($dados);
                }
            }
        }

        Cache::forget('access_level_parceiro');
        Cache::forget('access_level_master');
    }

    public function down(): void
    {
        // Permissões do parceiro passam a ser iguais às do master; não reverte automaticamente.
    }
};
