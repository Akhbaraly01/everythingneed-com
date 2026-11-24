import { geoApi, type GeoCity, type GeoCountry, type GeoState } from '@/lib/geo_api';

let countriesPromise: Promise<GeoCountry[]> | null = null;
const cache: Record<string, unknown> = {};

function get<T>(key: string, fn: () => Promise<T>): Promise<T> {
    if (cache[key] === undefined) {
        cache[key] = fn();
    }
    return cache[key] as Promise<T>;
}

export function geoCountries(): Promise<GeoCountry[]> {
    return countriesPromise ??= geoApi.countries();
}

export function geoStates(country: string): Promise<GeoState[]> {
    return get(`s:${country}`, () => geoApi.states(country));
}

export function geoCities(stateId: number): Promise<GeoCity[]> {
    return get(`c:${stateId}`, () => geoApi.cities(stateId));
}

export function geoCitiesSearch(stateId: number, q: string): Promise<GeoCity[]> {
    return get(`cs:${stateId}:${q}`, () => geoApi.citiesSearch(stateId, q));
}

export function geoSearchStates(country: string, q: string): Promise<GeoState[]> {
    return get(`ss:${country}:${q}`, () => geoApi.searchStates(country, q));
}

export function geoSearchCities(country: string, q: string): Promise<GeoCity[]> {
    return get(`sc:${country}:${q}`, () => geoApi.searchCities(country, q));
}
