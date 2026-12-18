<?php

namespace App\Service;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class MeteoService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
    ) {
    }

    public function pourVille(string $ville): ?array
    {
        $ville = trim($ville);
        $cle = 'meteo.'.hash('sha256', mb_strtolower($ville));

        return $this->cache->get($cle, function (ItemInterface $item, bool &$save) use ($ville): ?array {
            $item->expiresAfter(900);

            $recherche = $this->httpClient->request(
                'GET',
                'https://geocoding-api.open-meteo.com/v1/search',
                [
                    'query' => [
                        'name' => $ville,
                        'count' => 1,
                        'language' => 'fr',
                    ],
                    'timeout' => 5,
                ],
            )->toArray();

            $lieu = $recherche['results'][0] ?? null;

            if ($lieu === null) {
                $save = false;

                return null;
            }

            $meteo = $this->httpClient->request(
                'GET',
                'https://api.open-meteo.com/v1/forecast',
                [
                    'query' => [
                        'latitude' => $lieu['latitude'],
                        'longitude' => $lieu['longitude'],
                        'current' => 'temperature_2m,weather_code',
                    ],
                    'timeout' => 5,
                ],
            )->toArray();

            return [
                'ville' => $lieu['name'],
                'pays' => $lieu['country'] ?? null,
                'temperature_c' => $meteo['current']['temperature_2m'],
                'code_meteo' => $meteo['current']['weather_code'],
            ];
        });
    }
}