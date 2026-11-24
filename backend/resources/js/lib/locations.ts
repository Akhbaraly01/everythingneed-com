export type Country = { code: string; name: string; emoji: string; states: State[] };
export type State = { code: string; name: string; cities: City[] };
export type City = { name: string; lat?: number; lng?: number };

export const LOCATIONS: Country[] = [
  {
    code: 'US', name: 'United States', emoji: '🇺🇸',
    states: [
      { code: 'CA', name: 'California', cities: [{ name: 'Los Angeles', lat: 34.05, lng: -118.24 }, { name: 'San Francisco', lat: 37.77, lng: -122.42 }, { name: 'San Diego', lat: 32.72, lng: -117.16 }, { name: 'Sacramento', lat: 38.58, lng: -121.49 }] },
      { code: 'NY', name: 'New York', cities: [{ name: 'New York City', lat: 40.71, lng: -74.0 }, { name: 'Buffalo', lat: 42.89, lng: -78.88 }, { name: 'Rochester', lat: 43.16, lng: -77.61 }] },
      { code: 'TX', name: 'Texas', cities: [{ name: 'Houston', lat: 29.76, lng: -95.37 }, { name: 'Austin', lat: 30.27, lng: -97.74 }, { name: 'Dallas', lat: 32.78, lng: -96.8 }] },
      { code: 'FL', name: 'Florida', cities: [{ name: 'Miami', lat: 25.76, lng: -80.19 }, { name: 'Orlando', lat: 28.54, lng: -81.38 }, { name: 'Tampa', lat: 27.95, lng: -82.46 }] },
    ],
  },
  {
    code: 'GB', name: 'United Kingdom', emoji: '🇬🇧',
    states: [
      { code: 'ENG', name: 'England', cities: [{ name: 'London', lat: 51.51, lng: -0.13 }, { name: 'Manchester', lat: 53.48, lng: -2.24 }, { name: 'Birmingham', lat: 52.49, lng: -1.9 }] },
      { code: 'SCT', name: 'Scotland', cities: [{ name: 'Edinburgh', lat: 55.95, lng: -3.19 }, { name: 'Glasgow', lat: 55.86, lng: -4.25 }] },
    ],
  },
  {
    code: 'CA', name: 'Canada', emoji: '🇨🇦',
    states: [
      { code: 'ON', name: 'Ontario', cities: [{ name: 'Toronto', lat: 43.65, lng: -79.38 }, { name: 'Ottawa', lat: 45.42, lng: -75.7 }] },
      { code: 'BC', name: 'British Columbia', cities: [{ name: 'Vancouver', lat: 49.28, lng: -123.12 }, { name: 'Victoria', lat: 48.43, lng: -123.37 }] },
    ],
  },
  {
    code: 'NG', name: 'Nigeria', emoji: '🇳🇬',
    states: [
      {
        code: 'LA', name: 'Lagos', cities: [
          { name: 'Lagos Island', lat: 6.45, lng: 3.4 },
          { name: 'Ikeja', lat: 6.6, lng: 3.35 },
          { name: 'Surulere', lat: 6.5, lng: 3.36 },
          { name: 'Lekki', lat: 6.44, lng: 3.5 },
          { name: 'Victoria Island', lat: 6.43, lng: 3.42 },
          { name: 'Yaba', lat: 6.51, lng: 3.38 },
        ],
      },
      {
        code: 'FCT', name: 'Federal Capital Territory', cities: [
          { name: 'Abuja', lat: 9.08, lng: 7.4 },
          { name: 'Gwagwalada', lat: 8.94, lng: 7.08 },
          { name: 'Maitama', lat: 9.09, lng: 7.49 },
        ],
      },
      { code: 'KN', name: 'Kano', cities: [{ name: 'Kano', lat: 12.0, lng: 8.52 }] },
    ],
  },
  {
    code: 'KE', name: 'Kenya', emoji: '🇰🇪',
    states: [
      { code: 'NRB', name: 'Nairobi', cities: [{ name: 'Nairobi', lat: 1.29, lng: 36.82 }] },
      { code: 'MOM', name: 'Mombasa', cities: [{ name: 'Mombasa', lat: 4.04, lng: 39.67 }] },
    ],
  },
  {
    code: 'GH', name: 'Ghana', emoji: '🇬🇭',
    states: [
      {
        code: 'AA', name: 'Greater Accra', cities: [
          { name: 'Accra', lat: 5.6, lng: -0.19 },
          { name: 'Tema', lat: 5.67, lng: -0.02 },
          { name: 'Osu', lat: 5.55, lng: -0.17 },
          { name: 'Dzorwulu', lat: 5.59, lng: -0.2 },
          { name: 'East Legon', lat: 5.63, lng: -0.16 },
          { name: 'Adenta', lat: 5.72, lng: -0.17 },
        ],
      },
      {
        code: 'ASH', name: 'Ashanti', cities: [
          { name: 'Kumasi', lat: 6.69, lng: -1.62 },
          { name: 'Oforikrom', lat: 6.7, lng: -1.63 },
          { name: 'Tafo', lat: 6.71, lng: -1.56 },
        ],
      },
    ],
  },
  {
    code: 'IN', name: 'India', emoji: '🇮🇳',
    states: [
      { code: 'MH', name: 'Maharashtra', cities: [{ name: 'Mumbai', lat: 19.08, lng: 72.88 }, { name: 'Pune', lat: 18.52, lng: 73.86 }] },
      { code: 'DL', name: 'Delhi', cities: [{ name: 'New Delhi', lat: 28.61, lng: 77.21 }] },
      { code: 'KA', name: 'Karnataka', cities: [{ name: 'Bengaluru', lat: 12.97, lng: 77.6 }] },
    ],
  },
  {
    code: 'AE', name: 'United Arab Emirates', emoji: '🇦🇪',
    states: [
      { code: 'DU', name: 'Dubai', cities: [{ name: 'Dubai', lat: 25.2, lng: 55.27 }] },
      { code: 'AU', name: 'Abu Dhabi', cities: [{ name: 'Abu Dhabi', lat: 24.45, lng: 54.38 }] },
    ],
  },
  {
    code: 'ZA', name: 'South Africa', emoji: '🇿🇦',
    states: [
      { code: 'GT', name: 'Gauteng', cities: [{ name: 'Johannesburg', lat: -26.2, lng: 28.05 }, { name: 'Pretoria', lat: -25.75, lng: 28.19 }] },
      { code: 'WC', name: 'Western Cape', cities: [{ name: 'Cape Town', lat: -33.92, lng: 18.42 }] },
    ],
  },
  {
    code: 'FR', name: 'France', emoji: '🇫🇷',
    states: [
      { code: 'IDF', name: 'Île-de-France', cities: [{ name: 'Paris', lat: 48.86, lng: 2.35 }] },
      { code: 'ARA', name: 'Auvergne-Rhône-Alpes', cities: [{ name: 'Lyon', lat: 45.76, lng: 4.83 }] },
    ],
  },
];

