<?php

namespace App\Modules\Transporte\Services;

use App\Modules\Transporte\Models\TransportadoraGpsContato;
use App\Modules\Transporte\Models\TransportadoraManifestoHistorico;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ManifestoEntregaService
{
    public function __construct(private CadastroCnpjNacionalService $cnpjNacional)
    {
    }

    private const ORIGEM_LAT = -29.8026923;

    private const ORIGEM_LNG = -55.8050301;

    private const NUMERO_PARTIDA = 122;

    /**
     * @var array<string, array{lat: float, lng: float}>|null
     */
    private static ?array $bairros = null;

    /**
     * @var array<string, list<array{norm: string, registro: array<string, mixed>}>>|null
     */
    private static ?array $empresasGps = null;

    /**
     * @var array<string, int>
     */
    private static array $posicaoGps = [];

    /**
     * @var array<string, array<string, array<string, mixed>>>|null
     */
    private static ?array $exatosGps = null;

    /**
     * @var array<string, array<string, list<array{norm: string, registro: array<string, mixed>}>>>|null
     */
    private static ?array $porInicioGps = null;

    /**
     * @return array<string, mixed>
     */
    public function listar(string $empresa, string $dataChegada, string $destino = ''): array
    {
        $this->garantirCatalogo();

        $consulta = TransportadoraManifestoHistorico::query()->orderBy('id');
        if ($empresa !== '') {
            $consulta->where('empresa', $empresa);
        }
        if ($destino !== '') {
            if ($this->normalizar($destino) === 'sem destino') {
                $consulta->where(function ($filtro) {
                    $filtro->whereNull('destino')->orWhere('destino', '');
                });
            } else {
                $consulta->where('destino', $destino);
            }
        }
        if ($dataChegada !== '') {
            $consulta->whereDate('data_chegada', $dataChegada);
        }

        $linhas = [];
        $localizados = 0;
        $identificadosCnpj = 0;
        foreach ($consulta->get() as $item) {
            $destino = trim((string) ($item->destino ?? ''));
            $destinatario = trim((string) ($item->destinatario ?? ''));
            $gps = $this->localizar($destinatario, $this->cidadeId($destino));
            $cadastro = $this->cnpjNacional->localizarPorNome($destinatario, $destino);
            $endereco = trim((string) ($gps['endereco'] ?? ''));
            $bairro = trim((string) ($gps['bairro'] ?? ''));
            $fonteEndereco = $endereco !== '' || $bairro !== '' ? 'GPS' : '';
            if ($endereco === '' && $cadastro !== null && trim((string) ($cadastro['endereco'] ?? '')) !== '') {
                $endereco = trim((string) $cadastro['endereco']);
                $bairro = trim((string) ($cadastro['bairro'] ?? ''));
                $fonteEndereco = 'CNPJ';
                $gps = [
                    'endereco' => $endereco,
                    'bairro' => $bairro,
                    'lat' => null,
                    'lng' => null,
                ];
            }
            if ($cadastro !== null) {
                $identificadosCnpj++;
            }
            $ponto = $this->pontoEntrega($gps, $destino);
            $ordem = $this->chaveOrdem($endereco, $bairro, $ponto, $destinatario);
            $distancia = null;
            if ($ponto !== null) {
                $distancia = round($this->distanciaKm(self::ORIGEM_LAT, self::ORIGEM_LNG, $ponto['lat'], $ponto['lng']), 2);
            }
            if ($endereco !== '' || $bairro !== '') {
                $localizados++;
            }
            $data = $item->data_chegada;
            $linhas[] = [
                'id' => (int) $item->id,
                'data_chegada' => $data ? $data->format('d/m/Y') : '',
                'empresa' => (string) ($item->empresa ?? ''),
                'remetente' => (string) ($item->remetente ?? ''),
                'destinatario' => $destinatario,
                'destino' => $destino !== '' ? $destino : 'Sem destino',
                'endereco' => $endereco,
                'bairro' => $bairro,
                'fonte_endereco' => $fonteEndereco,
                'cnpj' => (string) ($cadastro['cnpj'] ?? ''),
                'razao_social' => (string) ($cadastro['razao_social'] ?? ''),
                'telefone' => (string) ($cadastro['telefone'] ?? ''),
                'email' => (string) ($cadastro['email'] ?? ''),
                'distancia_km' => $distancia,
                'lat' => $ponto['lat'] ?? null,
                'lng' => $ponto['lng'] ?? null,
                'nota_fiscal' => (string) ($item->nota_fiscal ?? ''),
                'numero_ctrc' => (string) ($item->numero_ctrc ?? ''),
                'volume' => (string) ($item->volume ?? ''),
                'valor_frete' => round((float) ($item->valor_frete ?? 0), 2),
                '_ordem' => $ordem,
            ];
        }

        usort($linhas, function (array $a, array $b) {
            $destinoA = $this->chaveDestino($a['destino']);
            $destinoB = $this->chaveDestino($b['destino']);
            $comparacao = $destinoA <=> $destinoB;
            if ($comparacao !== 0) {
                return $comparacao;
            }

            return $a['_ordem'] <=> $b['_ordem'];
        });

        $dados = [];
        foreach ($linhas as $indice => $linha) {
            unset($linha['_ordem']);
            $linha['ordem'] = $indice + 1;
            $dados[] = $linha;
        }

        return [
            'success' => true,
            'partida' => [
                'endereco' => 'Rua Nilo Milano, 122',
                'bairro' => 'Lara',
                'cidade' => 'Alegrete',
            ],
            'empresas' => TransportadoraManifestoHistorico::query()
                ->whereNotNull('empresa')
                ->where('empresa', '<>', '')
                ->distinct()
                ->orderBy('empresa')
                ->pluck('empresa')
                ->values()
                ->all(),
            'destinos' => $this->destinosDisponiveis(),
            'total' => count($dados),
            'localizados' => $localizados,
            'identificados_cnpj' => $identificadosCnpj,
            'cadastro_nacional' => $this->cnpjNacional->resumo(),
            'dados' => $dados,
        ];
    }

    /**
     * @return list<string>
     */
    private function destinosDisponiveis(): array
    {
        $destinos = [];
        foreach (TransportadoraManifestoHistorico::query()->distinct()->pluck('destino') as $destino) {
            $texto = trim((string) $destino);
            $destinos[$texto !== '' ? $texto : 'Sem destino'] = true;
        }
        $lista = array_keys($destinos);
        usort($lista, function (string $a, string $b) {
            return $this->chaveDestino($a) <=> $this->chaveDestino($b);
        });

        return $lista;
    }

    private function chaveDestino(string $destino): string
    {
        if ($this->normalizar($destino) === 'sem destino') {
            return 'zzzzzz';
        }

        return $this->normalizar($destino);
    }

    private function garantirCatalogo(): void
    {
        if (self::$bairros !== null && self::$exatosGps !== null) {
            return;
        }

        self::$bairros = $this->carregarBairros();
        self::$empresasGps = [
            'alegrete' => [],
            'quarai' => [],
            'manoel_viana' => [],
        ];

        foreach ([
            'gps-cnpj-contatos.json',
            'gps-guia-contatos.json',
            'gps-alegrete-guiapj.json',
            'gps-alegrete-inteligue.json',
            'gps-quarai-contatos.json',
        ] as $arquivo) {
            $this->carregarArquivoEmpresas(storage_path('app/'.$arquivo));
        }

        foreach ([
            'gps-emp-alegrete-raw.json',
            'gps-emp-quarai-raw.json',
            'gps-emp-manoel-raw.json',
        ] as $arquivo) {
            $this->carregarMapa(storage_path('app/'.$arquivo));
        }

        $this->carregarContatos();
        $this->indexarEmpresas();
    }

    private function indexarEmpresas(): void
    {
        self::$exatosGps = [];
        self::$porInicioGps = [];
        foreach (self::$empresasGps ?? [] as $cidade => $lista) {
            foreach ($lista as $item) {
                self::$exatosGps[$cidade][$item['norm']] = $item['registro'];
                $inicio = substr($item['norm'], 0, 8);
                self::$porInicioGps[$cidade][$inicio][] = $item;
            }
        }
        self::$empresasGps = [];
        self::$posicaoGps = [];
    }

    /**
     * @return array<string, array{lat: float, lng: float}>
     */
    private function carregarBairros(): array
    {
        $bairros = [];
        $caminho = storage_path('app/gps-bairros-raw.json');
        if (!is_file($caminho)) {
            return $bairros;
        }
        $json = json_decode((string) file_get_contents($caminho), true);
        foreach ($json['elements'] ?? [] as $elemento) {
            if (!is_array($elemento)) {
                continue;
            }
            $nome = trim((string) ($elemento['tags']['name'] ?? ''));
            $lat = $elemento['lat'] ?? null;
            $lng = $elemento['lon'] ?? null;
            if ($nome === '' || !is_numeric($lat) || !is_numeric($lng)) {
                continue;
            }
            $bairros[$this->normalizar($nome)] = [
                'lat' => (float) $lat,
                'lng' => (float) $lng,
            ];
        }

        return $bairros;
    }

    private function carregarArquivoEmpresas(string $caminho): void
    {
        if (!is_file($caminho)) {
            return;
        }
        $json = json_decode((string) file_get_contents($caminho), true);
        foreach ($json['empresas'] ?? [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $this->adicionarEmpresa([
                'cidade_id' => $this->cidadeId((string) ($item['cidade'] ?? '')),
                'nome' => (string) ($item['nome'] ?? ''),
                'endereco' => (string) ($item['endereco'] ?? ''),
                'bairro' => (string) ($item['bairro'] ?? ''),
                'lat' => isset($item['lat']) && is_numeric($item['lat']) ? (float) $item['lat'] : null,
                'lng' => isset($item['lng']) && is_numeric($item['lng']) ? (float) $item['lng'] : null,
            ]);
        }
    }

    private function carregarMapa(string $caminho): void
    {
        if (!is_file($caminho)) {
            return;
        }
        $json = json_decode((string) file_get_contents($caminho), true);
        foreach ($json['elements'] ?? [] as $elemento) {
            if (!is_array($elemento)) {
                continue;
            }
            $tags = is_array($elemento['tags'] ?? null) ? $elemento['tags'] : [];
            $nome = trim((string) ($tags['name'] ?? ''));
            if ($nome === '') {
                continue;
            }
            $rua = trim((string) ($tags['addr:street'] ?? ''));
            $numero = trim((string) ($tags['addr:housenumber'] ?? ''));
            $endereco = trim($rua.($numero !== '' ? ' '.$numero : ''));
            $lat = $elemento['lat'] ?? ($elemento['center']['lat'] ?? null);
            $lng = $elemento['lon'] ?? ($elemento['center']['lon'] ?? null);
            $this->adicionarEmpresa([
                'cidade_id' => $this->cidadeId((string) ($tags['addr:city'] ?? '')),
                'nome' => $nome,
                'endereco' => $endereco,
                'bairro' => (string) ($tags['addr:suburb'] ?? ''),
                'lat' => is_numeric($lat) ? (float) $lat : null,
                'lng' => is_numeric($lng) ? (float) $lng : null,
            ]);
        }
    }

    private function carregarContatos(): void
    {
        if (!Schema::hasTable('transportadora_gps_contatos')) {
            return;
        }
        foreach (TransportadoraGpsContato::query()->get() as $contato) {
            $this->adicionarEmpresa([
                'cidade_id' => $this->cidadeId((string) $contato->cidade_id),
                'nome' => (string) $contato->nome,
                'endereco' => (string) ($contato->endereco ?? ''),
                'bairro' => (string) ($contato->bairro ?? ''),
                'lat' => null,
                'lng' => null,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $empresa
     */
    private function adicionarEmpresa(array $empresa): void
    {
        $cidadeId = (string) ($empresa['cidade_id'] ?? '');
        $nome = trim((string) ($empresa['nome'] ?? ''));
        if ($cidadeId === '' || $nome === '' || !isset(self::$empresasGps[$cidadeId])) {
            return;
        }
        $norm = $this->normalizar($nome);
        if (strlen($norm) < 4) {
            return;
        }
        $registro = [
            'nome' => $nome,
            'endereco' => $this->apresentarEndereco((string) ($empresa['endereco'] ?? '')),
            'bairro' => $this->apresentarEndereco((string) ($empresa['bairro'] ?? '')),
            'lat' => $empresa['lat'],
            'lng' => $empresa['lng'],
        ];
        $chave = $cidadeId.'|'.$norm;
        if (isset(self::$posicaoGps[$chave])) {
            $indice = self::$posicaoGps[$chave];
            self::$empresasGps[$cidadeId][$indice]['registro'] = $this->mesclar(
                self::$empresasGps[$cidadeId][$indice]['registro'],
                $registro
            );

            return;
        }
        self::$posicaoGps[$chave] = count(self::$empresasGps[$cidadeId]);
        self::$empresasGps[$cidadeId][] = [
            'norm' => $norm,
            'registro' => $registro,
        ];
    }

    /**
     * @param  array<string, mixed>  $atual
     * @param  array<string, mixed>  $novo
     * @return array<string, mixed>
     */
    private function mesclar(array $atual, array $novo): array
    {
        foreach (['endereco', 'bairro'] as $campo) {
            if (trim((string) ($atual[$campo] ?? '')) === '' && trim((string) ($novo[$campo] ?? '')) !== '') {
                $atual[$campo] = $novo[$campo];
            }
        }
        if (($atual['lat'] === null || $atual['lng'] === null) && $novo['lat'] !== null && $novo['lng'] !== null) {
            $atual['lat'] = $novo['lat'];
            $atual['lng'] = $novo['lng'];
        }

        return $atual;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function localizar(string $destinatario, ?string $cidadeId): ?array
    {
        $norm = $this->normalizar($destinatario);
        if (strlen($norm) < 6) {
            return null;
        }
        $cidades = $cidadeId !== null ? [$cidadeId] : array_keys(self::$exatosGps ?? []);
        foreach ($cidades as $cidade) {
            if (isset(self::$exatosGps[$cidade][$norm])) {
                return self::$exatosGps[$cidade][$norm];
            }
        }
        $tokens = preg_split('/\s+/', $norm) ?: [];
        for ($quantidade = count($tokens); $quantidade >= 1; $quantidade--) {
            $consulta = trim(implode(' ', array_slice($tokens, 0, $quantidade)));
            if (strlen($consulta) < 8) {
                break;
            }
            $melhor = null;
            $extraMelhor = PHP_INT_MAX;
            $empates = 0;
            $inicio = substr($consulta, 0, 8);
            foreach ($cidades as $cidade) {
                foreach (self::$porInicioGps[$cidade][$inicio] ?? [] as $item) {
                    $nome = $item['norm'];
                    if (str_starts_with($nome, $consulta)) {
                        $extra = strlen($nome) - strlen($consulta);
                    } elseif (strlen($nome) >= 8 && str_starts_with($consulta, $nome)) {
                        $extra = strlen($consulta) - strlen($nome);
                    } else {
                        continue;
                    }
                    if ($extra < $extraMelhor) {
                        $extraMelhor = $extra;
                        $melhor = $item['registro'];
                        $empates = 1;
                    } elseif ($extra === $extraMelhor) {
                        $empates++;
                    }
                }
            }
            if ($empates === 1 && $melhor !== null) {
                return $melhor;
            }
            if ($empates > 1) {
                return null;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $gps
     * @return array{lat: float, lng: float}|null
     */
    private function pontoEntrega(?array $gps, string $destino): ?array
    {
        if ($gps === null) {
            return null;
        }
        if (is_numeric($gps['lat'] ?? null) && is_numeric($gps['lng'] ?? null)) {
            return ['lat' => (float) $gps['lat'], 'lng' => (float) $gps['lng']];
        }
        $cidadeId = $this->cidadeId($destino);
        $bairro = $this->normalizar((string) ($gps['bairro'] ?? ''));
        if (($cidadeId === null || $cidadeId === 'alegrete') && $bairro !== '' && isset(self::$bairros[$bairro])) {
            return self::$bairros[$bairro];
        }

        return match ($cidadeId) {
            'alegrete' => ['lat' => -29.7831, 'lng' => -55.7919],
            'quarai' => ['lat' => -30.3875, 'lng' => -56.4514],
            'manoel_viana' => ['lat' => -29.5892, 'lng' => -55.4844],
            default => null,
        };
    }

    /**
     * @param  array{lat: float, lng: float}|null  $ponto
     * @return array{0: int, 1: float, 2: string, 3: int, 4: string}
     */
    private function chaveOrdem(string $endereco, string $bairro, ?array $ponto, string $destinatario): array
    {
        $logradouro = $this->logradouro($endereco);
        $logradouroOrdem = $logradouro === '' ? 'zzzz' : $logradouro;
        $numero = $this->numeroEndereco($endereco);
        $bairroNorm = $this->normalizar($bairro);
        if (str_contains($logradouro, 'nilo milano')) {
            $numeroOrdem = $numero === null
                ? 50000
                : ($numero >= self::NUMERO_PARTIDA
                    ? $numero - self::NUMERO_PARTIDA
                    : 100000 + (self::NUMERO_PARTIDA - $numero));

            return [0, 0.0, $logradouroOrdem, $numeroOrdem, $this->normalizar($destinatario)];
        }
        if ($bairroNorm === 'lara' || str_contains($bairroNorm, 'lara')) {
            return [1, 0.0, $logradouroOrdem, $numero ?? 99999, $this->normalizar($destinatario)];
        }
        if ($ponto !== null) {
            return [
                2,
                $this->distanciaKm(self::ORIGEM_LAT, self::ORIGEM_LNG, $ponto['lat'], $ponto['lng']),
                $logradouroOrdem,
                $numero ?? 99999,
                $this->normalizar($destinatario),
            ];
        }

        return [3, 0.0, $logradouroOrdem, $numero ?? 99999, $this->normalizar($destinatario)];
    }

    private function cidadeId(string $texto): ?string
    {
        $chave = Str::ascii(Str::lower($texto));
        if ($chave === 'quarai' || str_contains($chave, 'quarai')) {
            return 'quarai';
        }
        if (str_contains($chave, 'manoel')) {
            return 'manoel_viana';
        }
        if ($chave === 'alegrete' || str_contains($chave, 'alegrete')) {
            return 'alegrete';
        }

        return null;
    }

    private function normalizar(string $texto): string
    {
        $texto = Str::ascii(Str::lower($texto));
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto) ?? '';

        return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    }

    private function apresentarEndereco(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
        if ($texto !== '' && (mb_strtoupper($texto, 'UTF-8') === $texto || mb_strtolower($texto, 'UTF-8') === $texto)) {
            return mb_convert_case(mb_strtolower($texto, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return $texto;
    }

    private function logradouro(string $endereco): string
    {
        $texto = $this->normalizar($endereco);
        $texto = preg_replace('/\b\d{5}\d{3}\b/', ' ', $texto) ?? $texto;
        $texto = preg_replace('/\b\d+\b/', ' ', $texto) ?? $texto;

        return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    }

    private function numeroEndereco(string $endereco): ?int
    {
        $texto = preg_replace('/\b\d{5}-?\d{3}\b/', ' ', $endereco) ?? $endereco;
        if (!preg_match_all('/\b(\d{1,5})\b/', $texto, $encontrados) || ($encontrados[1] ?? []) === []) {
            return null;
        }

        return (int) $encontrados[1][count($encontrados[1]) - 1];
    }

    private function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
