<?php

namespace Tests\Feature\Geo;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GeoSearchTest extends TestCase
{
    public function test_search_endpoints_accept_query_parameter(): void
    {
        $countryId = DB::table('geo_countries')->insertGetId([
            'name' => 'Testland',
            'code' => 'TL',
            'emoji' => '🏳️',
            'latitude' => 0,
            'longitude' => 0,
        ]);
        $stateId = DB::table('geo_states')->insertGetId([
            'name' => 'Ashanti',
            'country_id' => $countryId,
            'latitude' => 0,
            'longitude' => 0,
        ]);
        DB::table('geo_cities')->insertGetId([
            'name' => 'Kumasi',
            'country_id' => $countryId,
            'state_id' => $stateId,
            'latitude' => 0,
            'longitude' => 0,
        ]);

        $this->getJson('/api/geo/states/TL')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Ashanti']);

        $this->getJson('/api/geo/search-states/TL?q=Ash')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Ashanti']);

        $this->getJson('/api/geo/search-cities/TL?q=Kuma')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Kumasi']);

        $this->getJson('/api/geo/cities/' . $stateId . '/search?q=Kuma')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Kumasi']);
    }
}
