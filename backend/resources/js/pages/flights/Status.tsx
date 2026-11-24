import { useCallback, useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import AirportField from '@/components/flights/AirportField';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, Stat, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    FS_API, isoDate, shortDate, statusTone, titleCase,
    type ReferenceData, type StatusRecord,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import { Activity, Search, Plane, Clock3, MapPin, DoorOpen, Luggage, ArrowRight } from 'lucide-react';

const STATUS_FEATURES = [
    { icon: Activity, title: 'Operational state', text: 'Scheduled, boarding, departed, delayed, diverted, landed and cancelled.' },
    { icon: DoorOpen, title: 'Airport details', text: 'Departure/arrival terminals, gates and baggage belts.' },
    { icon: Clock3, title: 'Revised times', text: 'Estimated departure and arrival whenever a delay is published.' },
];

function STATUS_FIELDS(record: StatusRecord) {
    return [
        { icon: Clock3, label: 'Scheduled departure', value: record.scheduled_departure },
        { icon: Clock3, label: 'Scheduled arrival', value: record.scheduled_arrival },
        { icon: DoorOpen, label: 'Gate', value: record.status.gate ?? 'TBC' },
        { icon: Luggage, label: 'Baggage belt', value: record.status.baggage_belt ?? 'TBC' },
        { icon: Plane, label: 'Estimated departure', value: record.status.estimated_departure ?? record.scheduled_departure },
        { icon: MapPin, label: 'Estimated arrival', value: record.status.estimated_arrival ?? record.scheduled_arrival },
    ];
}

export default function FlightStatusPage() {
    const params = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : new URLSearchParams();
    const [flightNumber, setFlightNumber] = useState(params.get('flight_number') ?? '');
    const [origin, setOrigin] = useState(params.get('origin') ?? '');
    const [destination, setDestination] = useState(params.get('destination') ?? '');
    const [date, setDate] = useState(params.get('date') ?? isoDate());
    const [reference, setReference] = useState<ReferenceData | null>(null);
    const [records, setRecords] = useState<StatusRecord[]>([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [searched, setSearched] = useState(false);

    useEffect(() => {
        api.get<{ data: ReferenceData }>(`${FS_API}/reference-data`)
            .then((res) => setReference(res.data ?? null))
            .catch(() => undefined);
    }, []);

    const load = useCallback(async () => {
        if (!flightNumber && !origin && !destination) {
            setError('Enter a flight number or a route to check.');
            return;
        }
        setLoading(true);
        setError('');
        setSearched(true);
        const q = new URLSearchParams({ date });
        if (flightNumber) q.set('flight_number', flightNumber);
        if (origin) q.set('origin', origin);
        if (destination) q.set('destination', destination);
        try {
            const res = await api.get<{ data: StatusRecord[] }>(`${FS_API}/flight-status?${q}`);
            setRecords(res.data ?? []);
        } catch (e: unknown) {
            setError(errorMessage(e, 'Could not load flight status'));
        } finally {
            setLoading(false);
        }
    }, [flightNumber, origin, destination, date]);

    useEffect(() => {
        if (flightNumber || origin || destination) void load();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const delayed = records.filter((r) => r.status.code === 'delayed').length;
    const cancelled = records.filter((r) => r.status.code === 'cancelled').length;

    return (
        <FlightShell
            title="Live flight status"
            description="Search by flight number or route for gates, terminals, delays, diversions, estimated times and baggage belts."
            active="/flights/status"
            heroAside={
                <div className="rounded-xl bg-white/15 px-4 py-3 text-sm backdrop-blur">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Live flight status</h1>
                    Operations feed · {shortDate(date)}
                </div>
            }
        >
            <Panel className="mb-5">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        void load();
                    }}
                    className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end"
                >
                    <div>
                        <label htmlFor="st-number" className={labelClass}>Flight number</label>
                        <input
                            id="st-number"
                            className={cn(inputClass, 'uppercase')}
                            placeholder="e.g. EN-401"
                            value={flightNumber}
                            onChange={(e) => setFlightNumber(e.target.value.toUpperCase())}
                        />
                    </div>
                    <AirportField id="st-origin" label="From (optional)" value={origin} onChange={setOrigin} airports={reference?.airports} />
                    <AirportField id="st-destination" label="To (optional)" value={destination} onChange={setDestination} airports={reference?.airports} />
                    <div>
                        <label htmlFor="st-date" className={labelClass}>Date</label>
                        <input id="st-date" type="date" className={inputClass} value={date} onChange={(e) => setDate(e.target.value)} />
                    </div>
                    <button
                        type="submit"
                        disabled={loading}
                        className="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                    >
                        <Search className="h-4 w-4" /> {loading ? 'Checking…' : 'Check status'}
                    </button>
                </form>
            </Panel>

            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Reading the operations feed…" />}

            {!loading && searched && records.length > 0 && (
                <>
                    <div className="mb-5 grid gap-3 sm:grid-cols-3">
                        <Stat label="Flights" value={records.length} hint="Matching your search" />
                        <Stat label="Delayed" value={delayed} hint="With revised estimates" />
                        <Stat label="Cancelled" value={cancelled} hint="Contact the airline" />
                    </div>

                    <div className="space-y-4">
                        {records.map((record) => (
                            <Panel key={record.id}>
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="flex items-start gap-3">
                                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                            <Plane className="h-5 w-5" />
                                        </span>
                                        <div>
                                            <p className="text-base font-semibold">
                                                {record.flight_number} <span className="font-normal text-muted-foreground">· {record.airline}</span>
                                            </p>
                                            <p className="text-sm text-muted-foreground">{record.route} · {shortDate(record.date)}</p>
                                        </div>
                                    </div>
                                    <Badge tone="custom" className={cn('text-xs', statusTone(record.status.code))}>
                                        <Activity className="h-3.5 w-3.5" />
                                        {titleCase(record.status.code)}
                                        {record.status.delay_minutes > 0 ? ` · +${record.status.delay_minutes} min` : ''}
                                    </Badge>
                                </div>

                                <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    {STATUS_FIELDS(record).map(({ icon: Icon, label, value }) => (
                                        <div key={label} className="rounded-lg border border-border bg-background/60 p-3">
                                            <p className="flex items-center gap-1.5 text-[11px] uppercase tracking-wide text-muted-foreground">
                                                <Icon className="h-3.5 w-3.5" /> {label}
                                            </p>
                                            <p className="mt-1 text-sm font-semibold">{value}</p>
                                        </div>
                                    ))}
                                </div>

                                {record.status.message && (
                                    <p className="mt-3 rounded-lg bg-muted/60 p-3 text-sm">{record.status.message}</p>
                                )}

                                {record.history.length > 0 && (
                                    <div className="mt-4 border-t border-border pt-3">
                                        <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Status history</p>
                                        <div className="mt-2 space-y-1.5">
                                            {record.history.map((h, i) => (
                                                <div key={i} className="flex items-center gap-2 text-xs">
                                                    <span className="h-1.5 w-1.5 rounded-full bg-primary" />
                                                    <span className="font-medium">{titleCase(h.status)}</span>
                                                    <span className="text-muted-foreground">{h.message ?? ''}</span>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                <div className="mt-4 flex flex-wrap gap-2 border-t border-border pt-4">
                                    <Link
                                        href={`/flights/${record.id}`}
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary"
                                    >
                                        Aircraft & seat map <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                    <Link href="/flights/manage" className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary">
                                        Manage my booking
                                    </Link>
                                </div>
                            </Panel>
                        ))}
                    </div>
                </>
            )}

            {!loading && searched && records.length === 0 && !error && (
                <Empty
                    icon={<Activity className="h-10 w-10" />}
                    title="No flights matched"
                    hint="Check the flight number or widen the route. Status is published for scheduled flights only."
                    action={
                        <Link href="/flights" className="rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">
                            Search flights
                        </Link>
                    }
                />
            )}

            {!loading && !searched && (
                <Panel>
                    <PanelTitle title="What you can track" />
                    <div className="grid gap-3 sm:grid-cols-3">
                        {STATUS_FEATURES.map(({ icon: Icon, title, text }) => (
                            <div key={title} className="rounded-lg border border-border bg-background/60 p-4">
                                <Icon className="h-5 w-5 text-primary" />
                                <p className="mt-2 text-sm font-semibold">{title}</p>
                                <p className="mt-1 text-xs text-muted-foreground">{text}</p>
                            </div>
                        ))}
                    </div>
                </Panel>
            )}
        </FlightShell>
    );
}
