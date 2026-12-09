<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Shared\Models\TelecomPerfil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TelecomPerfilController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $perfis = TelecomPerfil::orderBy('ordem')->orderBy('nome')->get();
        
        // Contadores
        $totalPerfis = TelecomPerfil::count();
        $perfisAtivos = TelecomPerfil::where('ativo', true)->count();
        $perfisInativos = $totalPerfis - $perfisAtivos;
        
        // Contar colaboradores por perfil
        foreach ($perfis as $perfil) {
            $perfil->colaboradores_count = DB::table('telecom_colaboradores')
                ->where('perfil', $perfil->perfil)
                ->count();
        }
        
        return view('telecom-perfis.index', compact('perfis', 'totalPerfis', 'perfisAtivos', 'perfisInativos'));
    }

    /**
     * List all perfis for AJAX modal
     */
    public function list()
    {
        try {
            // Verificar se a tabela existe
            if (!DB::getSchemaBuilder()->hasTable('telecom_perfis')) {
                return response()->json([
                    'error' => true,
                    'message' => 'Tabela telecom_perfis não existe. Execute: php artisan migrate',
                    'perfis' => []
                ], 500);
            }
            
            $perfis = TelecomPerfil::orderBy('ordem')->orderBy('nome')->get();
            
            $perfisArray = [];
            foreach ($perfis as $perfil) {
                $perfisArray[] = [
                    'id' => $perfil->id,
                    'perfil' => $perfil->perfil ?? '',
                    'nome' => $perfil->nome ?? '',
                    'descricao' => $perfil->descricao ?? '',
                    'ativo' => isset($perfil->ativo) ? (bool)$perfil->ativo : true,
                    'ordem' => $perfil->ordem ?? 0,
                    'colaboradores_count' => DB::table('telecom_colaboradores')
                        ->where('perfil', $perfil->perfil ?? '')
                        ->count(),
                ];
            }
            
            return response()->json(['perfis' => $perfisArray]);
        } catch (\Exception $e) {
            Log::error('Erro ao listar perfis: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'error' => true,
                'message' => 'Erro ao carregar perfis: ' . $e->getMessage(),
                'perfis' => []
            ], 500);
        }
    }

    /**
     * Get perfil data for edit form
     */
    public function editForm($id)
    {
        try {
            // Buscar perfil por ID ao invés de usar model binding direto
            $telecomPerfil = TelecomPerfil::findOrFail($id);
            
            // Função helper para converter valores booleanos com tratamento de null
            $toBool = function($value) {
                if ($value === null || $value === '') {
                    return true; // Padrão true se não estiver definido
                }
                return (bool)$value;
            };
            
            // Converter para array com todos os campos necessários
            $perfilArray = [
                'id' => $telecomPerfil->id,
                'perfil' => $telecomPerfil->perfil ?? '',
                'nome' => $telecomPerfil->nome ?? '',
                'descricao' => $telecomPerfil->descricao ?? '',
                'ativo' => $toBool($telecomPerfil->ativo),
                'ordem' => $telecomPerfil->ordem ?? 0,
                // Menus
                'menu_cadastro' => $toBool($telecomPerfil->menu_cadastro ?? true),
                'menu_telecom' => $toBool($telecomPerfil->menu_telecom ?? true),
                'menu_logistica' => $toBool($telecomPerfil->menu_logistica ?? true),
                'menu_relatorios' => $toBool($telecomPerfil->menu_relatorios ?? true),
                'menu_configuracoes' => $toBool($telecomPerfil->menu_configuracoes ?? true),
                // Submenus
                'submenu_usuarios' => $toBool($telecomPerfil->submenu_usuarios ?? true),
                'submenu_tipo_eventos' => $toBool($telecomPerfil->submenu_tipo_eventos ?? true),
                'submenu_centro_custos' => $toBool($telecomPerfil->submenu_centro_custos ?? true),
                'submenu_forma_pagamentos' => $toBool($telecomPerfil->submenu_forma_pagamentos ?? true),
                'submenu_inserir_dados' => $toBool($telecomPerfil->submenu_inserir_dados ?? true),
                'submenu_telecom_cadastro' => $toBool($telecomPerfil->submenu_telecom_cadastro ?? true),
                'submenu_gestao_contas' => $toBool($telecomPerfil->submenu_gestao_contas ?? true),
                'submenu_gestao_adm' => $toBool($telecomPerfil->submenu_gestao_adm ?? true),
                'submenu_financeiro' => $toBool($telecomPerfil->submenu_financeiro ?? true),
                'submenu_nivel_acesso' => $toBool($telecomPerfil->submenu_nivel_acesso ?? true),
                'submenu_perfis_acesso' => $toBool($telecomPerfil->submenu_perfis_acesso ?? true),
                'submenu_restaurar_sistema' => $toBool($telecomPerfil->submenu_restaurar_sistema ?? true),
                // Ações
                'acao_view' => $toBool($telecomPerfil->acao_view ?? true),
                'acao_create' => $toBool($telecomPerfil->acao_create ?? true),
                'acao_edit' => $toBool($telecomPerfil->acao_edit ?? true),
                'acao_delete' => $toBool($telecomPerfil->acao_delete ?? true),
                'acao_export' => $toBool($telecomPerfil->acao_export ?? true),
                // Abas
                'aba_importar' => $toBool($telecomPerfil->aba_importar ?? true),
                'aba_eventos' => $toBool($telecomPerfil->aba_eventos ?? true),
                'aba_cadastro' => $toBool($telecomPerfil->aba_cadastro ?? true),
                'aba_processar' => $toBool($telecomPerfil->aba_processar ?? true),
                'aba_analisar' => $toBool($telecomPerfil->aba_analisar ?? true),
                'aba_historico' => $toBool($telecomPerfil->aba_historico ?? true),
                'aba_acessos' => $toBool($telecomPerfil->aba_acessos ?? true),
            ];
            
            return response()->json([
                'perfil' => $perfilArray,
                'colaboradores_count' => DB::table('telecom_colaboradores')
                    ->where('perfil', $telecomPerfil->perfil ?? '')
                    ->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao carregar dados do perfil: ' . $e->getMessage(), [
                'id' => $id ?? 'não informado',
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'error' => true,
                'message' => 'Erro ao carregar dados do perfil: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('telecom-perfis.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'perfil' => 'required|string|max:255|unique:telecom_perfis,perfil',
            'nome' => 'nullable|string|max:255',
            'descricao' => 'nullable|string|max:1000',
            'menu_cadastro' => 'nullable|boolean',
            'menu_telecom' => 'nullable|boolean',
            'menu_logistica' => 'nullable|boolean',
            'menu_relatorios' => 'nullable|boolean',
            'menu_configuracoes' => 'nullable|boolean',
            'ativo' => 'nullable|boolean',
            'ordem' => 'nullable|integer|min:0',
        ]);

        $data = $request->all();
        
        // Definir valores padrão para campos não enviados
        $booleanFields = [
            'menu_cadastro', 'menu_telecom', 'menu_logistica', 'menu_relatorios', 'menu_configuracoes',
            'submenu_usuarios', 'submenu_tipo_eventos', 'submenu_centro_custos', 'submenu_forma_pagamentos',
            'submenu_inserir_dados', 'submenu_telecom_cadastro', 'submenu_gestao_contas', 'submenu_gestao_adm',
            'submenu_financeiro', 'submenu_nivel_acesso', 'submenu_perfis_acesso', 'submenu_restaurar_sistema',
            'acao_view', 'acao_create', 'acao_edit', 'acao_delete', 'acao_export',
            'aba_importar', 'aba_eventos', 'aba_cadastro', 'aba_processar', 'aba_analisar', 'aba_historico', 'aba_acessos',
            'ativo'
        ];
        
        foreach ($booleanFields as $field) {
            if (!isset($data[$field])) {
                $data[$field] = true;
            } else {
                $data[$field] = (bool)$data[$field];
            }
        }

        TelecomPerfil::create($data);

        return redirect()->route('telecom-perfis.index')
            ->with('success', 'Perfil criado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TelecomPerfil $telecomPerfil)
    {
        // Contar colaboradores com este perfil
        $telecomPerfil->colaboradores_count = DB::table('telecom_colaboradores')
            ->where('perfil', $telecomPerfil->perfil)
            ->count();
            
        return view('telecom-perfis.show', compact('telecomPerfil'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TelecomPerfil $telecomPerfil)
    {
        return view('telecom-perfis.edit', compact('telecomPerfil'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TelecomPerfil $telecomPerfil)
    {
        $request->validate([
            'perfil' => 'nullable|string|max:255|unique:telecom_perfis,perfil,' . $telecomPerfil->id,
            'nome' => 'nullable|string|max:255',
            'descricao' => 'nullable|string|max:1000',
            'menu_cadastro' => 'nullable|boolean',
            'menu_telecom' => 'nullable|boolean',
            'menu_logistica' => 'nullable|boolean',
            'menu_relatorios' => 'nullable|boolean',
            'menu_configuracoes' => 'nullable|boolean',
            'submenu_usuarios' => 'nullable|boolean',
            'submenu_tipo_eventos' => 'nullable|boolean',
            'submenu_centro_custos' => 'nullable|boolean',
            'submenu_forma_pagamentos' => 'nullable|boolean',
            'submenu_inserir_dados' => 'nullable|boolean',
            'submenu_telecom_cadastro' => 'nullable|boolean',
            'submenu_gestao_contas' => 'nullable|boolean',
            'submenu_gestao_adm' => 'nullable|boolean',
            'submenu_financeiro' => 'nullable|boolean',
            'submenu_nivel_acesso' => 'nullable|boolean',
            'submenu_perfis_acesso' => 'nullable|boolean',
            'submenu_restaurar_sistema' => 'nullable|boolean',
            'acao_view' => 'nullable|boolean',
            'acao_create' => 'nullable|boolean',
            'acao_edit' => 'nullable|boolean',
            'acao_delete' => 'nullable|boolean',
            'acao_export' => 'nullable|boolean',
            'aba_importar' => 'nullable|boolean',
            'aba_eventos' => 'nullable|boolean',
            'aba_cadastro' => 'nullable|boolean',
            'aba_processar' => 'nullable|boolean',
            'aba_analisar' => 'nullable|boolean',
            'aba_historico' => 'nullable|boolean',
            'aba_acessos' => 'nullable|boolean',
            'ativo' => 'nullable|boolean',
            'ordem' => 'nullable|integer|min:0',
        ]);

        $data = $request->all();
        
        // Converter campos booleanos
        $booleanFields = [
            'menu_cadastro', 'menu_telecom', 'menu_logistica', 'menu_relatorios', 'menu_configuracoes',
            'submenu_usuarios', 'submenu_tipo_eventos', 'submenu_centro_custos', 'submenu_forma_pagamentos',
            'submenu_inserir_dados', 'submenu_telecom_cadastro', 'submenu_gestao_contas', 'submenu_gestao_adm',
            'submenu_financeiro', 'submenu_nivel_acesso', 'submenu_perfis_acesso', 'submenu_restaurar_sistema',
            'acao_view', 'acao_create', 'acao_edit', 'acao_delete', 'acao_export',
            'aba_importar', 'aba_eventos', 'aba_cadastro', 'aba_processar', 'aba_analisar', 'aba_historico', 'aba_acessos',
            'ativo'
        ];
        
        foreach ($booleanFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === '0' || $data[$field] === 0) {
                $data[$field] = false;
            } else {
                // Aceitar true, 1, '1', 'true', etc.
                $data[$field] = in_array($data[$field], [true, 1, '1', 'true', 'on'], true);
            }
        }

        $telecomPerfil->update($data);

        // Limpar cache específico do perfil e caches gerais para que as alterações sejam refletidas imediatamente
        $cacheKey = "telecom_perfil_{$telecomPerfil->perfil}";
        Cache::forget($cacheKey);
        \Artisan::call('cache:clear');
        \Artisan::call('config:clear');
        \Artisan::call('view:clear');

        // Verificar se é requisição AJAX ou se veio de um iframe
        if ($request->wantsJson() || 
            $request->ajax() || 
            $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Perfil atualizado com sucesso! As alterações já estão em vigor.'
            ]);
        }

        return redirect()->route('telecom-perfis.index')
            ->with('success', 'Perfil atualizado com sucesso! As alterações já estão em vigor.');
    }

    /**
     * Toggle status of the specified resource.
     */
    public function toggleStatus(Request $request, TelecomPerfil $telecomPerfil)
    {
        $telecomPerfil->ativo = !$telecomPerfil->ativo;
        $telecomPerfil->save();

        // Limpar cache do perfil para que as alterações sejam refletidas imediatamente
        $cacheKey = "telecom_perfil_{$telecomPerfil->perfil}";
        Cache::forget($cacheKey);
        \Artisan::call('cache:clear');

        $status = $telecomPerfil->ativo ? 'ativado' : 'desativado';
        
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Perfil {$status} com sucesso!",
                'ativo' => $telecomPerfil->ativo
            ]);
        }
        
        return redirect()->route('telecom-perfis.index')
            ->with('success', "Perfil {$status} com sucesso!");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TelecomPerfil $telecomPerfil)
    {
        // Verificar se existem colaboradores com este perfil
        $colaboradoresCount = DB::table('telecom_colaboradores')
            ->where('perfil', $telecomPerfil->perfil)
            ->count();
            
        if ($colaboradoresCount > 0) {
            return redirect()->route('telecom-perfis.index')
                ->with('error', 'Não é possível excluir este perfil pois existem ' . $colaboradoresCount . ' colaborador(es) vinculado(s) a ele.');
        }

        $telecomPerfil->delete();

        return redirect()->route('telecom-perfis.index')
            ->with('success', 'Perfil excluído com sucesso!');
    }
}

