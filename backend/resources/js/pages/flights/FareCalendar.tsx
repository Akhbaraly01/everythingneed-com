import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import AirportField from '@/components/flights/AirportField';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, Stat, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    CABINS, FS_API, defaultSearchState, isoDate, money, searchToQuery, shortDate,
    titleCase, type FareCalendar as Calendar, type PriceInsights, type ReferenceData,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import { CalendarDays, TrendingDown, TrendingUp, ArrowRight, Search, Sparkles } from 'lucide-react';

export default function FareCalendarPage() {
    const params = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : new URLSearchParams();
    const [origin, setOrigin] = useState(params.get('origin') ?? 'JFK');
    const [destination, setDestination] = useState(params.get('destination') ?? 'LHR');
    const [dateFrom, setDateFrom] = useState(params.get('date_from') ?? isoDate(1));
    const [dateTo, setDateTo] = useState(params.get('date_to') ?? isoDate(30));
    const [cabin, setCabin] = useState(params.get('cabin_class') ?? 'economy');
    const [nearby, setNearby] = useState(false);
    const [reference, setReference] = useState<ReferenceData | null>(null);
    const [calendar, setCalendar] = useState<Calendar | null>(null);
    const [insights, setInsights] = useState<PriceInsights | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [selectedDate, setSelectedDate] = useState<string | null>(null);

    useEffect(() => {
        api.get<{ data: ReferenceData }>(`${FS_API}/reference-data`)
            .then((res) => setReference(res.data ?? null))
            .catch(() => undefined);
    }, []);

    const load = useCallback(async () => {
        if (!origin || !destination) {
            setError('Choose an origin and a destination.');
            return;
        }
        setLoading(true);
        setError('');
        const q = new URLSearchParams({
            origin,
            destination,
            date_from: dateFrom,
            date_to: dateTo,
            cabin_class: cabin,
            nearby_airports: nearby ? '1' : '0',
        });
        try {
            const [cal, ins] = await Promise.all([
                api.get<{ data: Calendar }>(`${FS_API}/fare-calendar?${q}`),
                api.get<{ data: PriceInsights }>(
                    `${FS_API}/insights?${new URLSearchParams({ origin, destination, date: dateFrom, cabin_class: cabin })}`,
                ).catch(() => null),
            ]);
            setCalendar(cal.data ?? null);
            setInsights(ins?.data ?? null);
        } catch (e: unknown) {
            setError(errorMessage(e, 'Could not load the fare calendar'));
        } finally {
            setLoading(false);
        }
    }, [origin, destination, dateFrom, dateTo, cabin, nearby]);

    useEffect(() => {
        void load();
    }, [load]);

    /** Group days into month buckets so the grid renders real calendar columns. */
    const months = useMemo(() => {
        const map = new Map<string, (Calendar['days'][number] | null)[]>();
        (calendar?.days ?? []).forEach((day) => {
            const key = day.date.slice(0, 7);
            if (!map.has(key)) {
                const first = new Date(`${key}-01T00:00:00`);
                const blanks = Array.from({ length: first.getDay() }, () => null);
                map.set(key, blanks);
            }
            map.get(key)?.push(day);
        });
        return Array.from(map.entries());
    }, [calendar]);

    const chosen = calendar?.days.find((d) => d.date === selectedDate) ?? null;
    const resultsHref = (date: string) => {
        const state = {
            ...defaultSearchState(),
            origin,
            destination,
            depart_date: date,
            cabin_class: cabin,
            nearby_airports: nearby,
        };
        return `/flights/results?${searchToQuery(state)}`;
    };

    return (
        <FlightShell
            title="Fare calendar & price insights"
            description="See the cheapest day to fly across any 90-day window, backed by recorded price history and a buy-or-wait recommendation."
            active="/flights/calendar"
            heroAside={calendar && (
                <div className="rounded-xl bg-white/15 px-4 py-3 text-sm backdrop-blur">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Fare calendar &amp; price insights</h1>
                    Lowest fare <span className="font-bold">{calendar.lowest !== null ? money(calendar.lowest) : '—'}</span>
                </div>
            )}
        >
            <Panel className="mb-5">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                    <AirportField id="fc-origin" label="From" value={origin} onChange={setOrigin} airports={reference?.airports} />
                    <AirportField id="fc-destination" label="To" value={destination} onChange={setDestination} airports={reference?.airports} />
                    <div>
                        <label htmlFor="fc-from" className={labelClass}>From date</label>
                        <input id="fc-from" type="date" min={isoDate()} className={inputClass} value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
                    </div>
                    <div>
                        <label htmlFor="fc-to" className={labelClass}>To date</label>
                        <input id="fc-to" type="date" min={dateFrom} className={inputClass} value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
                    </div>
                    <div>
                        <label htmlFor="fc-cabin" className={labelClass}>Cabin</label>
                        <select id="fc-cabin" className={inputClass} value={cabin} onChange={(e) => setCabin(e.target.value)}>
                            {CABINS.map((c) => <option key={c.code} value={c.code}>{c.label}</option>)}
                        </select>
                    </div>
                    <button
                        type="button"
                        onClick={() => void load()}
                        className="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground"
                    >
                        <Search className="h-4 w-4" /> Update
                    </button>
                </div>
                <label className="mt-3 inline-flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                    <input type="checkbox" className="h-4 w-4 accent-primary" checked={nearby} onChange={(e) => setNearby(e.target.checked)} />
                    Include nearby airports (up to 90 days)
                </label>
            </Panel>

            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Loading price history…" />}

            {!loading && calendar && (
                <>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <Stat label="Lowest fare" value={calendar.lowest !== null ? money(calendar.lowest) : '—'} hint={`${calendar.origin} → ${calendar.destination}`} />
                        <Stat label="Window" value={`${calendar.days.length} days`} hint={`${shortDate(calendar.from)} – ${shortDate(calendar.to)}`} />
                        <Stat label="Typical price" value={insights?.typical_price !== null && insights?.typical_price !== undefined ? money(insights.typical_price) : '—'} hint="Average recorded fare" />
                        <Stat label="Recommendation" value={<Badge tone={insights?.recommendation === 'wait' ? 'warn' : 'good'}>{titleCase(insights?.recommendation ?? 'book_soon')}</Badge>} hint={`${titleCase(insights?.confidence ?? 'medium')} confidence`} />
                    </div>

                    <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                        <div className="space-y-6">
                            {months.map(([month, days]) => (
                                <Panel key={month}>
                                    <PanelTitle
                                        title={new Date(`${month}-01T00:00:00`).toLocaleDateString('en-US', { month: 'long', year: 'numeric' })}
                                        hint="Green = cheapest, red = peak. Tap a day to see the detail."
                                    />
                                    <div className="grid grid-cols-7 gap-1.5">
                                        {['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((d) => (
                                            <span key={d} className="py-1 text-center text-[11px] font-medium text-muted-foreground">{d}</span>
                                        ))}
                                        {days.map((day, i) =>
                                            day === null ? (
                                                <span key={`blank-${i}`} />
                                            ) : (
                                                <button
                                                    key={day.date}
                                                    type="button"
                                                    onClick={() => setSelectedDate(day.date)}
                                                    className={cn(
                                                        'min-h-[3.75rem] rounded-lg border p-1.5 text-left transition sm:min-h-[4.5rem]',
                                                        selectedDate === day.date
                                                            ? 'border-primary ring-2 ring-primary/20'
                                                            : day.is_lowest
                                                                ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950/30'
                                                                : day.is_high
                                                                    ? 'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/20'
                                                                    : 'border-border bg-background/60 hover:border-primary/40',
                                                    )}
                                                >
                                                    <span className="block text-[11px] font-semibold">{Number(day.date.slice(8))}</span>
                                                    <span className={cn(
                                                        'mt-1 block truncate text-[10px] sm:text-xs',
                                                        day.is_lowest ? 'font-bold text-emerald-600' : 'text-muted-foreground',
                                                    )}>
                                                        {day.price !== null ? money(day.price, day.currency) : '—'}
                                                    </span>
                                                </button>
                                            ),
                                        )}
                                    </div>
                                </Panel>
                            ))}

                            {calendar.days.length === 0 && (
                                <Empty
                                    icon={<CalendarDays className="h-8 w-8" />}
                                    title="No recorded fares for this window"
                                    hint="Try a different route or widen the date range."
                                />
                            )}

                            {insights && insights.history.length > 1 && (
                                <Panel>
                                    <PanelTitle title="Recorded price history" hint={`${insights.history.length} observations · ${titleCase(insights.recommendation)}`} />
                                    <div className="flex h-32 items-end gap-0.5">
                                        {insights.history.map((point, i) => {
                                            const max = Math.max(...insights.history.map((h) => h.price), 1);
                                            return (
                                                <span
                                                    key={`${point.recorded_on}-${i}`}
                                                    title={`${point.travel_date}: ${money(point.price)}`}
                                                    className="flex-1 rounded-t bg-gradient-to-t from-sky-500/40 to-indigo-500/80"
                                                    style={{ height: `${Math.max(5, (point.price / max) * 100)}%` }}
                                                />
                                            );
                                        })}
                                    </div>
                                    <p className="mt-2 text-xs text-muted-foreground">{insights.message}</p>
                                </Panel>
                            )}
                        </div>

                        <aside className="space-y-5 lg:sticky lg:top-4 lg:self-start">
                            {chosen && (
                                <Panel>
                                    <PanelTitle title={shortDate(chosen.date)} hint={`${calendar.origin} → ${calendar.destination}`} />
                                    <p className="text-2xl font-bold text-primary">{chosen.price !== null ? money(chosen.price, chosen.currency) : 'No fare'}</p>
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        {chosen.is_lowest && <Badge tone="good">Cheapest in window</Badge>}
                                        {chosen.is_high && <Badge tone="bad">Peak fare</Badge>}
                                        {!chosen.available && <Badge tone="neutral">No seats</Badge>}
                                    </div>
                                    <Link
                                        href={resultsHref(chosen.date)}
                                        className="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-2.5 text-sm font-semibold text-primary-foreground"
                                    >
                                        See flights <ArrowRight className="h-4 w-4" />
                                    </Link>
                                </Panel>
                            )}

                            <Panel>
                                <PanelTitle title="Cheapest dates" hint="Quickest way to save on this route." />
                                <div className="space-y-2">
                                    {calendar.cheapest_dates.map((day) => (
                                        <Link
                                            key={day.date}
                                            href={resultsHref(day.date)}
                                            className="flex items-center justify-between gap-2 rounded-lg border border-border bg-background/60 p-3 transition hover:border-primary/40"
                                        >
                                            <span className="text-sm">
                                                <span className="block font-medium">{day.weekday} {shortDate(day.date)}</span>
                                                <span className="text-xs text-muted-foreground">Cheapest available fare</span>
                                            </span>
                                            <span className="shrink-0 text-sm font-bold text-emerald-600">{money(day.price ?? 0, day.currency)}</span>
                                        </Link>
                                    ))}
                                    {calendar.cheapest_dates.length === 0 && (
                                        <p className="text-sm text-muted-foreground">No priced dates in this window.</p>
                                    )}
                                </div>
                            </Panel>

                            {insights && (
                                <Panel>
                                    <h3 className="flex items-center gap-2 text-sm font-semibold">
                                        {insights.delta_percent !== null && insights.delta_percent < 0
                                            ? <TrendingDown className="h-4 w-4 text-emerald-600" />
                                            : <TrendingUp className="h-4 w-4 text-amber-600" />}
                                        Price insight
                                    </h3>
                                    <p className="mt-2 text-sm">{insights.message}</p>
                                    <dl className="mt-3 space-y-1.5 text-xs">
                                        <div className="flex justify-between"><dt className="text-muted-foreground">Current</dt><dd>{money(insights.current_price ?? 0)}</dd></div>
                                        <div className="flex justify-between"><dt className="text-muted-foreground">Typical</dt><dd>{money(insights.typical_price ?? 0)}</dd></div>
                                        <div className="flex justify-between"><dt className="text-muted-foreground">Lowest seen</dt><dd>{money(insights.lowest_observed ?? 0)}</dd></div>
                                        <div className="flex justify-between"><dt className="text-muted-foreground">Delta</dt><dd>{insights.delta_percent ?? 0}%</dd></div>
                                        <div className="flex justify-between"><dt className="text-muted-foreground">Cheapest weekday</dt><dd>{insights.cheapest_weekday ?? '—'}</dd></div>
                                    </dl>
                                    <Link href="/flights/alerts" className="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-primary">
                                        <Sparkles className="h-3.5 w-3.5" /> Track this route instead
                                    </Link>
                                </Panel>
                            )}
                        </aside>
                    </div>
                </>
            )}

            {!loading && !calendar && !error && (
                <Empty icon={<CalendarDays className="h-10 w-10" />} title="Choose a route" hint="Pick an origin and destination to see the fare calendar." />
            )}
        </FlightShell>
    );
}
