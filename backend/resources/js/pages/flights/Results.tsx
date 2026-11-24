import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import SearchForm from '@/components/flights/SearchForm';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    CABINS, DEPARTURE_WINDOWS, FS_API, SORTS,
    money, saveSelection, searchFromQuery, searchToQuery, shortDate,
    statusTone, titleCase,
    type FareCalendar, type FlightOffer, type OfferFareFamily, type PriceInsights,
    type ReferenceData, type SearchMeta, type SearchResponse, type SearchState,
    type SelectedSegment,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import {
    Plane, ArrowRight, ChevronDown, ChevronUp, Luggage, Wifi, Utensils,
    Plug, Tv, Leaf, Clock3, Bell, SlidersHorizontal, X, CalendarDays,
    TrendingDown, TrendingUp, Info, Armchair, MapPin, ShieldCheck,
} from 'lucide-react';

interface Selection extends SelectedSegment {
    price: number;
    label: string;
}

function OfferCard({
    offer,
    currency,
    selectedFareId,
    onSelect,
    expanded,
    onToggle,
}: {
    offer: FlightOffer;
    currency: string;
    selectedFareId?: string;
    onSelect: (fareId: string, price: number) => void;
    expanded: boolean;
    onToggle: () => void;
}) {
    const conditions = offer.fare.conditions;
    const conditionList =
        conditions && !Array.isArray(conditions) ? Object.entries(conditions) : [];

    return (
        <article
            className={cn(
                'rounded-xl border bg-card shadow-sm transition',
                selectedFareId ? 'border-primary ring-2 ring-primary/20' : 'border-border hover:border-primary/40',
            )}
        >
            <div className="grid gap-4 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Flight results</h1>
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-bold text-primary">
                            {offer.airline_code || offer.airline.slice(0, 2).toUpperCase()}
                        </span>
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold">{offer.airline}</p>
                            <p className="truncate text-xs text-muted-foreground">
                                {offer.flight_number} · {offer.aircraft_type ?? 'Aircraft TBC'}
                                {offer.alliance ? ` · ${offer.alliance}` : ''}
                            </p>
                        </div>
                        <Badge tone="custom" className={statusTone(offer.status.code)}>
                            {titleCase(offer.status.code)}
                        </Badge>
                        {offer.stops === 0 && <Badge tone="good">Non-stop</Badge>}
                        {offer.fare.seats_left <= 9 && (
                            <Badge tone="warn">Only {offer.fare.seats_left} left</Badge>
                        )}
                    </div>

                    <div className="mt-4 flex items-center gap-3 sm:gap-5">
                        <div className="text-center">
                            <p className="text-lg font-bold sm:text-xl">{offer.departure_time}</p>
                            <p className="font-mono text-xs text-muted-foreground">{offer.origin.code}</p>
                        </div>
                        <div className="min-w-0 flex-1">
                            <p className="text-center text-[11px] text-muted-foreground">
                                {offer.duration_label} · {offer.stops === 0 ? 'Direct' : `${offer.stops} stop${offer.stops > 1 ? 's' : ''}`}
                            </p>
                            <div className="relative my-1.5 flex items-center">
                                <span className="h-px flex-1 bg-border" />
                                <Plane className="mx-2 h-3.5 w-3.5 rotate-90 text-primary sm:rotate-0" />
                                <span className="h-px flex-1 bg-border" />
                            </div>
                            <p className="text-center text-[11px] text-muted-foreground">
                                {offer.origin.city} → {offer.destination.city}
                            </p>
                        </div>
                        <div className="text-center">
                            <p className="text-lg font-bold sm:text-xl">{offer.arrival_time}</p>
                            <p className="font-mono text-xs text-muted-foreground">{offer.destination.code}</p>
                        </div>
                    </div>

                    <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-muted-foreground">
                        <span className="inline-flex items-center gap-1"><Luggage className="h-3.5 w-3.5" /> {offer.baggage.checked_kg} kg checked</span>
                        {offer.amenities.wifi && <span className="inline-flex items-center gap-1"><Wifi className="h-3.5 w-3.5" /> Wi-Fi</span>}
                        {offer.amenities.meal && <span className="inline-flex items-center gap-1"><Utensils className="h-3.5 w-3.5" /> Meal</span>}
                        {offer.amenities.power && <span className="inline-flex items-center gap-1"><Plug className="h-3.5 w-3.5" /> Power</span>}
                        {offer.amenities.entertainment && <span className="inline-flex items-center gap-1"><Tv className="h-3.5 w-3.5" /> IFE</span>}
                        <span className="inline-flex items-center gap-1"><Leaf className="h-3.5 w-3.5" /> {offer.carbon_kg} kg CO₂ ({offer.emissions_vs_average_pct > 0 ? '−' : '+'}{Math.abs(offer.emissions_vs_average_pct)}% vs avg)</span>
                        <span className="inline-flex items-center gap-1"><Clock3 className="h-3.5 w-3.5" /> {offer.on_time_percentage}% on time</span>
                    </div>
                </div>

                <div className="flex items-center justify-between gap-4 border-t border-border pt-4 lg:min-w-[11rem] lg:flex-col lg:items-end lg:border-l lg:border-t-0 lg:py-0 lg:pl-5 lg:pt-0">
                    <div className="lg:text-right">
                        <p className="text-xl font-bold text-primary sm:text-2xl">{money(offer.total_price, currency)}</p>
                        <p className="text-xs text-muted-foreground">
                            {money(offer.per_adult, currency)} per adult · incl. taxes
                        </p>
                    </div>
                    <div className="flex flex-col items-end gap-2">
                        <button
                            type="button"
                            onClick={() => onSelect(offer.fare.id, offer.total_price)}
                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground transition hover:opacity-90"
                        >
                            {selectedFareId ? 'Selected' : 'Select'} <ArrowRight className="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            onClick={onToggle}
                            className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-primary"
                        >
                            {expanded ? 'Less' : 'Fares & details'}
                            {expanded ? <ChevronUp className="h-3.5 w-3.5" /> : <ChevronDown className="h-3.5 w-3.5" />}
                        </button>
                    </div>
                </div>
            </div>

            {expanded && (
                <div className="border-t border-border bg-background/40 p-4 sm:p-5">
                    <div className="grid gap-5 lg:grid-cols-2">
                        <div>
                            <h4 className="text-sm font-semibold">Fare families</h4>
                            <p className="mb-3 text-xs text-muted-foreground">
                                Pick the bundle that fits — baggage, changes and refunds are priced in.
                            </p>
                            <div className="space-y-2">
                                {offer.fare_families.map((family: OfferFareFamily) => (
                                    <button
                                        key={family.id}
                                        type="button"
                                        onClick={() => onSelect(family.id, family.total_price)}
                                        className={cn(
                                            'flex w-full items-start justify-between gap-3 rounded-lg border p-3 text-left transition',
                                            selectedFareId === family.id
                                                ? 'border-primary bg-primary/5'
                                                : 'border-border bg-card hover:border-primary/40',
                                        )}
                                    >
                                        <span className="min-w-0">
                                            <span className="block text-sm font-semibold">{family.name}</span>
                                            <span className="mt-1 block flex-wrap gap-x-3 gap-y-0.5 text-[11px] text-muted-foreground sm:flex">
                                                {Object.entries(family.conditions ?? {}).map(([k, v]) => (
                                                    <span key={k}>{titleCase(k)}: {v}</span>
                                                ))}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-sm font-bold text-primary">
                                            {money(family.total_price, currency)}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="space-y-3">
                            <div>
                                <h4 className="text-sm font-semibold">Selected fare conditions</h4>
                                <div className="mt-2 grid grid-cols-2 gap-2">
                                    {conditionList.map(([k, v]) => (
                                        <div key={k} className="rounded-lg border border-border bg-card p-2.5">
                                            <p className="text-[11px] uppercase tracking-wide text-muted-foreground">{titleCase(k)}</p>
                                            <p className="mt-0.5 text-xs font-medium">{v}</p>
                                        </div>
                                    ))}
                                </div>
                            </div>
                            <div className="rounded-lg border border-border bg-card p-3 text-xs text-muted-foreground">
                                <p className="flex items-center gap-1.5 font-medium text-foreground">
                                    <ShieldCheck className="h-3.5 w-3.5" /> Operations
                                </p>
                                <p className="mt-1.5">
                                    {offer.origin.name} {offer.terminals.origin ? `· Terminal ${offer.terminals.origin}` : ''} →{' '}
                                    {offer.destination.name} {offer.terminals.destination ? `· Terminal ${offer.terminals.destination}` : ''}
                                </p>
                                <p className="mt-1">
                                    Gate {offer.status.gate ?? 'TBC'} · Baggage belt {offer.status.baggage_belt ?? 'TBC'} ·{' '}
                                    {offer.status.message ?? 'On time'}
                                </p>
                                {offer.via_airports.length > 0 && (
                                    <p className="mt-1">Via {offer.via_airports.join(', ')}</p>
                                )}
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Link
                                    href={`/flights/${offer.id}`}
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3 py-2 text-xs font-medium hover:text-primary"
                                >
                                    <Armchair className="h-3.5 w-3.5" /> Seat map & aircraft
                                </Link>
                                <Link
                                    href={`/flights/status?flight_number=${encodeURIComponent(offer.flight_number)}`}
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3 py-2 text-xs font-medium hover:text-primary"
                                >
                                    <Info className="h-3.5 w-3.5" /> Live status
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </article>
    );
}

export default function FlightResults() {
    const queryString = typeof window !== 'undefined' ? window.location.search.replace(/^\?/, '') : '';
    const state = useMemo(() => searchFromQuery(queryString), [queryString]);

    const [data, setData] = useState<SearchResponse | null>(null);
    const [meta, setMeta] = useState<SearchMeta | null>(null);
    const [reference, setReference] = useState<ReferenceData | null>(null);
    const [calendar, setCalendar] = useState<FareCalendar | null>(null);
    const [insights, setInsights] = useState<PriceInsights | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [expanded, setExpanded] = useState<string | null>(null);
    const [selection, setSelection] = useState<Record<number, Selection>>({});
    const [showFilters, setShowFilters] = useState(false);
    const [filters, setFilters] = useState<SearchState>(state);

    const hasRoute =
        state.trip_type === 'multi_city'
            ? state.legs.some((l) => l.origin && l.destination && l.date)
            : Boolean(state.origin && state.destination && state.depart_date);

    useEffect(() => setFilters(state), [state]);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');

        api.get<{ data: ReferenceData }>(`${FS_API}/reference-data`)
            .then((res) => {
                if (active) setReference(res.data ?? null);
            })
            .catch(() => undefined);

        if (!hasRoute) {
            setLoading(false);
            setData(null);
            return () => {
                active = false;
            };
        }

        const firstOrigin = state.trip_type === 'multi_city' ? state.legs[0]?.origin : state.origin;
        const firstDestination = state.trip_type === 'multi_city' ? state.legs[0]?.destination : state.destination;

        Promise.all([
            api.get<{ data: SearchResponse; meta: SearchMeta }>(`${FS_API}/search?${queryString}`),
            api.get<{ data: FareCalendar }>(
                `${FS_API}/fare-calendar?origin=${encodeURIComponent(firstOrigin ?? '')}&destination=${encodeURIComponent(firstDestination ?? '')}`,
            ).catch(() => null),
            api.get<{ data: PriceInsights }>(
                `${FS_API}/insights?origin=${encodeURIComponent(firstOrigin ?? '')}&destination=${encodeURIComponent(firstDestination ?? '')}&date=${encodeURIComponent(state.depart_date)}`,
            ).catch(() => null),
        ])
            .then(([searchRes, calRes, insightRes]) => {
                if (!active) return;
                setData(searchRes.data ?? null);
                setMeta(searchRes.meta ?? null);
                setCalendar(calRes?.data ?? null);
                setInsights(insightRes?.data ?? null);
            })
            .catch((e: unknown) => {
                if (active) setError(errorMessage(e, 'Flight search is unavailable right now'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, [queryString, hasRoute, state.trip_type, state.origin, state.destination, state.depart_date, state.legs]);

    const legs = data?.legs ?? [];
    const currency = data?.currency ?? 'USD';
    const totalFlights = legs.reduce((sum, leg) => sum + leg.flights.length, 0);
    const selectedCount = Object.keys(selection).length;
    const allLegsSelected = legs.length > 0 && selectedCount === legs.length;
    const selectionTotal = Object.values(selection).reduce((sum, s) => sum + s.price, 0);

    const select = useCallback((legIndex: number, offer: FlightOffer, fareId: string, price: number) => {
        setSelection((prev) => ({
            ...prev,
            [legIndex]: {
                flight_id: offer.id,
                fare_id: fareId,
                travel_date: offer.travel_date,
                price,
                label: `${offer.origin.code} → ${offer.destination.code} · ${offer.flight_number}`,
            },
        }));
    }, []);

    const applyFilters = () => {
        setShowFilters(false);
        router.visit(`/flights/results?${searchToQuery(filters)}`);
    };

    const changeDate = (date: string) => {
        const next = { ...state, depart_date: date };
        if (next.trip_type === 'return' && next.return_date < date) next.return_date = date;
        router.visit(`/flights/results?${searchToQuery(next)}`);
    };

    const proceed = () => {
        const segments: SelectedSegment[] = legs.map((_, i) => selection[i]).filter(Boolean);
        if (segments.length === 0) return;
        saveSelection(segments);
        router.visit(`/flights/book/${segments[0].flight_id}`);
    };

    return (
        <FlightShell
            title="Flight results"
            description="Live schedules, branded fares, baggage rules and seat availability — filtered on the server so every change is a real query."
            active="/flights/results"
            heroAside={
                data && (
                    <div className="rounded-xl bg-white/15 px-4 py-3 text-sm backdrop-blur">
                        <span className="font-semibold">{totalFlights}</span> option{totalFlights === 1 ? '' : 's'} ·{' '}
                        <span className="font-semibold">{data.passengers.adults + data.passengers.children + data.passengers.infants}</span> travellers
                    </div>
                )
            }
        >
            {/* Compact search — always available so the user never has to go back */}
            <details className="mb-5 rounded-xl border border-border bg-card p-3 shadow-sm" open={!hasRoute}>
                <summary className="cursor-pointer px-1 py-1 text-sm font-semibold">
                    Modify search · {state.origin || state.legs[0]?.origin || 'Anywhere'} →{' '}
                    {state.destination || state.legs[0]?.destination || 'Anywhere'} · {shortDate(state.depart_date)}
                </summary>
                <div className="mt-3">
                    <SearchForm
                        initial={state}
                        airports={reference?.airports}
                        airlines={reference?.airlines}
                        compact
                        onSubmit={(next) => router.visit(`/flights/results?${searchToQuery(next)}`)}
                    />
                </div>
            </details>

            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}

            {!hasRoute && !loading && (
                <Empty
                    icon={<Plane className="h-10 w-10" />}
                    title="Choose a route to see live fares"
                    hint="Enter an origin, a destination and a travel date above. You can also add up to six multi-city legs."
                    action={
                        <Link href="/flights" className="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            Back to flight search
                        </Link>
                    }
                />
            )}

            {loading && hasRoute && <Busy />}

            {hasRoute && !loading && data && (
                <div className="grid gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
                    {/* Filter rail */}
                    <aside className="lg:sticky lg:top-4 lg:self-start">
                        <button
                            type="button"
                            onClick={() => setShowFilters((v) => !v)}
                            className="mb-3 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-border bg-card px-4 py-2.5 text-sm font-medium lg:hidden"
                        >
                            <SlidersHorizontal className="h-4 w-4" /> {showFilters ? 'Hide' : 'Show'} filters
                        </button>
                        <div className={cn('space-y-4', showFilters ? 'block' : 'hidden lg:block')}>
                            <Panel>
                                <PanelTitle title="Filters" hint={`Sorted by ${meta?.sort ?? state.sort}`} />
                                <div className="space-y-3">
                                    <div>
                                        <label htmlFor="r-sort" className={labelClass}>Sort by</label>
                                        <select
                                            id="r-sort"
                                            className={inputClass}
                                            value={filters.sort}
                                            onChange={(e) => setFilters((f) => ({ ...f, sort: e.target.value as SearchState['sort'] }))}
                                        >
                                            {SORTS.map((s) => <option key={s.code} value={s.code}>{s.label}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <label htmlFor="r-cabin" className={labelClass}>Cabin</label>
                                        <select
                                            id="r-cabin"
                                            className={inputClass}
                                            value={filters.cabin_class}
                                            onChange={(e) => setFilters((f) => ({ ...f, cabin_class: e.target.value }))}
                                        >
                                            {CABINS.map((c) => <option key={c.code} value={c.code}>{c.label}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <label htmlFor="r-stops" className={labelClass}>Stops</label>
                                        <select
                                            id="r-stops"
                                            className={inputClass}
                                            value={filters.stops}
                                            onChange={(e) => setFilters((f) => ({ ...f, stops: e.target.value }))}
                                        >
                                            <option value="">Any</option>
                                            <option value="0">Non-stop only</option>
                                            <option value="1">Up to 1</option>
                                            <option value="2">Up to 2</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label htmlFor="r-price" className={labelClass}>Max total price</label>
                                        <input
                                            id="r-price"
                                            type="number"
                                            min={0}
                                            className={inputClass}
                                            placeholder="Any"
                                            value={filters.max_price}
                                            onChange={(e) => setFilters((f) => ({ ...f, max_price: e.target.value }))}
                                        />
                                    </div>
                                    <div>
                                        <label htmlFor="r-duration" className={labelClass}>Max duration (min)</label>
                                        <input
                                            id="r-duration"
                                            type="number"
                                            min={30}
                                            className={inputClass}
                                            placeholder="Any"
                                            value={filters.max_duration}
                                            onChange={(e) => setFilters((f) => ({ ...f, max_duration: e.target.value }))}
                                        />
                                    </div>
                                    <div>
                                        <label htmlFor="r-window" className={labelClass}>Departure window</label>
                                        <select
                                            id="r-window"
                                            className={inputClass}
                                            value={filters.departure_window}
                                            onChange={(e) => setFilters((f) => ({ ...f, departure_window: e.target.value }))}
                                        >
                                            <option value="">Any time</option>
                                            {DEPARTURE_WINDOWS.map((w) => <option key={w.code} value={w.code}>{w.label}</option>)}
                                        </select>
                                    </div>
                                    <label className="flex cursor-pointer items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            className="h-4 w-4 accent-primary"
                                            checked={filters.nearby_airports}
                                            onChange={(e) => setFilters((f) => ({ ...f, nearby_airports: e.target.checked }))}
                                        />
                                        Nearby airports
                                    </label>
                                    <div>
                                        <label htmlFor="r-flex" className={labelClass}>Flexible days (±)</label>
                                        <select
                                            id="r-flex"
                                            className={inputClass}
                                            value={filters.flexible_days}
                                            onChange={(e) => setFilters((f) => ({ ...f, flexible_days: Number(e.target.value) }))}
                                        >
                                            {[0, 1, 2, 3, 5, 7].map((n) => <option key={n} value={n}>{n === 0 ? 'Exact date' : `± ${n} days`}</option>)}
                                        </select>
                                    </div>
                                    {reference?.airlines && reference.airlines.length > 0 && (
                                        <div>
                                            <label htmlFor="r-airlines" className={labelClass}>Airlines</label>
                                            <select
                                                id="r-airlines"
                                                multiple
                                                size={4}
                                                className={inputClass}
                                                value={filters.airlines}
                                                onChange={(e) =>
                                                    setFilters((f) => ({
                                                        ...f,
                                                        airlines: Array.from(e.target.selectedOptions).map((o) => o.value),
                                                    }))
                                                }
                                            >
                                                {reference.airlines.map((a) => (
                                                    <option key={a.iata_code} value={a.iata_code}>{a.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                    )}
                                    <button
                                        type="button"
                                        onClick={applyFilters}
                                        className="w-full rounded-lg bg-primary py-2.5 text-sm font-semibold text-primary-foreground"
                                    >
                                        Apply filters
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => router.visit(`/flights/results?${searchToQuery({ ...state, stops: '', max_price: '', max_duration: '', airlines: [], departure_window: '', nearby_airports: false, flexible_days: 0, sort: 'best' })}`)}
                                        className="w-full rounded-lg border border-border py-2 text-xs text-muted-foreground hover:text-primary"
                                    >
                                        Reset filters
                                    </button>
                                </div>
                            </Panel>

                            <Panel>
                                <h3 className="text-sm font-semibold">Track this route</h3>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Get notified when the fare drops below your target price.
                                </p>
                                <Link
                                    href={`/flights/alerts?origin=${encodeURIComponent(state.origin)}&destination=${encodeURIComponent(state.destination)}`}
                                    className="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary"
                                >
                                    <Bell className="h-3.5 w-3.5" /> Create price alert
                                </Link>
                            </Panel>
                        </div>
                    </aside>

                    {/* Results column */}
                    <div className="min-w-0 space-y-6">
                        {/* Price calendar strip */}
                        {calendar && calendar.days.length > 0 && (
                            <Panel>
                                <PanelTitle
                                    title="Cheapest dates"
                                    hint={`${shortDate(calendar.from)} – ${shortDate(calendar.to)} · tap a day to change your departure`}
                                    action={
                                        <Link href={`/flights/calendar?origin=${state.origin}&destination=${state.destination}`} className="inline-flex items-center gap-1 text-xs font-medium text-primary">
                                            <CalendarDays className="h-3.5 w-3.5" /> Full calendar
                                        </Link>
                                    }
                                />
                                <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-2">
                                    {calendar.days.slice(0, 21).map((day) => (
                                        <button
                                            key={day.date}
                                            type="button"
                                            onClick={() => changeDate(day.date)}
                                            className={cn(
                                                'min-w-[5.5rem] shrink-0 rounded-lg border p-2.5 text-center transition',
                                                day.date === state.depart_date
                                                    ? 'border-primary bg-primary/10'
                                                    : day.is_lowest
                                                        ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950/30'
                                                        : 'border-border bg-background/60 hover:border-primary/40',
                                            )}
                                        >
                                            <span className="block text-[11px] text-muted-foreground">{day.weekday} {day.date.slice(8)}</span>
                                            <span className={cn('mt-1 block text-sm font-semibold', day.is_lowest && 'text-emerald-600')}>
                                                {day.price !== null ? money(day.price, day.currency) : '—'}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            </Panel>
                        )}

                        {/* Price insights */}
                        {insights && insights.current_price !== null && (
                            <Panel>
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex items-start gap-3">
                                        <span className={cn(
                                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                                            insights.recommendation === 'wait' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700',
                                        )}>
                                            {insights.delta_percent !== null && insights.delta_percent < 0
                                                ? <TrendingDown className="h-5 w-5" />
                                                : <TrendingUp className="h-5 w-5" />}
                                        </span>
                                        <div>
                                            <p className="text-sm font-semibold">{insights.message}</p>
                                            <p className="mt-0.5 text-xs text-muted-foreground">
                                                Typical {money(insights.typical_price, currency)} · lowest seen{' '}
                                                {money(insights.lowest_observed, currency)} · cheapest weekday{' '}
                                                {insights.cheapest_weekday ?? 'n/a'} · {titleCase(insights.confidence)} confidence
                                            </p>
                                        </div>
                                    </div>
                                    <Badge tone={insights.recommendation === 'wait' ? 'warn' : 'good'}>
                                        {titleCase(insights.recommendation)}
                                    </Badge>
                                </div>
                                {insights.history.length > 1 && (
                                    <div className="mt-4 flex h-12 items-end gap-0.5">
                                        {insights.history.slice(-30).map((point, i) => {
                                            const max = Math.max(...insights.history.map((h) => h.price), 1);
                                            return (
                                                <span
                                                    key={`${point.recorded_on}-${i}`}
                                                    title={`${point.travel_date}: ${money(point.price, currency)}`}
                                                    className="flex-1 rounded-t bg-primary/40"
                                                    style={{ height: `${Math.max(8, (point.price / max) * 100)}%` }}
                                                />
                                            );
                                        })}
                                    </div>
                                )}
                            </Panel>
                        )}

                        {/* Legs */}
                        {legs.map((leg, legIndex) => (
                            <section key={`${leg.origin}-${leg.destination}-${leg.date}-${legIndex}`}>
                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="flex items-center gap-2 text-base font-semibold sm:text-lg">
                                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">
                                            {leg.sequence}
                                        </span>
                                        {leg.origin} → {leg.destination}
                                        <span className="text-sm font-normal text-muted-foreground">· {shortDate(leg.date)}</span>
                                    </h2>
                                    <span className="text-xs text-muted-foreground">
                                        {leg.flights.length} flight{leg.flights.length === 1 ? '' : 's'} found
                                    </span>
                                </div>

                                {leg.flights.length === 0 ? (
                                    <Empty
                                        icon={<MapPin className="h-8 w-8" />}
                                        title="No scheduled flights on this leg"
                                        hint="Try nearby airports, flexible dates, another cabin — or Request Your Need and a flight specialist will source it."
                                        action={
                                            <div className="flex flex-wrap justify-center gap-2">
                                                <Link href="/flights" className="rounded-lg border border-border px-3 py-2 text-xs font-medium">
                                                    Change search
                                                </Link>
                                                <Link href="/needs/request?category=flight-services" className="rounded-lg bg-primary px-3 py-2 text-xs font-medium text-primary-foreground">
                                                    Request Your Need
                                                </Link>
                                            </div>
                                        }
                                    />
                                ) : (
                                    <div className="space-y-3">
                                        {leg.flights.map((offer) => {
                                            const key = `${legIndex}-${offer.id}-${offer.travel_date}`;
                                            return (
                                                <OfferCard
                                                    key={key}
                                                    offer={offer}
                                                    currency={offer.currency || currency}
                                                    selectedFareId={selection[legIndex]?.flight_id === offer.id ? selection[legIndex].fare_id : undefined}
                                                    onSelect={(fareId, price) => select(legIndex, offer, fareId, price)}
                                                    expanded={expanded === key}
                                                    onToggle={() => setExpanded((v) => (v === key ? null : key))}
                                                />
                                            );
                                        })}
                                    </div>
                                )}
                            </section>
                        ))}

                        {totalFlights === 0 && (
                            <Notice tone="info">
                                No inventory matched these filters. Widen the date range, include nearby airports, or{' '}
                                <Link href="/needs/request?category=flight-services" className="font-medium underline">
                                    request this itinerary
                                </Link>.
                            </Notice>
                        )}
                    </div>
                </div>
            )}

            {/* Sticky selection bar */}
            {legs.length > 0 && selectedCount > 0 && (
                <div className="fixed inset-x-0 bottom-16 z-30 border-t border-border bg-card/95 px-4 py-3 shadow-2xl backdrop-blur sm:bottom-0">
                    <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3">
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold">
                                {selectedCount} of {legs.length} flight{legs.length === 1 ? '' : 's'} selected
                            </p>
                            <p className="truncate text-xs text-muted-foreground">
                                {Object.values(selection).map((s) => s.label).join(' · ')} · est. {money(selectionTotal, currency)}
                            </p>
                        </div>
                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                onClick={() => setSelection({})}
                                className="inline-flex items-center gap-1 rounded-lg border border-border px-3 py-2 text-xs font-medium"
                            >
                                <X className="h-3.5 w-3.5" /> Clear
                            </button>
                            <button
                                type="button"
                                disabled={!allLegsSelected}
                                onClick={proceed}
                                className="inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {allLegsSelected ? 'Continue to passengers' : `Select ${legs.length - selectedCount} more`}
                                <ArrowRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            )}

        </FlightShell>
    );
}
