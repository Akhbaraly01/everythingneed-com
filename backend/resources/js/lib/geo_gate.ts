import { geoApi, type GeoRealResult } from '@/lib/geo_api';

/**
 * Ask the backend to reverse-geocode the given real browser coordinates.
 * The backend uses Google (if a key is configured) and falls back to
 * BigDataCloud's free client endpoint, and compares the result with the
 * FeatureFlag-backed "gate" location (features.geo_country / geo_city).
 */
export async function locateUserReal(lat: number, lng: number): Promise<GeoRealResult | null> {
    try {
        const res = await geoApi.real(lat, lng);
        return res?.data ?? null;
    } catch {
        return null;
    }
}

export type { GeoRealResult };

