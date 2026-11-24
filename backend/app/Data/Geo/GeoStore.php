<?php

namespace App\Data\Geo;

use App\Models\GeoCity;
use App\Models\GeoCountry;
use App\Models\GeoState;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Settings\Entities\FeatureFlag;

class GeoStore
{
    // ------------------------------------------------------------------
    // Read paths
    // ------------------------------------------------------------------

    public static function countries(): Collection
    {
        return GeoCountry::query()->orderBy('name')->get();
    }

    public static function countryById(int $id): ?GeoCountry
    {
        return GeoCountry::query()->find($id);
    }

    public static function countryByCode(string $code): ?GeoCountry
    {
        $code = Str::upper(trim($code));
        if (strlen($code) !== 2) {
            return null;
        }

        return GeoCountry::query()->where('code', $code)->first();
    }

    public static function states(string $country): Collection
    {
        $country = self::countryByCode($country);

        return $country ? $country->states()->orderBy('name')->get() : collect();
    }

    public static function stateById(int $id): ?GeoState
    {
        return GeoState::query()->find($id);
    }

    public static function cities(int $stateId): Collection
    {
        return GeoCity::query()->where('state_id', $stateId)->orderBy('name')->get();
    }

    public static function citiesOfCountry(int $countryId): Collection
    {
        return GeoCity::query()->where('country_id', $countryId)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Collection<int, GeoCity>>
     */
    public static function citiesGroupedByState(int $countryId): Collection
    {
        return GeoCity::query()
            ->where('country_id', $countryId)
            ->orderBy('state_id')
            ->orderBy('name')
            ->get()
            ->groupBy('state_id');
    }

    public static function citiesSearch(int $stateId, string $q): Collection
    {
        $q = trim($q);

        if ($q === '') {
            return self::cities($stateId);
        }

        return GeoCity::query()
            ->where('state_id', $stateId)
            ->whereRaw('lower(name) LIKE lower(?)', ["%{$q}%"])
            ->orderBy('name')
            ->limit(200)
            ->get();
    }

    public static function searchStates(int $countryId, string $q): Collection
    {
        $q = trim($q);

        return GeoState::query()
            ->where('country_id', $countryId)
            ->whereRaw('lower(name) LIKE lower(?)', ["%{$q}%"])
            ->orderBy('name')
            ->get();
    }

    public static function searchCities(int $countryId, string $q): Collection
    {
        $q = trim($q);

        if ($q === '') {
            return collect();
        }

        return GeoCity::query()
            ->where('country_id', $countryId)
            ->whereRaw('lower(name) LIKE lower(?)', ["%{$q}%"])
            ->orderBy('name')
            ->limit(200)
            ->get();
    }

    // ------------------------------------------------------------------
    // Geo services
    // ------------------------------------------------------------------

    public static function nearestCity(float $lat, float $lng): ?array
    {
        $best = null;
        $bestD = 1e18;

        foreach (GeoCity::query()->whereNotNull('latitude')->get() as $city) {
            $d = self::haversine($lat, $lng, (float) $city->latitude, (float) $city->longitude);
            if ($d < $bestD) {
                $bestD = $d;
                $best = $city;
            }
        }

        if (! $best || $bestD > 500) {
            return null;
        }

        $state = $best->state ?? null;
        $country = $best->country ?? null;

        return [
            'country' => $country ? ['id' => $country->id, 'name' => $country->name, 'code' => $country->code, 'emoji' => $country->emoji] : null,
            'state' => $state ? ['id' => $state->id, 'name' => $state->name] : null,
            'city' => $best->name,
            'lat' => (float) $best->latitude,
            'lng' => (float) $best->longitude,
            'distanceKm' => round($bestD, 1),
        ];
    }

    public static function realReverseGeocode(float $lat, float $lng): ?array
    {
        // 1) Google Geocoding API when a key is configured.
        $google = config('services.google.maps_api_key') ?: env('GOOGLE_MAPS_API_KEY');
        if ($google) {
            $r = self::safeHttpGet('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => "{$lat},{$lng}",
                'key' => $google,
            ]);
            $country = $r ? self::matchCountry(self::firstMatchingComponent($r, ['country', 'country_code']) ?? '') : null;
            if ($country) {
                $state = self::matchState($country, self::firstMatchingComponent($r, ['administrative_area_level_1']) ?? '');
                $cityName = self::pick($r, ['locality', 'postal_town', 'sublocality_level_1']);
                $city = self::matchCity($state, $cityName);
                [$state, $city] = self::fillNearest($country, $state, $city, $lat, $lng);

                return [
                    'country' => self::packCountry($country),
                    'state' => $state ? ['id' => $state->id, 'name' => $state->name] : null,
                    'city' => $city?->name ?? $cityName,
                    'address' => self::formattedAddress(
                        array_filter([
                            self::pick($r, ['street_number', 'route']),
                            $city?->name ?? $cityName,
                            $state?->name,
                            $country->name,
                        ]),
                    ),
                    'lat' => $lat,
                    'lng' => $lng,
                    'source' => 'google',
                ];
            }
        }

        // 2) BigDataCloud free reverse geocoding (no key required).
        $r = self::safeHttpGet('https://api.bigdatacloud.net/data/reverse-geocode-client', [
            'latitude' => $lat,
            'longitude' => $lng,
            'localityLanguage' => 'en',
        ]);

        if ($r) {
            $country = self::matchCountry($r['countryCode'] ?? '') ?? self::matchCountry($r['countryName'] ?? '');
            if (! $country) {
                // Last resort: nearest city by coordinates resolves the country.
                $nearest = self::nearestCity($lat, $lng);
                if (! $nearest) {
                    return null;
                }
                $country = self::countryById((int) $nearest['country']['id']);
            }
            if ($country) {
                $subdivision = $r['principalSubdivision'] ?? '';
                $subdivisionCode = $r['principalSubdivisionCode'] ?? '';
                // BDC often exposes a richer admin chain in localityInfo.
                foreach ((array) ($r['localityInfo']['administrative'] ?? []) as $admin) {
                    if (! is_array($admin)) {
                        continue;
                    }
                    $level = (int) ($admin['adminLevel'] ?? 0);
                    if ($subdivision === '' && in_array($level, [1, 4], true)) {
                        $subdivision = (string) ($admin['name'] ?? '');
                    }
                    if ($subdivisionCode === '' && ! empty($admin['isoCode'])) {
                        $subdivisionCode = (string) $admin['isoCode'];
                    }
                }

                $state = self::matchState($country, $subdivision) ?? self::matchState($country, $subdivisionCode);
                $cityName = self::pick($r, ['city', 'locality', 'principalSubdivision']);
                $city = self::matchCity($state, $cityName);
                [$state, $city] = self::fillNearest($country, $state, $city, $lat, $lng);

                return [
                    'country' => self::packCountry($country),
                    'state' => $state ? ['id' => $state->id, 'name' => $state->name] : null,
                    'city' => $city?->name ?? $cityName,
                    'address' => self::formattedAddress(array_filter([
                        $city?->name ?? $cityName,
                        $state?->name,
                        $country->name,
                    ])),
                    'lat' => $lat,
                    'lng' => $lng,
                    'source' => 'bigdatacloud',
                ];
            }
        }

        // 3) Offline fallback: closest known city by coordinates (never a fake city).
        $nearest = self::nearestCity($lat, $lng);
        if (! $nearest) {
            return null;
        }
        $country = self::countryById((int) $nearest['country']['id']);

        return [
            'country' => self::packCountry($country),
            'state' => $nearest['state'] ? ['id' => $nearest['state']['id'], 'name' => $nearest['state']['name']] : null,
            'city' => $nearest['city'],
            'address' => self::formattedAddress(array_filter([
                $nearest['city'],
                $nearest['state']['name'] ?? null,
                $country?->name,
            ])),
            'lat' => $lat,
            'lng' => $lng,
            'source' => 'map-nearest-city',
            'distanceKm' => $nearest['distanceKm'],
        ];
    }

