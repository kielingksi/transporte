<?php

namespace App\Modules\Administrativo\Services;

use Illuminate\Support\Facades\DB;

class VivoRecebeTxtTotalService
{
    /**
     * Marca registros cujo valor já está representado em outro registro.
     * A soma dos não duplicados de cada arquivo fica igual ao total da fatura.
     */
    public static function atualizar(): void
    {
        $grupos = DB::table('telecom_recebe_vivo_txt')
            ->select('id_empresa', 'id_operadora', 'id_conta', 'nome_arquivo')
            ->groupBy('id_empresa', 'id_operadora', 'id_conta', 'nome_arquivo')
            ->get();

        foreach ($grupos as $grupo) {
            self::atualizarGrupo($grupo);
        }
    }

    private static function atualizarGrupo(object $grupo): void
    {
        $base = DB::table('telecom_recebe_vivo_txt')
            ->where('id_empresa', $grupo->id_empresa)
            ->where('id_operadora', $grupo->id_operadora)
            ->where('id_conta', $grupo->id_conta);

        if ($grupo->nome_arquivo === null || $grupo->nome_arquivo === '') {
            $base->where(function ($query) {
                $query->whereNull('nome_arquivo')->orWhere('nome_arquivo', '');
            });
        } else {
            $base->where('nome_arquivo', $grupo->nome_arquivo);
        }

        $cabecalhos = (clone $base)
            ->where('tipo_registro', '010D')
            ->orderBy('data_vencimento')
            ->get(['id', 'data_vencimento', 'periodo_fim', 'valor']);

        $canonico = null;
        $totalFatura = null;
        $idTotal = null;
        foreach ($cabecalhos as $cabecalho) {
            $vencimento = substr((string) $cabecalho->data_vencimento, 0, 10);
            $fim = substr((string) $cabecalho->periodo_fim, 0, 10);
            if ($fim !== '' && $fim === $vencimento) {
                $canonico = $vencimento;
                $totalFatura = (float) $cabecalho->valor;
                $idTotal = (int) $cabecalho->id;
                break;
            }
        }
        if ($canonico === null && $cabecalhos->isNotEmpty()) {
            $ultimo = $cabecalhos->last();
            $canonico = substr((string) $ultimo->data_vencimento, 0, 10);
            $totalFatura = (float) $ultimo->valor;
            $idTotal = (int) $ultimo->id;
        }
        if ($canonico === null) {
            $canonico = substr((string) (clone $base)->max('data_vencimento'), 0, 10);
        }

        (clone $base)->update(['duplicado' => 0]);

        if ($canonico !== '') {
            (clone $base)
                ->whereDate('data_vencimento', '<>', $canonico)
                ->update(['duplicado' => 1]);
        }

        $resumos = (clone $base)
            ->whereDate('data_vencimento', $canonico)
            ->where('tipo_registro', '110D')
            ->get(['id', 'valor']);

        $idsManter = $resumos->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        $somaResumoCents = 0;
        foreach ($resumos as $resumo) {
            $somaResumoCents += (int) round(((float) $resumo->valor) * 100);
        }

        if ($totalFatura !== null) {
            $gapCents = (int) round($totalFatura * 100) - $somaResumoCents;
            $conta = (clone $base)
                ->whereDate('data_vencimento', $canonico)
                ->where('tipo_registro', '052D')
                ->where('valor', '<>', 0)
                ->get(['id', 'valor']);

            $linhasConta = [];
            foreach ($conta as $item) {
                $linhasConta[] = [
                    'id' => (int) $item->id,
                    'cents' => (int) round(((float) $item->valor) * 100),
                ];
            }

            $idsConta = self::idsQueSomam($linhasConta, $gapCents);
            if ($gapCents !== 0 && $idsConta === []) {
                $idsManter = $idTotal ? [$idTotal] : [];
            } else {
                $idsManter = array_merge($idsManter, $idsConta);
            }
        }

        $repetidos = (clone $base)
            ->whereDate('data_vencimento', $canonico)
            ->where('valor', '<>', 0);
        if ($idsManter !== []) {
            $repetidos->whereNotIn('id', $idsManter);
        }
        $repetidos->update(['duplicado' => 1]);
    }

    private static function idsQueSomam(array $linhas, int $alvoCents): array
    {
        if ($alvoCents === 0 || $linhas === []) {
            return [];
        }

        foreach ($linhas as $linha) {
            if ($linha['cents'] === $alvoCents) {
                return [$linha['id']];
            }
        }

        $quantidade = count($linhas);
        if ($quantidade > 16) {
            return [];
        }

        $melhor = null;
        $limite = 1 << $quantidade;
        for ($mascara = 1; $mascara < $limite; $mascara++) {
            $soma = 0;
            $ids = [];
            for ($i = 0; $i < $quantidade; $i++) {
                if ($mascara & (1 << $i)) {
                    $soma += $linhas[$i]['cents'];
                    $ids[] = $linhas[$i]['id'];
                }
            }
            if ($soma === $alvoCents && ($melhor === null || count($ids) < count($melhor))) {
                $melhor = $ids;
                if (count($ids) === 1) {
                    break;
                }
            }
        }

        return $melhor ?? [];
    }
}
