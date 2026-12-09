<?php

namespace App\Servicos;

use App\Exceptions\OperacaoException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MapaServico
{
    private static float $ultimo = 0;

    /** @var array<string, array{lat: float, lon: float}> */
    private static array $cache = [];

    public function localizar(string $consulta): array
    {
        $consulta = trim($consulta);
        if ($consulta === '') {
            throw new OperacaoException('Endereço vazio.');
        }

        $chave = mb_strtolower($consulta);
        if (isset(self::$cache[$chave])) {
            return self::$cache[$chave];
        }

        if (preg_match('/^(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)$/', $consulta, $encontrado)) {
            $lat = (float) $encontrado[1];
            $lon = (float) $encontrado[2];
            if ($lat < -90.0 || $lat > 90.0 || $lon < -180.0 || $lon > 180.0) {
                throw new OperacaoException('Coordenadas fora do intervalo válido.');
            }
            $ponto = ['lat' => $lat, 'lon' => $lon];
            self::$cache[$chave] = $ponto;

            return $ponto;
        }

        $espera = 1.1 - (microtime(true) - self::$ultimo);
        if (self::$ultimo > 0.0 && $espera > 0) {
            usleep((int) round($espera * 1000000));
        }

        self::$ultimo = microtime(true);
        $lista = $this->json('https://nominatim.openstreetmap.org/search', [
            'q' => $consulta,
            'format' => 'jsonv2',
            'limit' => 1,
            'countrycodes' => 'br',
        ]);
        $primeiro = $lista[0] ?? null;
        if (! is_array($primeiro) || ! isset($primeiro['lat'], $primeiro['lon'])) {
            throw new OperacaoException('Não encontrei esse endereço. Inclua rua, número e cidade, ou informe as coordenadas.');
        }

        $rank = (int) ($primeiro['place_rank'] ?? 0);
        if ($rank > 0 && $rank <= 16) {
            $encontrado = trim((string) ($primeiro['display_name'] ?? ''));
            if (mb_strlen($encontrado) > 90) {
                $encontrado = mb_substr($encontrado, 0, 90).'…';
            }
            $detalhe = $encontrado !== '' ? ' Encontrei: '.$encontrado.'.' : '';
            throw new OperacaoException('O endereço ficou amplo demais.'.$detalhe.' Informe rua, número e cidade, ou as coordenadas.');
        }

        $ponto = ['lat' => (float) $primeiro['lat'], 'lon' => (float) $primeiro['lon']];
        self::$cache[$chave] = $ponto;

        return $ponto;
    }

    /**
     * @param  array{lat: float, lon: float}  $origem
     * @param  list<array{cliente: string, endereco: string, lat: float, lon: float}>  $paradas
     * @return array{paradas: list<array<string, mixed>>, geometry: ?array, distancia_m: int, duracao_s: int}
     */
    public function otimizar(array $origem, array $paradas): array
    {
        $pontos = [sprintf('%.6f,%.6f', $origem['lon'], $origem['lat'])];
        foreach ($paradas as $parada) {
            $pontos[] = sprintf('%.6f,%.6f', $parada['lon'], $parada['lat']);
        }

        $url = 'https://router.project-osrm.org/trip/v1/driving/'.implode(';', $pontos);
        $resposta = $this->json($url, [
            'source' => 'first',
            'roundtrip' => 'false',
            'overview' => 'full',
            'geometries' => 'geojson',
        ]);

        if (($resposta['code'] ?? '') !== 'Ok') {
            throw new OperacaoException('O OSRM não devolveu uma rota. Código: '.($resposta['code'] ?? 'sem resposta').'.');
        }

        $waypoints = $resposta['waypoints'] ?? null;
        if (! is_array($waypoints) || count($waypoints) !== count($pontos)) {
            throw new OperacaoException('A resposta da rota não trouxe todas as paradas.');
        }
        if ((int) ($waypoints[0]['waypoint_index'] ?? -1) !== 0) {
            throw new OperacaoException('A partida não ficou como primeiro ponto da rota.');
        }

        $ordenadas = [];
        foreach ($waypoints as $index => $waypoint) {
            if (! is_array($waypoint) || ! isset($waypoint['waypoint_index'], $waypoint['location']) || ! is_array($waypoint['location'])) {
                $quem = $index === 0 ? 'O ponto de partida' : 'A parada '.$index;
                throw new OperacaoException($quem.' não entrou na rota. Ajuste o endereço ou as coordenadas.');
            }
            $afastamento = (float) ($waypoint['distance'] ?? 0);
            if ($afastamento > 2500) {
                $quem = $index === 0
                    ? 'O ponto de partida'
                    : 'A parada '.$index.' ('.$paradas[$index - 1]['cliente'].')';
                throw new OperacaoException($quem.' ficou a '.(int) round($afastamento).' m da via. Ajuste o endereço ou informe as coordenadas.');
            }
            if ($index === 0) {
                continue;
            }
            $parada = $paradas[$index - 1];
            $parada['ordem'] = (int) $waypoint['waypoint_index'];
            $ordenadas[] = $parada;
        }

        usort($ordenadas, static fn (array $a, array $b): int => $a['ordem'] <=> $b['ordem']);
        $trip = $resposta['trips'][0] ?? null;
        if (! is_array($trip)) {
            throw new OperacaoException('A resposta da rota veio sem o trajeto.');
        }

        return [
            'paradas' => $ordenadas,
            'geometry' => $this->geometria($trip['geometry'] ?? null),
            'distancia_m' => (int) round((float) ($trip['distance'] ?? 0)),
            'duracao_s' => (int) round((float) ($trip['duration'] ?? 0)),
        ];
    }

    private function json(string $url, array $consulta = []): array
    {
        try {
            $resposta = Http::timeout(45)
                ->connectTimeout(25)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'Logistica/1.0 (sistema local de rotas)',
                ])
                ->get($url, $consulta);
        } catch (ConnectionException $excecao) {
            throw new OperacaoException('Falha de rede ao consultar o mapa: '.$excecao->getMessage(), 0, $excecao);
        }

        if ($resposta->status() === 429) {
            throw new OperacaoException('O serviço de mapas pediu uma pausa. Espere um minuto e tente de novo.');
        }
        if (! $resposta->successful()) {
            throw new OperacaoException('O serviço de mapas respondeu com HTTP '.$resposta->status().'.');
        }

        $json = $resposta->json();
        if (! is_array($json)) {
            throw new OperacaoException('Resposta inválida do serviço de mapas.');
        }

        return $json;
    }

    private function geometria(mixed $geometry): ?array
    {
        if (is_array($geometry) && isset($geometry['coordinates']) && is_array($geometry['coordinates'])) {
            return $geometry;
        }
        if (! is_string($geometry) || $geometry === '') {
            return null;
        }

        return [
            'type' => 'LineString',
            'coordinates' => $this->decodificarPolyline($geometry),
        ];
    }

    /**
     * @return list<array{0: float, 1: float}>
     */
    private function decodificarPolyline(string $encoded): array
    {
        $pontos = [];
        $indice = 0;
        $lat = 0;
        $lon = 0;
        $tamanho = strlen($encoded);
        while ($indice < $tamanho) {
            $lat += $this->valorPolyline($encoded, $indice);
            $lon += $this->valorPolyline($encoded, $indice);
            $pontos[] = [$lon / 1e5, $lat / 1e5];
        }

        return $pontos;
    }

    private function valorPolyline(string $encoded, int &$indice): int
    {
        $resultado = 0;
        $turno = 0;
        do {
            $byte = ord($encoded[$indice]) - 63;
            $indice++;
            $resultado |= ($byte & 0x1F) << $turno;
            $turno += 5;
        } while ($byte >= 0x20);

        return ($resultado & 1) ? ~($resultado >> 1) : ($resultado >> 1);
    }
}