    public static function nearestCityAsync(float $lat, float $lng): ?array
    {
        return self::nearestCity($lat, $lng);
    }

    public static function realReverseGeocodeAsync(float $lat, float $lng): ?array
    {
        return self::realReverseGeocode($lat, $lng);
    }

    public static function gateInfo(): array
    {
        return FeatureFlag::query()->where('is_enabled', true)
            ->get()
            ->mapWithKeys(fn (FeatureFlag $f) => [
                $f->key => ['enabled' => true, 'default' => $f->default_value],
            ])
            ->all();
    }

    public static function compareRealWithGate(array $real): array
    {
        $gate = self::gateInfo();
        $gateCountry = $gate['geo_country'] ?? null;
        $gateCity = $gate['geo_city'] ?? null;

        $realCountry = $real['country']['code'] ?? null;
        $realCity = $real['city'] ?? null;

        $sameCountry = $gateCountry && $realCountry && Str::upper($gateCountry) === Str::upper($realCountry);
        $sameCity = $gateCity && $realCity && Str::upper($gateCity) === Str::upper($realCity);

        return [
            'same_country' => $sameCountry,
            'same_city' => $sameCity,
            'diff' => ! $sameCountry || ! $sameCity ? "gate: {$gateCountry} / {$gateCity} vs real: {$realCountry} / {$realCity}" : 'gate and real location match',
        ];
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    // ------------------------------------------------------------------
    // Matching helpers (case-insensitive, ISO-aware, coordinate-aware)
    // ------------------------------------------------------------------

    private static function normalize(string $value): string
    {
        $value = Str::lower(trim($value));
        if (function_exists('transliterator_transliterate')) {
            $value = (string) (transliterator_transliterate('Any-Latin; Latin-ASCII', $value) ?: $value);
        }
        $value = (string) preg_replace('/[\x{0300}-\x{036f}]/u', '', $value);

        return (string) preg_replace('/[^a-z0-9]+/', ' ', $value);
    }

    private static function matchCountry(string $value): ?GeoCountry
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^[A-Za-z]{2}$/', $value)) {
            $country = self::countryByCode($value);
            if ($country) {
                return $country;
            }
        }

