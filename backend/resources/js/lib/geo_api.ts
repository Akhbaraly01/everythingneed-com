import { api, rows } from '@/lib/api';

export type GeoCountry = { id: number; name: string; code: string; emoji: string | null };
export type GeoState = { id: number; name: string; country_id: number; code?: string | null; iso3166_2?: string | null };
export type GeoCity = { id: number; name: string; country_id: number; state_id?: number | null; latitude?: string | null; longitude?: string | null };
export type GeoRealResult = {
    country?: GeoCountry | string | null;
    state?: GeoState | string | null;
    city?: string;
    address?: string;
    lat?: number;
    lng?: number;
    source?: string;
    compare?: { same_country: boolean; same_city: boolean; diff: string };
};

export const geoApi = {
    countries: () => api.get<{ data: GeoCountry[] }>('/api/geo/countries').then((r) => rows(r)),
    states: (country: string) => api.get<{ data: GeoState[] }>(`/api/geo/states/${country}`).then((r) => rows(r)),
    cities: (state: number) => api.get<{ data: GeoCity[] }>(`/api/geo/cities/${state}`).then((r) => rows(r)),
    citiesSearch: (state: number, q: string) =>
        api.get<{ data: GeoCity[] }>(`/api/geo/cities/${state}/search`, { params: { q } }).then((r) => rows(r)),
    searchStates: (country: string, q: string) =>
        api.get<{ data: GeoState[] }>(`/api/geo/search-states/${country}`, { params: { q } }).then((r) => rows(r)),
    searchCities: (country: string, q: string) =>
        api.get<{ data: GeoCity[] }>(`/api/geo/search-cities/${country}`, { params: { q } }).then((r) => rows(r)),
    gate: () => api.get<{ data: Record<string, unknown> }>('/api/geo/gate'),
    real: (lat: number, lng: number) => api.post<{ data: GeoRealResult; compare?: unknown }>('/api/geo/real', { lat, lng }),
};
