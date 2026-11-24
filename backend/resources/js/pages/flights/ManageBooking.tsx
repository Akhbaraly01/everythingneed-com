import { useCallback, useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import OrderView from '@/components/flights/OrderView';
import SeatMapPicker from '@/components/flights/SeatMapPicker';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    FS_API, isoDate, money, shortDate,
    type Ancillary, type FlightDetail, type FlightOffer, type FlightOrder,
    type SearchResponse, type SeatCell,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import { toast } from 'sonner';
import { Search, Plane, Luggage, Armchair, XCircle, Ticket, ArrowRight, LogIn } from 'lucide-react';

type Tab = 'change' | 'extras' | 'seats' | 'cancel';

const TABS: { code: Tab; label: string; icon: typeof Plane }[] = [
    { code: 'change', label: 'Change flight', icon: Plane },
    { code: 'extras', label: 'Add baggage & extras', icon: Luggage },
    { code: 'seats', label: 'Choose seats', icon: Armchair },
    { code: 'cancel', label: 'Cancel & refund', icon: XCircle },
];

export default function ManageBooking() {
    const shared = usePage().props as { auth?: { email?: string } | null };
    const initialPnr = typeof window !== 'undefined'
        ? new URLSearchParams(window.location.search).get('pnr') ?? ''
        : '';

    const [pnr, setPnr] = useState(initialPnr.toUpperCase());
    const [email, setEmail] = useState(shared.auth?.email ?? '');
    const [order, setOrder] = useState<FlightOrder | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [tab, setTab] = useState<Tab>('change');
    const [busy, setBusy] = useState(false);

    const [alternatives, setAlternatives] = useState<FlightOffer[]>([]);
    const [changeSegmentId, setChangeSegmentId] = useState('');
    const [changeFlightId, setChangeFlightId] = useState('');
    const [changeDate, setChangeDate] = useState(isoDate(7));
    const [detail, setDetail] = useState<FlightDetail | null>(null);
    const [extras, setExtras] = useState<Record<string, number>>({});
    const [passengerId, setPassengerId] = useState('');
    const [seatId, setSeatId] = useState('');
    const [cancelReason, setCancelReason] = useState('');

    const lookup = useCallback(async (reference: string, contact: string) => {
        if (!reference || !contact) {
            setError('Enter your booking reference and the email used at checkout.');
            return;
        }
        setLoading(true);
        setError('');
        try {
            const res = await api.post<{ data: FlightOrder }>(`${FS_API}/manage/lookup`, {
                pnr: reference,
                email: contact,
            });
            const next = res.data;
            setOrder(next);
            setChangeSegmentId(next.segments[0]?.id ?? '');
            setPassengerId(next.passengers[0]?.id ?? '');
            setChangeDate(next.segments[0]?.travel_date ?? isoDate(7));
        } catch (e: unknown) {
            setOrder(null);
            setError(errorMessage(e, 'No booking matches those details'));
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        if (initialPnr && shared.auth?.email) {
            void lookup(initialPnr, shared.auth.email);
        }
    }, [initialPnr, shared.auth?.email, lookup]);

    // Supporting data for the action tabs
    useEffect(() => {
        if (!order) return;
        const segment = order.segments.find((s) => s.id === changeSegmentId) ?? order.segments[0];
        if (!segment) return;

        const params = new URLSearchParams({
            origin: segment.origin,
            destination: segment.destination,
            depart_date: changeDate,
            adults: String(order.passenger_count),
            sort: 'cheapest',
        });
        api.get<{ data: SearchResponse }>(`${FS_API}/search?${params}`)
            .then((res) => setAlternatives(res.data?.legs?.[0]?.flights ?? []))
            .catch(() => setAlternatives([]));

        api.get<{ data: FlightDetail }>(`${FS_API}/flights/${encodeURIComponent(segment.flight_id)}`)
            .then((res) => setDetail(res.data ?? null))
            .catch(() => setDetail(null));
    }, [order, changeSegmentId, changeDate]);

    const refresh = async (url: string, body: unknown, message: string) => {
        setBusy(true);
        setError('');
        try {
            const res = await api.post<{ data: FlightOrder }>(url, body);
            setOrder(res.data ?? null);
            toast.success(message);
            return true;
        } catch (e: unknown) {
            setError(errorMessage(e, 'The change could not be applied'));
            return false;
        } finally {
            setBusy(false);
        }
    };

    const signedIn = Boolean(shared.auth?.email);

    return (
        <FlightShell
            title="Manage booking"
            description="Look up any PNR to see your itinerary, change a flight, add baggage or seats, and request a refund."
            active="/flights/manage"
        >
            <Panel className="mb-5">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        void lookup(pnr.trim().toUpperCase(), email.trim());
                    }}
                    className="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                >
                    <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Manage booking</h1>
                        <label htmlFor="mb-pnr" className={labelClass}>Booking reference (PNR)</label>
                        <input
                            id="mb-pnr"
                            className={cn(inputClass, 'font-mono uppercase tracking-widest')}
                            placeholder="e.g. K7M2QP"
                            value={pnr}
                            maxLength={8}
                            onChange={(e) => setPnr(e.target.value.toUpperCase())}
                        />
                    </div>
                    <div>
                        <label htmlFor="mb-email" className={labelClass}>Email used at booking</label>
                        <input
                            id="mb-email"
                            type="email"
                            className={inputClass}
                            placeholder="you@example.com"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={loading}
                        className="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                    >
                        <Search className="h-4 w-4" /> {loading ? 'Looking up…' : 'Find booking'}
                    </button>
                </form>
                {!signedIn && (
                    <p className="mt-3 flex items-center gap-1.5 text-xs text-muted-foreground">
                        <LogIn className="h-3.5 w-3.5" />
                        Lookup works for guests. To change a booking,{' '}
                        <Link href="/login" className="font-medium text-primary underline">sign in</Link> first.
                    </p>
                )}
            </Panel>

            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Finding your booking…" />}

            {!loading && !order && !error && (
                <Empty
                    icon={<Ticket className="h-10 w-10" />}
                    title="Find your booking"
                    hint="Enter the 6-character reference from your confirmation email. Guests can look up without an account."
                />
            )}

            {!loading && order && (
                <div className="space-y-5">
                    <OrderView
                        order={order}
                        actions={
                            <>
                                <Link href={`/flights/check-in?pnr=${order.pnr}`} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary">
                                    <Armchair className="h-3.5 w-3.5" /> Check in
                                </Link>
                                {order.boarding_pass_available && (
                                    <Link href={`/flights/boarding-pass/${order.pnr}`} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary">
                                        <Ticket className="h-3.5 w-3.5" /> Boarding pass
                                    </Link>
                                )}
                                <Badge tone="neutral" className="ml-auto">{order.contact_email}</Badge>
                            </>
                        }
                    />

                    <div className="flex gap-2 overflow-x-auto pb-1">
                        {TABS.map((t) => (
                            <button
                                key={t.code}
                                type="button"
                                onClick={() => setTab(t.code)}
                                className={cn(
                                    'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-medium sm:text-sm',
                                    tab === t.code ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-card text-muted-foreground hover:text-primary',
                                )}
                            >
                                <t.icon className="h-3.5 w-3.5" /> {t.label}
                            </button>
                        ))}
                    </div>

                    {!signedIn && tab !== 'cancel' && (
                        <Notice tone="info">Sign in to apply changes to this booking. You can still review every option below.</Notice>
                    )}

                    {/* Change flight */}
                    {tab === 'change' && (
                        <Panel>
                            <PanelTitle title="Change a flight" hint="Only fares marked changeable can be moved. The route must stay the same." />
                            <div className="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label htmlFor="mb-segment" className={labelClass}>Segment</label>
                                    <select
                                        id="mb-segment"
                                        className={inputClass}
                                        value={changeSegmentId}
                                        onChange={(e) => setChangeSegmentId(e.target.value)}
                                    >
                                        {order.segments.map((s) => (
                                            <option key={s.id} value={s.id}>{s.origin} → {s.destination} · {s.flight_number}</option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label htmlFor="mb-date" className={labelClass}>New travel date</label>
                                    <input
                                        id="mb-date"
                                        type="date"
                                        min={isoDate()}
                                        className={inputClass}
                                        value={changeDate}
                                        onChange={(e) => setChangeDate(e.target.value)}
                                    />
                                </div>
                                <div>
                                    <label htmlFor="mb-flight" className={labelClass}>Replacement flight</label>
                                    <select
                                        id="mb-flight"
                                        className={inputClass}
                                        value={changeFlightId}
                                        onChange={(e) => setChangeFlightId(e.target.value)}
                                    >
                                        <option value="">Choose a flight…</option>
                                        {alternatives.map((f) => (
                                            <option key={f.id} value={f.id}>
                                                {f.flight_number} · {f.departure_time} · {money(f.total_price, f.currency)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            {alternatives.length === 0 && (
                                <p className="mt-3 text-sm text-muted-foreground">
                                    No replacement schedules on {shortDate(changeDate)}. Try another date.
                                </p>
                            )}
                            <button
                                type="button"
                                disabled={!signedIn || busy || !changeFlightId}
                                onClick={() => void refresh(
                                    `${FS_API}/orders/${order.pnr}/change`,
                                    { segment_id: changeSegmentId, new_flight_id: changeFlightId, new_date: changeDate },
                                    'Flight changed',
                                )}
                                className="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                            >
                                Apply change <ArrowRight className="h-4 w-4" />
                            </button>
                        </Panel>
                    )}

                    {/* Extras */}
                    {tab === 'extras' && (
                        <Panel>
                            <PanelTitle title="Add baggage & extras" hint="Extras are charged immediately against the booking." />
                            {!detail || detail.ancillaries.length === 0 ? (
                                <p className="text-sm text-muted-foreground">No extras published for this itinerary.</p>
                            ) : (
                                <>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {detail.ancillaries.map((a: Ancillary) => (
                                            <div key={a.id} className="flex items-start justify-between gap-3 rounded-lg border border-border bg-background/60 p-3">
                                                <div className="min-w-0">
                                                    <p className="text-sm font-semibold">{a.name}</p>
                                                    <p className="text-xs text-muted-foreground">{a.description}</p>
                                                    <p className="mt-1 text-sm font-bold text-primary">{money(a.price, a.currency)}</p>
                                                </div>
                                                <div className="flex shrink-0 items-center gap-2">
                                                    <button type="button" onClick={() => setExtras((x) => ({ ...x, [a.id]: Math.max(0, (x[a.id] ?? 0) - 1) }))} className="h-7 w-7 rounded-full border border-border">−</button>
                                                    <span className="w-5 text-center text-sm">{extras[a.id] ?? 0}</span>
                                                    <button type="button" onClick={() => setExtras((x) => ({ ...x, [a.id]: Math.min(a.max_quantity, (x[a.id] ?? 0) + 1) }))} className="h-7 w-7 rounded-full border border-border">+</button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                    <button
                                        type="button"
                                        disabled={!signedIn || busy || Object.values(extras).every((q) => q === 0)}
                                        onClick={async () => {
                                            const items = Object.entries(extras)
                                                .filter(([, q]) => q > 0)
                                                .map(([ancillary_id, quantity]) => ({ ancillary_id, quantity, passenger_id: passengerId || undefined }));
                                            const ok = await refresh(`${FS_API}/orders/${order.pnr}/ancillaries`, { items }, 'Extras added');
                                            if (ok) setExtras({});
                                        }}
                                        className="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                                    >
                                        Add to booking <ArrowRight className="h-4 w-4" />
                                    </button>
                                </>
                            )}
                        </Panel>
                    )}

                    {/* Seats */}
                    {tab === 'seats' && (
                        <Panel>
                            <PanelTitle title="Choose seats after booking" hint="Pick a passenger, then tap an available seat on the map." />
                            <div className="mb-4 flex flex-wrap gap-2">
                                {order.passengers.map((p) => (
                                    <button
                                        key={p.id}
                                        type="button"
                                        onClick={() => setPassengerId(p.id)}
                                        className={cn(
                                            'rounded-full border px-3 py-1.5 text-xs',
                                            passengerId === p.id ? 'border-primary bg-primary/10 font-semibold text-primary' : 'border-border text-muted-foreground',
                                        )}
                                    >
                                        {p.full_name ?? `${p.first_name} ${p.last_name}`} {p.seat_number ? `· ${p.seat_number}` : ''}
                                    </button>
                                ))}
                            </div>
                            <SeatMapPicker
                                seatMap={detail?.seat_map ?? null}
                                cabinClass={order.cabin_class}
                                selectedSeatId={seatId}
                                onSelect={(seat: SeatCell) => setSeatId(seat.id)}
                                passengerLabel={order.passengers.find((p) => p.id === passengerId)?.full_name ?? 'Passenger'}
                            />
                            <button
                                type="button"
                                disabled={!signedIn || busy || !seatId || !passengerId}
                                onClick={async () => {
                                    const ok = await refresh(
                                        `${FS_API}/orders/${order.pnr}/seats`,
                                        { selections: [{ passenger_id: passengerId, seat_id: seatId }] },
                                        'Seat assigned',
                                    );
                                    if (ok) setSeatId('');
                                }}
                                className="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                            >
                                Confirm seat <ArrowRight className="h-4 w-4" />
                            </button>
                        </Panel>
                    )}

                    {/* Cancel */}
                    {tab === 'cancel' && (
                        <Panel>
                            <PanelTitle
                                title="Cancel booking & request a refund"
                                hint="Seats are released back into inventory and a refund is calculated from your fare conditions."
                            />
                            {!order.can_cancel ? (
                                <Notice tone="info">This booking can no longer be cancelled in its current state ({order.status}).</Notice>
                            ) : (
                                <>
                                    <label htmlFor="mb-reason" className={labelClass}>Reason (optional)</label>
                                    <input
                                        id="mb-reason"
                                        className={inputClass}
                                        value={cancelReason}
                                        onChange={(e) => setCancelReason(e.target.value)}
                                        placeholder="Plans changed"
                                    />
                                    <button
                                        type="button"
                                        disabled={!signedIn || busy}
                                        onClick={() => void refresh(
                                            `${FS_API}/orders/${order.pnr}/cancel`,
                                            { reason: cancelReason || undefined },
                                            'Booking cancelled — refund requested',
                                        )}
                                        className="mt-4 inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50"
                                    >
                                        <XCircle className="h-4 w-4" /> Cancel this booking
                                    </button>
                                </>
                            )}
                        </Panel>
                    )}
                </div>
            )}
        </FlightShell>
    );
}
