<?php

namespace App\Http\Controllers\Api;

use App\Data\Geo\GeoStore;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeoController extends Controller
{
    public function countries(): JsonResponse
    {
        return response()->json(['data' => GeoStore::countries()]);
    }

    public function states(string $country): JsonResponse
    {
        return response()->json(['data' => GeoStore::states($country)]);
    }

    public function cities(string $state): JsonResponse
    {
        $stateId = (int) $state;

        return response()->json(['data' => GeoStore::cities($stateId)]);
    }

    public function citiesSearch(Request $request, string $state): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        return response()->json(['data' => $q !== '' ? GeoStore::citiesSearch((int) $state, $q) : collect()]);
    }

    public function searchStates(Request $request, string $country): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $country = GeoStore::countryByCode($country);

        return response()->json(['data' => ($country && $q !== '') ? GeoStore::searchStates($country->id, $q) : collect()]);
    }

    public function searchCities(Request $request, string $country): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $country = GeoStore::countryByCode($country);

        return response()->json(['data' => ($country && $q !== '') ? GeoStore::searchCities($country->id, $q) : collect()]);
    }

    public function real(Request $request): JsonResponse
    {
        $body = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ], ['lat.required' => 'Latitude required', 'lng.required' => 'Longitude required']);

        $real = GeoStore::realReverseGeocode((float) $body['lat'], (float) $body['lng']);

        if (! $real) {
            return response()->json(['data' => null, 'error' => 'geocode_failed']);
        }

        return response()->json([
            'data' => $real,
            'compare' => GeoStore::compareRealWithGate($real),
        ]);
    }

    public function gate(): JsonResponse
    {
        return response()->json(['data' => GeoStore::gateInfo()]);
    }
}