        $normalized = self::normalize($value);
        $aliases = [
            'united states of america' => 'united states',
            'u s a' => 'united states',
            'uk' => 'united kingdom',
            'great britain' => 'united kingdom',
            'u a e' => 'united arab emirates',
        ];
        $normalized = $aliases[$normalized] ?? $normalized;

        return GeoCountry::query()
            ->whereRaw('lower(name) = ?', [$normalized])
            ->orWhereRaw('lower(name) like ?', [$normalized.'%'])
            ->orWhereRaw("replace(lower(name), '.', '') = ?", [$normalized])
            ->orderByRaw('length(name) asc')
            ->first();
    }

    private static function matchState(GeoCountry $country, string $value): ?GeoState
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // ISO 3166-2 codes (NG-LA, US-CA, GH-AA) are the most reliable.
        $byCode = $country->states()
            ->whereRaw('lower(code) = ?', [Str::lower($value)])
            ->orWhereRaw('lower(iso3166_2) = ?', [Str::lower($value)])
            ->first();
        if ($byCode) {
            return $byCode;
        }

        $normalized = self::normalize($value);
        if ($normalized === '') {
            return null;
        }
        $clean = (string) preg_replace('/\b(state|region|province|district|federal capital territory|fct|city)\b/', '', $normalized);
        $clean = trim($clean);

        $states = $country->states()->get();
        foreach ($states as $state) {
            $stateName = self::normalize($state->name);
            if ($stateName === $normalized || $stateName === $clean) {
                return $state;
            }
        }
        foreach ($states as $state) {
            $stateName = self::normalize($state->name);
            $stateCode = self::normalize((string) ($state->code ?? '') . ' ' . (string) ($state->iso3166_2 ?? ''));
            if (($clean !== '' && str_contains($stateName, $clean)) || ($normalized !== '' && str_contains($normalized, $stateName)) || ($clean !== '' && str_contains($stateCode, $clean))) {
                return $state;
            }
        }

        return null;
    }

    private static function matchCity(?GeoState $state, string $value): ?GeoCity
    {
        $value = trim($value);
        if (! $state || $value === '') {
            return null;
        }
        $normalized = self::normalize($value);
        $cities = $state->cities()->get();
        foreach ($cities as $city) {
            if (self::normalize($city->name) === $normalized) {
                return $city;
            }
        }
        foreach ($cities as $city) {
            $cityName = self::normalize($city->name);
            if ($cityName !== '' && (str_contains($cityName, $normalized) || str_contains($normalized, $cityName))) {
                return $city;
            }
        }

        return null;
    }

    /** @return array{0: ?GeoState, 1: ?GeoCity} */
    private static function fillNearest(GeoCountry $country, ?GeoState $state, ?GeoCity $city, float $lat, float $lng): array
    {
        if ($state && $city) {
            return [$state, $city];
        }
        $nearest = self::nearestCityInCountry($country, $lat, $lng);
        if (! $nearest) {
            return [$state, $city];
        }

        return [
            $state ?? $nearest->state,
            $city ?? $nearest,
        ];
    }

    private static function nearestCityInCountry(GeoCountry $country, float $lat, float $lng): ?GeoCity
    {
        $best = null;
        $bestD = 1e18;
        foreach ($country->cities()->whereNotNull('latitude')->get() as $city) {
            $d = self::haversine($lat, $lng, (float) $city->latitude, (float) $city->longitude);
            if ($d < $bestD) {
                $bestD = $d;
                $best = $city;
            }
        }

        return $bestD <= 500 ? $best : null;
    }

    private static function formattedAddress(array $parts): string
    {
        $unique = [];
        $out = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '' && ! in_array(self::normalize($part), $unique, true)) {
                $unique[] = self::normalize($part);
                $out[] = $part;
            }
        }

        return implode(', ', $out ?? []);
    }

    private static function packCountry(?GeoCountry $c): ?array
    {
        return $c ? ['id' => $c->id, 'name' => $c->name, 'code' => $c->code, 'emoji' => $c->emoji] : null;
    }

    private static function resolveCountry(string $code): ?GeoCountry
    {
        return self::countryByCode(Str::upper(trim($code)));
    }

    private static function pick(array $arr, array $keys, string $default = ''): string
    {
        foreach ($keys as $k) {
            if (! empty($arr[$k]) && is_string($arr[$k])) {
                return trim((string) $arr[$k]);
            }
        }

        return $default;
    }

    private static function firstMatchingComponent(array $arr, array $types): ?string
    {
        foreach ($arr as $v) {
            if (is_array($v) && isset($v['types']) && array_intersect($types, (array) $v['types'])) {
                $name = $v['long_name'] ?? $v['short_name'] ?? null;
                if ($name) {
                    return $name;
                }
            }
        }

        return null;
    }

    private static function safeHttpGet(string $url, array $params): ?array
    {
        try {
            $r = Http::timeout(8)->get($url, $params);

            return $r->ok() ? $r->json() : null;
        } catch (\Throwable $e) {
            Log::warning('geo geocode failed: ' . $e->getMessage());

            return null;
        }
    }

    private static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = fn (float $d): float => $d * M_PI / 180;
        $dLat = $rad($lat2 - $lat1);
        $dLng = $rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos($rad($lat1)) * cos($rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($a)));
    }
}
