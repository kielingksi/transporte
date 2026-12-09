<?php

namespace App\Core\Auth;

use App\Shared\Models\Colaborador;

class AutenticacaoColaborador
{
    /**
     * @return array{colaborador: ?Colaborador, erro: ?string, campo: ?string}
     */
    public function autenticar(string $identificador, string $senha): array
    {
        $identificador = trim($identificador);
        $cpfLimpo = preg_replace('/\D/', '', $identificador) ?? '';
        $colaborador = null;

        if ($cpfLimpo !== '') {
            $colaborador = Colaborador::where(function ($query) use ($identificador, $cpfLimpo) {
                $query->where('cpf', $identificador)
                    ->orWhere('cpf', $cpfLimpo)
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(cpf, ".", ""), "-", ""), "/", "") = ?', [$cpfLimpo]);
            })->where('status', true)->first();
        }

        if (! $colaborador && $identificador !== '') {
            $colaborador = Colaborador::whereRaw('LOWER(login) = ?', [mb_strtolower($identificador)])
                ->where('status', true)
                ->first();
        }

        if (! $colaborador) {
            return [
                'colaborador' => null,
                'erro' => 'Login não encontrado ou colaborador inativo.',
                'campo' => 'cpf',
            ];
        }

        if ($colaborador->senha === null || $colaborador->senha === '') {
            return [
                'colaborador' => null,
                'erro' => 'Senha não está configurada para este colaborador.',
                'campo' => 'password',
            ];
        }

        if (! $this->senhaConfere($senha, (string) $colaborador->senha)) {
            return [
                'colaborador' => null,
                'erro' => 'Senha inválida.',
                'campo' => 'password',
            ];
        }

        return [
            'colaborador' => $colaborador,
            'erro' => null,
            'campo' => null,
        ];
    }

    private function senhaConfere(string $informada, string $senhaBanco): bool
    {
        if (preg_match('/^\$2[ayb]\$/', $senhaBanco)) {
            return password_verify($informada, $senhaBanco);
        }

        if (strlen($senhaBanco) === 32 && ctype_xdigit($senhaBanco)) {
            return md5($informada) === $senhaBanco;
        }

        if (strlen($senhaBanco) === 40 && ctype_xdigit($senhaBanco)) {
            return sha1($informada) === $senhaBanco;
        }

        return $senhaBanco === $informada;
    }
}
