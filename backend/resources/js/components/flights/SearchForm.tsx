import { useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import AirportField from './AirportField';
import { inputClass, labelClass } from './Ui';
import {
    CABINS, DEPARTURE_WINDOWS, defaultSearchState, isoDate,
    type Airline, type Airport, type SearchState, type TripType,
    searchToQuery,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import {
    Plane, ArrowLeftRight, CalendarDays, Users, ChevronDown, Plus,
    Trash2, SlidersHorizontal, Search, MapPin,
} from 'lucide-react';

const TRIPS: { code: TripType; label: string }[] = [
    { code: 'one_way', label: 'One way' },
    { code: 'return', label: 'Return' },
    { code: 'multi_city', label: 'Multi-city' },
];

interface Props {
    initial?: SearchState;
    airports?: Airport[];
    airlines?: Airline[];
    /** Results page reuses the form in a tighter layout. */
    compact?: boolean;
    onSubmit?: (state: SearchState) => void;
}

/** The one search widget shared by the landing page and the results page. */
export default function SearchForm({ initial, airports, airlines, compact = false, onSubmit }: Props) {
    const [state, setState] = useState<SearchState>(initial ?? defaultSearchState());
    const [showFilters, setShowFilters] = useState(false);
    const [showPassengers, setShowPassengers] = useState(false);

    const patch = (value: Partial<SearchState>) => setState((s) => ({ ...s, ...value }));
    const totalPassengers = state.adults + state.children + state.infants;

    const passengersLabel = useMemo(
        () => `${totalPassengers} passenger${totalPassengers === 1 ? '' : 's'} · ${CABINS.find((c) => c.code === state.cabin_class)?.label ?? 'Economy'}`,
        [totalPassengers, state.cabin_class],
    );

    const submit = () => {
        if (onSubmit) {
            onSubmit(state);
            return;
        }
        router.visit(`/flights/results?${searchToQuery(state)}`);
    };

    const legField = (index: number, key: 'origin' | 'destination' | 'date', value: string) =>
        setState((s) => ({
            ...s,
            legs: s.legs.map((leg, i) => (i === index ? { ...leg, [key]: value } : leg)),
        }));

    return (
        <div className={cn('rounded-xl border border-border bg-card shadow-sm', compact ? 'p-4' : 'p-4 sm:p-6')}>
            {/* Trip type */}
            <div className="flex flex-wrap gap-2">
                {TRIPS.map((trip) => (
                    <button
                        key={trip.code}
                        type="button"
                        onClick={() => patch({ trip_type: trip.code })}
                        className={cn(
                            'rounded-full px-4 py-2 text-sm font-medium transition',
                            state.trip_type === trip.code
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'bg-muted text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {trip.label}
                    </button>
                ))}
                <span className="ml-auto hidden items-center gap-1.5 text-xs text-muted-foreground sm:flex">
                    <Plane className="h-3.5 w-3.5" /> 220+ airlines · worldwide
                </span>
            </div>

            {/* Simple itinerary */}
            {state.trip_type !== 'multi_city' && (
                <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_auto_1fr_1fr_1fr]">
                    <AirportField
                        id="fs-origin"
                        label="From"
                        value={state.origin}
                        onChange={(v) => patch({ origin: v })}
                        airports={airports}
                        placeholder="City or airport"
                    />
                    <div className="hidden items-end justify-center pb-1 lg:flex">
                        <button
                            type="button"
                            aria-label="Swap origin and destination"
                            onClick={() => patch({ origin: state.destination, destination: state.origin })}
                            className="rounded-full border border-border bg-background p-2.5 text-muted-foreground transition hover:text-primary"
                        >
                            <ArrowLeftRight className="h-4 w-4" />
                        </button>
                    </div>
                    <AirportField
                        id="fs-destination"
                        label="To"
                        value={state.destination}
                        onChange={(v) => patch({ destination: v })}
                        airports={airports}
                        placeholder="City or airport"
                    />
                    <div>
                        <label htmlFor="fs-depart" className={labelClass}>Depart</label>
                        <div className="relative">
                            <CalendarDays className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                id="fs-depart"
                                type="date"
                                min={isoDate()}
                                className={cn(inputClass, 'pl-9')}
                                value={state.depart_date}
                                onChange={(e) => patch({ depart_date: e.target.value })}
                            />
                        </div>
                    </div>
                    <div>
                        <label htmlFor="fs-return" className={labelClass}>Return</label>
                        <div className="relative">
                            <CalendarDays className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                id="fs-return"
                                type="date"
                                min={state.depart_date || isoDate()}
                                disabled={state.trip_type !== 'return'}
                                className={cn(inputClass, 'pl-9', state.trip_type !== 'return' && 'opacity-50')}
                                value={state.return_date}
                                onChange={(e) => patch({ return_date: e.target.value })}
                            />
                        </div>
                    </div>
                </div>
            )}

            {/* Multi-city itinerary */}
            {state.trip_type === 'multi_city' && (
                <div className="mt-5 space-y-3">
                    {state.legs.map((leg, i) => (
                        <div key={i} className="rounded-lg border border-border bg-background/60 p-3">
                            <div className="mb-2 flex items-center justify-between">
                                <span className="text-xs font-semibold text-muted-foreground">Flight {i + 1}</span>
                                {state.legs.length > 2 && (
                                    <button
                                        type="button"
                                        aria-label={`Remove flight ${i + 1}`}
                                        onClick={() => patch({ legs: state.legs.filter((_, n) => n !== i) })}
                                        className="rounded p-1 text-muted-foreground hover:text-red-600"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </button>
                                )}
                            </div>
                            <div className="grid gap-3 sm:grid-cols-3">
                                <AirportField
                                    id={`fs-leg-${i}-origin`}
                                    label="From"
                                    value={leg.origin}
                                    onChange={(v) => legField(i, 'origin', v)}
                                    airports={airports}
                                />
                                <AirportField
                                    id={`fs-leg-${i}-destination`}
                                    label="To"
                                    value={leg.destination}
                                    onChange={(v) => legField(i, 'destination', v)}
                                    airports={airports}
                                />
                                <div>
                                    <label htmlFor={`fs-leg-${i}-date`} className={labelClass}>Date</label>
                                    <input
                                        id={`fs-leg-${i}-date`}
                                        type="date"
                                        min={isoDate()}
                                        className={inputClass}
                                        value={leg.date}
                                        onChange={(e) => legField(i, 'date', e.target.value)}
                                    />
                                </div>
                            </div>
                        </div>
                    ))}
                    {state.legs.length < 6 && (
                        <button
                            type="button"
                            onClick={() =>
                                patch({
                                    legs: [
                                        ...state.legs,
                                        { origin: '', destination: '', date: isoDate(14 + state.legs.length * 3) },
                                    ],
                                })
                            }
                            className="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                        >
                            <Plus className="h-4 w-4" /> Add another flight
                        </button>
                    )}
                </div>
            )}

            {/* Passengers + cabin */}
            <div className="mt-4 grid gap-3 sm:grid-cols-3">
                <div className="relative">
                    <label className={labelClass}>Passengers & cabin</label>
                    <button
                        type="button"
                        onClick={() => setShowPassengers((v) => !v)}
                        className={cn(inputClass, 'flex items-center justify-between text-left')}
                    >
                        <span className="flex items-center gap-2 truncate">
                            <Users className="h-4 w-4 shrink-0 text-muted-foreground" />
                            <span className="truncate">{passengersLabel}</span>
                        </span>
                        <ChevronDown className="h-4 w-4 shrink-0 text-muted-foreground" />
                    </button>
                    {showPassengers && (
                        <div className="absolute z-20 mt-1 w-full min-w-[17rem] rounded-lg border border-border bg-card p-4 shadow-xl">
                            {([
                                ['adults', 'Adults', '12+ years', 1, 9],
                                ['children', 'Children', '2–11 years', 0, 8],
                                ['infants', 'Infants', 'Under 2 years', 0, 8],
                            ] as const).map(([key, label, hint, min, max]) => (
                                <div key={key} className="flex items-center justify-between py-2">
                                    <div>
                                        <p className="text-sm font-medium">{label}</p>
                                        <p className="text-xs text-muted-foreground">{hint}</p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            aria-label={`Decrease ${label}`}
                                            disabled={state[key] <= min}
                                            onClick={() => patch({ [key]: Math.max(min, state[key] - 1) })}
                                            className="h-8 w-8 rounded-full border border-border text-lg leading-none disabled:opacity-40"
                                        >−</button>
                                        <span className="w-6 text-center text-sm font-semibold">{state[key]}</span>
                                        <button
                                            type="button"
                                            aria-label={`Increase ${label}`}
                                            disabled={state[key] >= max}
                                            onClick={() => patch({ [key]: Math.min(max, state[key] + 1) })}
                                            className="h-8 w-8 rounded-full border border-border text-lg leading-none disabled:opacity-40"
                                        >+</button>
                                    </div>
                                </div>
                            ))}
                            <div className="mt-2 border-t border-border pt-3">
                                <label htmlFor="fs-cabin" className={labelClass}>Cabin class</label>
                                <select
                                    id="fs-cabin"
                                    className={inputClass}
                                    value={state.cabin_class}
                                    onChange={(e) => patch({ cabin_class: e.target.value })}
                                >
                                    {CABINS.map((c) => (
                                        <option key={c.code} value={c.code}>{c.label}</option>
                                    ))}
                                </select>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowPassengers(false)}
                                className="mt-3 w-full rounded-lg bg-primary py-2 text-sm font-medium text-primary-foreground"
                            >
                                Done
                            </button>
                        </div>
                    )}
                </div>

                <div>
                    <label htmlFor="fs-flex" className={labelClass}>Flexible dates</label>
                    <select
                        id="fs-flex"
                        className={inputClass}
                        value={state.flexible_days}
                        onChange={(e) => patch({ flexible_days: Number(e.target.value) })}
                    >
                        <option value={0}>Exact dates only</option>
                        <option value={1}>± 1 day</option>
                        <option value={2}>± 2 days</option>
                        <option value={3}>± 3 days</option>
                        <option value={5}>± 5 days</option>
                        <option value={7}>± 7 days</option>
                    </select>
                </div>

                <div className="flex flex-col justify-end gap-2">
                    <label className="flex cursor-pointer items-center gap-2 rounded-lg border border-border bg-background px-3 py-2.5 text-sm">
                        <input
                            type="checkbox"
                            className="h-4 w-4 accent-primary"
                            checked={state.nearby_airports}
                            onChange={(e) => patch({ nearby_airports: e.target.checked })}
                        />
                        <MapPin className="h-3.5 w-3.5 text-muted-foreground" />
                        Include nearby airports
                    </label>
                </div>
            </div>

            {/* Advanced filters */}
            <button
                type="button"
                onClick={() => setShowFilters((v) => !v)}
                className="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
            >
                <SlidersHorizontal className="h-4 w-4" />
                {showFilters ? 'Hide' : 'More'} filters
                <ChevronDown className={cn('h-3.5 w-3.5 transition', showFilters && 'rotate-180')} />
            </button>

            {showFilters && (
                <div className="mt-3 grid gap-3 rounded-lg border border-border bg-background/60 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label htmlFor="fs-stops" className={labelClass}>Stops</label>
                        <select
                            id="fs-stops"
                            className={inputClass}
                            value={state.stops}
                            onChange={(e) => patch({ stops: e.target.value })}
                        >
                            <option value="">Any number</option>
                            <option value="0">Non-stop only</option>
                            <option value="1">1 stop or fewer</option>
                            <option value="2">2 stops or fewer</option>
                        </select>
                    </div>
                    <div>
                        <label htmlFor="fs-price" className={labelClass}>Max price (USD)</label>
                        <input
                            id="fs-price"
                            type="number"
                            min={0}
                            className={inputClass}
                            placeholder="Any"
                            value={state.max_price}
                            onChange={(e) => patch({ max_price: e.target.value })}
                        />
                    </div>
                    <div>
                        <label htmlFor="fs-duration" className={labelClass}>Max duration (minutes)</label>
                        <input
                            id="fs-duration"
                            type="number"
                            min={30}
                            className={inputClass}
                            placeholder="Any"
                            value={state.max_duration}
                            onChange={(e) => patch({ max_duration: e.target.value })}
                        />
                    </div>
                    <div>
                        <label htmlFor="fs-window" className={labelClass}>Departure window</label>
                        <select
                            id="fs-window"
                            className={inputClass}
                            value={state.departure_window}
                            onChange={(e) => patch({ departure_window: e.target.value })}
                        >
                            <option value="">Any time</option>
                            {DEPARTURE_WINDOWS.map((w) => (
                                <option key={w.code} value={w.code}>{w.label}</option>
                            ))}
                        </select>
                    </div>
                    {airlines && airlines.length > 0 && (
                        <div className="sm:col-span-2 lg:col-span-4">
                            <label htmlFor="fs-airlines" className={labelClass}>
                                Airlines (Ctrl/Cmd + click for several, leave empty for all)
                            </label>
                            <select
                                id="fs-airlines"
                                multiple
                                size={Math.min(4, airlines.length)}
                                className={inputClass}
                                value={state.airlines}
                                onChange={(e) =>
                                    patch({
                                        airlines: Array.from(e.target.selectedOptions).map((o) => o.value),
                                    })
                                }
                            >
                                {airlines.map((a) => (
                                    <option key={a.iata_code} value={a.iata_code}>
                                        {a.name} ({a.iata_code})
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}
                </div>
            )}

            <div className="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-xs text-muted-foreground">
                    Prices include taxes · Free 30-minute fare hold · No hidden booking fees
                </p>
                <button
                    type="button"
                    onClick={submit}
                    className="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition hover:opacity-90"
                >
                    <Search className="h-4 w-4" /> Search flights
                </button>
            </div>
        </div>
    );
}
