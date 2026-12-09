<?php

namespace App\Modules\Transporte\Services;

class DestinoManifestoRte
{
    /** @var array<string, bool> */
    private const UFS = [
        'AC' => true, 'AL' => true, 'AP' => true, 'AM' => true, 'BA' => true, 'CE' => true,
        'DF' => true, 'ES' => true, 'GO' => true, 'MA' => true, 'MT' => true, 'MS' => true,
        'MG' => true, 'PA' => true, 'PB' => true, 'PR' => true, 'PE' => true, 'PI' => true,
        'RJ' => true, 'RN' => true, 'RS' => true, 'RO' => true, 'RR' => true, 'SC' => true,
        'SP' => true, 'SE' => true, 'TO' => true,
    ];

    /**
     * Nomes oficiais reconhecidos a partir da grafia sem acento.
     *
     * @var array<string, string>
     */
    private const CIDADES = [
        'acegua' => 'Aceguá',
        'agua santa' => 'Água Santa',
        'almirante tamandare do sul' => 'Almirante Tamandaré do Sul',
        'alegrete' => 'Alegrete',
        'antonio prado' => 'Antônio Prado',
        'ararica' => 'Araricá',
        'bage' => 'Bagé',
        'barao' => 'Barão',
        'barao de cotegipe' => 'Barão de Cotegipe',
        'barao do triunfo' => 'Barão do Triunfo',
        'bento goncalves' => 'Bento Gonçalves',
        'bom principio' => 'Bom Princípio',
        'cacapava do sul' => 'Caçapava do Sul',
        'cachoeirinha' => 'Cachoeirinha',
        'cambara do sul' => 'Cambará do Sul',
        'canoas' => 'Canoas',
        'capao da canoa' => 'Capão da Canoa',
        'capao do leao' => 'Capão do Leão',
        'caxias do sul' => 'Caxias do Sul',
        'charqueadas' => 'Charqueadas',
        'cruz alta' => 'Cruz Alta',
        'dom pedrito' => 'Dom Pedrito',
        'eldorado do sul' => 'Eldorado do Sul',
        'erechim' => 'Erechim',
        'farroupilha' => 'Farroupilha',
        'flores da cunha' => 'Flores da Cunha',
        'getulio vargas' => 'Getúlio Vargas',
        'gravatai' => 'Gravataí',
        'guaiba' => 'Guaíba',
        'guapore' => 'Guaporé',
        'ibirapuita' => 'Ibirapuitã',
        'ibiruba' => 'Ibirubá',
        'ijui' => 'Ijuí',
        'itaqui' => 'Itaqui',
        'jaguarao' => 'Jaguarão',
        'lajeado' => 'Lajeado',
        'manoel viana' => 'Manoel Viana',
        'manoel vian' => 'Manoel Viana',
        'marau' => 'Marau',
        'nao-me-toque' => 'Não-Me-Toque',
        'nao me toque' => 'Não-Me-Toque',
        'nova petropolis' => 'Nova Petrópolis',
        'novo hamburgo' => 'Novo Hamburgo',
        'osorio' => 'Osório',
        'parobe' => 'Parobé',
        'passo fundo' => 'Passo Fundo',
        'pelotas' => 'Pelotas',
        'porto alegre' => 'Porto Alegre',
        'quarai' => 'Quaraí',
        'restinga seca' => 'Restinga Sêca',
        'rio grande' => 'Rio Grande',
        'rosario do sul' => 'Rosário do Sul',
        'santa cruz do sul' => 'Santa Cruz do Sul',
        'santa maria' => 'Santa Maria',
        'santa rosa' => 'Santa Rosa',
        'santana do livramento' => "Sant'Ana do Livramento",
        "sant'ana do livramento" => "Sant'Ana do Livramento",
        'sao borja' => 'São Borja',
        'sao francisco de assis' => 'São Francisco de Assis',
        'sao francisco de paula' => 'São Francisco de Paula',
        'sao gabriel' => 'São Gabriel',
        'sao jeronimo' => 'São Jerônimo',
        'sao leopoldo' => 'São Leopoldo',
        'sao lourenco do sul' => 'São Lourenço do Sul',
        'sao luiz gonzaga' => 'São Luiz Gonzaga',
        'sao pedro do sul' => 'São Pedro do Sul',
        'sao sepe' => 'São Sepé',
        'sao vicente do sul' => 'São Vicente do Sul',
        'sapiranga' => 'Sapiranga',
        'sapucaia do sul' => 'Sapucaia do Sul',
        'serafina correa' => 'Serafina Corrêa',
        'tramandai' => 'Tramandaí',
        'uruguaiana' => 'Uruguaiana',
        'venancio aires' => 'Venâncio Aires',
        'veranopolis' => 'Veranópolis',
        'viamao' => 'Viamão',
        'xangri-la' => 'Xangri-lá',
        'xangri la' => 'Xangri-lá',
    ];

