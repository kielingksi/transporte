<?php

namespace App\Servicos;

use App\Enums\Perfil;
use App\Exceptions\OperacaoException;
use App\Models\PendenciaMotorista;
use App\Models\User;
use App\Support\Catalogo;
use Illuminate\Support\Carbon;

class CondutorServico
{
    public function motoristas()
    {
        return User::query()
            ->where('empresa_id', auth()->user()->empresa_id)
            ->where('perfil', Perfil::Motorista)
            ->orderBy('name')
            ->get();
    }

    public function alertas(?int $motoristaId = null): array
    {
        $consulta = $this->motoristas();
        if ($motoristaId) {
            $consulta = $consulta->where('id', $motoristaId);
        }

        $alertas = [];
        foreach ($consulta as $motorista) {
            $situacao = Catalogo::situacaoCnh($motorista->cnh_validade);
            if (! $situacao['aberta']) {
                continue;
            }
            $alertas[] = [
                'motorista' => $motorista,
                'texto' => $situacao['texto'],
            ];
        }

        return $alertas;
    }

    public function listar(string $situacao, ?int $motoristaId = null)
    {
        $consulta = PendenciaMotorista::query()->with('motorista')->where('situacao', $situacao);
        if ($motoristaId) {
            $consulta->where('motorista_id', $motoristaId);
        }
        if ($situacao === 'resolvida') {
            return $consulta->orderByDesc('resolvido_em')->orderByDesc('id')->limit(20)->get();
        }

        return $consulta->orderByDesc('id')->get();
    }

    public function salvar(int $motoristaId, string $tipo, string $descricao, ?string $ocorreEm): void
    {
        if (! isset(Catalogo::tiposPendenciaMotorista()[$tipo])) {
            throw new OperacaoException('Escolha o tipo da pendência.');
        }
        $motorista = $this->motoristas()->firstWhere('id', $motoristaId);
        if (! $motorista) {
            throw new OperacaoException('Escolha o motorista.');
        }
        $descricao = Catalogo::texto($descricao, 255);
        if ($descricao === '') {
            throw new OperacaoException('Descreva a multa ou a situação.');
        }

        $data = null;
        $ocorreEm = trim((string) $ocorreEm);
        if ($ocorreEm !== '') {
            $lida = Carbon::createFromFormat('!Y-m-d', $ocorreEm);
            if ($lida === false || $lida->format('Y-m-d') !== $ocorreEm) {
                throw new OperacaoException('Informe uma data válida.');
            }
            $data = $lida->format('Y-m-d');
        }

        PendenciaMotorista::query()->create([
            'empresa_id' => $motorista->empresa_id,
            'motorista_id' => $motorista->id,
            'tipo' => $tipo,
            'descricao' => $descricao,
            'ocorre_em' => $data,
        ]);
    }

    public function resolver(PendenciaMotorista $pendencia, string $resolucao): void
    {
        $resolucao = Catalogo::texto($resolucao, 255);
        if ($resolucao === '') {
            throw new OperacaoException('Descreva como a pendência do motorista foi resolvida.');
        }
        $gravou = PendenciaMotorista::query()
            ->whereKey($pendencia->id)
            ->where('situacao', 'aberta')
            ->update([
                'situacao' => 'resolvida',
                'resolucao' => $resolucao,
                'resolvido_em' => now(),
            ]);
        if ($gravou !== 1) {
            throw new OperacaoException('Esta pendência do motorista já foi resolvida.');
        }
    }
}
