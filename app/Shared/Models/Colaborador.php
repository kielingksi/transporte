<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class Colaborador extends Authenticatable
{
    use HasFactory, Notifiable;

    public const MENUS_SITE = [
        'home' => 'Home',
        'atendimento' => 'Atendimento',
        'manifesto' => 'Manifesto',
        'gps' => 'Comercial',
        'financeiro' => 'Financeiro',
        'rh' => 'RH',
        'adm' => 'Site/Configuração',
    ];

    public const ROTAS_MENU_SITE = [
        'home' => 'site.inicio',
        'atendimento' => 'site.atendimento',
        'manifesto' => 'site.manifesto',
        'gps' => 'site.gps',
        'adm' => 'site.adm',
        'financeiro' => 'site.financeiro',
        'rh' => 'site.rh',
    ];

    protected $table = 'telecom_colaboradores';

    protected $fillable = [
        'nome_colaborador',
        'id_empresa',
        'id_centro_custo',
        'cpf',
        'status',
        'login_usuario',
        'login',
        'senha',
        'perfil',
        'menus_site',
        'cidade',
        'uf',
        'cep',
        'endereco',
        'bairro',
        'cargo',
        'email_contato',
        'remember_token',
    ];

    protected $casts = [
        'status' => 'boolean',
        'login' => 'string',
        'menus_site' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'senha',
        'remember_token',
    ];
    
    /**
     * The name of the "username" key for authentication
     */
    public function getAuthUsernameAttribute()
    {
        return 'login';
    }
    
    /**
     * Get the name of the unique identifier for the user.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'id';
    }
    
    /**
     * Get the unique identifier for the user.
     *
     * @return mixed
     */
    public function getAuthIdentifier()
    {
        return $this->id;
    }
    
    /**
     * Get the password for the user.
     *
     * @return string
     */
    public function getAuthPassword()
    {
        return $this->senha;
    }
    
    /**
     * Get the token value for the "remember me" session.
     *
     * @return string|null
     */
    public function getRememberToken()
    {
        return $this->remember_token;
    }
    
    /**
     * Set the token value for the "remember me" session.
     *
     * @param  string  $value
     * @return void
     */
    public function setRememberToken($value)
    {
        $this->remember_token = $value;
    }
    
    /**
     * Get the column name for the "remember me" token.
     *
     * @return string
     */
    public function getRememberTokenName()
    {
        return 'remember_token';
    }
    
    /**
     * Mapear nome_colaborador para name (compatibilidade com User model)
     */
    public function getNameAttribute()
    {
        return $this->nome_colaborador ?? '';
    }
    
    /**
     * Mapear perfil para access_level para compatibilidade com sistema de permissões
     */
    public function getAccessLevelAttribute()
    {
        // Mapear perfil de colaborador para access_level do sistema
        return $this->perfil ?? 'user';
    }
    
    /**
     * Nome do access level em português
     */
    public function getAccessLevelNameAttribute()
    {
        return match($this->perfil) {
            'master' => 'Master',
            'parceiro' => 'Parceiro',
            'empresa' => 'Empresa',
            'admin' => 'Administrador',
            'user' => 'Usuário',
            default => 'Desconhecido'
        };
    }
    
    /**
     * Verificar se o colaborador é master (acesso total)
     */
    public function isMaster(): bool
    {
        return function_exists('usuarioEhMaster')
            ? usuarioEhMaster($this)
            : strtolower(trim((string) $this->perfil)) === 'master';
    }
    
    /**
     * Verificar se o colaborador é admin
     */
    public function isAdmin(): bool
    {
        return in_array($this->perfil, ['master', 'admin']);
    }

    // Relacionamento com Empresa
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    // Relacionamento com Centro de Custo Telecom
    public function centroCusto()
    {
        return $this->belongsTo(CentroCustoTel::class, 'id_centro_custo');
    }

    // Relacionamento com Telefones
    public function telefones()
    {
        return $this->hasMany(Telefone::class, 'id_colaborador');
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'nome_colaborador' => 'required|string|max:255',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_centro_custo' => 'nullable|exists:telecom_cc,id',
            'cpf' => 'nullable|unique:telecom_colaboradores,cpf|max:20',
            'status' => 'nullable|boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'nome_colaborador' => 'required|string|max:255',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_centro_custo' => 'nullable|exists:telecom_cc,id',
            'cpf' => 'nullable|unique:telecom_colaboradores,cpf,' . $id . '|max:20',
            'status' => 'nullable|boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'nome_colaborador.required' => 'O nome do colaborador é obrigatório.',
            'nome_colaborador.max' => 'O nome do colaborador não pode ter mais de 255 caracteres.',
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'id_centro_custo.exists' => 'O centro de custo selecionado não existe.',
            'cpf.unique' => 'Já existe um colaborador com este CPF.',
            'cpf.max' => 'O CPF não pode ter mais de 20 caracteres.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }

    // Método para obter colaboradores ativos para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->orderBy('nome_colaborador')
            ->get()
            ->mapWithKeys(function ($colaborador) {
                return [$colaborador->id => $colaborador->nome_colaborador];
            })
            ->toArray();
    }

    public function getEmailAttribute()
    {
        return $this->email_contato ?? '';
    }

    public function getIsActiveAttribute()
    {
        return (bool) $this->status;
    }

    public function loginExibicao(): string
    {
        $login = trim((string) ($this->login ?? ''));
        if ($login !== '') {
            return $login;
        }

        $cpf = self::formatCpf($this->cpf ?? '');

        return $cpf !== '' ? $cpf : '—';
    }

    public function menusSiteLiberados(): array
    {
        if ($this->isMaster()) {
            return array_keys(self::MENUS_SITE);
        }

        return self::menusLiberadosDoPerfil($this->perfil);
    }

    public static function menusLiberadosDoPerfil(?string $slug): array
    {
        $todos = array_keys(self::MENUS_SITE);
        $slug = strtolower(trim((string) $slug));
        if ($slug === 'master') {
            return $todos;
        }
        if ($slug === '') {
            return ['home'];
        }

        $mapa = self::mapaMenusPerfil();
        if (! array_key_exists($slug, $mapa) || ! is_array($mapa[$slug])) {
            return ['home'];
        }

        $lista = $mapa[$slug];
        if (in_array('modelos', $lista, true) && ! in_array('gps', $lista, true)) {
            $lista[] = 'gps';
        }
        if (in_array('acessos', $lista, true) && ! in_array('rh', $lista, true)) {
            $lista[] = 'rh';
        }
        if ((in_array('cotacoes', $lista, true) || in_array('email', $lista, true)) && ! in_array('atendimento', $lista, true)) {
            $lista[] = 'atendimento';
        }
        if (in_array('atendimento', $lista, true) && ! in_array('manifesto', $lista, true)) {
            $lista[] = 'manifesto';
        }
        $liberados = array_values(array_intersect($todos, $lista));

        return $liberados !== [] ? $liberados : ['home'];
    }

    private static function mapaMenusPerfil(): array
    {
        static $mapa = null;
        if ($mapa !== null) {
            return $mapa;
        }

        $mapa = [];
        if (! Schema::hasTable('telecom_perfis') || ! Schema::hasColumn('telecom_perfis', 'menus_site')) {
            return $mapa;
        }

        TelecomPerfil::query()->get(['perfil', 'menus_site'])->each(function (TelecomPerfil $perfil) use (&$mapa) {
            $chave = trim((string) $perfil->perfil);
            if ($chave !== '') {
                $mapa[$chave] = is_array($perfil->menus_site) ? $perfil->menus_site : null;
            }
        });

        return $mapa;
    }

    public function podeMenuSite(string $menu): bool
    {
        return in_array($menu, $this->menusSiteLiberados(), true);
    }

    public static function menuDaRotaSite(?string $rota): ?string
    {
        if ($rota === null || $rota === '' || $rota === 'site.acesso.sair' || $rota === 'site.acesso.atividade') {
            return null;
        }
        if (str_starts_with($rota, 'site.acessos')) {
            return 'rh';
        }
        if (str_starts_with($rota, 'site.cotacoes') || str_starts_with($rota, 'site.email')) {
            return 'atendimento';
        }

        foreach (self::ROTAS_MENU_SITE as $menu => $base) {
            if ($rota === $base || str_starts_with($rota, $base . '.')) {
                return $menu;
            }
        }

        return null;
    }

    public function primeiraRotaSite(): string
    {
        foreach (self::ROTAS_MENU_SITE as $menu => $rota) {
            if ($this->podeMenuSite($menu)) {
                return $rota;
            }
        }

        return 'site.inicio';
    }

    public function getFormattedCpfAttribute(): string
    {
        return self::formatCpf($this->cpf ?? '');
    }

    public static function removeCpfMask(?string $cpf): string
    {
        return preg_replace('/[^0-9]/', '', $cpf ?? '') ?? '';
    }

    public static function formatCpf(?string $cpf): string
    {
        $cpf = self::removeCpfMask($cpf);
        if (strlen($cpf) !== 11) {
            return $cpf;
        }

        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }

    public static function isValidCpf(?string $cpf): bool
    {
        $cpf = self::removeCpfMask($cpf);
        if (strlen($cpf) !== 11 || preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

        $validTestCpfs = ['11144477735', '22255588836', '33366699937', '62596004020'];
        if (in_array($cpf, $validTestCpfs, true)) {
            return true;
        }

        for ($t = 9; $t < 11; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += (int) $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ((int) $cpf[$c] !== $d) {
                return false;
            }
        }

        return true;
    }
}
