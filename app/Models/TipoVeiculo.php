<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Support\Catalogo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TipoVeiculo extends Model
{
    use PertenceAEmpresa;

    protected $table = 'tipos_veiculo';

    protected $fillable = ['empresa_id', 'chave', 'nome'];

    public static function garantirPadrao(?int $empresaId = null): void
    {
        $empresaId ??= auth()->user()?->empresa_id;
        if ($empresaId === null) {
            return;
        }

        foreach (Catalogo::tiposVeiculo() as $chave => $nome) {
            static::withoutGlobalScopes()->firstOrCreate(
                ['empresa_id' => $empresaId, 'chave' => $chave],
                ['nome' => $nome],
            );
        }
    }

    public static function opcoes(): array
    {
        static::garantirPadrao();

        return static::query()->orderBy('nome')->pluck('nome', 'chave')->all();
    }

    public static function incluir(string $nome): string
    {
        $nome = trim((string) preg_replace('/\s+/u', ' ', $nome));
        $chave = Str::limit(Str::slug($nome), 60, '');

        if ($nome === '' || mb_strlen($nome) > 60 || $chave === '') {
            throw ValidationException::withMessages([
                'nome' => 'Informe um tipo com letras ou números, de até 60 caracteres.',
            ]);
        }

        $existente = static::query()->where('chave', $chave)->first();
        if ($existente) {
            return $existente->chave;
        }

        static::query()->create([
            'chave' => $chave,
            'nome' => $nome,
        ]);

        return $chave;
    }

    public static function rotulo(string $chave): string
    {
        $nome = static::query()->where('chave', $chave)->value('nome');

        return $nome ?? (Catalogo::tiposVeiculo()[$chave] ?? $chave);
    }
}
