import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { MapPin, Search, Target, AlertTriangle, Loader2 } from 'lucide-react';
import { COUNTRY_PHONE_CODES } from '@/lib/locations';
import { geoCountries, geoCities, geoStates } from '@/lib/geo_master';
import { locateUserReal, type GeoRealResult } from '@/lib/geo_gate';
import type { GeoCity, GeoCountry, GeoState } from '@/lib/geo_api';

export interface LocationValue {
    country?: string;
    state?: string;
    city?: string;
    address?: string;
    lat?: number;
    lng?: number;
}

interface LocationPickerProps {
    value: LocationValue;
    onChange: (value: LocationValue) => void;
    label?: string;
    required?: boolean;
    disabled?: boolean;
}

function syncValue(
    country: string,
    state: string,
    city: string,
    address: string,
    lat?: number,
    lng?: number,
): LocationValue {
    return {
        country: country || undefined,
        state: state || undefined,
        city: city || undefined,
        address: address || undefined,
        lat,
        lng,
    };
}

/**
 * Typing directly into the select filters that select's option list — the user
 * types the first letters of the country/state/city and the matching entries
 * appear (the select itself narrows), then they pick one. Escape clears the
 * typed filter so the full list shows again; Backspace truncates it.
 */
function useSelectTyping() {
    const [typed, setTyped] = useState('');
    const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const clearTimer = useCallback(() => {
        if (timerRef.current) clearTimeout(timerRef.current);
        timerRef.current = null;
    }, []);

    const onKeyDown = useCallback(
        (e: React.KeyboardEvent<HTMLSelectElement>) => {
            if (e.key === 'Enter' || e.key === 'Escape') {
                clearTimer();
                setTyped('');
                return;
            }
            if (e.key === 'Backspace') {
                setTyped((prev) => {
                    const next = prev.slice(0, -1);
                    clearTimer();
                    timerRef.current = setTimeout(() => setTyped(''), 800);
                    return next;
                });
                return;
            }
            if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const next = typed + e.key.toLowerCase();
                setTyped(next);
                clearTimer();
                timerRef.current = setTimeout(() => setTyped(''), 800);
            }
        },
        [typed, clearTimer],
    );

    const filterList = useCallback(<T,>(items: T[], text: string, getText: (item: T) => string): T[] => {
        const q = text.trim().toLowerCase();
        if (!q) return items;
        return items.filter((item) => getText(item).toLowerCase().includes(q));
    }, []);

    return { typed, setTyped, onKeyDown, filterList };
}