export const COUNTRY_PHONE_CODES: Record<string, string> = {
  US: '+1', GB: '+44', CA: '+1', NG: '+234', KE: '+254', GH: '+233', IN: '+91', AE: '+971', ZA: '+27', FR: '+33',
};

export function findCountry(code: string): Country | undefined {
  return LOCATIONS.find((c) => c.code === code);
}
export function findState(countryCode: string, stateCode: string): State | undefined {
  const c = findCountry(countryCode);
  return c?.states.find((s) => s.code === stateCode);
}
export function findCity(countryCode: string, stateCode: string, cityName: string): City | undefined {
  const state = findState(countryCode, stateCode);
  const normalized = cityName.toLowerCase().trim();
  return state?.cities.find((c) => c.name.toLowerCase() === normalized);
}
export function nearestCity(lat: number, lng: number): { country: Country; state: State; city: City; distanceKm: number } | null {
  const rad = (deg: number) => (deg * Math.PI) / 180;
  const haversine = (lat1: number, lng1: number, lat2: number, lng2: number) => {
    const r = 6371;
    const dLat = rad(lat2 - lat1);
    const dLng = rad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) ** 2;
    return 2 * r * Math.asin(Math.min(1, Math.sqrt(a)));
  };
  let best: { country: Country; state: State; city: City; distanceKm: number } | null = null;
  for (const country of LOCATIONS) {
    for (const state of country.states) {
      for (const city of state.cities) {
        if (city.lat === undefined || city.lng === undefined) continue;
        const d = haversine(lat, lng, city.lat, city.lng);
        if (!best || d < best.distanceKm) best = { country, state, city, distanceKm: d };
      }
    }
  }
  return best && best.distanceKm <= 500 ? best : null;
}
