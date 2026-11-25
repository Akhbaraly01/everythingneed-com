<?php

namespace Database\Seeders;

use App\Models\GeoCity;
use App\Models\GeoCountry;
use App\Models\GeoState;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $base = base_path('resources/data/geo');
        $t0 = microtime(true);

        DB::transaction(function () use ($base, $t0) {
            DB::table('geo_countries')->delete();

            $countryChunks = [];
            foreach ($this->rows("{$base}/countries.csv") as $r) {
                $countryChunks[] = [
                    'name' => $r['name'] ?? '',
                    'code' => $r['iso2'] ?? '',
                    'emoji' => $r['emoji'] ?? $this->flagFromCode($r['iso2'] ?? ''),
                    'latitude' => ($r['latitude'] ?? '') !== '' ? $r['latitude'] : null,
                    'longitude' => ($r['longitude'] ?? '') !== '' ? $r['longitude'] : null,
                    'attribution' => 'dr5hn/countries-states-cities-database (ODbL-1.0)',
                ];
                if (count($countryChunks) >= 500) {
                    DB::table('geo_countries')->insertOrIgnore($countryChunks);
                    $countryChunks = [];
                }
            }
            if ($countryChunks) {
                DB::table('geo_countries')->insertOrIgnore($countryChunks);
            }
            $this->out("countries: " . DB::table('geo_countries')->count());

            $countriesByCode = GeoCountry::query()->get(['id', 'code'])->keyBy('code');

            DB::table('geo_states')->delete();
            $seenStates = [];
            $stateBatch = [];
            $dr5hnStates = [];
            foreach ($this->rows("{$base}/states.csv") as $r) {
                $dr5hnStates[(string) ($r['id'] ?? '')] = $r['name'] ?? '';
                $country = $countriesByCode[$r['country_code'] ?? '']
                    ?? GeoCountry::query()->where('id', (int) ($r['country_id'] ?? 0))->first()
                    ?? $countriesByCode[$r['country_name'] ?? '']
                    ?? null;
                if (! $country) {
                    continue;
                }
                $key = $country->id . ':' . strtolower(trim((string) ($r['name'] ?? '')));
                if (isset($seenStates[$key])) {
                    continue;
                }
                $seenStates[$key] = true;
                $stateBatch[] = [
                    'name' => $r['name'] ?? '',
                    'country_id' => $country->id,
                    'code' => $r['iso3166_2'] ?? null,
                    'iso3166_2' => $r['iso3166_2'] ?? null,
                    'latitude' => ($r['latitude'] ?? '') !== '' ? $r['latitude'] : null,
                    'longitude' => ($r['longitude'] ?? '') !== '' ? $r['longitude'] : null,
                    'attribution' => 'dr5hn/countries-states-cities-database (ODbL-1.0)',
                ];
                if (count($stateBatch) >= 500) {
                    DB::table('geo_states')->insertOrIgnore($stateBatch);
                    $stateBatch = [];
                }
            }
            if ($stateBatch) {
                DB::table('geo_states')->insertOrIgnore($stateBatch);
            }
            $this->out("states: " . DB::table('geo_states')->count());

            DB::table('geo_cities')->delete();
            $cityBatch = [];
            $seenCities = [];
            foreach ($this->rows("{$base}/cities_dup.csv") as $r) {
                $country = $countriesByCode[$r['country'] ?? ''] ?? null;
                if (! $country) {
                    continue;
                }
                $stateId = null;
                if (($r['state'] ?? '') !== '') {
                    $stateId = GeoState::query()
                        ->where('country_id', $country->id)
                        ->where('name', $r['state'])
                        ->value('id');
                    $stateId ??= GeoState::query()
                        ->where('country_id', $country->id)
                        ->whereRaw('lower(name) like lower(?)', ["%{$r['state']}%"])
                        ->value('id');
                }
                $name = $r['name'] ?? '';
                $key = $country->id . ':' . ($stateId ?? '-') . ':' . strtolower($name);
                if ($name !== '' && isset($seenCities[$key])) {
                    continue;
                }
                $seenCities[$key] = true;
                $cityBatch[] = [
                    'name' => $name,
                    'country_id' => $country->id,
                    'state_id' => $stateId,
                    'latitude' => ($r['lat'] ?? '') !== '' ? $r['lat'] : null,
                    'longitude' => ($r['lng'] ?? '') !== '' ? $r['lng'] : null,
                    'attribution' => 'joelacus/world-cities (CC BY 4.0)',
                ];
                if (count($cityBatch) >= 500) {
                    DB::table('geo_cities')->insertOrIgnore($cityBatch);
                    $cityBatch = [];
                }
            }
            if ($cityBatch) {
                DB::table('geo_cities')->insertOrIgnore($cityBatch);
            }
            $this->out("cities: " . DB::table('geo_cities')->count());

            // Link stateless cities to the nearest state by haversine distance.
            // Applied to every country that has states + lat/lng cities (NG, GH, …).
            $this->linkStatelessCitiesToStates();
            $this->out(sprintf('geo seed took %.1fs', microtime(true) - $t0));
        });

        $ng = GeoCountry::query()->where('code', 'NG')->first();
        if ($ng) {
            $ngStates = $ng->states()->count();
            $ngCities = $ng->cities()->count();
            $bauchi = $ng->cities()->whereHas('state', fn ($q) => $q->where('name', 'Bauchi'))->count();
            $kano = $ng->cities()->whereHas('state', fn ($q) => $q->where('name', 'Kano'))->count();
            $this->command?->info("NG: states={$ngStates} cities={$ngCities} Bauchi={$bauchi} Kano={$kano}");
        }
    }

    private function linkStatelessCitiesToStates(): void
    {
        // Raw rows + chunking keep this O(cities × states) computation from
        // hydrating hundreds of thousands of Eloquent models during seeding.
        $countries = DB::table('geo_countries as c')
            ->join('geo_cities as ci', 'ci.country_id', '=', 'c.id')
            ->whereNull('ci.state_id')
            ->whereNotNull('c.latitude')
            ->select('c.id', 'c.code')
            ->distinct()
            ->get();

        foreach ($countries as $country) {
            $states = DB::table('geo_states')
                ->where('country_id', $country->id)
                ->whereNotNull('latitude')
                ->select('id', 'latitude', 'longitude')
                ->get();
            if ($states->isEmpty()) {
                continue;
            }

            $prepared = $states->map(fn ($s) => [
                'id' => $s->id,
                'lat' => (float) $s->latitude,
                'lng' => (float) $s->longitude,
            ])->all();

            $byState = [];
            DB::table('geo_cities')
                ->where('country_id', $country->id)
                ->whereNull('state_id')
                ->whereNotNull('latitude')
                ->select('id', 'latitude', 'longitude')
                ->orderBy('id')
                ->chunkById(2000, function ($cities) use ($prepared, &$byState) {
                    foreach ($cities as $city) {
                        $best = null;
                        $bestD = 1e18;
                        foreach ($prepared as $state) {
                            $d = $this->haversine(
                                (float) $city->latitude,
                                (float) $city->longitude,
                                $state['lat'],
                                $state['lng'],
                            );
                            if ($d < $bestD) {
                                $bestD = $d;
                                $best = $state['id'];
                            }
                        }
                        if ($best !== null) {
                            $byState[$best][] = $city->id;
                        }
                    }
                });

            foreach ($byState as $stateId => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('geo_cities')->whereIn('id', $chunk)->update(['state_id' => $stateId]);
                }
            }
            $this->out(sprintf('[%s] linked %d cities to %d states', $country->code, array_sum(array_map('count', $byState)), count($byState)));
        }
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = fn (float $d): float => $d * M_PI / 180;
        $dLat = $rad($lat2 - $lat1);
        $dLng = $rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos($rad($lat1)) * cos($rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($a)));
    }

    private function out(string $msg): void
    {
        $this->command?->line($msg);
    }

    private function rows(string $file): array
    {
        $handle = @fopen($file, 'r');
        if ($handle === false) {
            return [];
        }
        $header = fgetcsv($handle);
        $rows = [];
        while (($r = fgetcsv($handle)) !== false) {
            $row = array_combine($header, $r);
            if (is_array($row)) {
                $rows[] = $row;
            }
        }
        fclose($handle);

        return $rows;
    }

    private function flagFromCode(string $iso2): string
    {
        $iso2 = strtoupper(trim($iso2));
        if (strlen($iso2) !== 2 || ! ctype_alpha($iso2)) {
            return '';
        }

        return mb_chr(0x1F1E6 + (ord($iso2[0]) - 65)) . mb_chr(0x1F1E6 + (ord($iso2[1]) - 65));
    }
}
