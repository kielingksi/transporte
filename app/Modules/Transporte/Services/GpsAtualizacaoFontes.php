<?php

namespace App\Modules\Transporte\Services;

use Illuminate\Support\Str;

class GpsAtualizacaoFontes
{
    private const AGENTE = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';

    private const FONTES = [
        ['id' => 'google', 'nome' => 'Google'],
        ['id' => 'nosso_guia', 'nome' => 'Nosso Guia'],
        ['id' => 'guiapj', 'nome' => 'GuiaPJ'],
        ['id' => 'inteligue', 'nome' => 'Inteligue'],
        ['id' => 'cnpj', 'nome' => 'CNPJ'],
    ];

    private const CIDADES_CNPJ = [
        ['id' => 'alegrete', 'nome' => 'Alegrete', 'codigo' => '8507'],
        ['id' => 'quarai', 'nome' => 'Quaraí', 'codigo' => '8809'],
        ['id' => 'manoel_viana', 'nome' => 'Manoel Viana', 'codigo' => '6079'],
    ];

    private const CONSULTA_CNPJ = <<<'GQL'
query($cityId: ID!, $after: String) {
  establishments(filter: { cityId: $cityId, status: ATIVA }, first: 40, after: $after) {
    pageInfo { hasNextPage endCursor }
    edges {
      node {
        cnpj
        tradeName
        primaryActivity { description }
        company { legalName }
        address { streetType street number complement neighborhood zipCode }
        contact { phones email }
        city { name }
      }
    }
  }
}
GQL;

    private const CIDADES_GOOGLE = [
        ['id' => 'alegrete', 'arquivo' => 'gps-emp-alegrete-raw.json', 'sul' => -29.90, 'oeste' => -55.90, 'norte' => -29.70, 'leste' => -55.70],
        ['id' => 'quarai', 'arquivo' => 'gps-emp-quarai-raw.json', 'sul' => -30.405, 'oeste' => -56.49, 'norte' => -30.355, 'leste' => -56.41],
        ['id' => 'manoel_viana', 'arquivo' => 'gps-emp-manoel-raw.json', 'sul' => -29.65, 'oeste' => -55.56, 'norte' => -29.52, 'leste' => -55.42],
    ];

    private string $erroCnpj = '';

    private const ESPELHOS = [
        'https://overpass.openstreetmap.fr/api/interpreter',
        'https://overpass.osm.ch/api/interpreter',
    ];

    public function avancar(bool $reiniciar): array
    {
        set_time_limit(90);
        $this->garantirPasta();
        $trava = fopen(storage_path('app/gps-atualizacao.lock'), 'c');
        if ($trava === false || !flock($trava, LOCK_EX)) {
            return $this->resposta($this->lerEstado(), false, 'Aguardando a etapa anterior.');
        }

        try {
            if ($reiniciar || !is_file($this->caminhoEstado())) {
                $this->limparPasta();
                $this->garantirPasta();
                $estado = $this->estadoInicial();
            } else {
                $estado = $this->lerEstado();
            }

            if (($estado['atual'] ?? '') === '') {
                $this->limparPasta();

                return $this->resposta($estado, true, 'Atualização concluída.');
            }

            $this->executarPasso($estado);
            $this->gravarEstado($estado);
            $concluido = ($estado['atual'] ?? '') === '';
            if ($concluido) {
                $this->limparPasta();
            }

            return $this->resposta($estado, $concluido, $concluido ? 'Atualização concluída.' : (string) ($estado['status'] ?? 'Revisando fontes...'));
        } finally {
            flock($trava, LOCK_UN);
            fclose($trava);
        }
    }

    private function executarPasso(array &$estado): void
    {
        $atual = (string) ($estado['atual'] ?? '');
        if ($atual === 'google') {
            $this->passoGoogle($estado);
        } elseif ($atual === 'nosso_guia') {
            $this->passoNossoGuia($estado);
        } elseif ($atual === 'guiapj') {
            $this->passoGuiaPj($estado);
        } elseif ($atual === 'inteligue') {
            $this->passoInteligue($estado);
        } elseif ($atual === 'cnpj') {
            $this->passoCnpj($estado);
        } else {
            $estado['atual'] = '';
        }
    }