export function LocationPicker({ value, onChange, label = 'Location', required = false, disabled = false }: LocationPickerProps) {
    const [countries, setCountries] = useState<GeoCountry[]>([]);
    const [states, setStates] = useState<GeoState[]>([]);
    const [cities, setCities] = useState<GeoCity[]>([]);
    const [country, setCountry] = useState(value.country ?? '');
    const [state, setState] = useState(value.state ?? '');
    const [city, setCity] = useState(value.city ?? '');
    const [address, setAddress] = useState(value.address ?? '');
    const [lating, setLocating] = useState(false);
    const [locateError, setLocateError] = useState<string | null>(null);
    const [realInfo, setRealInfo] = useState<GeoRealResult | null>(null);
    const [coords, setCoords] = useState<{ lat?: number; lng?: number }>({ lat: value.lat, lng: value.lng });
    const realLocationRef = useRef<GeoRealResult | null>(null);
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;

    const countryTyping = useSelectTyping();
    const stateTyping = useSelectTyping();
    const cityTyping = useSelectTyping();

    const selectedCountry = country ? countries.find((c) => c.code === country) : undefined;
    // State values are human-readable names so every form stores a real location
    // (e.g. "Lagos", not a raw DB id); the DB id is resolved only for city lookups.
    const selectedState = state ? states.find((s) => s.name === state) : undefined;

    const filteredCountries = useMemo(
        () => countryTyping.filterList(countries, countryTyping.typed, (c) => `${c.emoji ?? ''} ${c.name} ${c.code}`),
        [countries, countryTyping.typed],
    );
    const filteredStates = useMemo(
        () => stateTyping.filterList(states, stateTyping.typed, (s) => s.name),
        [states, stateTyping.typed],
    );
    const filteredCities = useMemo(
        () => cityTyping.filterList(cities, cityTyping.typed, (c) => c.name),
        [cities, cityTyping.typed],
    );

    useEffect(() => {
        geoCountries().then(setCountries);
    }, []);

    useEffect(() => {
        if (!country) {
            setStates([]);
            setState('');
            setCity('');
            return;
        }
        let cancelled = false;
        geoStates(country).then((s) => {
            if (cancelled) return;
            setStates(s);
            setState((prev) => {
                const real = realLocationRef.current;
                if (real?.state) {
                    const stateObj = real.state as GeoState;
                    const match =
                        s.find((x) => String(x.id) === String(stateObj.id)) ??
                        s.find((x) => x.name.toLowerCase() === String(stateObj.name ?? '').toLowerCase());
                    if (match) return match.name;
                }
                return prev && s.some((x) => x.name === prev) ? prev : '';
            });
        });
        return () => { cancelled = true; };
    }, [country]);

    useEffect(() => {
        if (!state) {
            setCities([]);
            setCity('');
            return;
        }
        // `state` is the human-readable name; resolve its id for the city query.
        const stateRow = states.find((s) => s.name === state);
        if (!stateRow) return;
        geoCities(stateRow.id).then((c) => {
            setCities(c);
            setCity((prev) => {
                const real = realLocationRef.current;
                if (real?.city) {
                    const name = String(real.city).trim();
                    const match = c.find((x) => x.name.toLowerCase() === name.toLowerCase());
                    if (match) return match.name;
                }
                return prev && c.some((x) => x.name === prev) ? prev : '';
            });
        });
    }, [state]);

    // Keep the parent form in sync with the internal state.
    useEffect(() => {
        onChangeRef.current(syncValue(country, state, city, address, coords.lat, coords.lng));
    }, [country, state, city, address, coords.lat, coords.lng]);

    const handleAutoLocate = useCallback(async () => {
        if (disabled) return;
        if (!navigator.geolocation) {
            setLocateError('Geolocation is not supported by your browser.');
            return;
        }
        setLocating(true);
        setLocateError(null);
        try {
            const pos = await new Promise<GeolocationPosition>((resolve, reject) => {
                navigator.geolocation!.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 12000 });
            });
            const real = await locateUserReal(pos.coords.latitude, pos.coords.longitude);
            if (real) {
                realLocationRef.current = real;
                setCountry(((real.country as GeoCountry | null)?.code as string) ?? '');
                setAddress(real.address ?? '');
                setRealInfo(real);
                if (typeof real.lat === 'number' && typeof real.lng === 'number') {
                    setCoords({ lat: real.lat, lng: real.lng });
                }
                // Clear any typed filter so the select shows the real location.
                countryTyping.setTyped('');
                stateTyping.setTyped('');
                cityTyping.setTyped('');
                setLocateError(
                    real.compare && !real.compare.same_city
                        ? `Real location differs from gate: ${real.compare.diff}`
                        : null,
                );
            } else {
                setLocateError(
                    `We detected your coordinates (${pos.coords.latitude.toFixed(3)}, ${pos.coords.longitude.toFixed(3)}) but could not match them to the location database. Please select your location manually.`,
                );
            }
        } catch {
            setLocateError('Unable to detect your location. Please select your location manually.');
        } finally {
            setLocating(false);
        }
    }, [disabled]);

    return (
        <div className="space-y-3">
            <label className={`text-sm font-medium ${required ? 'text-foreground' : 'text-muted-foreground'} block`}>
                {label}
            </label>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div className="relative">
                    <MapPin className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                    <select
                        value={country}
                        onChange={(e) => {
                            countryTyping.setTyped('');
                            setCountry(e.target.value);
                            setState('');
                            setCity('');
                            setAddress('');
                            setRealInfo(null);
                            setCoords({});
                        }}
                        onKeyDown={countryTyping.onKeyDown}
                        disabled={disabled}
                        className="h-11 w-full rounded-lg border border-input bg-background pl-10 pr-4 text-sm focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Select country — type to filter</option>
                        {filteredCountries.map((c) => (
                            <option key={c.code} value={c.code}>
                                {c.emoji} {c.name}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="relative">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                    <select
                        value={state}
                        onChange={(e) => {
                            stateTyping.setTyped('');
                            setState(e.target.value);
                            setCity('');
                        }}
                        onKeyDown={stateTyping.onKeyDown}
                        disabled={disabled || !selectedCountry}
                        className="h-11 w-full rounded-lg border border-input bg-background pl-10 pr-4 text-sm focus:outline-none focus:ring-1 focus:ring-ring disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <option value="">{selectedCountry ? 'Select state — type to filter' : 'Select country first'}</option>
                        {filteredStates.map((s) => (
                            <option key={s.id} value={s.name}>
                                {s.name}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="relative">
                    <Target className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                    <select
                        value={city}
                        onChange={(e) => {
                            cityTyping.setTyped('');
                            setCity(e.target.value);
                        }}
                        onKeyDown={cityTyping.onKeyDown}
                        disabled={disabled || !selectedState}
                        className="h-11 w-full rounded-lg border border-input bg-background pl-10 pr-4 text-sm focus:outline-none focus:ring-1 focus:ring-ring disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <option value="">{selectedState ? 'Select city — type to filter' : 'Select state first'}</option>
                        {filteredCities.map((c) => (
                            <option key={c.id} value={c.name}>
                                {c.name}
                            </option>
                        ))}
                        {cities.length === 0 && selectedState && (
                            <option value="">No cities in this state (enter an address below)</option>
                        )}
                    </select>
                </div>
            </div>

            <div className="relative">
                <MapPin className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                <input
                    type="text"
                    placeholder="Exact address, building, or landmark"
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    disabled={disabled}
                    className="h-11 w-full rounded-lg border border-input bg-background pl-10 pr-4 text-sm focus:outline-none focus:ring-1 focus:ring-ring"
                />
            </div>

            <button
                type="button"
                onClick={handleAutoLocate}
                disabled={disabled || lating}
                className="inline-flex items-center gap-2 h-10 px-4 rounded-lg border border-input bg-background text-xs font-medium text-muted-foreground hover:bg-muted transition-colors"
            >
                {lating ? <Loader2 className="h-4 w-4 animate-spin" /> : <Target className="h-4 w-4" />}
                {lating ? 'Locating…' : 'Use my location'}
            </button>

            {realInfo && (
                <p className="text-[11px] text-muted-foreground">
                    Real location: {realInfo.city ?? ''} ({(realInfo.country as GeoCountry | null)?.name ?? ''}
                    {realInfo.state ? `, ${(realInfo.state as GeoState).name}` : ''}) via {realInfo.source}
                    {realInfo.lat ? ` (${realInfo.lat}, ${realInfo.lng})` : ''}.{' '}
                    {realInfo.lat && realInfo.lng && (
                        <a
                            href={`https://www.openstreetmap.org/?mlat=${realInfo.lat}&mlon=${realInfo.lng}#map=16/${realInfo.lat}/${realInfo.lng}`}
                            target="_blank"
                            rel="noreferrer"
                            className="font-medium text-primary hover:underline"
                        >
                            View exact pin on map
                        </a>
                    )}{' '}
                    {realInfo.compare && (realInfo.compare.same_country && realInfo.compare.same_city) ? 'Matches gate.' : 'Differs from gate.'}
                </p>
            )}

            {locateError && (
                <div className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] text-red-700">
                    <AlertTriangle className="h-3.5 w-3.5" /> {locateError}
                </div>
            )}

            {country && COUNTRY_PHONE_CODES[country] && !disabled && (
                <p className="text-[11px] text-muted-foreground">
                    Phone code: {COUNTRY_PHONE_CODES[country]}
                </p>
            )}
        </div>
    );
}