    /**
     * Última cidade de entrega reconhecida no texto da linha do manifesto.
     * O PDF da RTE costuma gravar remetente, coleta, destinatário e entrega
     * no mesmo bloco, e a cidade fica no final da linha.
     */
    public static function localizar(?string $texto): ?string
    {
        $chave = self::chave((string) $texto);
        if ($chave === '') {
            return null;
        }

        $ultimo = null;
        $posicao = -1;
        foreach ([
            'manoel viana' => 'Manoel Viana',
            'manoel vian' => 'Manoel Viana',
            'quarai' => 'Quaraí',
            'alegrete' => 'Alegrete',
        ] as $trecho => $nome) {
            $inicio = 0;
            while (($achado = strpos($chave, $trecho, $inicio)) !== false) {
                if ($achado > $posicao) {
                    $posicao = $achado;
                    $ultimo = $nome;
                }
                $inicio = $achado + strlen($trecho);
            }
        }

        return $ultimo;
    }

    public static function padronizarHistorico(?string $destino): ?string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', (string) $destino) ?? '');
        if ($texto === '') {
            return null;
        }

        $chave = self::chave($texto);
        $bruto = mb_strtolower($texto, 'UTF-8');
        $contem = static function (string $ascii, string $acentuado = '') use ($chave, $bruto): bool {
            if ($chave !== '' && str_contains($chave, $ascii)) {
                return true;
            }
            if (str_contains($bruto, $ascii)) {
                return true;
            }

            return $acentuado !== '' && str_contains($bruto, $acentuado);
        };

        if ($contem('alegrete')) {
            return 'Alegrete';
        }
        if ($contem('quarai', 'quaraí')) {
            return 'Quaraí';
        }
        if ($contem('manoel viana') || $contem('manoel vian')) {
            return 'Manoel Viana';
        }

        return $texto;
    }

    public static function formatar(?string $entrega): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', (string) $entrega) ?? '');
        if ($texto === '') {
            return 'Sem destino';
        }

        $padrao = self::padronizarHistorico($texto);
        if (in_array($padrao, ['Alegrete', 'Quaraí', 'Manoel Viana'], true)) {
            return $padrao;
        }

        [$cidade, $uf] = self::separarUf($texto);
        $cidade = self::corrigirCidade($cidade);

        if ($cidade === '') {
            return $uf !== '' ? $uf : 'Sem destino';
        }

        return $uf !== '' ? $cidade.' - '.$uf : $cidade;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function separarUf(string $texto): array
    {
        if (preg_match('/^(.*?)[\s\-–—]+([A-Za-z]{2})$/u', $texto, $partes)) {
            $uf = strtoupper($partes[2]);
            if (isset(self::UFS[$uf])) {
                return [trim($partes[1], " \t-–—"), $uf];
            }
        }

        return [$texto, ''];
    }

    private static function corrigirCidade(string $cidade): string
    {
        $cidade = trim($cidade, " \t-–—");
        if ($cidade === '') {
            return '';
        }

        $chave = self::chave($cidade);
        if ($chave !== '' && isset(self::CIDADES[$chave])) {
            return self::CIDADES[$chave];
        }

        if (preg_match('/^sao\s+(.+)$/u', $chave, $partes) && isset(self::CIDADES['sao '.$partes[1]])) {
            return self::CIDADES['sao '.$partes[1]];
        }

        return self::titulo($cidade);
    }

    private static function chave(string $texto): string
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        $semAcento = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = is_string($semAcento) ? $semAcento : $texto;
        $texto = str_replace(["'", '`'], '', $texto);
        $texto = preg_replace('/[^a-z0-9]+/u', ' ', $texto) ?? $texto;

        return trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
    }

    private static function titulo(string $cidade): string
    {
        $minusculas = ['da', 'das', 'de', 'do', 'dos', 'e'];
        $palavras = preg_split('/\s+/u', mb_strtolower($cidade, 'UTF-8')) ?: [];
        $saida = [];
        foreach ($palavras as $indice => $palavra) {
            if ($palavra === '') {
                continue;
            }
            if ($indice > 0 && in_array($palavra, $minusculas, true)) {
                $saida[] = $palavra;
                continue;
            }
            $saida[] = mb_convert_case($palavra, MB_CASE_TITLE, 'UTF-8');
        }

        return implode(' ', $saida);
    }
}