    private function passoGoogle(array &$estado): void
    {
        $indice = (int) ($estado['google']['indice'] ?? 0);
        $cidades = self::CIDADES_GOOGLE;
        if (!isset($cidades[$indice])) {
            $this->concluirFonte($estado, 'google', 'Google revisado.');

            return;
        }

        $cidade = $cidades[$indice];
        $consulta = '[out:json][timeout:25];('
            .'nwr["shop"]["name"]('.$cidade['sul'].','.$cidade['oeste'].','.$cidade['norte'].','.$cidade['leste'].');'
            .'nwr["amenity"]["name"]('.$cidade['sul'].','.$cidade['oeste'].','.$cidade['norte'].','.$cidade['leste'].');'
            .'nwr["office"]["name"]('.$cidade['sul'].','.$cidade['oeste'].','.$cidade['norte'].','.$cidade['leste'].');'
            .'nwr["craft"]["name"]('.$cidade['sul'].','.$cidade['oeste'].','.$cidade['norte'].','.$cidade['leste'].');'
            .'nwr["tourism"]["name"]('.$cidade['sul'].','.$cidade['oeste'].','.$cidade['norte'].','.$cidade['leste'].');'
            .'nwr["healthcare"]["name"]('.$cidade['sul'].','.$cidade['oeste'].','.$cidade['norte'].','.$cidade['leste'].');'
            .');out center tags;';
        $elementos = null;
        foreach (self::ESPELHOS as $espelho) {
            [$codigo, $corpo] = $this->baixar($espelho, [
                'post' => 'data='.rawurlencode($consulta),
                'timeout' => 40,
                'headers' => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $json = json_decode($corpo, true);
            if ($codigo === 200 && is_array($json['elements'] ?? null) && $json['elements'] !== []) {
                $elementos = $json['elements'];
                break;
            }
        }

        $destino = storage_path('app/'.$cidade['arquivo']);
        $anterior = $this->contarElementos($destino);
        if (is_array($elementos) && $this->quantidadeAceitavel(count($elementos), $anterior)) {
            $this->gravarJson($destino, [
                'version' => 0.6,
                'generator' => 'Gestão Empresa GPS',
                'elements' => $elementos,
            ]);
        }

        $estado['google']['indice'] = $indice + 1;
        $estado['fontes']['google']['feito'] = $indice + 1;
        $estado['fontes']['google']['total'] = count($cidades);
        $estado['status'] = 'Revisando Google';
        if ($estado['google']['indice'] >= count($cidades)) {
            $this->concluirFonte($estado, 'google', 'Google revisado.');
        } else {
            $this->marcarPercentual($estado, 'google', false);
        }
    }

    private function passoNossoGuia(array &$estado): void
    {
        $cursor = $estado['nosso_guia'];
        if (($cursor['fase'] ?? '') === 'sitemap') {
            [$codigo, $xml] = $this->baixar('https://alegrete.com.br/custom/domain_1/sitemap/listingdetail0.xml', [
                'cookie' => 'js_challenge_passed=true',
                'timeout' => 40,
            ]);
            preg_match_all('#<loc>(https://alegrete\.com\.br/empresa/[^<]+\.html)</loc>#', $xml, $urls);
            $lista = array_values(array_unique($urls[1] ?? []));
            if ($codigo !== 200 || $lista === [] || str_contains($xml, 'Checking your Browser')) {
                $this->concluirFonte($estado, 'nosso_guia', 'Nosso Guia indisponível. Cadastro anterior mantido.');

                return;
            }
            $this->gravarJson($this->pasta().'/nosso-guia-urls.json', $lista);
            $estado['nosso_guia']['fase'] = 'paginas';
            $estado['nosso_guia']['indice'] = 0;
            $estado['nosso_guia']['total'] = count($lista);
            $estado['nosso_guia']['falhas'] = 0;
            $estado['fontes']['nosso_guia']['total'] = count($lista);
            $estado['fontes']['nosso_guia']['feito'] = 0;
            $estado['status'] = 'Revisando Nosso Guia';
            $this->marcarPercentual($estado, 'nosso_guia', false);

            return;
        }

        $urls = $this->lerJson($this->pasta().'/nosso-guia-urls.json');
        if (!is_array($urls) || $urls === []) {
            $this->concluirFonte($estado, 'nosso_guia', 'Nosso Guia indisponível. Cadastro anterior mantido.');

            return;
        }

        $indice = (int) ($estado['nosso_guia']['indice'] ?? 0);
        $lote = array_slice($urls, $indice, 8);
        if ($lote === []) {
            $this->publicarNossoGuia($estado, $urls);

            return;
        }

        $baixados = $this->baixarVarios($lote, ['cookie' => 'js_challenge_passed=true', 'timeout' => 25]);
        $novos = [];
        foreach ($lote as $url) {
            [$codigo, $html] = $baixados[$url] ?? [0, ''];
            $item = ($codigo === 200) ? $this->extrairNossoGuia($html, $url) : null;
            if ($item === null) {
                $estado['nosso_guia']['falhas'] = (int) ($estado['nosso_guia']['falhas'] ?? 0) + 1;
                continue;
            }
            $novos[] = $item;
        }
        $this->acrescentarJsonl($this->pasta().'/nosso-guia.jsonl', $novos);
        $indice += count($lote);
        $estado['nosso_guia']['indice'] = $indice;
        $estado['fontes']['nosso_guia']['feito'] = $indice;
        $estado['fontes']['nosso_guia']['total'] = count($urls);
        $estado['status'] = 'Revisando Nosso Guia';
        if ($indice >= count($urls)) {
            $this->publicarNossoGuia($estado, $urls);
        } else {
            $this->marcarPercentual($estado, 'nosso_guia', false);
        }
    }

    private function publicarNossoGuia(array &$estado, array $urls): void
    {
        $antigo = $this->lerCatalogo(storage_path('app/gps-guia-contatos.json'));
        $porUrl = [];
        $semUrl = [];
        foreach ($antigo as $empresa) {
            $url = trim((string) ($empresa['url'] ?? ''));
            if ($url === '') {
                $semUrl[] = $empresa;
                continue;
            }
            $porUrl[$url] = $empresa;
        }

        foreach ($this->lerJsonl($this->pasta().'/nosso-guia.jsonl') as $empresa) {
            $url = trim((string) ($empresa['url'] ?? ''));
            if ($url !== '') {
                $porUrl[$url] = $empresa;
            }
        }

        $permitidas = array_fill_keys($urls, true);
        $empresas = $semUrl;
        foreach ($porUrl as $url => $empresa) {
            if (isset($permitidas[$url])) {
                $empresas[] = $empresa;
            }
        }

        $falhas = (int) ($estado['nosso_guia']['falhas'] ?? 0);
        $total = max(1, count($urls));
        if ($empresas !== [] && ($falhas / $total) <= 0.4 && $this->quantidadeAceitavel(count($empresas), count($antigo))) {
            $this->gravarJson(storage_path('app/gps-guia-contatos.json'), [
                'fonte' => 'https://alegrete.com.br',
                'atualizado_em' => date('c'),
                'empresas' => $empresas,
            ]);
            $this->concluirFonte($estado, 'nosso_guia', 'Nosso Guia revisado.');
        } else {
            $this->concluirFonte($estado, 'nosso_guia', 'Nosso Guia indisponível. Cadastro anterior mantido.');
        }
    }

    private function passoGuiaPj(array &$estado): void
    {
        $municipios = [
            ['cidade' => 'Quaraí', 'base' => 'https://guiapj.com.br/municipio/8809', 'arquivo' => 'gps-quarai-contatos.json', 'jsonl' => 'guiapj-quarai.jsonl', 'conhecidas' => 127],
            ['cidade' => 'Alegrete', 'base' => 'https://guiapj.com.br/municipio/8507', 'arquivo' => 'gps-alegrete-guiapj.json', 'jsonl' => 'guiapj-alegrete.jsonl', 'conhecidas' => 335],
        ];
        $indice = (int) ($estado['guiapj']['municipio'] ?? 0);
        if (!isset($municipios[$indice])) {
            $this->concluirFonte($estado, 'guiapj', 'GuiaPJ revisado.');

            return;
        }

        $municipio = $municipios[$indice];
        $pagina = (int) ($estado['guiapj']['pagina'] ?? 1);
        $lote = [];
        for ($i = 0; $i < 6; $i++) {
            $lote[$pagina + $i] = $pagina + $i <= 1 ? $municipio['base'] : $municipio['base'].'/page/'.($pagina + $i);
        }
        $baixados = $this->baixarVarios($lote, ['timeout' => 25]);
        $parar = false;
        $ultima = $pagina - 1;
        $novos = [];
        foreach ($lote as $numero => $url) {
            [$codigo, $html] = $baixados[$url] ?? [0, ''];
            $semCartoes = $codigo === 200 && !str_contains($html, 'result-card-title');
            if ($codigo === 404 || ($semCartoes && $numero > (int) $municipio['conhecidas'])) {
                $parar = true;
                break;
            }
            if ($codigo !== 200 || $semCartoes || strlen($html) < 500) {
                $estado['guiapj']['falhas'] = (int) ($estado['guiapj']['falhas'] ?? 0) + 1;
                if ((int) $estado['guiapj']['falhas'] >= 3) {
                    $this->publicarGuiaPj($estado, $municipios, false);
                } else {
                    $estado['status'] = 'Revisando GuiaPJ';
                    $this->marcarPercentual($estado, 'guiapj', false);
                }

                return;
            }
            $estado['guiapj']['falhas'] = 0;
            $extraidas = $municipio['cidade'] === 'Quaraí'
                ? $this->empresasGuiaPjQuarai($html)
                : $this->empresasGuiaPjAlegrete($html);
            foreach ($extraidas as $empresa) {
                $novos[] = $empresa;
            }
            $ultima = $numero;
        }

        $this->acrescentarJsonl($this->pasta().'/'.$municipio['jsonl'], $novos);
        $estado['guiapj']['paginas'] = (int) ($estado['guiapj']['paginas'] ?? 0) + max(0, $ultima - $pagina + 1);
        $estado['fontes']['guiapj']['feito'] = (int) $estado['guiapj']['paginas'];
        $estado['fontes']['guiapj']['total'] = max((int) ($estado['fontes']['guiapj']['total'] ?? 462), (int) $estado['guiapj']['paginas'] + ($parar ? 0 : 6));
        $estado['status'] = 'Revisando GuiaPJ';

        if ($parar) {
            $this->publicarArquivoGuia(
                storage_path('app/'.$municipio['arquivo']),
                $this->pasta().'/'.$municipio['jsonl'],
                $municipio['base'],
                $ultima
            );
            $estado['guiapj']['municipio'] = $indice + 1;
            $estado['guiapj']['pagina'] = 1;
            $estado['guiapj']['falhas'] = 0;
            if ($estado['guiapj']['municipio'] >= count($municipios)) {
                $this->concluirFonte($estado, 'guiapj', 'GuiaPJ revisado.');
            } else {
                $this->marcarPercentual($estado, 'guiapj', false);
            }

            return;
        }

        $estado['guiapj']['pagina'] = $ultima + 1;
        $this->marcarPercentual($estado, 'guiapj', false);
    }

    private function publicarGuiaPj(array &$estado, array $municipios, bool $sucesso): void
    {
        if ($sucesso) {
            foreach ($municipios as $municipio) {
                $this->publicarArquivoGuia(
                    storage_path('app/'.$municipio['arquivo']),
                    $this->pasta().'/'.$municipio['jsonl'],
                    $municipio['base'],
                    (int) ($estado['guiapj']['paginas'] ?? 0)
                );
            }
            $this->concluirFonte($estado, 'guiapj', 'GuiaPJ revisado.');
        } else {
            $this->concluirFonte($estado, 'guiapj', 'GuiaPJ indisponível. Cadastro anterior mantido.');
        }
    }

    private function publicarArquivoGuia(string $destino, string $jsonl, string $fonte, int $pagina): void
    {
        $empresas = $this->unicas($this->lerJsonl($jsonl));
        $anterior = count($this->lerCatalogo($destino));
        if (!$this->quantidadeAceitavel(count($empresas), $anterior)) {
            return;
        }
        $this->gravarJson($destino, [
            'fonte' => $fonte,
            'rotulo' => 'GuiaPJ',
            'pagina' => $pagina,
            'completo' => true,
            'atualizado_em' => date('c'),
            'empresas' => $empresas,
        ]);
    }

    private function passoInteligue(array &$estado): void
    {
        $pagina = (int) ($estado['inteligue']['pagina'] ?? 1);
        $lote = [];
        for ($i = 0; $i < 6; $i++) {
            $numero = $pagina + $i;
            $lote[$numero] = $numero <= 1
                ? 'https://inteligue.com.br/rs/alegrete'
                : 'https://inteligue.com.br/rs/alegrete/?page='.$numero;
        }
        $baixados = $this->baixarVarios($lote, ['timeout' => 25]);
        $parar = false;
        $ultima = $pagina - 1;
        $novos = [];
        $assinatura = (string) ($estado['inteligue']['assinatura'] ?? '');
        foreach ($lote as $numero => $url) {
            [$codigo, $html] = $baixados[$url] ?? [0, ''];
            $extraidas = $codigo === 200 ? $this->empresasInteligue($html) : [];
            if ($codigo !== 200 || $extraidas === []) {
                if ($codigo === 404 || ($codigo === 200 && $numero > 203)) {
                    $parar = true;
                    break;
                }
                $estado['inteligue']['falhas'] = (int) ($estado['inteligue']['falhas'] ?? 0) + 1;
                if ((int) $estado['inteligue']['falhas'] >= 3) {
                    $this->publicarInteligue($estado, false);
                } else {
                    $estado['status'] = 'Revisando Inteligue';
                    $this->marcarPercentual($estado, 'inteligue', false);
                }

                return;
            }
            $marca = $extraidas[0]['nome'].'|'.$extraidas[0]['telefone'];
            if ($marca === $assinatura) {
                $parar = true;
                break;
            }
            $assinatura = $marca;
            $estado['inteligue']['falhas'] = 0;
            foreach ($extraidas as $empresa) {
                $novos[] = $empresa;
            }
            $ultima = $numero;
        }

        $this->acrescentarJsonl($this->pasta().'/inteligue.jsonl', $novos);
        $estado['inteligue']['assinatura'] = $assinatura;
        $estado['inteligue']['paginas'] = (int) ($estado['inteligue']['paginas'] ?? 0) + max(0, $ultima - $pagina + 1);
        $estado['fontes']['inteligue']['feito'] = (int) $estado['inteligue']['paginas'];
        $estado['fontes']['inteligue']['total'] = max((int) ($estado['fontes']['inteligue']['total'] ?? 203), (int) $estado['inteligue']['paginas'] + ($parar ? 0 : 6));
        $estado['status'] = 'Revisando Inteligue';
        if ($parar) {
            $this->publicarInteligue($estado, true);

            return;
        }
        $estado['inteligue']['pagina'] = $ultima + 1;
        $this->marcarPercentual($estado, 'inteligue', false);
    }

    private function publicarInteligue(array &$estado, bool $sucesso): void
    {
        if (!$sucesso) {
            $this->concluirFonte($estado, 'inteligue', 'Inteligue indisponível. Cadastro anterior mantido.');

            return;
        }
        $destino = storage_path('app/gps-alegrete-inteligue.json');
        $empresas = $this->unicas($this->lerJsonl($this->pasta().'/inteligue.jsonl'));
        $anterior = count($this->lerCatalogo($destino));
        if ($this->quantidadeAceitavel(count($empresas), $anterior)) {
            $this->gravarJson($destino, [
                'fonte' => 'https://inteligue.com.br/rs/alegrete',
                'rotulo' => 'Inteligue',
                'pagina' => (int) ($estado['inteligue']['paginas'] ?? 0),
                'completo' => true,
                'atualizado_em' => date('c'),
                'empresas' => $empresas,
            ]);
            $this->concluirFonte($estado, 'inteligue', 'Inteligue revisado.');
        } else {
            $this->concluirFonte($estado, 'inteligue', 'Inteligue indisponível. Cadastro anterior mantido.');
        }
    }

    public function sincronizarCnpj(): array
    {
        set_time_limit(0);
        $jsonl = storage_path('app/gps-cnpj-download.jsonl');
        $marco = storage_path('app/gps-cnpj-download.json');
        $progresso = is_file($marco) ? json_decode((string) file_get_contents($marco), true) : [];
        if (!is_array($progresso)) {
            $progresso = [];
        }
        $cidadeInicial = (int) ($progresso['cidade'] ?? 0);
        $cursor = isset($progresso['cursor']) && is_string($progresso['cursor']) ? $progresso['cursor'] : null;
        $paginas = (int) ($progresso['paginas'] ?? 0);
        $vistas = [];
        $total = 0;
        if (is_file($jsonl)) {
            foreach ($this->lerJsonl($jsonl) as $empresa) {
                $chave = ($empresa['cnpj'] ?? '') !== '' ? $empresa['cnpj'] : ($empresa['nome'] ?? '').'|'.($empresa['endereco'] ?? '');
                $vistas[$chave] = true;
                $total++;
            }
        }

        for ($indice = $cidadeInicial; $indice < count(self::CIDADES_CNPJ); $indice++) {
            $cidade = self::CIDADES_CNPJ[$indice];
            do {
                $anterior = $cursor;
                $pagina = $this->paginaCnpj($cidade, $cursor);
                if ($pagina === null) {
                    file_put_contents($marco, json_encode([
                        'cidade' => $indice,
                        'cursor' => $cursor,
                        'paginas' => $paginas,
                    ], JSON_UNESCAPED_UNICODE));

                    return ['success' => false, 'total' => $total, 'paginas' => $paginas, 'cidade' => $cidade['nome'], 'erro' => $this->erroCnpj];
                }
                $novos = [];
                foreach ($pagina['empresas'] as $empresa) {
                    $chave = $empresa['cnpj'] !== '' ? $empresa['cnpj'] : $empresa['nome'].'|'.$empresa['endereco'];
                    if (isset($vistas[$chave])) {
                        continue;
                    }
                    $vistas[$chave] = true;
                    $novos[] = $empresa;
                    $total++;
                }
                $this->acrescentarJsonl($jsonl, $novos);
                $paginas++;
                $cursor = $pagina['cursor'];
                file_put_contents($marco, json_encode([
                    'cidade' => $indice,
                    'cursor' => $cursor,
                    'paginas' => $paginas,
                ], JSON_UNESCAPED_UNICODE));
                echo $cidade['nome'].' pagina '.$paginas.' total '.$total.PHP_EOL;
                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                flush();
                if (!$pagina['proxima'] || !is_string($cursor) || $cursor === '' || $cursor === $anterior) {
                    $cursor = null;
                    break;
                }
                usleep(400000);
            } while (true);
        }

        $this->gravarJson(storage_path('app/gps-cnpj-contatos.json'), [
            'fonte' => 'https://dados.gov.br/dados/conjuntos-dados/cadastro-nacional-da-pessoa-juridica---cnpj',
            'rotulo' => 'CNPJ',
            'completo' => true,
            'atualizado_em' => date('c'),
            'empresas' => $this->lerJsonl($jsonl),
        ]);
        if (is_file($jsonl)) {
            unlink($jsonl);
        }
        if (is_file($marco)) {
            unlink($marco);
        }

        return ['success' => true, 'total' => $total, 'paginas' => $paginas];
    }

    private function passoCnpj(array &$estado): void
    {
        $indice = (int) ($estado['cnpj']['cidade'] ?? 0);
        $cidade = self::CIDADES_CNPJ[$indice] ?? null;
        if ($cidade === null) {
            $this->publicarCnpj($estado, true);

            return;
        }

        $cursor = $estado['cnpj']['cursor'] ?? null;
        $novos = [];
        $pararCidade = false;
        for ($i = 0; $i < 4; $i++) {
            $pagina = $this->paginaCnpj($cidade, is_string($cursor) ? $cursor : null);
            if ($pagina === null) {
                $estado['cnpj']['falhas'] = (int) ($estado['cnpj']['falhas'] ?? 0) + 1;
                if ((int) $estado['cnpj']['falhas'] >= 3) {
                    $this->publicarCnpj($estado, false);
                } else {
                    $estado['status'] = 'Revisando CNPJ';
                    $this->marcarPercentual($estado, 'cnpj', false);
                }

                return;
            }
            $estado['cnpj']['falhas'] = 0;
            foreach ($pagina['empresas'] as $empresa) {
                $novos[] = $empresa;
            }
            $estado['cnpj']['paginas'] = (int) ($estado['cnpj']['paginas'] ?? 0) + 1;
            $cursor = $pagina['cursor'];
            if (!$pagina['proxima'] || !is_string($cursor) || $cursor === '') {
                $pararCidade = true;
                break;
            }
        }

        $this->acrescentarJsonl($this->pasta().'/cnpj.jsonl', $novos);
        $feito = (int) $estado['cnpj']['paginas'];
        $estado['fontes']['cnpj']['feito'] = $feito;
        $estado['fontes']['cnpj']['total'] = max((int) ($estado['fontes']['cnpj']['total'] ?? 40), $feito + ($pararCidade ? 0 : 8));
        $estado['status'] = 'Revisando CNPJ';
        if (!$pararCidade) {
            $estado['cnpj']['cursor'] = $cursor;
            $this->marcarPercentual($estado, 'cnpj', false);

            return;
        }

        $proximo = $indice + 1;
        if (!isset(self::CIDADES_CNPJ[$proximo])) {
            $this->publicarCnpj($estado, true);

            return;
        }
        $estado['cnpj']['cidade'] = $proximo;
        $estado['cnpj']['cursor'] = null;
        $this->marcarPercentual($estado, 'cnpj', false);
    }

    private function publicarCnpj(array &$estado, bool $sucesso): void
    {
        if (!$sucesso) {
            $this->concluirFonte($estado, 'cnpj', 'CNPJ indisponível. Cadastro anterior mantido.');

            return;
        }

        $destino = storage_path('app/gps-cnpj-contatos.json');
        $vistas = [];
        $empresas = [];
        foreach ($this->lerJsonl($this->pasta().'/cnpj.jsonl') as $empresa) {
            $chave = trim((string) ($empresa['cnpj'] ?? ''));
            if ($chave === '') {
                $chave = trim((string) ($empresa['nome'] ?? '')).'|'.trim((string) ($empresa['endereco'] ?? ''));
            }
            if ($chave === '|' || isset($vistas[$chave])) {
                continue;
            }
            $vistas[$chave] = true;
            $empresas[] = $empresa;
        }
        $anterior = count($this->lerCatalogo($destino));
        if (!$this->quantidadeAceitavel(count($empresas), $anterior)) {
            $this->concluirFonte($estado, 'cnpj', 'CNPJ indisponível. Cadastro anterior mantido.');

            return;
        }

        $this->gravarJson($destino, [
            'fonte' => 'https://dados.gov.br/dados/conjuntos-dados/cadastro-nacional-da-pessoa-juridica---cnpj',
            'rotulo' => 'CNPJ',
            'completo' => true,
            'atualizado_em' => date('c'),
            'empresas' => $empresas,
        ]);
        $this->concluirFonte($estado, 'cnpj', 'CNPJ revisado.');
    }

    private function paginaCnpj(array $cidade, ?string $cursor): ?array
    {
        $payload = json_encode([
            'query' => self::CONSULTA_CNPJ,
            'variables' => ['cityId' => $cidade['codigo'], 'after' => $cursor],
        ]);
        $corpo = '';
        $codigo = 0;
        $this->erroCnpj = '';
        $dados = null;
        $tentativa = 0;
        $limites = 0;
        while ($tentativa < 8 && $limites < 24) {
            $espera = 8;
            $curl = curl_init('https://api.dadosbrasil.net/graphql');
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'User-Agent: '.self::AGENTE],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_HEADERFUNCTION => function ($curl, string $cabecalho) use (&$espera): int {
                    if (stripos($cabecalho, 'Retry-After:') === 0) {
                        $espera = max(1, (int) trim(substr($cabecalho, 12)));
                    }

                    return strlen($cabecalho);
                },
            ]);
            $resposta = curl_exec($curl);
            $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $falha = curl_error($curl);
            curl_close($curl);
            $corpo = is_string($resposta) ? $resposta : '';
            if ($codigo === 429) {
                $limites++;
                $this->erroCnpj = 'HTTP 429';
                sleep(min(30, $espera));
                continue;
            }
            $dados = json_decode($corpo, true);
            $ligacoes = is_array($dados) ? ($dados['data']['establishments']['edges'] ?? null) : null;
            if ($codigo === 200 && is_array($ligacoes) && empty($dados['errors'])) {
                break;
            }
            $tentativa++;
            $this->erroCnpj = $codigo === 200 ? substr($corpo, 0, 240) : 'HTTP '.$codigo.' '.$falha;
            $dados = null;
            sleep($codigo === 200 ? 1 : 2);
        }

