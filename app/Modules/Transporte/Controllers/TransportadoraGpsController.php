<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Models\TransportadoraGpsContato;
use App\Modules\Transporte\Services\GpsAtualizacaoFontes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TransportadoraGpsController extends Controller
{
    private array $guiasCruzados = [];

    private array $cnpjsCruzados = [];

    private array $guiasPorCnpj = [];

    private array $guiasPorNome = [];

    private ?array $empresasProntas = null;

    private const CIDADES = [
        'alegrete' => ['nome' => 'Alegrete', 'lat' => -29.7831, 'lng' => -55.7919, 'ibge' => '4300406'],
        'quarai' => ['nome' => 'Quaraí', 'lat' => -30.3875, 'lng' => -56.4514, 'ibge' => '4315305'],
        'manoel_viana' => ['nome' => 'Manoel Viana', 'lat' => -29.5892, 'lng' => -55.4844, 'ibge' => '4311759'],
    ];

    private const LIMITE_PESQUISA = 200;

    private const COMERCIOS = [
        'restaurant', 'cafe', 'fast_food', 'bar', 'pub', 'biergarten', 'food_court', 'ice_cream',
        'bank', 'pharmacy', 'fuel', 'clinic', 'doctors', 'dentist', 'veterinary', 'hospital',
        'car_repair', 'car_rental', 'car_wash', 'love_hotel', 'motel', 'marketplace',
        'bureau_de_change', 'money_transfer', 'internet_cafe', 'nightclub', 'cinema', 'theatre',
        'events_venue', 'driving_school', 'language_school', 'music_school', 'post_office',
        'gym', 'fitness_centre', 'sports_centre', 'childcare', 'bicycle_rental',
    ];

    private const FONTES = [
        'Google',
        'Nosso Guia',
        'GuiaPJ',
        'Inteligue',
        'CNPJ',
    ];

    private const HOSPEDAGEM = [
        'hotel', 'guest_house', 'motel', 'hostel', 'chalet', 'apartment', 'camp_site', 'caravan_site',
    ];

    public function listar(): JsonResponse
    {
        $catalogo = $this->catalogo();

        return response()->json([
            'success' => true,
            'cidades' => $this->cidades(),
            'bairros' => $catalogo['bairros'],
            'empresas' => $this->empresas($catalogo),
        ]);
    }

    public function salvar(Request $request): JsonResponse
    {
        if (!Schema::hasTable('transportadora_gps_contatos')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de contatos do GPS ainda não existe.',
            ], 422);
        }

        $cidadeId = (string) $request->input('cidade_id', '');
        $nome = trim((string) $request->input('nome', ''));
        if (!isset(self::CIDADES[$cidadeId]) || $nome === '') {
            return response()->json([
                'success' => false,
                'message' => 'Informe a cidade e o nome da empresa.',
            ], 422);
        }

        $item = TransportadoraGpsContato::query()->firstOrNew([
            'cidade_id' => $cidadeId,
            'nome' => Str::limit($nome, 255, ''),
        ]);
        $item->bairro = $this->texto($request->input('bairro'), 120);
        $item->nome_contato = $this->texto($request->input('nome_contato'), 255);
        $item->telefone = $this->texto($request->input('telefone'), 40);
        $item->email = $this->texto($request->input('email'), 255);
        $item->endereco = $this->texto($request->input('endereco'), 255);
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Contato salvo.',
            'empresa' => $this->montarEmpresa($cidadeId, $item->nome, $item, 'cadastro'),
        ]);
    }

    public function totais(): JsonResponse
    {
        $contagem = array_fill_keys(array_keys(self::CIDADES), 0);
        $porFonte = array_fill_keys(self::FONTES, 0);
        foreach ($this->empresas() as $empresa) {
            $cidadeId = (string) ($empresa['cidade_id'] ?? '');
            if (isset($contagem[$cidadeId])) {
                $contagem[$cidadeId]++;
            }
            foreach ($this->partesFonte($empresa) as $fonte) {
                if (isset($porFonte[$fonte])) {
                    $porFonte[$fonte]++;
                }
            }
        }
        $nacional = $this->totaisCadastroNacional();
        foreach ($nacional as $cidadeId => $quantidade) {
            if (isset($contagem[$cidadeId])) {
                $contagem[$cidadeId] += $quantidade;
            }
        }
        $porFonte['CNPJ'] = max($porFonte['CNPJ'], array_sum($nacional));

        $cidades = [];
        foreach (self::CIDADES as $id => $cidade) {
            $cidades[] = [
                'id' => $id,
                'nome' => $cidade['nome'],
                'total' => $contagem[$id],
            ];
        }
        $fontes = [];
        foreach (self::FONTES as $fonte) {
            $fontes[] = [
                'id' => $fonte,
                'nome' => $fonte,
                'total' => $porFonte[$fonte],
            ];
        }

        return response()->json([
            'success' => true,
            'cidades' => $cidades,
            'fontes' => $fontes,
            'total' => array_sum($contagem),
        ]);
    }

    /**
     * @return list<array{cidade: string, registros: int}>
     */
    public function totaisGooglePorCidade(): array
    {
        $contagem = array_fill_keys(array_keys(self::CIDADES), 0);
        foreach ($this->catalogo()['empresas'] as $empresa) {
            $cidadeId = (string) ($empresa['cidade_id'] ?? '');
            if (isset($contagem[$cidadeId])) {
                $contagem[$cidadeId]++;
            }
        }

        $linhas = [];
        foreach (self::CIDADES as $id => $cidade) {
            $linhas[] = [
                'cidade' => $cidade['nome'],
                'registros' => $contagem[$id],
            ];
        }

        return $linhas;
    }

    /**
     * @return list<array{cidade: string, registros: int}>
     */
    public function totaisNossoGuiaPorCidade(): array
    {
        return $this->totaisPorArquivosGuia([
            ['caminho' => storage_path('app/gps-guia-contatos.json'), 'fonte' => 'Nosso Guia'],
        ]);
    }

    /**
     * @return list<array{cidade: string, registros: int}>
     */
    public function totaisGuiaPjPorCidade(): array
    {
        return $this->totaisPorArquivosGuia([
            ['caminho' => storage_path('app/gps-quarai-contatos.json'), 'fonte' => 'GuiaPJ'],
            ['caminho' => storage_path('app/gps-alegrete-guiapj.json'), 'fonte' => 'GuiaPJ'],
        ]);
    }

    /**
     * @return list<array{cidade: string, registros: int}>
     */
    public function totaisInteliguePorCidade(): array
    {
        return $this->totaisPorArquivosGuia([
            ['caminho' => storage_path('app/gps-alegrete-inteligue.json'), 'fonte' => 'Inteligue'],
        ]);
    }

    /**
     * @param  list<array{caminho: string, fonte: string}>  $arquivos
     * @return list<array{cidade: string, registros: int}>
     */
    private function totaisPorArquivosGuia(array $arquivos): array
    {
        $indice = [];
        foreach ($arquivos as $arquivo) {
            $this->carregarArquivoGuia($indice, $arquivo['caminho'], $arquivo['fonte']);
        }

        $contagem = array_fill_keys(array_keys(self::CIDADES), 0);
        foreach ($indice as $cidadeId => $itens) {
            if (!isset($contagem[$cidadeId])) {
                continue;
            }
            $contagem[$cidadeId] += count($itens);
        }

        $linhas = [];
        foreach (self::CIDADES as $id => $cidade) {
            $linhas[] = [
                'cidade' => $cidade['nome'],
                'registros' => $contagem[$id],
            ];
        }

        return $linhas;
    }

    /**
     * @return list<array{base: string, razao_social: string, cnpj: string, cidade_id: string, cidade: string, bairro: string, endereco: string, cep: string, telefone: string, email: string, lat: float|null, lng: float|null}>
     */
    public function registrosParaPesquisa(string $base): array
    {
        $arquivos = [
            'nosso_guia' => [
                ['caminho' => storage_path('app/gps-guia-contatos.json'), 'fonte' => 'Nosso Guia'],
            ],
            'guiapj' => [
                ['caminho' => storage_path('app/gps-quarai-contatos.json'), 'fonte' => 'GuiaPJ'],
                ['caminho' => storage_path('app/gps-alegrete-guiapj.json'), 'fonte' => 'GuiaPJ'],
            ],
            'inteligue' => [
                ['caminho' => storage_path('app/gps-alegrete-inteligue.json'), 'fonte' => 'Inteligue'],
            ],
        ];
        if ($base === 'google') {
            $linhas = [];
            foreach ($this->catalogo()['empresas'] as $empresa) {
                $cidadeId = (string) ($empresa['cidade_id'] ?? '');
                if (!isset(self::CIDADES[$cidadeId])) {
                    continue;
                }
                $linhas[] = [
                    'base' => 'Google',
                    'razao_social' => trim((string) ($empresa['nome'] ?? '')),
                    'cnpj' => trim((string) ($empresa['cnpj'] ?? '')),
                    'cidade_id' => $cidadeId,
                    'cidade' => self::CIDADES[$cidadeId]['nome'],
                    'bairro' => trim((string) ($empresa['bairro'] ?? '')),
                    'endereco' => trim((string) ($empresa['endereco'] ?? '')),
                    'cep' => trim((string) ($empresa['cep'] ?? '')),
                    'telefone' => trim((string) ($empresa['telefone'] ?? '')),
                    'email' => trim((string) ($empresa['email'] ?? '')),
                    'lat' => isset($empresa['lat']) && $empresa['lat'] !== null ? (float) $empresa['lat'] : null,
                    'lng' => isset($empresa['lng']) && $empresa['lng'] !== null ? (float) $empresa['lng'] : null,
                ];
            }

            return $linhas;
        }
        if (!isset($arquivos[$base])) {
            return [];
        }

        $indice = [];
        foreach ($arquivos[$base] as $arquivo) {
            $this->carregarArquivoGuia($indice, $arquivo['caminho'], $arquivo['fonte']);
        }

        $linhas = [];
        foreach ($indice as $cidadeId => $itens) {
            if (!isset(self::CIDADES[$cidadeId])) {
                continue;
            }
            foreach ($itens as $item) {
                $linhas[] = [
                    'base' => (string) ($item['fonte'] ?? ''),
                    'razao_social' => trim((string) ($item['nome'] ?? '')),
                    'cnpj' => trim((string) ($item['cnpj'] ?? '')),
                    'cidade_id' => (string) $cidadeId,
                    'cidade' => self::CIDADES[$cidadeId]['nome'],
                    'bairro' => trim((string) ($item['bairro'] ?? '')),
                    'endereco' => trim((string) ($item['endereco'] ?? '')),
                    'cep' => trim((string) ($item['cep'] ?? '')),
                    'telefone' => trim((string) ($item['telefone'] ?? '')),
                    'email' => trim((string) ($item['email'] ?? '')),
                    'lat' => isset($item['lat']) && $item['lat'] !== null ? (float) $item['lat'] : null,
                    'lng' => isset($item['lng']) && $item['lng'] !== null ? (float) $item['lng'] : null,
                ];
            }
        }

        return $linhas;
    }

    public function atualizar(Request $request, GpsAtualizacaoFontes $atualizacao): JsonResponse
    {
        return response()->json($atualizacao->avancar($request->input('reiniciar') === '1'));
    }

    public function pesquisar(Request $request): JsonResponse
    {
        $cidadeId = (string) $request->input('cidade_id', '');
        $nome = trim((string) $request->input('nome', ''));
        $bairro = trim((string) $request->input('bairro', ''));
        $categoria = trim((string) $request->input('categoria', ''));
        $fonte = trim((string) $request->input('fonte', ''));
        $cep = preg_replace('/\D/', '', (string) $request->input('cep', '')) ?? '';

        if ($cidadeId === '' && $nome === '' && $bairro === '' && $categoria === '' && $fonte === '' && $cep === '') {
            return response()->json([
                'success' => false,
                'message' => 'Informe ao menos um filtro: cidade, empresa, bairro, categoria, fonte ou CEP.',
            ], 422);
        }

        if ($cidadeId !== '' && !isset(self::CIDADES[$cidadeId])) {
            return response()->json([
                'success' => false,
                'message' => 'Cidade inválida.',
            ], 422);
        }

        if ($fonte !== '' && !in_array($fonte, self::FONTES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Fonte inválida.',
            ], 422);
        }

        if ($cep !== '' && strlen($cep) !== 8) {
            return response()->json([
                'success' => false,
                'message' => 'Informe o CEP com 8 números.',
            ], 422);
        }

        $localCep = $cep !== '' ? $this->consultarCep($cep) : null;
        if ($cep !== '' && $localCep === null) {
            return response()->json([
                'success' => true,
                'empresas' => [],
                'total' => 0,
                'cep' => null,
                'message' => 'CEP não encontrado.',
            ]);
        }

        $cidadeCep = $localCep ? $this->cidadeIdPorNome((string) ($localCep['cidade'] ?? '')) : null;
        $encontradas = [];
        foreach ($this->empresas() as $empresa) {
            if ($cidadeId !== '' && $empresa['cidade_id'] !== $cidadeId) {
                continue;
            }
            if ($nome !== '' && !$this->contem((string) $empresa['nome'], $nome) && !$this->contem((string) ($empresa['razao'] ?? ''), $nome)) {
                continue;
            }
            if ($bairro !== '' && !$this->contem((string) $empresa['bairro'], $bairro)) {
                continue;
            }
            if ($categoria !== '' && Str::ascii(Str::lower((string) $empresa['categoria'])) !== Str::ascii(Str::lower($categoria))) {
                continue;
            }
            if ($fonte !== '' && !$this->empresaCombinaFonte($empresa, $fonte)) {
                continue;
            }
            if ($cep !== '' && !$this->empresaCombinaCep($empresa, $cep, $localCep, $cidadeCep)) {
                continue;
            }
            $encontradas[] = $empresa;
        }

        $resultado = $this->incorporarCadastroNacional($encontradas, $cidadeId, $nome, $bairro, $categoria, $fonte, $cep);

        return response()->json([
            'success' => true,
            'empresas' => $resultado['empresas'],
            'total' => $resultado['total'],
            'exibidos' => count($resultado['empresas']),
            'cep' => $localCep,
            'message' => $resultado['message'],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $encontradas
     * @return array{empresas: list<array<string, mixed>>, total: int, message: ?string}
     */
    private function incorporarCadastroNacional(array $encontradas, string $cidadeId, string $nome, string $bairro, string $categoria, string $fonte, string $cep): array
    {
        $consulta = $this->consultaCadastroNacional($cidadeId, $nome, $bairro, $categoria, $cep);
        if ($consulta === null) {
            return [
                'empresas' => $encontradas,
                'total' => count($encontradas),
                'message' => null,
            ];
        }

        $totalNacional = (int) (clone $consulta)->count();
        $porCnpj = [];
        $porChave = [];
        $chavesExistentes = [];
        $cruzarPrefixo = count($encontradas) <= 80;
        foreach ($encontradas as $indice => $empresa) {
            $digitos = preg_replace('/\D/', '', (string) ($empresa['cnpj'] ?? '')) ?? '';
            if (strlen($digitos) === 14) {
                $porCnpj[$digitos] = $indice;
            }
            $chaves = array_values(array_filter([
                $this->chaveNomeGuia((string) ($empresa['nome'] ?? '')),
                $this->chaveNomeGuia((string) ($empresa['razao'] ?? '')),
            ]));
            $chavesExistentes[$indice] = $chaves;
            $cidadeEmpresa = (string) ($empresa['cidade_id'] ?? '');
            foreach ($chaves as $chaveNome) {
                $porChave[$cidadeEmpresa.'|'.$chaveNome][] = $indice;
            }
        }

        $incluirNovas = $fonte === '' || $fonte === 'CNPJ';
        $novas = [];
        $fundidos = 0;
        foreach ($consulta->limit(self::LIMITE_PESQUISA)->get() as $linha) {
            $nacional = $this->empresaDoCadastroNacional($linha);
            $digitos = preg_replace('/\D/', '', (string) $nacional['cnpj']) ?? '';
            $chavesNacionais = array_values(array_filter([
                $this->chaveNomeGuia((string) $nacional['nome']),
                $this->chaveNomeGuia((string) ($nacional['razao'] ?? '')),
            ]));
            $indices = [];
            if ($digitos !== '' && isset($porCnpj[$digitos])) {
                $indices[$porCnpj[$digitos]] = true;
            }
            foreach ($chavesNacionais as $chaveNome) {
                foreach ($porChave[$nacional['cidade_id'].'|'.$chaveNome] ?? [] as $indice) {
                    $indices[$indice] = true;
                }
            }
            if ($cruzarPrefixo) {
                foreach ($encontradas as $indice => $empresa) {
                    if (isset($indices[$indice]) || ($empresa['cidade_id'] ?? '') !== $nacional['cidade_id']) {
                        continue;
                    }
                    if ($this->relacaoEntreChaves($chavesExistentes[$indice] ?? [], $chavesNacionais) === 'prefixo'
                        && $this->enderecosEquivalentes((string) ($empresa['endereco'] ?? ''), (string) $nacional['endereco']) === 'igual') {
                        $indices[$indice] = true;
                    }
                }
            }
            if ($indices !== []) {
                foreach (array_keys($indices) as $indice) {
                    $encontradas[$indice] = $this->fundirCadastroNacional($encontradas[$indice], $nacional);
                }
                $fundidos++;
                continue;
            }
            if ($incluirNovas) {
                $novas[] = $nacional;
            }
        }

        $lista = array_merge(array_values($encontradas), $novas);
        $unidas = 0;
        if (count($lista) <= 80) {
            $antes = count($lista);
            $lista = $this->unirEmpresasCompativeis($lista);
            $unidas = $antes - count($lista);
        }
        usort($lista, function (array $a, array $b) {
            return strcasecmp((string) $a['nome'], (string) $b['nome']);
        });
        $total = count($encontradas) + max(0, $totalNacional - $fundidos) - $unidas;
        if ($total < count($lista)) {
            $total = count($lista);
        }

        return $this->limitarPesquisa($lista, $total);
    }

    /**
     * @param  list<array<string, mixed>>  $lista
     * @return array{empresas: list<array<string, mixed>>, total: int, message: ?string}
     */
    private function limitarPesquisa(array $lista, int $total): array
    {
        $mensagem = null;
        if ($total > self::LIMITE_PESQUISA) {
            $lista = array_slice($lista, 0, self::LIMITE_PESQUISA);
            $mensagem = 'Mostrando '.count($lista).' de '.$total.' empresas. Informe o nome, o bairro ou o CEP para ver as demais.';
        }

        return [
            'empresas' => $lista,
            'total' => $total,
            'message' => $mensagem,
        ];
    }

    private function consultaCadastroNacional(string $cidadeId, string $nome, string $bairro, string $categoria, string $cep): ?\Illuminate\Database\Query\Builder
    {
        if (!Schema::hasTable('cadastro_cnpj_nacional')) {
            return null;
        }
        if ($categoria !== '' && Str::ascii(Str::lower($categoria)) !== 'empresa') {
            return null;
        }

        $consulta = DB::table('cadastro_cnpj_nacional');
        if ($cidadeId !== '' && isset(self::CIDADES[$cidadeId])) {
            $consulta->where('ibge', self::CIDADES[$cidadeId]['ibge']);
        }
        if ($nome !== '') {
            $consulta->where(function ($filtro) use ($nome) {
                $filtro->where('razao_social', 'like', '%'.$nome.'%')
                    ->orWhere('nome_fantasia', 'like', '%'.$nome.'%');
            });
        }
        if ($bairro !== '') {
            $consulta->where('bairro', 'like', '%'.$bairro.'%');
        }
        if ($cep !== '') {
            $formatado = substr($cep, 0, 5).'-'.substr($cep, 5);
            $consulta->where(function ($filtro) use ($cep, $formatado) {
                $filtro->where('cep', $formatado)->orWhere('cep', $cep);
            });
        }

        return $consulta->orderByRaw("CASE WHEN situacao = 'ATIVA' THEN 0 ELSE 1 END")->orderBy('razao_social');
    }

    /**
     * @return array<string, int>
     */
    private function totaisCadastroNacional(): array
    {
        $contagem = array_fill_keys(array_keys(self::CIDADES), 0);
        if (!Schema::hasTable('cadastro_cnpj_nacional')) {
            return $contagem;
        }
        $porIbge = [];
        foreach (self::CIDADES as $id => $cidade) {
            $porIbge[$cidade['ibge']] = $id;
        }
        foreach (DB::table('cadastro_cnpj_nacional')->select('ibge', DB::raw('COUNT(*) as total'))->groupBy('ibge')->get() as $linha) {
            $id = $porIbge[(string) $linha->ibge] ?? null;
            if ($id !== null) {
                $contagem[$id] = (int) $linha->total;
            }
        }

        return $contagem;
    }

    /**
     * @return array<string, mixed>
     */
    private function empresaDoCadastroNacional(object $linha): array
    {
        $cidadeId = 'alegrete';
        foreach (self::CIDADES as $id => $cidade) {
            if ($cidade['ibge'] === (string) $linha->ibge) {
                $cidadeId = $id;
                break;
            }
        }
        $fantasia = trim((string) ($linha->nome_fantasia ?? ''));
        $razao = trim((string) ($linha->razao_social ?? ''));
        $telefones = array_values(array_filter([
            trim((string) ($linha->telefone ?? '')),
            trim((string) ($linha->telefone_2 ?? '')),
        ]));

        return [
            'cidade_id' => $cidadeId,
            'cidade' => self::CIDADES[$cidadeId]['nome'],
            'nome' => $fantasia !== '' ? $fantasia : $razao,
            'razao' => $razao,
            'bairro' => trim((string) ($linha->bairro ?? '')),
            'nome_contato' => '',
            'telefone' => implode(' · ', $telefones),
            'email' => trim((string) ($linha->email ?? '')),
            'cnpj' => $this->cnpjFormatado((string) $linha->cnpj),
            'endereco' => trim((string) ($linha->endereco ?? '')),
            'cep' => trim((string) ($linha->cep ?? '')),
            'lat' => null,
            'lng' => null,
            'categoria' => 'Empresa',
            'origem' => 'cnpj',
            'fonte' => 'CNPJ',
            'situacao' => trim((string) ($linha->situacao ?? '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $empresa
     * @param  array<string, mixed>  $nacional
     * @return array<string, mixed>
     */
    private function fundirCadastroNacional(array $empresa, array $nacional): array
    {
        foreach (['telefone', 'email', 'endereco', 'bairro', 'cep', 'cnpj', 'razao'] as $campo) {
            if (trim((string) ($empresa[$campo] ?? '')) === '' && trim((string) ($nacional[$campo] ?? '')) !== '') {
                $empresa[$campo] = $nacional[$campo];
            }
        }
        if (trim((string) ($empresa['nome'] ?? '')) === '') {
            $empresa['nome'] = $nacional['nome'];
        }
        $empresa['situacao'] = $nacional['situacao'];

        return $this->acrescentarFonte($empresa, 'CNPJ');
    }

    /**
     * @param  list<array<string, mixed>>  $lista
     * @return list<array<string, mixed>>
     */
    private function unirEmpresasCompativeis(array $lista): array
    {
        $resultado = [];
        foreach ($lista as $empresa) {
            $unida = false;
            foreach ($resultado as $indice => $anterior) {
                if (!$this->mesmaEmpresaGps($anterior, $empresa)) {
                    continue;
                }
                $resultado[$indice] = $this->combinarEmpresas($anterior, $empresa);
                $unida = true;
                break;
            }
            if (!$unida) {
                $resultado[] = $empresa;
            }
        }

        return array_values($resultado);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function mesmaEmpresaGps(array $a, array $b): bool
    {
        if ((string) ($a['cidade_id'] ?? '') !== (string) ($b['cidade_id'] ?? '')) {
            return false;
        }
        $cnpjA = preg_replace('/\D/', '', (string) ($a['cnpj'] ?? '')) ?? '';
        $cnpjB = preg_replace('/\D/', '', (string) ($b['cnpj'] ?? '')) ?? '';
        $mesmoCnpj = strlen($cnpjA) === 14 && $cnpjA === $cnpjB;
        $relacao = $this->relacaoNomeEmpresa($a, $b);
        $enderecos = $this->enderecosEquivalentes((string) ($a['endereco'] ?? ''), (string) ($b['endereco'] ?? ''));
        if ($enderecos === 'conflito') {
            return false;
        }
        if ($mesmoCnpj) {
            return true;
        }
        if ($relacao === 'igual') {
            return true;
        }

        return $relacao === 'prefixo' && $enderecos === 'igual';
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @return array<string, mixed>
     */
    private function combinarEmpresas(array $a, array $b): array
    {
        $usarA = $this->pontuarEndereco((string) ($a['endereco'] ?? '')) >= $this->pontuarEndereco((string) ($b['endereco'] ?? ''));
        $base = $usarA ? $a : $b;
        $outro = $usarA ? $b : $a;
        foreach (['endereco', 'bairro', 'cep', 'cnpj', 'razao', 'situacao'] as $campo) {
            if (trim((string) ($base[$campo] ?? '')) === '' && trim((string) ($outro[$campo] ?? '')) !== '') {
                $base[$campo] = $outro[$campo];
            }
        }
        $base['telefone'] = $this->juntarContatos((string) ($base['telefone'] ?? ''), (string) ($outro['telefone'] ?? ''));
        $base['email'] = $this->juntarContatos((string) ($base['email'] ?? ''), (string) ($outro['email'] ?? ''));

        $nomeBase = trim((string) ($base['nome'] ?? ''));
        $nomeOutro = trim((string) ($outro['nome'] ?? ''));
        $chaveBase = $this->chaveNomeGuia($nomeBase);
        $chaveOutro = $this->chaveNomeGuia($nomeOutro);
        if ($this->relacaoEntreChaves([$chaveBase], [$chaveOutro]) === 'prefixo' && strlen($chaveOutro) < strlen($chaveBase)) {
            if (trim((string) ($base['razao'] ?? '')) === '') {
                $base['razao'] = $nomeBase;
            }
            $base['nome'] = $nomeOutro;
        } elseif (trim((string) ($base['razao'] ?? '')) === '' && $chaveOutro !== '' && strlen($chaveOutro) > strlen($chaveBase)) {
            $base['razao'] = $nomeOutro;
        }

        foreach (preg_split('/\s+e\s+/iu', (string) ($outro['fonte'] ?? '')) ?: [] as $parte) {
            $base = $this->acrescentarFonte($base, trim((string) $parte));
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function relacaoNomeEmpresa(array $a, array $b): string
    {
        $chavesA = array_values(array_filter([
            $this->chaveNomeGuia((string) ($a['nome'] ?? '')),
            $this->chaveNomeGuia((string) ($a['razao'] ?? '')),
        ]));
        $chavesB = array_values(array_filter([
            $this->chaveNomeGuia((string) ($b['nome'] ?? '')),
            $this->chaveNomeGuia((string) ($b['razao'] ?? '')),
        ]));

        return $this->relacaoEntreChaves($chavesA, $chavesB);
    }

    /**
     * @param  list<string>  $chavesA
     * @param  list<string>  $chavesB
     */
    private function relacaoEntreChaves(array $chavesA, array $chavesB): string
    {
        $melhor = '';
        foreach ($chavesA as $chaveA) {
            foreach ($chavesB as $chaveB) {
                $relacao = $this->relacaoChaves($chaveA, $chaveB);
                if ($relacao === 'igual') {
                    return 'igual';
                }
                if ($relacao === 'prefixo') {
                    $melhor = 'prefixo';
                }
            }
        }

        return $melhor;
    }

    private function relacaoChaves(string $chaveA, string $chaveB): string
    {
        if ($chaveA === '' || $chaveB === '' || $this->chaveGenerica($chaveA) || $this->chaveGenerica($chaveB)) {
            return '';
        }
        if ($chaveA === $chaveB) {
            return 'igual';
        }
        $curta = strlen($chaveA) < strlen($chaveB) ? $chaveA : $chaveB;
        $longa = $curta === $chaveA ? $chaveB : $chaveA;
        if (substr_count($curta, ' ') < 1) {
            return '';
        }
        if (!str_starts_with($longa, $curta.' ')) {
            return '';
        }

        return 'prefixo';
    }

    private function enderecosEquivalentes(string $enderecoA, string $enderecoB): string
    {
        $normalA = $this->enderecoNormalizado($enderecoA);
        $normalB = $this->enderecoNormalizado($enderecoB);
        if ($normalA === '' || $normalB === '') {
            return 'vazio';
        }
        if ($normalA === $normalB || $this->textoContemTokens($normalA, $normalB) || $this->textoContemTokens($normalB, $normalA)) {
            return 'igual';
        }

        return 'conflito';
    }

    private function enderecoNormalizado(string $endereco): string
    {
        $texto = preg_replace('/[^a-z0-9 ]/', ' ', Str::ascii(Str::lower($endereco))) ?? '';
        $mapa = [
            'r' => 'rua',
            'av' => 'avenida',
            'estr' => 'estrada',
            'rod' => 'rodovia',
            'tv' => 'travessa',
            'trav' => 'travessa',
            'al' => 'alameda',
            'pca' => 'praca',
            'pc' => 'praca',
        ];
        $ignorar = ['n', 'nr', 'sn', 'centro', 'cj', 'conj', 'sala', 'sl'];
        $tokens = [];
        foreach (preg_split('/\s+/', trim($texto)) ?: [] as $token) {
            if ($token === '' || in_array($token, $ignorar, true)) {
                continue;
            }
            $tokens[] = $mapa[$token] ?? $token;
        }

        return implode(' ', $tokens);
    }

    private function textoContemTokens(string $maior, string $menor): bool
    {
        if ($menor === '' || $maior === $menor) {
            return false;
        }
        if (substr_count($menor, ' ') < 1) {
            return false;
        }

        return preg_match('/(?:^| )'.preg_quote($menor, '/').'(?: |$)/', $maior) === 1;
    }

    private function pontuarEndereco(string $endereco): int
    {
        $endereco = trim($endereco);
        if ($endereco === '') {
            return 0;
        }

        return strlen($endereco) + (preg_match('/\d/', $endereco) === 1 ? 40 : 0);
    }

    private function juntarContatos(string $atual, string $novo): string
    {
        $itens = [];
        foreach (preg_split('/\s*(?:·|\||\/)\s*/u', $atual.' · '.$novo) ?: [] as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            $chave = Str::ascii(Str::lower($item));
            $itens[$chave] = $item;
        }

        return implode(' · ', array_values($itens));
    }

    private function catalogo(): array
    {
        $bairros = $this->bairrosCatalogo();
        $porCidade = [];
        foreach ($bairros as $bairro) {
            $porCidade[$bairro['cidade_id']][] = $bairro;
        }

        $vistos = [];
        $empresas = [];
        foreach ([
            'gps-emp-alegrete-raw.json',
            'gps-emp-quarai-raw.json',
            'gps-emp-manoel-raw.json',
        ] as $arquivo) {
            foreach ($this->elementos($arquivo) as $elemento) {
                $empresa = $this->empresaDoElemento($elemento, $porCidade);
                if ($empresa === null) {
                    continue;
                }
                $chave = $empresa['cidade_id'].'|'.Str::lower($empresa['nome']);
                if (isset($vistos[$chave])) {
                    $anterior = $empresas[$vistos[$chave]];
                    if ($anterior['telefone'] === '' && $empresa['telefone'] !== '') {
                        $empresas[$vistos[$chave]] = $empresa;
                    }
                    continue;
                }
                $vistos[$chave] = count($empresas);
                $empresas[] = $empresa;
            }
        }

        return [
            'bairros' => $bairros,
            'empresas' => $empresas,
        ];
    }

    private function bairrosCatalogo(): array
    {
        $bairros = [];
        $vistos = [];
        foreach ($this->elementos('gps-bairros-raw.json') as $elemento) {
            $ponto = $this->ponto($elemento);
            $nome = trim((string) ($elemento['tags']['name'] ?? ''));
            if ($ponto === null || $nome === '') {
                continue;
            }
            $cidadeId = $this->cidadeDoPonto($ponto[0], $ponto[1], '');
            if ($cidadeId === null) {
                continue;
            }
            $chave = $cidadeId.'|'.Str::ascii(Str::lower($nome));
            if (isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $bairros[] = [
                'cidade_id' => $cidadeId,
                'nome' => $nome,
                'lat' => $ponto[0],
                'lng' => $ponto[1],
            ];
        }

        usort($bairros, function (array $a, array $b) {
            return strcasecmp($a['nome'], $b['nome']);
        });

        return $bairros;
    }

    private function empresaDoElemento(array $elemento, array $bairrosPorCidade): ?array
    {
        $tags = $elemento['tags'] ?? [];
        $nome = trim((string) ($tags['name'] ?? ''));
        $ponto = $this->ponto($elemento);
        if ($nome === '' || $ponto === null || !$this->ehEmpresa($tags)) {
            return null;
        }

        $cidadeId = $this->cidadeDoPonto($ponto[0], $ponto[1], (string) ($tags['addr:city'] ?? ''));
        if ($cidadeId === null) {
            return null;
        }

        $bairro = $this->bairroDaEmpresa($tags, $ponto[0], $ponto[1], $bairrosPorCidade[$cidadeId] ?? []);
        $endereco = trim(implode(', ', array_filter([
            trim(((string) ($tags['addr:street'] ?? '')).' '.((string) ($tags['addr:housenumber'] ?? ''))),
            (string) ($tags['addr:suburb'] ?? ''),
        ])));

        return [
            'cidade_id' => $cidadeId,
            'cidade' => self::CIDADES[$cidadeId]['nome'],
            'nome' => $nome,
            'bairro' => $bairro,
            'nome_contato' => '',
            'telefone' => $this->telefonePublicado($tags),
            'email' => trim((string) ($tags['email'] ?? $tags['contact:email'] ?? '')),
            'cnpj' => $this->cnpjFormatado((string) ($tags['ref:vatin'] ?? $tags['cnpj'] ?? '')),
            'endereco' => $endereco,
            'cep' => $this->cepNormalizado((string) ($tags['addr:postcode'] ?? '')),
            'lat' => $ponto[0],
            'lng' => $ponto[1],
            'categoria' => $this->categoria($tags),
            'origem' => 'mapa',
            'fonte' => 'Google',
        ];
    }

    private function ehEmpresa(array $tags): bool
    {
        if (isset($tags['shop']) || isset($tags['craft'])) {
            return true;
        }
        if (isset($tags['office']) && !in_array($tags['office'], ['government', 'diplomatic'], true)) {
            return true;
        }
        if (isset($tags['healthcare'])) {
            return true;
        }
        if (isset($tags['tourism']) && in_array($tags['tourism'], self::HOSPEDAGEM, true)) {
            return true;
        }
        if (isset($tags['amenity']) && in_array($tags['amenity'], self::COMERCIOS, true)) {
            return true;
        }

        return false;
    }

    private function cidadeDoPonto(float $lat, float $lon, string $addrCity): ?string
    {
        $cidade = Str::ascii(Str::lower($addrCity));
        if (str_contains($cidade, 'artigas') || str_contains($cidade, 'cerro')) {
            return null;
        }
        if (str_contains($cidade, 'quarai')) {
            return 'quarai';
        }
        if (str_contains($cidade, 'alegrete')) {
            return 'alegrete';
        }
        if (str_contains($cidade, 'manoel')) {
            return 'manoel_viana';
        }
        if ($lat > -29.90 && $lat < -29.70 && $lon > -55.90 && $lon < -55.70) {
            return 'alegrete';
        }
        if ($lat > -29.65 && $lat < -29.52 && $lon > -55.56 && $lon < -55.42) {
            return 'manoel_viana';
        }
        if ($lat > -30.405 && $lat < -30.355 && $lon > -56.49 && $lon < -56.41) {
            if ($lat < -30.389 && $lon < -56.458) {
                return null;
            }

            return 'quarai';
        }

        return null;
    }

    private function bairroDaEmpresa(array $tags, float $lat, float $lon, array $bairros): string
    {
        $informado = trim((string) ($tags['addr:suburb'] ?? $tags['addr:neighbourhood'] ?? ''));
        if ($informado !== '') {
            foreach ($bairros as $bairro) {
                if (Str::ascii(Str::lower($bairro['nome'])) === Str::ascii(Str::lower($informado))) {
                    return $bairro['nome'];
                }
            }
        }

        $melhor = '';
        $menor = 2.0;
        foreach ($bairros as $bairro) {
            $distancia = $this->distanciaKm($lat, $lon, (float) $bairro['lat'], (float) $bairro['lng']);
            if ($distancia < $menor) {
                $menor = $distancia;
                $melhor = $bairro['nome'];
            }
        }

        return $melhor;
    }

    private function telefonePublicado(array $tags): string
    {
        $bruto = trim((string) ($tags['phone'] ?? $tags['contact:phone'] ?? $tags['contact:mobile'] ?? ''));
        if ($bruto === '') {
            return '';
        }
        $partes = preg_split('/[;,\/]/', $bruto) ?: [];
        $telefone = trim((string) ($partes[0] ?? ''));

        return Str::limit($telefone, 40, '');
    }

    private function categoria(array $tags): string
    {
        $tipo = (string) ($tags['shop'] ?? $tags['amenity'] ?? $tags['tourism'] ?? $tags['healthcare'] ?? $tags['craft'] ?? $tags['office'] ?? '');
        $nomes = [
            'pharmacy' => 'Farmácia',
            'supermarket' => 'Supermercado',
            'convenience' => 'Mercado',
            'restaurant' => 'Restaurante',
            'fast_food' => 'Lanchonete',
            'cafe' => 'Café',
            'bar' => 'Bar',
            'fuel' => 'Posto',
            'hotel' => 'Hotel',
            'motel' => 'Hotel',
            'guest_house' => 'Hotel',
            'clinic' => 'Clínica',
            'doctors' => 'Clínica',
            'dentist' => 'Clínica',
            'hospital' => 'Hospital',
            'bank' => 'Banco',
            'car_repair' => 'Oficina',
            'clothes' => 'Loja',
            'hardware' => 'Loja',
            'bakery' => 'Padaria',
            'butcher' => 'Açougue',
        ];

        return $nomes[$tipo] ?? (isset($tags['shop']) ? 'Loja' : 'Empresa');
    }

    private function elementos(string $arquivo): array
    {
        $caminho = storage_path('app/'.$arquivo);
        if (!is_file($caminho)) {
            return [];
        }
        $json = json_decode((string) file_get_contents($caminho), true);

        return is_array($json['elements'] ?? null) ? $json['elements'] : [];
    }

    private function ponto(array $elemento): ?array
    {
        if (isset($elemento['lat'], $elemento['lon'])) {
            return [(float) $elemento['lat'], (float) $elemento['lon']];
        }
        if (isset($elemento['center']['lat'], $elemento['center']['lon'])) {
            return [(float) $elemento['center']['lat'], (float) $elemento['center']['lon']];
        }

        return null;
    }

    private function distanciaKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }

    private function cidades(): array
    {
        $cidades = [];
        foreach (self::CIDADES as $id => $cidade) {
            $cidades[] = [
                'id' => $id,
                'nome' => $cidade['nome'],
                'lat' => $cidade['lat'],
                'lng' => $cidade['lng'],
            ];
        }

        return $cidades;
    }

    private function empresas(?array $catalogo = null): array
    {
        $usarCache = $catalogo === null;
        if ($usarCache && $this->empresasProntas !== null) {
            return $this->empresasProntas;
        }
        $caminhoCache = null;
        if ($usarCache) {
            $caminhoCache = storage_path('framework/cache/gps-empresas-'.md5($this->assinaturaFontesGps()).'.ser');
            if (is_file($caminhoCache)) {
                $lista = unserialize((string) file_get_contents($caminhoCache));
                if (is_array($lista)) {
                    return $this->empresasProntas = $lista;
                }
            }
        }

        $catalogo = $catalogo ?? $this->catalogo();
        $contatos = $this->contatosSalvos();
        $empresas = [];
        $this->guiasCruzados = [];
        $this->cnpjsCruzados = [];

        foreach ($catalogo['empresas'] as $empresa) {
            $empresa = $this->completarComGuia($empresa);
            $empresa = $this->completarComCnpj($empresa);
            $chave = $empresa['cidade_id'].'|'.$empresa['nome'];
            if (isset($contatos[$chave])) {
                $empresa = $this->aplicarContato($empresa, $contatos[$chave]);
                unset($contatos[$chave]);
            }
            $empresas[$chave] = $empresa;
        }

        foreach ($this->empresasSoDoCnpj() as $empresa) {
            $chave = $empresa['cidade_id'].'|cnpj|'.preg_replace('/\D/', '', (string) $empresa['cnpj']);
            $empresas[$chave] = $empresa;
        }

        foreach ($this->empresasSoDoGuia() as $empresa) {
            $chave = $empresa['cidade_id'].'|guia|'.$empresa['nome'].'|'.$empresa['endereco'].'|'.$empresa['telefone'];
            $empresas[$chave] = $empresa;
        }

        foreach ($contatos as $chave => $salvo) {
            if (!isset(self::CIDADES[$salvo->cidade_id])) {
                continue;
            }
            $empresas[$chave] = $this->montarEmpresa($salvo->cidade_id, $salvo->nome, $salvo, 'cadastro');
        }

        $lista = array_values($empresas);
        usort($lista, function (array $a, array $b) {
            return strcasecmp($a['nome'], $b['nome']);
        });

        if ($usarCache && $caminhoCache !== null) {
            $this->gravarCacheEmpresas($caminhoCache, $lista);
            $this->empresasProntas = $lista;
        }

        return $lista;
    }

    private function assinaturaFontesGps(): string
    {
        $partes = [];
        foreach ([
            'gps-emp-alegrete-raw.json',
            'gps-emp-quarai-raw.json',
            'gps-emp-manoel-raw.json',
            'gps-bairros-raw.json',
            'gps-cnpj-contatos.json',
            'gps-guia-contatos.json',
            'gps-quarai-contatos.json',
            'gps-alegrete-guiapj.json',
            'gps-alegrete-inteligue.json',
        ] as $arquivo) {
            $caminho = storage_path('app/'.$arquivo);
            $partes[] = is_file($caminho) ? $arquivo.':'.filemtime($caminho).':'.filesize($caminho) : $arquivo.':0';
        }
        if (Schema::hasTable('transportadora_gps_contatos')) {
            $partes[] = 'contatos:'.(string) TransportadoraGpsContato::query()->max('updated_at').':'.TransportadoraGpsContato::query()->count();
        }

        return implode('|', $partes);
    }

    /**
     * @param  list<array<string, mixed>>  $lista
     */
    private function gravarCacheEmpresas(string $caminho, array $lista): void
    {
        $pasta = dirname($caminho);
        if (!is_dir($pasta)) {
            mkdir($pasta, 0775, true);
        }
        $temporario = $caminho.'.tmp';
        file_put_contents($temporario, serialize($lista));
        rename($temporario, $caminho);
        $atual = str_replace('\\', '/', $caminho);
        foreach (glob($pasta.'/gps-empresas-*.ser') ?: [] as $antigo) {
            if (str_replace('\\', '/', $antigo) !== $atual) {
                unlink($antigo);
            }
        }
    }

    private function consultarCep(string $cep): ?array
    {
        try {
            $resposta = Http::timeout(8)->acceptJson()->get('https://viacep.com.br/ws/'.$cep.'/json/');
        } catch (\Throwable $e) {
            return null;
        }

        if (!$resposta->ok()) {
            return null;
        }

        $dados = $resposta->json();
        if (!is_array($dados) || !empty($dados['erro'])) {
            return null;
        }

        return [
            'cep' => (string) ($dados['cep'] ?? ''),
            'logradouro' => trim((string) ($dados['logradouro'] ?? '')),
            'bairro' => trim((string) ($dados['bairro'] ?? '')),
            'cidade' => trim((string) ($dados['localidade'] ?? '')),
            'uf' => trim((string) ($dados['uf'] ?? '')),
        ];
    }

    private function cidadeIdPorNome(string $nome): ?string
    {
        $chave = Str::ascii(Str::lower($nome));
        if (str_contains($chave, 'quarai')) {
            return 'quarai';
        }
        if (str_contains($chave, 'alegrete')) {
            return 'alegrete';
        }
        if (str_contains($chave, 'manoel')) {
            return 'manoel_viana';
        }

        return null;
    }

    private function partesFonte(array $empresa): array
    {
        $atual = trim((string) ($empresa['fonte'] ?? ''));
        if ($atual === '') {
            $atual = 'Google';
        }
        $mapa = [];
        foreach (self::FONTES as $fonte) {
            $mapa[Str::ascii(Str::lower($fonte))] = $fonte;
        }
        $partes = [];
        foreach (preg_split('/\s+e\s+/iu', $atual) ?: [] as $parte) {
            $chave = Str::ascii(Str::lower(trim($parte)));
            if (isset($mapa[$chave]) && !in_array($mapa[$chave], $partes, true)) {
                $partes[] = $mapa[$chave];
            }
        }

        return $partes;
    }

    private function empresaCombinaFonte(array $empresa, string $fonte): bool
    {
        return in_array($fonte, $this->partesFonte($empresa), true);
    }

    private function empresaCombinaCep(array $empresa, string $cep, ?array $localCep, ?string $cidadeCep): bool
    {
        $cepEmpresa = preg_replace('/\D/', '', (string) ($empresa['cep'] ?? '')) ?? '';
        if ($cepEmpresa !== '' && $cepEmpresa === $cep) {
            return true;
        }

        if ($localCep === null) {
            return false;
        }

        if ($cidadeCep !== null && $empresa['cidade_id'] !== $cidadeCep) {
            return false;
        }

        if ($cidadeCep === null) {
            return false;
        }

        $bairroCep = (string) ($localCep['bairro'] ?? '');
        $logradouro = (string) ($localCep['logradouro'] ?? '');
        if ($bairroCep !== '' && $this->contem((string) $empresa['bairro'], $bairroCep)) {
            return true;
        }
        if ($logradouro !== '' && $this->contem((string) $empresa['endereco'], $logradouro)) {
            return true;
        }

        return $bairroCep === '' && $logradouro === '';
    }

    private function contem(string $texto, string $busca): bool
    {
        if ($busca === '') {
            return true;
        }

        return str_contains(Str::ascii(Str::lower($texto)), Str::ascii(Str::lower($busca)));
    }

    private function cepNormalizado(string $valor): string
    {
        $digitos = preg_replace('/\D/', '', $valor) ?? '';
        if (strlen($digitos) !== 8) {
            return '';
        }

        return substr($digitos, 0, 5).'-'.substr($digitos, 5);
    }

    private function contatosSalvos(): array
    {
        if (!Schema::hasTable('transportadora_gps_contatos')) {
            return [];
        }

        $mapa = [];
        foreach (TransportadoraGpsContato::query()->get() as $item) {
            $mapa[$item->cidade_id.'|'.$item->nome] = $item;
        }

        return $mapa;
    }

    private function aplicarContato(array $empresa, TransportadoraGpsContato $salvo): array
    {
        foreach (['bairro', 'nome_contato', 'telefone', 'email', 'endereco'] as $campo) {
            $valor = trim((string) ($salvo->{$campo} ?? ''));
            if ($valor !== '') {
                $empresa[$campo] = $valor;
            }
        }

        return $empresa;
    }

    private function montarEmpresa(string $cidadeId, string $nome, $salvo, string $origem): array
    {
        return [
            'cidade_id' => $cidadeId,
            'cidade' => self::CIDADES[$cidadeId]['nome'] ?? $cidadeId,
            'nome' => $nome,
            'bairro' => trim((string) ($salvo->bairro ?? '')),
            'nome_contato' => trim((string) ($salvo->nome_contato ?? '')),
            'telefone' => trim((string) ($salvo->telefone ?? '')),
            'email' => trim((string) ($salvo->email ?? '')),
            'cnpj' => '',
            'endereco' => trim((string) ($salvo->endereco ?? '')),
            'cep' => '',
            'lat' => null,
            'lng' => null,
            'categoria' => 'Empresa',
            'origem' => $origem,
            'fonte' => $origem === 'guia' ? 'Nosso Guia' : 'Cadastro',
        ];
    }

    private function empresasSoDoGuia(): array
    {
        $lista = [];
        foreach ($this->indiceGuia() as $cidadeId => $itens) {
            if (!isset(self::CIDADES[$cidadeId])) {
                continue;
            }
            foreach ($itens as $guia) {
                if (isset($this->guiasCruzados[$guia['id']])) {
                    continue;
                }
                $nome = trim((string) $guia['nome']);
                if ($nome === '') {
                    continue;
                }
                $endereco = trim((string) $guia['endereco']);
                $bairro = trim((string) ($guia['bairro'] ?? ''));
                if (($guia['fonte'] ?? '') === 'GuiaPJ') {
                    $endereco = $this->textoApresentavel($endereco);
                    $bairro = $this->textoApresentavel($bairro);
                }
                $lista[] = [
                    'cidade_id' => $cidadeId,
                    'cidade' => self::CIDADES[$cidadeId]['nome'],
                    'nome' => $nome,
                    'bairro' => $bairro,
                    'nome_contato' => '',
                    'telefone' => $guia['telefone'],
                    'email' => $guia['email'],
                    'cnpj' => (string) ($guia['cnpj'] ?? ''),
                    'endereco' => $endereco,
                    'cep' => $this->cepNormalizado((string) $guia['cep']),
                    'lat' => $guia['lat'],
                    'lng' => $guia['lng'],
                    'categoria' => ($guia['categoria'] ?? '') !== '' ? $guia['categoria'] : $this->categoriaDoGuia($nome),
                    'origem' => 'guia',
                    'fonte' => $guia['fonte'] !== '' ? $guia['fonte'] : 'Nosso Guia',
                ];
            }
        }

        return $lista;
    }

    private function completarComGuia(array $empresa): array
    {
        $empresa['fonte'] = 'Google';
        $guia = $this->guiaCompativel($empresa);
        if ($guia === null) {
            return $empresa;
        }

        $this->guiasCruzados[$guia['id']] = true;
        $empresa['fonte'] = 'Google e '.($guia['fonte'] !== '' ? $guia['fonte'] : 'Nosso Guia');
        if (($empresa['telefone'] ?? '') === '' && $guia['telefone'] !== '') {
            $empresa['telefone'] = $guia['telefone'];
        }
        if (($empresa['email'] ?? '') === '' && $guia['email'] !== '') {
            $empresa['email'] = $guia['email'];
        }
        if (($empresa['cnpj'] ?? '') === '' && ($guia['cnpj'] ?? '') !== '') {
            $empresa['cnpj'] = $guia['cnpj'];
        }

        return $empresa;
    }

    private function completarComCnpj(array $empresa): array
    {
        $cnpj = $this->cnpjCompativel($empresa);
        if ($cnpj !== null) {
            $this->cnpjsCruzados[$cnpj['id']] = true;
            $empresa = $this->preencherDoOrigem($empresa, $cnpj);
            if (($empresa['categoria'] ?? 'Empresa') === 'Empresa' && ($cnpj['categoria'] ?? '') !== '' && $cnpj['categoria'] !== 'Empresa') {
                $empresa['categoria'] = $cnpj['categoria'];
            }
            $empresa = $this->acrescentarFonte($empresa, 'CNPJ');
        }
        $this->absorverGuiasDoCnpj($empresa);

        return $empresa;
    }

    private function empresasSoDoCnpj(): array
    {
        $lista = [];
        foreach ($this->indiceCnpj() as $item) {
            if (isset($this->cnpjsCruzados[$item['id']])) {
                continue;
            }
            $empresa = [
                'cidade_id' => $item['cidade_id'],
                'cidade' => self::CIDADES[$item['cidade_id']]['nome'],
                'nome' => $item['nome'],
                'razao' => trim((string) ($item['razao'] ?? '')),
                'bairro' => $item['bairro'],
                'nome_contato' => '',
                'telefone' => $item['telefone'],
                'email' => $item['email'],
                'cnpj' => $item['cnpj'],
                'endereco' => $item['endereco'],
                'cep' => $this->cepNormalizado((string) $item['cep']),
                'lat' => null,
                'lng' => null,
                'categoria' => ($item['categoria'] ?? '') !== '' ? $item['categoria'] : 'Empresa',
                'origem' => 'cnpj',
                'fonte' => 'CNPJ',
            ];
            $this->absorverGuiasDoCnpj($empresa);
            $guia = $this->guiaPorNomeDaEmpresa($empresa);
            if ($guia !== null) {
                $this->guiasCruzados[$guia['id']] = true;
                $empresa = $this->preencherDoOrigem($empresa, $guia);
                $empresa = $this->acrescentarFonte($empresa, $guia['fonte'] !== '' ? $guia['fonte'] : 'Nosso Guia');
                if (($empresa['categoria'] ?? 'Empresa') === 'Empresa' && ($guia['categoria'] ?? '') !== '') {
                    $empresa['categoria'] = $guia['categoria'];
                }
            }
            $lista[] = $empresa;
        }

        return $lista;
    }

    private function cnpjCompativel(array $empresa): ?array
    {
        $indice = $this->indiceCnpj();
        $digitosEmpresa = preg_replace('/\D/', '', (string) ($empresa['cnpj'] ?? '')) ?? '';
        if ($digitosEmpresa !== '' && isset($this->cnpjPorNumero[$digitosEmpresa])) {
            $item = $this->cnpjPorNumero[$digitosEmpresa];
            if (!isset($this->cnpjsCruzados[$item['id']]) && $item['cidade_id'] === $empresa['cidade_id']) {
                return $item;
            }
        }

        $chave = $this->chaveNomeGuia((string) $empresa['nome']);
        if (strlen($chave) < 4 || $digitosEmpresa !== '') {
            return null;
        }

        $numero = $this->numeroEndereco((string) ($empresa['endereco'] ?? ''));
        $cep = preg_replace('/\D/', '', (string) ($empresa['cep'] ?? '')) ?? '';
        $aceitos = [];
        foreach ($this->cnpjPorNome[$empresa['cidade_id']][$chave] ?? [] as $item) {
            if (isset($this->cnpjsCruzados[$item['id']]) || isset($aceitos[$item['id']])) {
                continue;
            }
            $numeroItem = (string) ($item['numero'] ?? '');
            if ($numero !== '' && $numeroItem !== '' && $numero !== $numeroItem) {
                continue;
            }
            $cepOk = $cep !== '' && $item['cep'] !== '' && $cep === $item['cep'] && !str_ends_with($cep, '000');
            $numeroOk = $numero !== '' && $numeroItem !== '' && $numero === $numeroItem;
            if (!$numeroOk && !$cepOk) {
                continue;
            }
            $aceitos[$item['id']] = $item;
        }

        return count($aceitos) === 1 ? reset($aceitos) : null;
    }

    private function absorverGuiasDoCnpj(array &$empresa): void
    {
        $digitos = preg_replace('/\D/', '', (string) ($empresa['cnpj'] ?? '')) ?? '';
        if ($digitos === '') {
            return;
        }
        $this->indiceGuia();
        foreach ($this->guiasPorCnpj[$digitos] ?? [] as $guia) {
            if (isset($this->guiasCruzados[$guia['id']]) || ($guia['cidade_id'] ?? '') !== $empresa['cidade_id']) {
                continue;
            }
            $this->guiasCruzados[$guia['id']] = true;
            $empresa = $this->preencherDoOrigem($empresa, $guia);
            $empresa = $this->acrescentarFonte($empresa, $guia['fonte'] !== '' ? $guia['fonte'] : 'Nosso Guia');
            if (($empresa['lat'] ?? null) === null && $guia['lat'] !== null && $guia['lng'] !== null) {
                $empresa['lat'] = $guia['lat'];
                $empresa['lng'] = $guia['lng'];
            }
        }
    }

    private function preencherDoOrigem(array $empresa, array $origem): array
    {
        foreach (['telefone', 'email', 'cnpj', 'endereco', 'bairro', 'razao'] as $campo) {
            if (trim((string) ($empresa[$campo] ?? '')) === '' && trim((string) ($origem[$campo] ?? '')) !== '') {
                $empresa[$campo] = $origem[$campo];
            }
        }
        if (trim((string) ($empresa['cep'] ?? '')) === '' && trim((string) ($origem['cep'] ?? '')) !== '') {
            $empresa['cep'] = $this->cepNormalizado((string) $origem['cep']);
        }
        if (($empresa['lat'] ?? null) === null && ($origem['lat'] ?? null) !== null && ($origem['lng'] ?? null) !== null) {
            $empresa['lat'] = $origem['lat'];
            $empresa['lng'] = $origem['lng'];
        }

        return $empresa;
    }

    private function acrescentarFonte(array $empresa, string $fonte): array
    {
        $fonte = trim($fonte);
        if ($fonte === '') {
            return $empresa;
        }
        $atual = trim((string) ($empresa['fonte'] ?? ''));
        if ($atual === '') {
            $empresa['fonte'] = $fonte;

            return $empresa;
        }
        $partes = preg_split('/\s+e\s+/iu', $atual) ?: [];
        foreach ($partes as $parte) {
            if (Str::ascii(Str::lower(trim($parte))) === Str::ascii(Str::lower($fonte))) {
                return $empresa;
            }
        }
        $empresa['fonte'] = $atual.' e '.$fonte;

        return $empresa;
    }

    private array $cnpjPorNumero = [];

    private array $cnpjPorNome = [];

    private function indiceCnpj(): array
    {
        static $indice = null;
        if ($indice !== null) {
            return $indice;
        }

        $indice = [];
        $this->cnpjPorNumero = [];
        $this->cnpjPorNome = [];
        $caminho = storage_path('app/gps-cnpj-contatos.json');
        if (!is_file($caminho)) {
            return $indice;
        }

        $json = json_decode((string) file_get_contents($caminho), true);
        foreach ($json['empresas'] ?? [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $cidadeId = $this->cidadeIdPorNome((string) ($item['cidade'] ?? ''));
            $nome = trim((string) ($item['nome'] ?? ''));
            $cnpj = $this->cnpjFormatado((string) ($item['cnpj'] ?? ''));
            if ($cidadeId === null || $nome === '' || $cnpj === '') {
                continue;
            }
            $digitos = preg_replace('/\D/', '', $cnpj) ?? '';
            $endereco = trim((string) ($item['endereco'] ?? ''));
            $registro = [
                'id' => 'CNPJ|'.$digitos,
                'cidade_id' => $cidadeId,
                'nome' => $nome,
                'razao' => trim((string) ($item['razao'] ?? '')),
                'telefone' => $this->telefoneDoGuia((string) ($item['telefone'] ?? '')),
                'email' => $this->emailDoGuia((string) ($item['email'] ?? '')),
                'cnpj' => $cnpj,
                'endereco' => $endereco,
                'bairro' => trim((string) ($item['bairro'] ?? '')),
                'categoria' => trim((string) ($item['categoria'] ?? '')),
                'cep' => preg_replace('/\D/', '', (string) ($item['cep'] ?? '')) ?? '',
                'numero' => $this->numeroEndereco($endereco),
                'lat' => null,
                'lng' => null,
            ];
            $indice[] = $registro;
            $this->cnpjPorNumero[$digitos] = $registro;
            foreach ([$nome, (string) ($item['razao'] ?? '')] as $candidato) {
                $chave = $this->chaveNomeGuia($candidato);
                if (strlen($chave) < 4) {
                    continue;
                }
                $this->cnpjPorNome[$cidadeId][$chave][$registro['id']] = $registro;
            }
        }

        return $indice;
    }

    private function guiaPorNomeDaEmpresa(array $empresa): ?array
    {
        $this->indiceGuia();
        $chave = $this->chaveNomeGuia((string) ($empresa['nome'] ?? ''));
        if (strlen($chave) < 4 || $this->chaveGenerica($chave)) {
            return null;
        }
        $numero = $this->numeroEndereco((string) ($empresa['endereco'] ?? ''));
        if ($numero === '') {
            return null;
        }
        $aceitos = [];
        foreach ($this->guiasPorNome[$empresa['cidade_id']][$chave] ?? [] as $guia) {
            if (isset($this->guiasCruzados[$guia['id']]) || isset($aceitos[$guia['id']])) {
                continue;
            }
            if ($this->numeroEndereco((string) ($guia['endereco'] ?? '')) !== $numero) {
                continue;
            }
            $aceitos[$guia['id']] = $guia;
        }

        return count($aceitos) === 1 ? reset($aceitos) : null;
    }

    private function guiaCompativel(array $empresa): ?array
    {
        $chave = $this->chaveNomeGuia((string) $empresa['nome']);
        if (strlen($chave) < 4) {
            return null;
        }

        $indice = $this->indiceGuia();
        $candidatos = $indice[$empresa['cidade_id']] ?? [];
        $numero = $this->numeroEndereco((string) ($empresa['endereco'] ?? ''));
        $cep = preg_replace('/\D/', '', (string) ($empresa['cep'] ?? '')) ?? '';
        $avaliados = [];

        foreach ($candidatos as $guia) {
            if (isset($this->guiasCruzados[$guia['id']])) {
                continue;
            }
            $chaveGuia = $guia['chave'];
            if ($chaveGuia === '') {
                continue;
            }
            $score = 0;
            if ($chave === $chaveGuia) {
                $score = 100;
            } elseif (str_contains($chaveGuia, $chave) || str_contains($chave, $chaveGuia)) {
                $menor = min(strlen($chave), strlen($chaveGuia));
                if ($menor >= 6) {
                    $score = 80;
                }
            }
            if ($score === 80) {
                $menor = min(strlen($chave), strlen($chaveGuia));
                $maior = max(strlen($chave), strlen($chaveGuia));
                if ($maior === 0 || ($menor / $maior) < 0.75) {
                    $score = 60;
                }
            }
            if ($score === 0) {
                continue;
            }
            if ($this->tiposConflitam((string) $empresa['nome'], (string) $guia['nome'])) {
                $score = min($score, 60);
            }

            $dist = $this->distanciaOuNula(
                isset($empresa['lat']) ? (float) $empresa['lat'] : null,
                isset($empresa['lng']) ? (float) $empresa['lng'] : null,
                $guia['lat'],
                $guia['lng']
            );
            $numeroGuia = $this->numeroEndereco((string) $guia['endereco']);
            $numeroOk = $numero !== '' && $numeroGuia !== '' && $numero === $numeroGuia;
            $numeroConflito = $numero !== '' && $numeroGuia !== '' && $numero !== $numeroGuia;
            if ($numeroConflito && ($dist === null || $dist > 0.2)) {
                continue;
            }
            if ($dist !== null && $dist > 0.8 && !$numeroOk) {
                continue;
            }
            if ($score < 100 && !$numeroOk && ($dist === null || $dist > 0.05)) {
                continue;
            }
            if ($score < 80 && !$numeroOk) {
                continue;
            }
            if (($this->chaveGenerica($chave) || $this->chaveGenerica($chaveGuia)) && !($score >= 100 && ($numeroOk || ($dist !== null && $dist < 0.05)))) {
                continue;
            }
            if ($cep !== '' && $guia['cep'] !== '' && $cep === $guia['cep']) {
                $score += 5;
            }
            if ($numeroOk) {
                $score += 10;
            }
            $avaliados[] = ['item' => $guia, 'score' => $score, 'dist' => $dist];
        }

        if ($avaliados === []) {
            return null;
        }

        usort($avaliados, function (array $a, array $b) {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            return ($a['dist'] ?? 99) <=> ($b['dist'] ?? 99);
        });

        $melhor = $avaliados[0];
        if (isset($avaliados[1]) && $avaliados[1]['score'] >= $melhor['score'] - 5) {
            $segundo = $avaliados[1];
            $mesmoLugar = $melhor['dist'] !== null && $segundo['dist'] !== null && abs($melhor['dist'] - $segundo['dist']) < 0.05;
            $mesmoContato = $melhor['item']['telefone'] === $segundo['item']['telefone']
                && $melhor['item']['email'] === $segundo['item']['email']
                && ($melhor['item']['telefone'] !== '' || $melhor['item']['email'] !== '');
            if (!$mesmoLugar && !$mesmoContato) {
                return null;
            }
        }

        return $melhor['item'];
    }

    private function indiceGuia(): array
    {
        static $indice = null;
        if ($indice !== null) {
            return $indice;
        }

        $indice = [];
        $this->guiasPorCnpj = [];
        $this->guiasPorNome = [];
        $this->carregarArquivoGuia($indice, storage_path('app/gps-guia-contatos.json'), 'Nosso Guia');
        $this->carregarArquivoGuia($indice, storage_path('app/gps-quarai-contatos.json'), 'GuiaPJ');
        $this->carregarArquivoGuia($indice, storage_path('app/gps-alegrete-guiapj.json'), 'GuiaPJ');
        $this->carregarArquivoGuia($indice, storage_path('app/gps-alegrete-inteligue.json'), 'Inteligue');

        return $indice;
    }

    private function carregarArquivoGuia(array &$indice, string $caminho, string $fonte): void
    {
        if (!is_file($caminho)) {
            return;
        }

        $json = json_decode((string) file_get_contents($caminho), true);
        foreach ($json['empresas'] ?? [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $cidadeId = $this->cidadeIdPorNome((string) ($item['cidade'] ?? ''));
            $nome = trim((string) ($item['nome'] ?? ''));
            $telefone = $this->telefoneDoGuia((string) ($item['telefone'] ?? ''));
            $email = $this->emailDoGuia((string) ($item['email'] ?? ''));
            if ($cidadeId === null || $nome === '' || ($telefone === '' && $email === '' && $fonte !== 'Nosso Guia')) {
                continue;
            }
            $url = trim((string) ($item['url'] ?? ''));
            $endereco = (string) ($item['endereco'] ?? '');
            $cnpj = $this->cnpjFormatado((string) ($item['cnpj'] ?? ''));
            $registro = [
                'id' => $fonte.'|'.($url !== '' ? $url.'|' : '').$nome.'|'.$endereco.'|'.$telefone,
                'cidade_id' => $cidadeId,
                'nome' => $nome,
                'chave' => $this->chaveNomeGuia($nome),
                'telefone' => $telefone,
                'email' => $email,
                'cnpj' => $cnpj,
                'endereco' => $endereco,
                'bairro' => trim((string) ($item['bairro'] ?? '')),
                'categoria' => trim((string) ($item['categoria'] ?? '')),
                'cep' => preg_replace('/\D/', '', (string) ($item['cep'] ?? '')) ?? '',
                'lat' => isset($item['lat']) && $item['lat'] !== null ? (float) $item['lat'] : null,
                'lng' => isset($item['lng']) && $item['lng'] !== null ? (float) $item['lng'] : null,
                'fonte' => $fonte,
            ];
            $indice[$cidadeId][] = $registro;
            $digitos = preg_replace('/\D/', '', $cnpj) ?? '';
            if ($digitos !== '') {
                $this->guiasPorCnpj[$digitos][] = $registro;
            }
            if (strlen($registro['chave']) >= 4) {
                $this->guiasPorNome[$cidadeId][$registro['chave']][] = $registro;
            }
        }
    }

    private function textoApresentavel(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
        if ($texto !== '' && mb_strtoupper($texto, 'UTF-8') === $texto) {
            return mb_convert_case(mb_strtolower($texto, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return $texto;
    }

    private function categoriaDoGuia(string $nome): string
    {
        $normalizado = Str::ascii(Str::lower($nome));
        $mapa = [
            'farmacia' => 'Farmácia',
            'drogaria' => 'Farmácia',
            'supermercado' => 'Supermercado',
            'padaria' => 'Padaria',
            'acougue' => 'Açougue',
            'churrascaria' => 'Restaurante',
            'restaurante' => 'Restaurante',
            'lanchonete' => 'Lanchonete',
            'lancheria' => 'Lanchonete',
            'cafeteria' => 'Café',
            'cafe' => 'Café',
            'bistro' => 'Café',
            'pousada' => 'Hotel',
            'hotel' => 'Hotel',
            'clinica' => 'Clínica',
            'hospital' => 'Hospital',
            'banco' => 'Banco',
            'oficina' => 'Oficina',
            'mercado' => 'Mercado',
            'posto' => 'Posto',
            'bar' => 'Bar',
            'loja' => 'Loja',
        ];
        foreach ($mapa as $palavra => $categoria) {
            if (preg_match('/\b'.preg_quote($palavra, '/').'\b/', $normalizado)) {
                return $categoria;
            }
        }

        return 'Empresa';
    }

    private function chaveNomeGuia(string $nome): string
    {
        $normalizado = preg_replace('/[^a-z0-9 ]/', ' ', Str::ascii(Str::lower($nome))) ?? '';
        $parar = [
            'supermercado', 'supermercados', 'farmacia', 'farmacias', 'ltda', 'me', 'eireli', 'epp', 'sa',
            'comercio', 'comercial', 'de', 'da', 'do', 'dos', 'das', 'e', 'a', 'o', 'os', 'as', 'em', 'para',
            'loja', 'lojas', 'restaurante', 'restaurantes', 'churrascaria', 'churrascarias', 'hotel', 'hoteis',
            'pousada', 'posto', 'lanchonete', 'lanches', 'lancheria', 'pizzaria', 'prefeitura', 'clinica',
            'padaria', 'acougue', 'borracharia',
        ];
        $tokens = [];
        foreach (preg_split('/\s+/', trim($normalizado)) ?: [] as $token) {
            if (strlen($token) > 1 && !in_array($token, $parar, true)) {
                $tokens[] = $token;
            }
        }

        return implode(' ', $tokens);
    }

    private function chaveGenerica(string $chave): bool
    {
        return in_array($chave, [
            'municipal', 'centro', 'central', 'nacional', 'popular', 'brasil', 'santo', 'santa', 'viana',
            'vianense', 'alegrete', 'ibirapuita', 'praca', 'nova', 'fronteira',
        ], true);
    }

    private function tiposConflitam(string $nome, string $outro): bool
    {
        $mapa = [
            'supermercado' => 'mercado',
            'restaurante' => 'comida',
            'churrascaria' => 'comida',
            'lanchonete' => 'comida',
            'lancheria' => 'comida',
            'pizzaria' => 'comida',
            'farmacia' => 'farmacia',
            'hotel' => 'hotel',
            'pousada' => 'hotel',
            'posto' => 'posto',
            'prefeitura' => 'publico',
            'borracharia' => 'borracharia',
            'padaria' => 'padaria',
        ];
        $tipos = function (string $texto) use ($mapa): array {
            $normalizado = Str::ascii(Str::lower($texto));
            $achados = [];
            foreach ($mapa as $palavra => $tipo) {
                if (str_contains($normalizado, $palavra)) {
                    $achados[$tipo] = true;
                }
            }

            return array_keys($achados);
        };
        $primeiro = $tipos($nome);
        $segundo = $tipos($outro);
        if ($primeiro === [] || $segundo === []) {
            return false;
        }

        return array_intersect($primeiro, $segundo) === [];
    }

    private function numeroEndereco(string $endereco): string
    {
        $endereco = preg_replace('/\b\d{5}-?\d{3}\b/', ' ', $endereco) ?? $endereco;
        if (!preg_match_all('/\b(\d{1,5})\b/', $endereco, $encontrados) || ($encontrados[1] ?? []) === []) {
            return '';
        }
        $numero = ltrim((string) end($encontrados[1]), '0');

        return $numero === '' ? '0' : $numero;
    }

    private function distanciaOuNula(?float $lat1, ?float $lon1, ?float $lat2, ?float $lon2): ?float
    {
        if ($lat1 === null || $lon1 === null || $lat2 === null || $lon2 === null) {
            return null;
        }

        return $this->distanciaKm($lat1, $lon1, $lat2, $lon2);
    }

    private function cnpjFormatado(string $valor): string
    {
        $bruto = strtoupper(trim($valor));
        if (str_starts_with($bruto, 'BR')) {
            $bruto = substr($bruto, 2);
        }
        $digitos = preg_replace('/\D/', '', $bruto) ?? '';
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

        return substr($digitos, 0, 2).'.'.substr($digitos, 2, 3).'.'.substr($digitos, 5, 3).'/'.substr($digitos, 8, 4).'-'.substr($digitos, 12, 2);
    }

    private function telefoneDoGuia(string $telefone): string
    {
        $telefone = trim(preg_replace('/\s*whatsapp\s*/i', ' ', $telefone) ?? '');
        $telefone = trim(preg_replace('/\s+/', ' ', $telefone) ?? '');
        $telefone = trim($telefone, " /");
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';
        if (strlen($digitos) < 8 || strlen($digitos) > 24 || $digitos === '34220101' || $digitos === '5534220101') {
            return '';
        }
        if (strlen($telefone) > 80) {
            $partes = preg_split('/\s*\/\s*/', $telefone) ?: [];
            $telefone = trim((string) ($partes[0] ?? ''));
        }

        return $telefone;
    }

    private function emailDoGuia(string $email): string
    {
        foreach (preg_split('/\s*\/\s*/', strtolower(trim($email))) ?: [] as $parte) {
            $parte = trim($parte);
            if (filter_var($parte, FILTER_VALIDATE_EMAIL) && !str_ends_with(strtolower($parte), '@alegrete.com.br')) {
                return $parte;
            }
        }

        return '';
    }

    private function texto($valor, int $limite): ?string
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : Str::limit($texto, $limite, '');
    }
}
