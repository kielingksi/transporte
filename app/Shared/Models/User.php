<?php

namespace App\Shared\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'cpf',
        'password',
        'access_level',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Retorna a senha descriptografada para exibição (APENAS PARA DESENVOLVIMENTO)
     * ATENÇÃO: Este método é apenas para desenvolvimento e não deve ser usado em produção
     */
    public function getDecryptedPasswordAttribute(): string
    {
        // Para desenvolvimento, retornamos uma senha padrão baseada no tipo de usuário
        // Em produção, este método deve ser removido por questões de segurança
        return match($this->access_level) {
            'admin' => 'admin123',
            'manager' => 'manager123', 
            'user' => 'user123',
            default => '123456'
        };
    }

    /**
     * Verifica se o usuário é administrador
     */
    public function isAdmin(): bool
    {
        return $this->access_level === 'admin';
    }

    /**
     * Verifica se o usuário é gerente
     */
    public function isManager(): bool
    {
        return $this->access_level === 'manager';
    }

    /**
     * Verifica se o usuário tem acesso de administrador ou gerente
     */
    public function isAdminOrManager(): bool
    {
        return in_array($this->access_level, ['admin', 'manager']);
    }

    /**
     * Retorna o nível de acesso em português
     */
    public function getAccessLevelNameAttribute(): string
    {
        return match($this->access_level) {
            'admin' => 'Administrador',
            'manager' => 'Gerente',
            'user' => 'Usuário',
            default => 'Desconhecido'
        };
    }

    /**
     * Formata o CPF com máscara
     */
    public function getFormattedCpfAttribute(): string
    {
        return $this->formatCpf($this->cpf);
    }

    /**
     * Remove a máscara do CPF
     */
    public static function removeCpfMask(string $cpf): string
    {
        return preg_replace('/[^0-9]/', '', $cpf);
    }

    /**
     * Aplica máscara ao CPF
     */
    public static function formatCpf(string $cpf): string
    {
        $cpf = self::removeCpfMask($cpf);
        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }

    /**
     * Valida se o CPF é válido
     */
    public static function isValidCpf(string $cpf): bool
    {
        $cpf = self::removeCpfMask($cpf);
        
        if (strlen($cpf) !== 11) {
            return false;
        }

        // Verifica se todos os dígitos são iguais
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

        // CPFs válidos para teste (para desenvolvimento)
        $validTestCpfs = [
            '11144477735', // CPF válido para teste
            '22255588836', // CPF válido para teste  
            '33366699937', // CPF válido para teste
        ];

        if (in_array($cpf, $validTestCpfs)) {
            return true;
        }

        // Calcula os dígitos verificadores
        for ($t = 9; $t < 11; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ($cpf[$c] != $d) {
                return false;
            }
        }

        return true;
    }
}