        if (!is_array($dados)) {
            return null;
        }
        $ligacoes = $dados['data']['establishments']['edges'];

        $empresas = [];
        foreach ($ligacoes as $ligacao) {
            $empresa = $this->empresaCnpj(is_array($ligacao['node'] ?? null) ? $ligacao['node'] : [], $cidade);
            if ($empresa !== null) {
                $empresas[] = $empresa;
            }
        }
        $info = $dados['data']['establishments']['pageInfo'] ?? [];

        return [
            'empresas' => $empresas,
            'proxima' => (bool) ($info['hasNextPage'] ?? false),
            'cursor' => isset($info['endCursor']) && is_string($info['endCursor']) ? $info['endCursor'] : null,
        ];
    }

    private function empresaCnpj(array $node, array $cidade): ?array
    {
        $cnpj = $this->cnpjFormatado((string) ($node['cnpj'] ?? ''));
        $razao = $this->tituloCnpj((string) ($node['company']['legalName'] ?? ''));
        $nome = $this->nomeEstabelecimento((string) ($node['tradeName'] ?? ''), $razao, $cidade['nome']);
        if ($cnpj === '' || $nome === '') {
            return null;
        }

        $endereco = is_array($node['address'] ?? null) ? $node['address'] : [];
        $bairro = $this->tituloCnpj((string) ($endereco['neighborhood'] ?? ''));
        $numero = trim((string) ($endereco['number'] ?? ''));
        if (preg_match('/^(s\/?n|0+)$/i', $numero)) {
            $numero = '';
        }
        $linha = trim($this->tituloCnpj(trim(((string) ($endereco['streetType'] ?? '')).' '.((string) ($endereco['street'] ?? '')))).($numero !== '' ? ' '.$numero : ''));
        $complemento = $this->tituloCnpj((string) ($endereco['complement'] ?? ''));
        if ($complemento !== '' && Str::ascii(Str::lower($complemento)) !== Str::ascii(Str::lower($bairro))) {
            $linha = trim($linha.' '.$complemento);
        }

        $telefones = [];
        foreach ((array) ($node['contact']['phones'] ?? []) as $telefone) {
            if (!is_string($telefone)) {
                continue;
            }
            $formatado = $this->telefoneCnpj($telefone);
            if ($formatado !== '' && !in_array($formatado, $telefones, true)) {
                $telefones[] = $formatado;
            }
            if (count($telefones) === 2) {
                break;
            }
        }

        $email = Str::lower(trim((string) ($node['contact']['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || str_contains($email, 'email@email') || str_ends_with($email, '@email.com')) {
            $email = '';
        }

        $atividade = (string) ($node['primaryActivity']['description'] ?? '');

        return [
            'nome' => $nome,
            'razao' => $razao,
            'cidade' => $cidade['nome'],
            'telefone' => implode(' / ', $telefones),
            'email' => $email,
            'endereco' => $linha,
            'bairro' => $bairro,
            'cep' => $this->cepCnpj((string) ($endereco['zipCode'] ?? '')),
            'cnpj' => $cnpj,
            'categoria' => $this->categoriaCnpj($atividade, $nome),
            'lat' => null,
            'lng' => null,
        ];
    }

    private function nomeEstabelecimento(string $fantasia, string $razao, string $cidade): string
    {
        $fantasia = $this->tituloCnpj($fantasia);
        $baseFantasia = Str::ascii(Str::lower($fantasia));
        $baseCidade = Str::ascii(Str::lower($cidade));
        $soCidade = $baseFantasia === ''
            || $baseFantasia === $baseCidade
            || (preg_match('/^'.preg_quote($baseCidade, '/').'\b/', $baseFantasia) === 1 && strlen($baseFantasia) <= strlen($baseCidade) + 6);
        if ($soCidade) {
            return $razao !== '' ? $razao : $fantasia;
        }

        return $fantasia;
    }

    private function tituloCnpj(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? '');
        if ($texto === '') {
            return '';
        }
        $texto = mb_convert_case(mb_strtolower($texto, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');

        return preg_replace_callback('/\b(Sa|Ltda|Me|Epp|Eireli|Ei|Slu)\b/u', function (array $encontrado): string {
            return mb_strtoupper($encontrado[1], 'UTF-8');
        }, $texto) ?? $texto;
    }

    private function telefoneCnpj(string $telefone): string
    {
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';
        if (str_starts_with($digitos, '55') && strlen($digitos) > 11) {
            $digitos = substr($digitos, 2);
        }
        if (strlen($digitos) === 10) {
            return '('.substr($digitos, 0, 2).') '.substr($digitos, 2, 4).'-'.substr($digitos, 6);
        }
        if (strlen($digitos) === 11) {
            return '('.substr($digitos, 0, 2).') '.substr($digitos, 2, 5).'-'.substr($digitos, 7);
        }

        return '';
    }

    private function cepCnpj(string $cep): string
    {
        $digitos = preg_replace('/\D/', '', $cep) ?? '';
        if (strlen($digitos) !== 8) {
            return '';
        }

        return substr($digitos, 0, 5).'-'.substr($digitos, 5);
    }

    private function categoriaCnpj(string $descricao, string $nome): string
    {
        $texto = Str::ascii(Str::lower($descricao.' '.$nome));
        $mapa = [
            'farmacia' => 'Farmácia',
            'drogaria' => 'Farmácia',
            'supermercado' => 'Supermercado',
            'hipermercado' => 'Supermercado',
            'padaria' => 'Padaria',
            'acougue' => 'Açougue',
            'churrascaria' => 'Restaurante',
            'restaurante' => 'Restaurante',
            'lanchonete' => 'Lanchonete',
            'cafeteria' => 'Café',
            'hotel' => 'Hotel',
            'pousada' => 'Hotel',
            'hospital' => 'Hospital',
            'clinica' => 'Clínica',
            'bancos' => 'Banco',
            'banco' => 'Banco',
            'oficina' => 'Oficina',
            'mecanica' => 'Oficina',
            'combustivel' => 'Posto',
            'mercado' => 'Mercado',
        ];
        foreach ($mapa as $palavra => $categoria) {
            if (preg_match('/\b'.preg_quote($palavra, '/').'\b/', $texto)) {
                return $categoria;
            }
        }

        return 'Empresa';
    }

    private function cnpjFormatado(string $valor): string
    {
        $digitos = preg_replace('/\D/', '', $valor) ?? '';
        if (strlen($digitos) !== 14 || preg_match('/^(\d)\1{13}$/', $digitos)) {
            return '';
        }
        for ($tamanho = 12; $tamanho <= 13; $tamanho++) {
            $soma = 0;
            $peso = $tamanho - 7;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += (int) $digitos[$i] * $peso;
                $peso--;
                if ($peso < 2) {
                    $peso = 9;
                }
            }
            $digito = $soma % 11;
            $digito = $digito < 2 ? 0 : 11 - $digito;
            if ((int) $digitos[$tamanho] !== $digito) {
                return '';
            }
        }

        return substr($digitos, 0, 2).'.'.substr($digitos, 2, 3).'.'.substr($digitos, 5, 3).'/'.substr($digitos, 8, 4).'-'.substr($digitos, 12, 2);
    }

    private function extrairNossoGuia(string $html, string $url): ?array
    {
        if ($html === '' || str_contains($html, 'Checking your Browser')) {
            return null;
        }

        $nome = '';
        $cidade = '';
        $endereco = '';
        $cep = '';
        $lat = null;
        $lng = null;
        $emailJson = '';
        if (preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $blocos)) {
            foreach ($blocos[1] as $bloco) {
                $json = json_decode(html_entity_decode($bloco, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
                if (!is_array($json) || ($json['@type'] ?? '') !== 'LocalBusiness') {
                    continue;
                }
                $nome = trim((string) ($json['name'] ?? ''));
                $enderecoJson = is_array($json['address'] ?? null) ? $json['address'] : [];
                $cidade = trim((string) ($enderecoJson['addressLocality'] ?? ''));
                $endereco = trim((string) ($enderecoJson['streetAddress'] ?? ''));
                $cep = preg_replace('/\D/', '', (string) ($enderecoJson['postalCode'] ?? '')) ?? '';
                if (isset($json['geo']['latitude'], $json['geo']['longitude'])) {
                    $lat = (float) $json['geo']['latitude'];
                    $lng = (float) $json['geo']['longitude'];
                }
                $emailJson = trim((string) ($json['email'] ?? ''));
                break;
            }
        }
        if ($nome === '') {
            return null;
        }

        $contato = '';
        if (preg_match('/class="details-contact".{0,5000}/s', $html, $trecho)) {
            $contato = $trecho[0];
        }
        $telefones = [];
        if ($contato !== '' && preg_match_all('/href="tel:([^"]+)"/i', $contato, $tels)) {
            foreach ($tels[1] as $tel) {
                $tel = trim(html_entity_decode(urldecode($tel), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $tel = preg_replace('/\s+/', ' ', $tel) ?? $tel;
                if ($tel !== '' && !in_array($tel, $telefones, true)) {
                    $telefones[] = $tel;
                }
            }
        }
        $emails = [];
        if ($emailJson !== '' && str_contains($emailJson, '@')) {
            $emails[] = $emailJson;
        }
        if (preg_match('/class="contact-item item-email".{0,600}/s', $html, $blocoEmail)) {
            if (preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $blocoEmail[0], $achs)) {
                foreach ($achs[0] as $email) {
                    $email = strtolower($email);
                    if (!in_array($email, $emails, true)) {
                        $emails[] = $email;
                    }
                }
            }
        }

        return [
            'nome' => $nome,
            'cidade' => $cidade,
            'telefone' => implode(' / ', $telefones),
            'email' => implode(' / ', $emails),
            'endereco' => $endereco,
            'cep' => strlen($cep) === 8 ? $cep : '',
            'lat' => $lat,
            'lng' => $lng,
            'url' => $url,
        ];
    }

    private function empresasGuiaPjQuarai(string $html): array
    {
        $empresas = [];
        $padrao = '/<h3 class="result-card-title">(.*?)<\/h3>.*?<strong>Tel:<\/strong>\s*(?:<!-- -->)?(.*?)<\/span>.*?<strong>E-mail:<\/strong>\s*(?:<!-- -->)?(.*?)<\/span>.*?<strong>Endereço:<\/strong>\s*(?:<!-- -->)?(.*?)<\/span>/s';
        if (!preg_match_all($padrao, $html, $achados, PREG_SET_ORDER)) {
            return $empresas;
        }
        foreach ($achados as $achado) {
            $nome = $this->nomeApresentavel(strip_tags($achado[1]));
            $telefone = $this->telefoneUtil(strip_tags($achado[2]));
            $email = $this->emailUtil(strip_tags($achado[3]));
            if ($nome === '' || ($telefone === '' && $email === '')) {
                continue;
            }
            [$endereco, $bairro, $cep] = $this->enderecoQuarai(strip_tags($achado[4]));
            $empresas[] = [
                'nome' => $nome,
                'cidade' => 'Quaraí',
                'cnpj' => $this->cnpjNoTexto($achado[0]),
                'telefone' => $telefone,
                'email' => $email,
                'endereco' => $endereco,
                'bairro' => $bairro,
                'cep' => $cep,
                'lat' => null,
                'lng' => null,
                'url' => 'https://guiapj.com.br/municipio/8809',
            ];
        }

        return $empresas;
    }

    private function empresasGuiaPjAlegrete(string $html): array
    {
        $blocos = preg_split('/<h3 class="result-card-title">/', $html) ?: [];
        array_shift($blocos);
        $lista = [];
        foreach ($blocos as $bloco) {
            if (!preg_match('/^(.*?)<\/h3>/su', $bloco, $nome)) {
                continue;
            }
            $telefone = '';
            $email = '';
            $endereco = '';
            if (preg_match('/<strong>Tel:<\/strong>\s*(?:<!-- -->)?([^<]+)/u', $bloco, $achado)) {
                $telefone = $this->telefoneUtil($achado[1]);
            }
            if (preg_match('/<strong>E-mail:<\/strong>\s*(?:<!-- -->)?([^<]+)/u', $bloco, $achado)) {
                $email = $this->emailUtil($achado[1]);
            }
            if (preg_match('/<strong>Endereço:<\/strong>\s*(?:<!-- -->)?([^<]+)/u', $bloco, $achado)) {
                $endereco = $achado[1];
            }
            if ($telefone === '' && $email === '') {
                continue;
            }
            [$rua, $bairro, $cep] = $this->enderecoAlegrete($endereco);
            $lista[] = [
                'nome' => $this->nomeApresentavel($nome[1]),
                'cidade' => 'Alegrete',
                'cnpj' => $this->cnpjNoTexto($bloco),
                'telefone' => $telefone,
                'email' => $email,
                'endereco' => $rua,
                'bairro' => $bairro,
                'cep' => $cep,
                'lat' => null,
                'lng' => null,
                'url' => 'https://guiapj.com.br/municipio/8507',
                'categoria' => '',
            ];
        }

        return $lista;
    }

    private function empresasInteligue(string $html): array
    {
        $padrao = '/<h3><a href="([^"]+)">.*?<\/a><\/h3>(.*?)data-fones="([^"]*)".*?data-endereco="([^"]*)"/su';
        if (!preg_match_all($padrao, $html, $achados, PREG_SET_ORDER)) {
            return [];
        }
        $lista = [];
        foreach ($achados as $achado) {
            $telefone = $this->telefoneUtil(html_entity_decode($achado[3], ENT_QUOTES, 'UTF-8'));
            if ($telefone === '') {
                continue;
            }
            $categoria = 'Empresa';
            if (preg_match('/<a class="chip chip-sm"[^>]*>(.*?)<\/a>/su', $achado[2], $chip)) {
                $categoria = $this->categoriaInteligue($chip[1]);
            }
            [$rua, $bairro] = $this->enderecoInteligue(html_entity_decode($achado[4], ENT_QUOTES, 'UTF-8'));
            $nome = '';
            if (preg_match('/data-nome="([^"]*)"/', $achado[0], $rotulo)) {
                $nome = html_entity_decode($rotulo[1], ENT_QUOTES, 'UTF-8');
            }
            if ($nome === '' && preg_match('/<h3><a href="[^"]+">(.*?)<\/a>/su', $achado[0], $rotulo)) {
                $nome = $rotulo[1];
            }
            $nome = $this->nomeApresentavel($nome);
            if ($nome === '') {
                continue;
            }
            $lista[] = [
                'nome' => $nome,
                'cidade' => 'Alegrete',
                'telefone' => $telefone,
                'email' => '',
                'endereco' => $rua,
                'bairro' => $bairro,
                'cep' => '',
                'lat' => null,
                'lng' => null,
                'url' => html_entity_decode($achado[1], ENT_QUOTES, 'UTF-8'),
                'categoria' => $categoria,
            ];
        }

        return $lista;
    }

    private function categoriaInteligue(string $rotulo): string
    {
        $texto = mb_strtolower($this->textoLimpo($rotulo), 'UTF-8');
        $mapa = [
            'farmac' => 'Farmácia',
            'supermercado' => 'Supermercado',
            'mercado' => 'Supermercado',
            'padaria' => 'Padaria',
            'acougue' => 'Açougue',
            'açougue' => 'Açougue',
            'restaurante' => 'Restaurante',
            'lanchonete' => 'Lanchonete',
            'café' => 'Café',
            'cafe' => 'Café',
            'bar' => 'Bar',
            'pub' => 'Bar',
            'posto' => 'Posto',
            'hotel' => 'Hotel',
            'pousada' => 'Hotel',
            'clínica' => 'Clínica',
            'clinica' => 'Clínica',
            'hospital' => 'Hospital',
            'banco' => 'Banco',
            'oficina' => 'Oficina',
            'mecân' => 'Oficina',
            'mecan' => 'Oficina',
            'veicular' => 'Oficina',
            'borracharia' => 'Oficina',
            'auto peça' => 'Oficina',
            'auto peca' => 'Oficina',
        ];
        foreach ($mapa as $trecho => $categoria) {
            if (str_contains($texto, $trecho)) {
                return $categoria;
            }
        }

        return 'Empresa';
    }

    private function enderecoQuarai(string $bruto): array
    {
        $bruto = trim(html_entity_decode($bruto, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $cep = '';
        if (preg_match('/(\d{5})-?(\d{3})\s*$/', $bruto, $encontrado)) {
            $cep = $encontrado[1].$encontrado[2];
            $bruto = trim(preg_replace('/,?\s*\d{5}-?\d{3}\s*$/', '', $bruto) ?? $bruto);
        }
        $bruto = trim(preg_replace('/,?\s*RS\s*$/i', '', $bruto) ?? $bruto);
        $bruto = trim(preg_replace('/,?\s*QUARA[IÍ]\s*$/i', '', $bruto) ?? $bruto);
        $partes = preg_split('/\s+-\s+/', $bruto, 2) ?: [];
        $rua = trim(preg_replace('/\s+/', ' ', str_replace(',', ' ', (string) ($partes[0] ?? ''))) ?? '');
        $bairro = trim((string) ($partes[1] ?? ''));
        $bairro = trim(preg_replace('/,?\s*QUARA[IÍ].*/i', '', $bairro) ?? $bairro);

        return [$rua, trim($bairro, ' ,'), $cep];
    }

    private function enderecoAlegrete(string $bruto): array
    {
        $bruto = $this->textoLimpo($bruto);
        $cep = '';
        if (preg_match('/\b(\d{5}-?\d{3})\b/', $bruto, $encontrado)) {
            $cep = preg_replace('/\D/', '', $encontrado[1]) ?? '';
        }
        $rua = $bruto;
        $bairro = '';
        if (preg_match('/^(.*?)\s-\s([^,]+),\s*ALEGRETE\b/iu', $bruto, $encontrado)) {
            $rua = trim($encontrado[1]);
            $bairro = trim($encontrado[2]);
        }
        $rua = trim(preg_replace('/\s*,\s*/', ' ', $rua) ?? $rua);
        $rua = trim(preg_replace('/\s+/', ' ', $rua) ?? $rua);

        return [$rua, $this->nomeApresentavel($bairro), $cep];
    }

    private function enderecoInteligue(string $bruto): array
    {
        $partes = array_values(array_filter(array_map('trim', explode(' - ', $this->textoLimpo($bruto))), function ($parte) {
            return $parte !== '';
        }));
        while ($partes !== [] && preg_match('/^(rs|alegrete)$/i', (string) end($partes))) {
            array_pop($partes);
        }
        $bairro = count($partes) >= 2 ? (string) array_pop($partes) : '';

        return [implode(', ', $partes), $bairro];
    }

    private function telefoneUtil(string $telefone): string
    {
        $telefone = $this->textoLimpo($telefone);
        if ($telefone === '' || stripos($telefone, 'sem telefone') !== false) {
            return '';
        }
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';
        if (strlen($digitos) < 8 || strlen($digitos) > 13 || preg_match('/^0+$/', $digitos)) {
            return '';
        }

        return $telefone;
    }

    private function emailUtil(string $email): string
    {
        $email = strtolower($this->textoLimpo($email));
        if ($email === '' || str_contains($email, 'sem e-mail') || str_contains($email, 'email protected') || str_contains($email, 'email-protection')) {
            return '';
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    private function nomeApresentavel(string $nome): string
    {
        $nome = $this->textoLimpo($nome);
        if ($nome !== '' && mb_strtoupper($nome, 'UTF-8') === $nome) {
            return mb_convert_case(mb_strtolower($nome, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return $nome;
    }

    private function textoLimpo(string $valor): string
    {
        $valor = html_entity_decode(strip_tags($valor), ENT_QUOTES, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
    }

    private function baixar(string $url, array $opcoes = []): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => (int) ($opcoes['timeout'] ?? 30),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_USERAGENT => self::AGENTE,
            CURLOPT_ENCODING => '',
        ]);
        if (!empty($opcoes['post'])) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $opcoes['post']);
        }
        if (!empty($opcoes['cookie'])) {
            curl_setopt($curl, CURLOPT_COOKIE, $opcoes['cookie']);
        }
        if (!empty($opcoes['headers'])) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, $opcoes['headers']);
        }
        $corpo = curl_exec($curl);
        $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return [$codigo, is_string($corpo) ? $corpo : ''];
    }

    private function baixarVarios(array $urls, array $opcoes = []): array
    {
        $multi = curl_multi_init();
        $canais = [];
        foreach ($urls as $url) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => (int) ($opcoes['timeout'] ?? 25),
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_USERAGENT => self::AGENTE,
                CURLOPT_ENCODING => '',
            ]);
            if (!empty($opcoes['cookie'])) {
                curl_setopt($curl, CURLOPT_COOKIE, $opcoes['cookie']);
            }
            curl_multi_add_handle($multi, $curl);
            $canais[(int) $curl] = [$curl, $url];
        }
        do {
            $status = curl_multi_exec($multi, $ativo);
            if ($ativo) {
                curl_multi_select($multi, 1.0);
            }
        } while ($ativo && $status === CURLM_OK);

        $resultado = [];
        foreach ($canais as $par) {
            [$curl, $chave] = $par;
            $corpo = curl_multi_getcontent($curl);
            $resultado[$chave] = [(int) curl_getinfo($curl, CURLINFO_HTTP_CODE), is_string($corpo) ? $corpo : ''];
            curl_multi_remove_handle($multi, $curl);
            curl_close($curl);
        }
        curl_multi_close($multi);

        return $resultado;
    }

    private function quantidadeAceitavel(int $nova, int $anterior): bool
    {
        if ($nova < 1) {
            return false;
        }

        return $anterior < 1 || $nova >= (int) floor($anterior * 0.5);
    }

    private function unicas(array $empresas): array
    {
        $vistas = [];
        $lista = [];
        foreach ($empresas as $empresa) {
            $chave = mb_strtolower(trim((string) ($empresa['nome'] ?? '')).'|'.trim((string) ($empresa['telefone'] ?? '')).'|'.trim((string) ($empresa['endereco'] ?? '')), 'UTF-8');
            if ($chave === '||' || isset($vistas[$chave])) {
                continue;
            }
            $vistas[$chave] = true;
            $lista[] = $empresa;
        }

        return $lista;
    }

    private function concluirFonte(array &$estado, string $id, string $mensagem): void
    {
        $estado['fontes'][$id]['feito'] = (int) ($estado['fontes'][$id]['total'] ?? 1);
        $estado['fontes'][$id]['percentual'] = 100;
        $estado['status'] = $mensagem;
        $estado['atual'] = $this->proximaFonte($id);
        if ($estado['atual'] !== '') {
            $estado['status'] = 'Revisando '.$estado['fontes'][$estado['atual']]['nome'];
        }
    }

    private function marcarPercentual(array &$estado, string $id, bool $fim): void
    {
        $feito = (int) ($estado['fontes'][$id]['feito'] ?? 0);
        $total = max(1, (int) ($estado['fontes'][$id]['total'] ?? 1));
        $estado['fontes'][$id]['percentual'] = $fim ? 100 : min(99, (int) floor($feito * 100 / $total));
    }

    private function proximaFonte(string $id): string
    {
        $ids = array_column(self::FONTES, 'id');
        $posicao = array_search($id, $ids, true);
        if ($posicao === false) {
            return '';
        }

        return (string) ($ids[$posicao + 1] ?? '');
    }

    private function estadoInicial(): array
    {
        $fontes = [];
        foreach (self::FONTES as $fonte) {
            $fontes[$fonte['id']] = [
                'nome' => $fonte['nome'],
                'feito' => 0,
                'total' => 1,
                'percentual' => 0,
            ];
        }
        $fontes['google']['total'] = count(self::CIDADES_GOOGLE);
        $fontes['guiapj']['total'] = 462;
        $fontes['inteligue']['total'] = 203;
        $fontes['cnpj']['total'] = 40;

        return [
            'atual' => 'google',
            'status' => 'Revisando Google',
            'fontes' => $fontes,
            'google' => ['indice' => 0],
            'nosso_guia' => ['fase' => 'sitemap', 'indice' => 0, 'total' => 0, 'falhas' => 0],
            'guiapj' => ['municipio' => 0, 'pagina' => 1, 'paginas' => 0, 'falhas' => 0],
            'inteligue' => ['pagina' => 1, 'paginas' => 0, 'assinatura' => '', 'falhas' => 0],
            'cnpj' => ['cidade' => 0, 'cursor' => null, 'paginas' => 0, 'falhas' => 0],
        ];
    }

    private function resposta(array $estado, bool $concluido, string $status): array
    {
        $fontes = [];
        foreach (self::FONTES as $fonte) {
            $item = $estado['fontes'][$fonte['id']] ?? ['percentual' => 0];
            $fontes[] = [
                'id' => $fonte['id'],
                'nome' => $fonte['nome'],
                'percentual' => (int) ($item['percentual'] ?? 0),
            ];
        }

        return [
            'success' => true,
            'concluido' => $concluido,
            'status' => $status,
            'fontes' => $fontes,
        ];
    }

    private function contarElementos(string $caminho): int
    {
        $json = $this->lerJson($caminho);

        return is_array($json['elements'] ?? null) ? count($json['elements']) : 0;
    }

    private function lerCatalogo(string $caminho): array
    {
        $json = $this->lerJson($caminho);

        return is_array($json['empresas'] ?? null) ? $json['empresas'] : [];
    }

    private function lerJson(string $caminho): array
    {
        if (!is_file($caminho)) {
            return [];
        }
        $json = json_decode((string) file_get_contents($caminho), true);

        return is_array($json) ? $json : [];
    }

    private function lerJsonl(string $caminho): array
    {
        if (!is_file($caminho)) {
            return [];
        }
        $lista = [];
        $arquivo = fopen($caminho, 'rb');
        if ($arquivo === false) {
            return [];
        }
        while (($linha = fgets($arquivo)) !== false) {
            $item = json_decode($linha, true);
            if (is_array($item)) {
                $lista[] = $item;
            }
        }
        fclose($arquivo);

        return $lista;
    }

    private function acrescentarJsonl(string $caminho, array $empresas): void
    {
        if ($empresas === []) {
            return;
        }
        $linhas = '';
        foreach ($empresas as $empresa) {
            $linhas .= json_encode($empresa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
        }
        file_put_contents($caminho, $linhas, FILE_APPEND);
    }

    private function gravarJson(string $caminho, array $dados): void
    {
        $temporario = $caminho.'.tmp';
        file_put_contents($temporario, json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if (is_file($caminho)) {
            unlink($caminho);
        }
        rename($temporario, $caminho);
    }

    private function lerEstado(): array
    {
        $estado = $this->lerJson($this->caminhoEstado());

        return $estado === [] ? $this->estadoInicial() : $estado;
    }

    private function gravarEstado(array $estado): void
    {
        $this->gravarJson($this->caminhoEstado(), $estado);
    }

    private function caminhoEstado(): string
    {
        return $this->pasta().'/estado.json';
    }

    public function preencherCnpjGuiaPj(): void
    {
        set_time_limit(0);
        $cidades = [
            ['base' => 'https://guiapj.com.br/municipio/8507', 'arquivo' => 'gps-alegrete-guiapj.json', 'tipo' => 'alegrete', 'conhecidas' => 335],
            ['base' => 'https://guiapj.com.br/municipio/8809', 'arquivo' => 'gps-quarai-contatos.json', 'tipo' => 'quarai', 'conhecidas' => 127],
        ];
        foreach ($cidades as $cidade) {
            $caminho = storage_path('app/'.$cidade['arquivo']);
            $json = $this->lerJson($caminho);
            $empresas = is_array($json['empresas'] ?? null) ? $json['empresas'] : [];
            $indice = [];
            foreach ($empresas as $posicao => $empresa) {
                unset($empresas[$posicao]['cnpj']);
                $indice[$this->chaveEmpresa($empresa)] = $posicao;
            }
            $pagina = 1;
            $falhas = 0;
            $fim = false;
            while (!$fim && $pagina <= ((int) $cidade['conhecidas'] + 12)) {
                $lote = [];
                for ($i = 0; $i < 6; $i++) {
                    $numero = $pagina + $i;
                    $lote[] = $numero <= 1 ? $cidade['base'] : $cidade['base'].'/page/'.$numero;
                }
                $baixados = $this->baixarVarios($lote, ['timeout' => 25]);
                foreach ($lote as $ordem => $url) {
                    $numero = $pagina + $ordem;
                    [$codigo, $html] = $baixados[$url] ?? [0, ''];
                    $semCartoes = $codigo === 200 && !str_contains($html, 'result-card-title');
                    if ($codigo === 404 || ($semCartoes && $numero > (int) $cidade['conhecidas'])) {
                        $fim = true;
                        break;
                    }
                    if ($codigo !== 200 || $semCartoes) {
                        $falhas++;
                        if ($falhas >= 3) {
                            $fim = true;
                            break;
                        }
                        continue;
                    }
                    $falhas = 0;
                    $extraidas = $cidade['tipo'] === 'quarai'
                        ? $this->empresasGuiaPjQuarai($html)
                        : $this->empresasGuiaPjAlegrete($html);
                    foreach ($extraidas as $empresa) {
                        $cnpj = (string) ($empresa['cnpj'] ?? '');
                        if ($cnpj === '') {
                            continue;
                        }
                        $chave = $this->chaveEmpresa($empresa);
                        if (!isset($indice[$chave])) {
                            continue;
                        }
                        $empresas[$indice[$chave]]['cnpj'] = $cnpj;
                    }
                }
                $json['empresas'] = array_values($empresas);
                $this->gravarJson($caminho, $json);
                if (PHP_SAPI === 'cli') {
                    $comCnpj = 0;
                    foreach ($empresas as $empresa) {
                        if (($empresa['cnpj'] ?? '') !== '') {
                            $comCnpj++;
                        }
                    }
                    echo $cidade['arquivo'].' pagina='.$pagina.' cnpj='.$comCnpj.PHP_EOL;
                }
                $pagina += 6;
            }
        }
    }

    private function chaveEmpresa(array $empresa): string
    {
        return mb_strtolower(trim((string) ($empresa['nome'] ?? '')).'|'.trim((string) ($empresa['telefone'] ?? '')).'|'.trim((string) ($empresa['endereco'] ?? '')), 'UTF-8');
    }

    private function cnpjNoTexto(string $texto): string
    {
        if (!preg_match('/\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}/', $texto, $encontrado)) {
            return '';
        }
        $digitos = preg_replace('/\D/', '', $encontrado[0]) ?? '';
        if (strlen($digitos) !== 14 || preg_match('/^(\d)\1{13}$/', $digitos)) {
            return '';
        }
        for ($tamanho = 12; $tamanho <= 13; $tamanho++) {
            $soma = 0;
            $peso = $tamanho - 7;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += (int) $digitos[$i] * $peso;
                $peso--;
                if ($peso < 2) {
                    $peso = 9;
                }
            }
            $digito = ($soma % 11) < 2 ? 0 : 11 - ($soma % 11);
            if ((int) $digitos[$tamanho] !== $digito) {
                return '';
            }
        }

        return $encontrado[0];
    }

    private function pasta(): string
    {
        return storage_path('app/gps-atualizacao');
    }

    private function garantirPasta(): void
    {
        if (!is_dir($this->pasta())) {
            mkdir($this->pasta(), 0777, true);
        }
    }

    private function limparPasta(): void
    {
        $pasta = $this->pasta();
        if (!is_dir($pasta)) {
            return;
        }
        foreach (scandir($pasta) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $caminho = $pasta.DIRECTORY_SEPARATOR.$item;
            if (is_file($caminho)) {
                unlink($caminho);
            }
        }
    }
}
