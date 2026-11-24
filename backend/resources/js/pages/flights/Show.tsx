import { useEffect, useMemo, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import SeatMapPicker from '@/components/flights/SeatMapPicker';
import {
    Badge, Busy, Notice, Panel, PanelTitle, inputClass, labelClass,
} from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    FS_API, duration, isoDate, money, saveSelection, statusTone, titleCase,
    type FareFamily, type FlightDetail, type SeatCell,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import {
    ArrowLeft, ArrowRight, Bell, BriefcaseBusiness, CalendarDays,
    Check, CircleCheck, Clock3, Gauge, Leaf, Luggage, MapPin, Plane,
    ShieldCheck, Sparkles, Ticket, Wifi, Utensils, PlugZap, Tv2, Activity,
} from 'lucide-react';

type Tab = 'overview' | 'fares' | 'seats' | 'policies' | 'extras';

const TABS: { code: Tab; label: string }[] = [
    { code: 'overview', label: 'Overview' },
    { code: 'fares', label: 'Fare families' },
    { code: 'seats', label: 'Seat map' },
    { code: 'policies', label: 'Policies' },
    { code: 'extras', label: 'Extras' },
];

const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

/** The controller hands us the legacy model; the modern API is the source of truth. */
interface Props {
    flight?: { id?: string } | null;
}

export default function FlightDetailPage({ flight }: Props) {
    const shared = usePage().props as { auth?: { id?: string } | null };
    const pathId = typeof window !== 'undefined'
        ? window.location.pathname.split('/').filter(Boolean).pop()
        : undefined;
    const flightId = flight?.id ?? pathId ?? '';

    const [detail, setDetail] = useState<FlightDetail | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [tab, setTab] = useState<Tab>('overview');
    const [travelDate, setTravelDate] = useState(isoDate(7));
    const [fareId, setFareId] = useState('');
    const [previewSeat, setPreviewSeat] = useState<SeatCell | null>(null);

    useEffect(() => {
        if (!flightId) {
            setLoading(false);
            setError('No flight reference was supplied.');
            return;
        }
        let active = true;
        api.get<{ data: FlightDetail }>(
            `${FS_API}/flights/${encodeURIComponent(flightId)}?date=${travelDate}`,
        )
            .then((res) => {
                if (!active) return;
                const data = res.data ?? null;
                setDetail(data);
                if (data?.fare_families?.length) {
                    setFareId((current) =>
                        current || [...data.fare_families].sort((a, b) => a.total_price - b.total_price)[0].id,
                    );
                }
            })
            .catch((err: unknown) => {
                if (active) setError(errorMessage(err, 'Unable to load this flight.'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
        // Status is date-sensitive; re-read it whenever the travel date changes.
    }, [flightId, travelDate]);

    const selectedFare = useMemo<FareFamily | null>(
        () => detail?.fare_families?.find((f) => f.id === fareId) ?? null,
        [detail, fareId],
    );

    const operatingDays = detail?.days_of_week ?? [];
    const operatesOnSelectedDate =
        operatingDays.length === 0 ||
        operatingDays.includes(new Date(`${travelDate}T00:00:00Z`).getUTCDay());

    const book = () => {
        if (!detail || !selectedFare || !operatesOnSelectedDate) return;
        if (!shared.auth?.id) {
            router.visit('/login');
            return;
        }
        saveSelection([{
            flight_id: detail.id,
            fare_id: selectedFare.id,
            travel_date: travelDate,
        }]);
        router.visit(`/flights/book/${detail.id}`);
    };

    const searchHref = detail
        ? `/flights/results?${new URLSearchParams({
            origin: detail.origin_code,
            destination: detail.destination_code,
            depart_date: travelDate,
            adults: '1',
            cabin_class: selectedFare?.cabin_class ?? 'economy',
            sort: 'best',
        })}`
        : '/flights/results';

    return (
        <FlightShell
            title={detail ? `${detail.origin_code} → ${detail.destination_code} flight details` : 'Flight details'}
            description="Compare branded fares, inspect the live seat map, review baggage and change rules, then continue to secure checkout."
            active="/flights/results"
            heroAside={detail ? (
                <div className="rounded-xl border border-white/20 bg-white/10 px-4 py-3 backdrop-blur">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">On board &amp; at the airport</h1>
                    <p className="text-xs text-sky-100">Flight status</p>
                    <span className={cn('mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize', statusTone(detail.status.code))}>
                        {titleCase(detail.status.code)}
                    </span>
                </div>
            ) : undefined}
        >
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <Link href="/flights" className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-primary">
                    <ArrowLeft className="h-4 w-4" /> Back to Flight Services
                </Link>
                <div className="flex flex-wrap gap-2 text-xs">
                    <Link href="/flights/status" className="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 font-medium hover:text-primary">
                        <Activity className="h-3.5 w-3.5" /> Track flight
                    </Link>
                    <Link href="/flights/alerts" className="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 font-medium hover:text-primary">
                        <Bell className="h-3.5 w-3.5" /> Price alert
                    </Link>
                </div>
            </div>

            {loading ? (
                <Busy label="Loading live schedule, fares and seat map…" />
            ) : error || !detail ? (
                <Notice tone="error">
                    <p>{error || 'This flight is no longer available.'}</p>
                    <Link className="mt-2 inline-flex items-center gap-1 font-semibold underline" href="/flights">
                        Search other flights <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </Notice>
            ) : (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* ── Left column ─────────────────────────────────────── */}
                    <div className="space-y-5 lg:col-span-2">
                        <Panel>
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p className="text-sm font-semibold">{detail.airline} · {detail.flight_number}</p>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {detail.aircraft_type ?? 'Aircraft TBC'}
                                        {detail.operated_by ? ` · Operated by ${detail.operated_by}` : ''}
                                        {detail.carrier_alliance ? ` · ${detail.carrier_alliance}` : ''}
                                    </p>
                                </div>
                                <Badge tone={detail.seats_available <= 10 ? 'warn' : 'good'}>
                                    {detail.seats_available} seats available
                                </Badge>
                            </div>

                            <div className="mt-5 flex items-center justify-between gap-2 border-y border-dashed border-border py-5">
                                <div className="min-w-0">
                                    <p className="text-2xl font-bold sm:text-3xl">{detail.departure_time?.slice(0, 5)}</p>
                                    <p className="font-medium">{detail.origin_code}</p>
                                    <p className="truncate text-xs text-muted-foreground">{detail.origin_city}</p>
                                    {detail.origin_terminal && (
                                        <p className="mt-0.5 text-[11px] text-muted-foreground">Terminal {detail.origin_terminal}</p>
                                    )}
                                </div>
                                <div className="flex min-w-0 flex-col items-center px-2 text-center">
                                    <Clock3 className="h-4 w-4 text-muted-foreground" />
                                    <span className="mt-1 text-xs font-medium">{duration(detail.duration_minutes)}</span>
                                    <div className="my-2 flex w-full items-center gap-1">
                                        <span className="h-1.5 w-1.5 rounded-full bg-primary" />
                                        <span className="h-px flex-1 bg-border" />
                                        <Plane className="h-4 w-4 text-primary" />
                                        <span className="h-px flex-1 bg-border" />
                                        <span className="h-1.5 w-1.5 rounded-full bg-primary" />
                                    </div>
                                    <span className="text-[11px] uppercase tracking-wide text-muted-foreground">
                                        {(detail.stops ?? 0) > 0 ? `${detail.stops} stop` : 'Direct'}
                                    </span>
                                </div>
                                <div className="min-w-0 text-right">
                                    <p className="text-2xl font-bold sm:text-3xl">{detail.arrival_time?.slice(0, 5)}</p>
                                    <p className="font-medium">{detail.destination_code}</p>
                                    <p className="truncate text-xs text-muted-foreground">{detail.destination_city}</p>
                                    {detail.destination_terminal && (
                                        <p className="mt-0.5 text-[11px] text-muted-foreground">Terminal {detail.destination_terminal}</p>
                                    )}
                                </div>
                            </div>

                            <div className="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-muted-foreground">
                                <span className="inline-flex items-center gap-1.5"><MapPin className="h-3.5 w-3.5" /> {detail.route_label ?? `${detail.origin_city} → ${detail.destination_city}`}</span>
                                <span className="inline-flex items-center gap-1.5"><Gauge className="h-3.5 w-3.5" /> {detail.on_time_percentage}% on time</span>
                                <span className="inline-flex items-center gap-1.5"><Leaf className="h-3.5 w-3.5" /> {detail.carbon_kg} kg CO₂</span>
                                {detail.gate && <span className="inline-flex items-center gap-1.5"><Ticket className="h-3.5 w-3.5" /> Gate {detail.gate}</span>}
                            </div>
                        </Panel>

                        {/* Tabs — scrollable on phones */}
                        <div className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                            {TABS.map((t) => (
                                <button
                                    key={t.code}
                                    type="button"
                                    onClick={() => setTab(t.code)}
                                    className={cn(
                                        'shrink-0 rounded-full border px-3.5 py-2 text-xs font-medium transition sm:text-sm',
                                        tab === t.code
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-border bg-card text-muted-foreground hover:text-primary',
                                    )}
                                >
                                    {t.label}
                                </button>
                            ))}
                        </div>

                        {tab === 'overview' && (
                            <Panel>
                                <PanelTitle title="On board & at the airport" hint="Everything published by the operating carrier for this service." />
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    {[
                                        { icon: Luggage, label: 'Checked baggage', value: `${detail.checked_baggage_kg} kg` },
                                        { icon: BriefcaseBusiness, label: 'Cabin bag', value: `${detail.carry_on_kg} kg` },
                                        { icon: Utensils, label: 'Meals', value: detail.meals_included ? 'Included' : 'For purchase' },
                                        { icon: Wifi, label: 'Wi-Fi', value: detail.wifi_available ? 'Available' : 'Not available' },
                                        { icon: Tv2, label: 'Entertainment', value: detail.entertainment ? 'Seat-back' : 'Bring your own' },
                                        { icon: PlugZap, label: 'Power outlets', value: detail.power_outlets ? 'At seat' : 'Not available' },
                                    ].map((item) => {
                                        const Icon = item.icon;
                                        return (
                                            <div key={item.label} className="rounded-lg border border-border bg-background/60 p-3">
                                                <Icon className="h-4 w-4 text-primary" />
                                                <p className="mt-2 text-xs text-muted-foreground">{item.label}</p>
                                                <p className="text-sm font-semibold">{item.value}</p>
                                            </div>
                                        );
                                    })}
                                </div>
                                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div className="rounded-lg border border-border p-3 text-sm">
                                        <p className="font-medium">Cabin classes on this aircraft</p>
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            {(detail.cabin_classes ?? []).map((c) => <Badge key={c}>{titleCase(c)}</Badge>)}
                                        </div>
                                    </div>
                                    <div className="rounded-lg border border-border p-3 text-sm">
                                        <p className="font-medium">Operating days</p>
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            {operatingDays.length ? operatingDays.map((d) => WEEKDAYS[d]).join(', ') : 'Daily'}
                                        </p>
                                        {detail.check_in_opens_hours && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                Online check-in opens {detail.check_in_opens_hours}h before departure.
                                            </p>
                                        )}
                                    </div>
                                </div>
                                {(detail.amenities ?? []).length > 0 && (
                                    <div className="mt-4">
                                        <p className="text-xs font-medium text-muted-foreground">Amenities</p>
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            {detail.amenities.map((a) => (
                                                <Badge key={a} tone="info"><Check className="h-3 w-3" /> {a}</Badge>
                                            ))}
                                        </div>
                                    </div>
                                )}
                                {(detail.codeshare ?? []).length > 0 && (
                                    <p className="mt-4 text-xs text-muted-foreground">
                                        Also sold as: {detail.codeshare.join(', ')}
                                    </p>
                                )}
                            </Panel>
                        )}

                        {tab === 'fares' && (
                            <Panel>
                                <PanelTitle
                                    title="Branded fare families"
                                    hint="Choose what is included before you pay — baggage, changes, refunds and seat selection differ by fare."
                                />
                                <div className="space-y-3">
                                    {detail.fare_families.map((fare) => {
                                        const active = fare.id === fareId;
                                        return (
                                            <button
                                                key={fare.id}
                                                type="button"
                                                onClick={() => setFareId(fare.id)}
                                                className={cn(
                                                    'w-full rounded-xl border p-4 text-left transition',
                                                    active ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-border hover:border-primary/50',
                                                )}
                                            >
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div>
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <p className="font-semibold">{fare.name}</p>
                                                            <Badge tone="info">{titleCase(fare.cabin_class)}</Badge>
                                                            {fare.refundable && <Badge tone="good">Refundable</Badge>}
                                                            {fare.changeable && <Badge tone="good">Changeable</Badge>}
                                                        </div>
                                                        {fare.description && (
                                                            <p className="mt-1 text-xs text-muted-foreground">{fare.description}</p>
                                                        )}
                                                    </div>
                                                    <div className="text-right">
                                                        <p className="text-xl font-bold">{money(fare.total_price, fare.currency)}</p>
                                                        <p className="text-[11px] text-muted-foreground">per adult · incl. taxes</p>
                                                    </div>
                                                </div>
                                                <div className="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-3">
                                                    {Object.entries(fare.conditions ?? {}).map(([key, value]) => (
                                                        <div key={key} className="rounded-md bg-background/70 px-2.5 py-2">
                                                            <p className="capitalize text-muted-foreground">{key}</p>
                                                            <p className="mt-0.5 font-medium">{value}</p>
                                                        </div>
                                                    ))}
                                                </div>
                                                <div className="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-muted-foreground">
                                                    <span>{fare.checked_baggage_kg} kg checked</span>
                                                    <span>·</span>
                                                    <span>{fare.carry_on_kg} kg cabin</span>
                                                    <span>·</span>
                                                    <span>{fare.seat_selection_included ? 'Free seat choice' : 'Paid seat choice'}</span>
                                                    <span>·</span>
                                                    <span>{fare.seats_left} left</span>
                                                    {active && (
                                                        <span className="ml-auto inline-flex items-center gap-1 font-semibold text-primary">
                                                            <CircleCheck className="h-3.5 w-3.5" /> Selected
                                                        </span>
                                                    )}
                                                </div>
                                            </button>
                                        );
                                    })}
                                    {detail.fare_families.length === 0 && (
                                        <Notice>No branded fares are published for this service yet. The base fare still applies.</Notice>
                                    )}
                                </div>
                            </Panel>
                        )}

                        {tab === 'seats' && (
                            <Panel>
                                <PanelTitle
                                    title="Live seat map"
                                    hint="Preview availability here. Seats are confirmed and charged during checkout."
                                />
                                <SeatMapPicker
                                    seatMap={detail.seat_map ?? null}
                                    cabinClass={selectedFare?.cabin_class ?? 'economy'}
                                    selectedSeatId={previewSeat?.id}
                                    onSelect={setPreviewSeat}
                                    passengerLabel="preview"
                                />
                                {previewSeat && (
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-background/60 p-3 text-sm">
                                        <span>Seat <strong>{previewSeat.number}</strong> · {titleCase(previewSeat.type)} · {money(previewSeat.price)}</span>
                                        <button type="button" onClick={book} className="font-semibold text-primary hover:underline">
                                            Continue with this fare <ArrowRight className="inline h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                )}
                            </Panel>
                        )}

                        {tab === 'policies' && (
                            <Panel>
                                <PanelTitle title="Fare rules & airline policies" hint={`Rules for ${selectedFare?.name ?? 'the selected fare'}.`} />
                                <div className="space-y-3 text-sm">
                                    {[
                                        { label: 'Changes', value: selectedFare?.changeable ? `Allowed · fee ${money(selectedFare.change_fee, selectedFare.currency)} plus any fare difference` : 'Not permitted on this fare' },
                                        { label: 'Refunds / cancellation', value: selectedFare?.refundable ? `Refundable · cancellation fee ${money(selectedFare.cancellation_fee, selectedFare.currency)}` : 'Non-refundable; taxes may be reclaimable' },
                                        { label: 'Baggage', value: `${selectedFare?.checked_baggage_kg ?? detail.checked_baggage_kg} kg checked + ${selectedFare?.carry_on_kg ?? detail.carry_on_kg} kg cabin` },
                                        { label: 'Seat selection', value: selectedFare?.seat_selection_included ? 'Included at no extra cost' : 'Available for a fee at checkout' },
                                        { label: 'Priority & lounge', value: `${selectedFare?.priority_boarding ? 'Priority boarding' : 'Standard boarding'} · ${selectedFare?.lounge_access ? 'Lounge included' : 'No lounge access'}` },
                                        { label: 'Miles earning', value: `${Math.round((selectedFare?.miles_multiplier ?? 1) * 100)}% of standard miles` },
                                        { label: 'Check-in', value: `Opens ${detail.check_in_opens_hours}h before departure, closes 60 minutes before` },
                                    ].map((row) => (
                                        <div key={row.label} className="flex flex-col gap-1 rounded-lg border border-border p-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                            <span className="font-medium">{row.label}</span>
                                            <span className="text-muted-foreground sm:text-right">{row.value}</span>
                                        </div>
                                    ))}
                                </div>
                                {detail.airline_profile?.baggage_policy && (
                                    <p className="mt-4 text-xs text-muted-foreground">
                                        Carrier policy: {JSON.stringify(detail.airline_profile.baggage_policy)}
                                    </p>
                                )}
                                <div className="mt-4">
                                    <Link href="/flights/manage" className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline">
                                        <ShieldCheck className="h-4 w-4" /> Already booked? Manage changes and refunds here
                                    </Link>
                                </div>
                            </Panel>
                        )}

                        {tab === 'extras' && (
                            <Panel>
                                <PanelTitle title="Optional services" hint="Bags, meals, lounge, insurance and more — add them at checkout." />
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    {(detail.ancillaries ?? []).map((extra) => (
                                        <div key={extra.id} className="rounded-lg border border-border p-3">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="text-sm font-semibold">{extra.name}</p>
                                                    <Badge className="mt-1">{titleCase(extra.type)}</Badge>
                                                </div>
                                                <p className="shrink-0 font-semibold">{money(extra.price, extra.currency)}</p>
                                            </div>
                                            {extra.description && (
                                                <p className="mt-2 text-xs text-muted-foreground">{extra.description}</p>
                                            )}
                                            <p className="mt-2 text-[11px] text-muted-foreground">
                                                Per {extra.unit} · up to {extra.max_quantity}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                                {detail.ancillaries.length === 0 && (
                                    <Notice>No extras are published for this service.</Notice>
                                )}
                            </Panel>
                        )}
                    </div>

                    {/* ── Right column: booking card ─────────────────────── */}
                    <aside className="lg:sticky lg:top-4 lg:self-start">
                        <Panel>
                            <p className="text-xs font-medium uppercase tracking-wide text-muted-foreground">Fare per adult</p>
                            <p className="mt-1 text-3xl font-bold text-primary">
                                {money(selectedFare?.total_price ?? detail.price, selectedFare?.currency ?? detail.currency)}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {selectedFare ? `${selectedFare.name} · ${titleCase(selectedFare.cabin_class)}` : 'Base fare'} · taxes included
                            </p>

                            <div className="mt-4 space-y-3">
                                <div>
                                    <label htmlFor="flight-detail-date" className={labelClass}>Travel date</label>
                                    <input
                                        id="flight-detail-date"
                                        type="date"
                                        min={isoDate(1)}
                                        value={travelDate}
                                        onChange={(e) => setTravelDate(e.target.value)}
                                        className={inputClass}
                                    />
                                    {!operatesOnSelectedDate && (
                                        <p className="mt-1.5 text-xs text-red-600">
                                            This service does not operate on that day. It flies on {operatingDays.map((d) => WEEKDAYS[d]).join(', ')}.
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label htmlFor="flight-detail-fare" className={labelClass}>Fare family</label>
                                    <select
                                        id="flight-detail-fare"
                                        value={fareId}
                                        onChange={(e) => setFareId(e.target.value)}
                                        className={inputClass}
                                    >
                                        {detail.fare_families.map((f) => (
                                            <option key={f.id} value={f.id}>
                                                {f.name} · {money(f.total_price, f.currency)}
                                            </option>
                                        ))}
                                        {detail.fare_families.length === 0 && <option value="">Base fare</option>}
                                    </select>
                                </div>
                            </div>

                            <div className="my-4 space-y-2 border-y border-border py-4 text-sm">
                                <div className="flex justify-between text-muted-foreground">
                                    <span>Base fare</span>
                                    <span>{money(selectedFare?.base_price ?? detail.price, detail.currency)}</span>
                                </div>
                                <div className="flex justify-between text-muted-foreground">
                                    <span>Taxes & fees</span>
                                    <span>{money(selectedFare?.taxes ?? detail.taxes, detail.currency)}</span>
                                </div>
                                <div className="flex justify-between font-semibold">
                                    <span>Total today</span>
                                    <span>{money(selectedFare?.total_price ?? detail.price, detail.currency)}</span>
                                </div>
                            </div>

                            <button
                                type="button"
                                onClick={book}
                                disabled={!selectedFare && detail.fare_families.length > 0}
                                className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {shared.auth?.id ? 'Continue to checkout' : 'Sign in to book'} <ArrowRight className="h-4 w-4" />
                            </button>
                            <p className="mt-2 flex items-center justify-center gap-1.5 text-[11px] text-muted-foreground">
                                <ShieldCheck className="h-3.5 w-3.5" /> Secure booking · seats held for 15 minutes
                            </p>

                            <div className="mt-4 space-y-2 border-t border-border pt-4">
                                <Link href={searchHref} className="flex items-center justify-between rounded-lg px-2 py-2 text-sm hover:bg-muted">
                                    <span className="inline-flex items-center gap-2"><Plane className="h-4 w-4" /> Compare all flights on this route</span>
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                                <Link href="/flights/calendar" className="flex items-center justify-between rounded-lg px-2 py-2 text-sm hover:bg-muted">
                                    <span className="inline-flex items-center gap-2"><CalendarDays className="h-4 w-4" /> Check the fare calendar</span>
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                                <Link href="/flights/alerts" className="flex items-center justify-between rounded-lg px-2 py-2 text-sm hover:bg-muted">
                                    <span className="inline-flex items-center gap-2"><Bell className="h-4 w-4" /> Get a price-drop alert</span>
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </Panel>

                        <Panel className="mt-4">
                            <div className="flex items-start gap-3">
                                <Sparkles className="h-5 w-5 shrink-0 text-primary" />
                                <div className="text-sm">
                                    <p className="font-semibold">Need something this schedule can't cover?</p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Charter flights, group bookings, unaccompanied minors, special assistance or a different routing — Request Your Need and the Flight Services admin will source it.
                                    </p>
                                    <Link href="/needs/request?category=flight-services" className="mt-2 inline-flex items-center gap-1 font-semibold text-primary hover:underline">
                                        Request Your Need <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </div>
                        </Panel>
                    </aside>
                </div>
            )}
        </FlightShell>
    );
}
