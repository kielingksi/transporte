<?php

namespace App\Modules\Transporte\Services;

use App\Modules\Transporte\Models\TransportadoraManifestoHistorico;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CadastroCnpjNacionalService
{
    private const FONTE = 'https://minhareceita.org/';

    /**
     * Municípios que aparecem como destino nos manifestos.
     * Códigos IBGE usados na base aberta da Receita Federal.
     *
     * @var array<string, array{ibge: string, nome: string}>
     */
    private const MUNICIPIOS = [
        'alegrete' => ['ibge' => '4300406', 'nome' => 'Alegrete'],
        'quarai' => ['ibge' => '4315305', 'nome' => 'Quaraí'],
        'manoel_viana' => ['ibge' => '4311759', 'nome' => 'Manoel Viana'],
    ];

    /**
     * @var array<string, list<array<string, mixed>>>|null
     */
    private static ?array $porCidade = null;

    /**
     * @var array<string, array<string, array<int, true>>>|null
     */
    private static ?array $baldes = null;

    /**
     * @var array<string, array<string, array<int, true>>>|null
     */
    private static ?array $porRaiz = null;

    /**
     * @var array<string, array<string, mixed>|null>
     */
    private static array $cacheConsulta = [];

    /**
     * @param  callable(string): void|null  $progresso
     * @return array{municipios: list<string>, empresas: int, paginas: int}
     */
    public function sincronizar(?callable $progresso = null): array
    {
        $paginas = 0;
        foreach (self::MUNICIPIOS as $municipio) {
            $cursor = null;
            $vistos = [];
            $pagina = 0;
            do {
                $pagina++;
                if ($pagina > 80) {
                    break;
                }
                $params = [
                    'municipio' => $municipio['ibge'],
                    'limit' => 1024,
                ];
                if ($cursor !== null && $cursor !== '') {
                    $params['cursor'] = $cursor;
                }
                $resposta = Http::timeout(120)
                    ->retry(3, 1500)
                    ->withHeaders([
                        'User-Agent' => 'GestaoEmpresa/1.0',
                        'Accept' => 'application/json',
                    ])
                    ->get(self::FONTE, $params);
                $resposta->throw();
                $json = $resposta->json();
                $dados = is_array($json['data'] ?? null) ? $json['data'] : [];
                if ($pagina === 1 && $dados !== []) {
                    $nomeRetornado = Str::ascii(Str::upper((string) ($dados[0]['municipio'] ?? '')));
                    $esperado = Str::ascii(Str::upper($municipio['nome']));
                    if ($nomeRetornado === '' || !str_contains($nomeRetornado, $esperado)) {
                        throw new \RuntimeException('A base nacional devolveu '.$nomeRetornado.' ao consultar '.$municipio['nome'].'.');
                    }
                }
                $this->gravarPagina($dados);
                $paginas++;
                $cursor = isset($json['cursor']) ? (string) $json['cursor'] : '';
                if ($progresso !== null) {
                    $progresso($municipio['nome'].': página '.$pagina.' com '.count($dados).' empresas');
                }
                if ($cursor === '' || isset($vistos[$cursor])) {
                    break;
                }
                $vistos[$cursor] = true;
            } while ($dados !== []);
        }

        self::$porCidade = null;
        self::$baldes = null;
        self::$porRaiz = null;
        self::$cacheConsulta = [];

        return [
            'municipios' => array_column(self::MUNICIPIOS, 'nome'),
            'empresas' => $this->totalEmpresas(),
            'paginas' => $paginas,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resumo(): array
    {
        if (!$this->disponivel()) {
            return [
                'fonte' => 'Receita Federal (CNPJ)',
                'municipios' => array_column(self::MUNICIPIOS, 'nome'),
                'empresas' => 0,
            ];
        }

        return [
            'fonte' => 'Receita Federal (CNPJ)',
            'municipios' => array_column(self::MUNICIPIOS, 'nome'),
            'empresas' => $this->totalEmpresas(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function localizarPorNome(string $nome, string $cidade = ''): ?array
    {
        $this->garantirIndice();
        $ibgeCache = $this->ibgeDaCidade($cidade) ?? '*';
        $chaveCache = $ibgeCache.'|'.$this->normalizar($nome);
        if (array_key_exists($chaveCache, self::$cacheConsulta)) {
            return self::$cacheConsulta[$chaveCache];
        }

        $ibge = $this->ibgeDaCidade($cidade);
        $cidades = $ibge !== null ? [$ibge] : array_keys(self::$porCidade ?? []);
        $raiz = $this->raizCnpj($nome);
        if ($raiz !== null) {
            $porRaiz = [];
            foreach ($cidades as $codigo) {
                foreach (array_keys(self::$porRaiz[$codigo][$raiz] ?? []) as $posicao) {
                    if (isset(self::$porCidade[$codigo][$posicao])) {
                        $item = self::$porCidade[$codigo][$posicao];
                        $porRaiz[$item['cnpj']] = $item;
                    }
                }
            }
            if ($porRaiz !== []) {
                return $this->resolverLista(array_values($porRaiz), $chaveCache, 0);
            }
        }

        $consulta = $this->prepararConsulta($nome);
        if ($consulta === null) {
            self::$cacheConsulta[$chaveCache] = null;

            return null;
        }

        $encontrados = [];
        foreach ($cidades as $codigo) {
            foreach ($this->candidatos($codigo, $consulta['balde']) as $item) {
                $score = max(
                    $this->pontuar($consulta['tokens'], $item['tokens_razao']),
                    $this->pontuar($consulta['tokens'], $item['tokens_fantasia'])
                );
                if ($score <= 0) {
                    continue;
                }
                $encontrados[$item['cnpj']] = $item + ['score' => $score];
            }
        }

        return $this->resolverLista(array_values($encontrados), $chaveCache, count($consulta['tokens']));
    }

    /**
     * @param  list<array<string, mixed>>  $lista
     * @return array<string, mixed>|null
     */
    private function resolverLista(array $lista, string $chaveCache, int $quantidadeTokens): ?array
    {
        if ($lista === []) {
            self::$cacheConsulta[$chaveCache] = null;

            return null;
        }

        $ativos = array_values(array_filter($lista, function (array $item) {
            return $item['situacao'] === 'ATIVA';
        }));
        $lista = $ativos !== [] ? $ativos : $lista;
        $grupos = [];
        foreach ($lista as $item) {
            $grupos[$this->normalizar($item['razao_social'])][] = $item;
        }
        if (count($grupos) > 1) {
            $melhorGrupo = null;
            $melhorScore = 0;
            $segundoScore = 0;
            foreach ($grupos as $grupo) {
                $score = 0;
                foreach ($grupo as $item) {
                    $score = max($score, (int) ($item['score'] ?? 0));
                }
                if ($score > $melhorScore) {
                    $segundoScore = $melhorScore;
                    $melhorScore = $score;
                    $melhorGrupo = $grupo;
                } elseif ($score > $segundoScore) {
                    $segundoScore = $score;
                }
            }
            $margem = $quantidadeTokens <= 1 ? 40 : 25;
            if ($melhorGrupo === null || ($melhorScore - $segundoScore) < $margem) {
                self::$cacheConsulta[$chaveCache] = null;

                return null;
            }
            $lista = $melhorGrupo;
        } else {
            $lista = array_values($grupos)[0];
        }

        $compativel = $this->enderecoCompativel($lista);
        $escolhido = $compativel ?? $lista[0];
        if ($compativel === null) {
            usort($lista, function (array $a, array $b) {
                return $this->temContato($b) <=> $this->temContato($a);
            });
            $escolhido = $lista[0];
            $escolhido['endereco'] = '';
            $escolhido['bairro'] = '';
        }

        self::$cacheConsulta[$chaveCache] = $this->apresentar($escolhido);

        return self::$cacheConsulta[$chaveCache];
    }

    /**
     * @param  list<array<string, mixed>>  $lista
     * @return array<string, mixed>|null
     */
    private function enderecoCompativel(array $lista): ?array
    {
        if (count($lista) === 1) {
            return $lista[0];
        }
        $comEndereco = array_values(array_filter($lista, function (array $item) {
            return trim((string) $item['endereco']) !== '';
        }));
        if (count($comEndereco) <= 1) {
            return $comEndereco[0] ?? $lista[0];
        }
        $base = null;
        foreach ($comEndereco as $item) {
            $norma = $this->normalizar((string) $item['endereco']);
            if ($base === null || strlen($norma) < strlen($base)) {
                $base = $norma;
            }
        }
        if ($base === null || strlen($base) < 12) {
            return null;
        }
        foreach ($comEndereco as $item) {
            $norma = $this->normalizar((string) $item['endereco']);
            if (!str_contains($norma, $base) && !str_contains($base, $norma)) {
                return null;
            }
        }
        usort($comEndereco, function (array $a, array $b) {
            return strlen((string) $b['endereco']) <=> strlen((string) $a['endereco']);
        });

        return $comEndereco[0];
    }

    private function raizCnpj(string $nome): ?string
    {
        if (!preg_match('/^(\d{2})\.?(\d{3})\.?(\d{3})\b/', trim($nome), $encontrado)) {
            return null;
        }

        return $encontrado[1].$encontrado[2].$encontrado[3];
    }

    /**
     * @return array{destinatarios: array<string, int>, remetentes: array<string, int>, faltantes: list<string>}
     */
    public function diagnosticarManifestos(): array
    {
        $destinatarios = ['total' => 0, 'identificados' => 0];
        $remetentes = ['total' => 0, 'identificados' => 0];
        $faltantes = [];
        $vistosDestino = [];
        $vistosRemetente = [];

        foreach (TransportadoraManifestoHistorico::query()->get(['destinatario', 'destino', 'remetente']) as $item) {
            $destino = trim((string) ($item->destino ?? ''));
            $destinatario = trim((string) ($item->destinatario ?? ''));
            $chaveDestino = $this->normalizar($destino.' '.$destinatario);
            if ($destinatario !== '' && !isset($vistosDestino[$chaveDestino])) {
                $vistosDestino[$chaveDestino] = true;
                $destinatarios['total']++;
                $cadastro = $this->localizarPorNome($destinatario, $destino);
                if ($cadastro !== null) {
                    $destinatarios['identificados']++;
                } else {
                    $faltantes[] = ($destino !== '' ? $destino : 'Sem destino').' | '.$destinatario;
                }
            }

            $remetente = trim((string) ($item->remetente ?? ''));
            $chaveRemetente = $this->normalizar($remetente);
            if ($remetente !== '' && !isset($vistosRemetente[$chaveRemetente])) {
                $vistosRemetente[$chaveRemetente] = true;
                $remetentes['total']++;
                if ($this->localizarPorNome($remetente, $destino) !== null) {
                    $remetentes['identificados']++;
                }
            }
        }

        return [
            'destinatarios' => $destinatarios,
            'remetentes' => $remetentes,
            'faltantes' => $faltantes,
        ];
    }

    public function disponivel(): bool
    {
        return Schema::hasTable('cadastro_cnpj_nacional');
    }

    /**
     * @param  list<array<string, mixed>>  $dados
     */
    private function gravarPagina(array $dados): void
    {
        $agora = now();
        $lote = [];
        foreach ($dados as $empresa) {
            if (!is_array($empresa)) {
                continue;
            }
            $cnpj = preg_replace('/\D/', '', (string) ($empresa['cnpj'] ?? '')) ?? '';
            if (strlen($cnpj) !== 14) {
                continue;
            }
            $lote[] = [
                'cnpj' => $cnpj,
                'razao_social' => $this->cortar((string) ($empresa['razao_social'] ?? ''), 255),
                'nome_fantasia' => $this->nulo($this->cortar((string) ($empresa['nome_fantasia'] ?? ''), 255)),
                'situacao' => $this->nulo($this->cortar((string) ($empresa['descricao_situacao_cadastral'] ?? ''), 30)),
                'endereco' => $this->nulo($this->montarEndereco($empresa)),
                'bairro' => $this->nulo($this->textoApresentavel((string) ($empresa['bairro'] ?? ''))),
                'cep' => $this->formatarCep((string) ($empresa['cep'] ?? '')),
                'municipio' => $this->nulo($this->textoApresentavel((string) ($empresa['municipio'] ?? ''))),
                'uf' => $this->nulo($this->cortar(Str::upper((string) ($empresa['uf'] ?? '')), 2)),
                'telefone' => $this->formatarTelefone((string) ($empresa['ddd_telefone_1'] ?? '')),
                'telefone_2' => $this->formatarTelefone((string) ($empresa['ddd_telefone_2'] ?? '')),
                'email' => $this->nulo(Str::lower(trim((string) ($empresa['email'] ?? '')))),
                'ibge' => $this->cortar(preg_replace('/\D/', '', (string) ($empresa['codigo_municipio_ibge'] ?? '')) ?? '', 7),
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }
        foreach (array_chunk($lote, 400) as $parte) {
            DB::table('cadastro_cnpj_nacional')->upsert($parte, ['cnpj'], [
                'razao_social',
                'nome_fantasia',
                'situacao',
                'endereco',
                'bairro',
                'cep',
                'municipio',
                'uf',
                'telefone',
                'telefone_2',
                'email',
                'ibge',
                'updated_at',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $empresa
     */
    private function montarEndereco(array $empresa): string
    {
        $logradouro = trim((string) ($empresa['descricao_tipo_de_logradouro'] ?? '').' '.(string) ($empresa['logradouro'] ?? ''));
        $numero = trim((string) ($empresa['numero'] ?? ''));
        $complemento = trim((string) ($empresa['complemento'] ?? ''));
        $texto = $logradouro;
        if ($numero !== '' && $numero !== 'S/N' && $numero !== 'SN') {
            $texto .= ($texto !== '' ? ', ' : '').$numero;
        }
        if ($complemento !== '') {
            $texto .= ($texto !== '' ? ', ' : '').$complemento;
        }

        return $this->cortar($this->textoApresentavel($texto), 255);
    }

    private function garantirIndice(): void
    {
        if (self::$porCidade !== null || !$this->disponivel()) {
            self::$porCidade ??= [];
            self::$baldes ??= [];
            self::$porRaiz ??= [];

            return;
        }

        self::$porCidade = [];
        self::$baldes = [];
        self::$porRaiz = [];
        DB::table('cadastro_cnpj_nacional')
            ->select(['cnpj', 'razao_social', 'nome_fantasia', 'situacao', 'endereco', 'bairro', 'cep', 'municipio', 'uf', 'telefone', 'telefone_2', 'email', 'ibge'])
            ->orderBy('cnpj')
            ->chunk(1000, function ($linhas) {
                foreach ($linhas as $linha) {
                    $ibge = (string) $linha->ibge;
                    if ($ibge === '') {
                        continue;
                    }
                    $posicao = count(self::$porCidade[$ibge] ?? []);
                    $item = [
                        'cnpj' => (string) $linha->cnpj,
                        'razao_social' => (string) $linha->razao_social,
                        'nome_fantasia' => (string) ($linha->nome_fantasia ?? ''),
                        'situacao' => (string) ($linha->situacao ?? ''),
                        'endereco' => (string) ($linha->endereco ?? ''),
                        'bairro' => (string) ($linha->bairro ?? ''),
                        'cep' => (string) ($linha->cep ?? ''),
                        'municipio' => (string) ($linha->municipio ?? ''),
                        'uf' => (string) ($linha->uf ?? ''),
                        'telefone' => (string) ($linha->telefone ?? ''),
                        'telefone_2' => (string) ($linha->telefone_2 ?? ''),
                        'email' => (string) ($linha->email ?? ''),
                        'ibge' => $ibge,
                        'tokens_razao' => $this->tokens((string) $linha->razao_social),
                        'tokens_fantasia' => $this->tokens((string) ($linha->nome_fantasia ?? '')),
                    ];
                    self::$porCidade[$ibge][] = $item;
                    self::$porRaiz[$ibge][substr((string) $linha->cnpj, 0, 8)][$posicao] = true;
                    foreach ([$item['tokens_razao'], $item['tokens_fantasia']] as $tokens) {
                        foreach ($tokens as $token) {
                            if (strlen($token) < 4) {
                                continue;
                            }
                            self::$baldes[$ibge][substr($token, 0, 4)][$posicao] = true;
                        }
                    }
                }
            });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function candidatos(string $ibge, string $balde): array
    {
        if ($balde === '') {
            return self::$porCidade[$ibge] ?? [];
        }
        $lista = [];
        foreach (array_keys(self::$baldes[$ibge][$balde] ?? []) as $posicao) {
            if (isset(self::$porCidade[$ibge][$posicao])) {
                $lista[] = self::$porCidade[$ibge][$posicao];
            }
        }

        return $lista;
    }

    /**
     * @return array{tokens: list<string>, balde: string}|null
     */
    private function prepararConsulta(string $nome): ?array
    {
        $nome = preg_replace('/^\d{3,}\s*-\s*/', '', trim($nome)) ?? trim($nome);
        $nome = preg_replace('/\([^)]*$/', '', $nome) ?? $nome;
        $nome = preg_replace('/\bpref(?:eitura)?\s+mun(?:icipal|icipio)?\b/i', 'municipio', $nome) ?? $nome;
        $tokens = $this->tokens($nome);
        $significativos = array_values(array_filter($tokens, function (string $token) {
            return strlen($token) >= 2;
        }));
        $texto = trim(implode(' ', $significativos));
        if (strlen($texto) < 8 || $significativos === [] || strlen($significativos[0]) < 3) {
            return null;
        }
        $primeiro = $significativos[0];

        return [
            'tokens' => $significativos,
            'balde' => strlen($primeiro) >= 4 ? substr($primeiro, 0, 4) : '',
        ];
    }

    /**
     * @param  list<string>  $consulta
     * @param  list<string>  $alvo
     */
    private function pontuar(array $consulta, array $alvo): int
    {
        if ($consulta === [] || $alvo === []) {
            return 0;
        }
        $limite = strlen($consulta[0]) >= 6 ? count($alvo) : 1;
        $melhor = 0;
        for ($inicio = 0; $inicio < $limite; $inicio++) {
            $score = $this->pontuarDesde($consulta, $alvo, $inicio);
            if ($score > $melhor) {
                $melhor = $score;
            }
        }

        return $melhor;
    }

    /**
     * @param  list<string>  $consulta
     * @param  list<string>  $alvo
     */
    private function pontuarDesde(array $consulta, array $alvo, int $inicio): int
    {
        $i = $inicio;
        $cobertura = 0;
        $casados = 0;
        $ultimo = count($consulta) - 1;
        foreach ($consulta as $posicao => $token) {
            $achou = false;
            $pulos = 0;
            while ($i < count($alvo)) {
                $atual = $alvo[$i];
                $i++;
                if ($this->stopword($atual)) {
                    continue;
                }
                if ($this->tokenCompativel($token, $atual, $posicao === $ultimo)) {
                    $casados++;
                    $cobertura += min(strlen($token), strlen($atual));
                    $achou = true;
                    break;
                }
                if ($posicao === 0 || $pulos >= 2) {
                    break;
                }
                $pulos++;
            }
            if (!$achou) {
                return 0;
            }
        }
        if ($casados === 0 || $cobertura < 8) {
            return 0;
        }
        $extras = max(0, count($alvo) - $inicio - $casados);
        $score = ($cobertura * 10) - ($extras * 4) - ($inicio * 8);

        return $score > 0 ? $score : 0;
    }

    private function tokenCompativel(string $consulta, string $alvo, bool $ultimo): bool
    {
        if ($consulta === $alvo || str_starts_with($alvo, $consulta)) {
            if (strlen($consulta) >= 3) {
                return true;
            }

            return $ultimo || in_array($consulta, ['lt', 'sa', 'me', 'ei', 'ci'], true);
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function tokens(string $texto): array
    {
        $texto = preg_replace('/(?<=\d)[.\-\/](?=\d)/', '', $texto) ?? $texto;
        $texto = Str::ascii(Str::lower($texto));
        $texto = preg_replace('/\bs\s*[\.\/]?\s*a\b/', ' sa ', $texto) ?? $texto;
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto) ?? '';
        $partes = preg_split('/\s+/', trim($texto)) ?: [];

        return array_values(array_filter($partes, function (string $token) {
            return strlen($token) >= 2 && !$this->stopword($token);
        }));
    }

    private function stopword(string $token): bool
    {
        return in_array($token, ['e', 'de', 'da', 'do', 'das', 'dos', 'em'], true);
    }

    private function ibgeDaCidade(string $cidade): ?string
    {
        $chave = Str::ascii(Str::lower($cidade));
        foreach (self::MUNICIPIOS as $id => $municipio) {
            if ($chave === $id || str_contains($chave, str_replace('_', ' ', $id)) || str_contains($chave, Str::ascii(Str::lower($municipio['nome'])))) {
                return $municipio['ibge'];
            }
        }
        if (str_contains($chave, 'manoel')) {
            return self::MUNICIPIOS['manoel_viana']['ibge'];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function temContato(array $item): int
    {
        return ($item['telefone'] !== '' || $item['telefone_2'] !== '' || $item['email'] !== '') ? 1 : 0;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function apresentar(array $item): array
    {
        $telefones = array_values(array_filter([$item['telefone'], $item['telefone_2']]));

        return [
            'cnpj' => $this->formatarCnpj((string) $item['cnpj']),
            'razao_social' => $this->textoApresentavel((string) $item['razao_social']),
            'nome_fantasia' => $this->textoApresentavel((string) $item['nome_fantasia']),
            'situacao' => (string) $item['situacao'],
            'endereco' => (string) $item['endereco'],
            'bairro' => (string) $item['bairro'],
            'cep' => (string) $item['cep'],
            'municipio' => (string) $item['municipio'],
            'uf' => (string) $item['uf'],
            'telefone' => implode(' · ', $telefones),
            'email' => (string) $item['email'],
        ];
    }

    private function formatarCnpj(string $cnpj): string
    {
        if (strlen($cnpj) !== 14) {
            return $cnpj;
        }

        return substr($cnpj, 0, 2).'.'.substr($cnpj, 2, 3).'.'.substr($cnpj, 5, 3).'/'.substr($cnpj, 8, 4).'-'.substr($cnpj, 12, 2);
    }

    private function formatarCep(string $cep): ?string
    {
        $digitos = preg_replace('/\D/', '', $cep) ?? '';
        if (strlen($digitos) !== 8) {
            return null;
        }

        return substr($digitos, 0, 5).'-'.substr($digitos, 5);
    }

    private function formatarTelefone(string $telefone): ?string
    {
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';
        if (strlen($digitos) === 10) {
            return '('.substr($digitos, 0, 2).') '.substr($digitos, 2, 4).'-'.substr($digitos, 6);
        }
        if (strlen($digitos) === 11) {
            return '('.substr($digitos, 0, 2).') '.substr($digitos, 2, 5).'-'.substr($digitos, 7);
        }

        return null;
    }

    private function textoApresentavel(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
        if ($texto === '') {
            return '';
        }
        if (mb_strtoupper($texto, 'UTF-8') === $texto || mb_strtolower($texto, 'UTF-8') === $texto) {
            $texto = mb_convert_case(mb_strtolower($texto, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return str_replace(['S.a.', 'S/a'], ['S.A.', 'S/A'], $texto);
    }

    private function normalizar(string $texto): string
    {
        $texto = Str::ascii(Str::lower($texto));
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto) ?? '';

        return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    }

    private function cortar(string $texto, int $tamanho): string
    {
        $texto = trim($texto);
        if (mb_strlen($texto) <= $tamanho) {
            return $texto;
        }

        return mb_substr($texto, 0, $tamanho);
    }

    private function nulo(string $texto): ?string
    {
        $texto = trim($texto);

        return $texto === '' ? null : $texto;
    }

    private function totalEmpresas(): int
    {
        if (!$this->disponivel()) {
            return 0;
        }

        return (int) DB::table('cadastro_cnpj_nacional')->count();
    }
};
