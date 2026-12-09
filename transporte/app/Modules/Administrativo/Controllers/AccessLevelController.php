<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Core\Permissions\AccessLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class AccessLevelController extends Controller
{
    public function index()
    {
        $accessLevels = AccessLevel::ordered()->paginate(10);
        $totalLevels = AccessLevel::count();
        $activeLevels = AccessLevel::active()->count();
        $inactiveLevels = $totalLevels - $activeLevels;

        return view('access-levels.index', compact('accessLevels', 'totalLevels', 'activeLevels', 'inactiveLevels'));
    }

    public function create()
    {
        return view('access-levels.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:access_levels',
            'description' => 'nullable|string|max:1000',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(AccessLevel::AVAILABLE_PERMISSIONS)],
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $nome = strtolower(trim($request->name));
        $permissions = $request->permissions ?? [];
        if (in_array($nome, AccessLevel::nomesComAcessoTotal(), true)) {
            $permissions = AccessLevel::todasAsPermissoes();
        }

        AccessLevel::create([
            'name' => $nome,
            'description' => $request->description ?? '',
            'permissions' => $permissions,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        $this->clearPermissionCache();

        return redirect()->route($request->input('voltar') === 'cadastro' ? 'home.cadastro' : 'access-levels.index', $request->input('voltar') === 'cadastro' ? ['painel' => 'niveis'] : [])
            ->with('success', 'Nível de acesso criado com sucesso!');
    }

    public function show(AccessLevel $accessLevel)
    {
        return view('access-levels.show', compact('accessLevel'));
    }

    public function edit(AccessLevel $accessLevel)
    {
        return view('access-levels.edit', compact('accessLevel'));
    }

    public function update(Request $request, AccessLevel $accessLevel)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:access_levels,name,' . $accessLevel->id,
            'description' => 'nullable|string|max:1000',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(AccessLevel::AVAILABLE_PERMISSIONS)],
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $nome = strtolower(trim($request->name));
        $permissions = $request->permissions ?? [];
        $nomeOriginal = strtolower((string) $accessLevel->name);
        if (in_array($nome, AccessLevel::nomesComAcessoTotal(), true)
            || in_array($nomeOriginal, AccessLevel::nomesComAcessoTotal(), true)) {
            $permissions = AccessLevel::todasAsPermissoes();
        }
        if ($nome === 'master' || $nomeOriginal === 'master') {
            $nome = 'master';
        }

        $accessLevel->update([
            'name' => $nome,
            'description' => $request->description ?? '',
            'permissions' => $permissions,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        $this->clearPermissionCache();

        return redirect()->route($request->input('voltar') === 'cadastro' ? 'home.cadastro' : 'access-levels.index', $request->input('voltar') === 'cadastro' ? ['painel' => 'niveis'] : [])
            ->with('success', 'Nível de acesso atualizado com sucesso!');
    }

    public function destroy(AccessLevel $accessLevel)
    {
        if (!$accessLevel->canBeDeleted()) {
            return redirect()->route(request()->input('voltar') === 'cadastro' ? 'home.cadastro' : 'access-levels.index', request()->input('voltar') === 'cadastro' ? ['painel' => 'niveis'] : [])
                ->with('error', 'Não é possível excluir este nível de acesso pois existem usuários vinculados a ele.');
        }

        $accessLevel->delete();
        $this->clearPermissionCache();

        return redirect()->route(request()->input('voltar') === 'cadastro' ? 'home.cadastro' : 'access-levels.index', request()->input('voltar') === 'cadastro' ? ['painel' => 'niveis'] : [])
            ->with('success', 'Nível de acesso excluído com sucesso!');
    }

    public function export()
    {
        $accessLevels = AccessLevel::ordered()->get();
        $fileName = 'niveis_de_acesso_' . date('Y-m-d_H-i-s') . '.csv';

        $csvContent = chr(0xEF) . chr(0xBB) . chr(0xBF);
        $csvContent .= "Nome;Descrição;Permissões;Usuários;Status;Ordem;Data de Criação\n";

        foreach ($accessLevels as $accessLevel) {
            $csvContent .= sprintf(
                "%s;%s;%s;%d;%s;%d;%s\n",
                $accessLevel->name,
                $accessLevel->description ?? 'Sem descrição',
                $accessLevel->formatted_permissions,
                $accessLevel->users_count,
                $accessLevel->is_active ? 'Ativo' : 'Inativo',
                $accessLevel->sort_order,
                optional($accessLevel->created_at)->format('d/m/Y H:i')
            );
        }

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function clearPermissionCache(): void
    {
        foreach (AccessLevel::pluck('name') as $name) {
            Cache::forget("access_level_{$name}");
        }
    }
}
