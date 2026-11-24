import { useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import OrderView from '@/components/flights/OrderView';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, Stat, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import { FS_API, type FlightOrder } from '@/lib/flight-services';
import { toast } from 'sonner';
import { CircleCheck, Search, Ticket, Clock3, Plane, ArrowRight } from 'lucide-react';

export default function FlightCheckIn() {
    const shared = usePage().props as { auth?: { email?: string } | null };
    const initialPnr = typeof window !== 'undefined'
        ? new URLSearchParams(window.location.search).get('pnr') ?? ''
        : '';

    const [pnr, setPnr] = useState(initialPnr.toUpperCase());
    const [email, setEmail] = useState(shared.auth?.email ?? '');
    const [order, setOrder] = useState<FlightOrder | null>(null);
    const [loading, setLoading] = useState(false);
    const [checking, setChecking] = useState(false);
    const [error, setError] = useState('');
    const [selected, setSelected] = useState<string[]>([]);

    const find = async (reference: string, contact: string) => {
        if (!reference) {
            setError('Enter your booking reference.');
            return;
        }
        setLoading(true);
        setError('');
        try {
            const res = shared.auth?.email
                ? await api.get<{ data: FlightOrder }>(`${FS_API}/orders/${encodeURIComponent(reference)}`)
                : await api.post<{ data: FlightOrder }>(`${FS_API}/manage/lookup`, { pnr: reference, email: contact });
            const next = res.data;
            setOrder(next);
            setSelected(next.passengers.filter((p) => !p.checked_in).map((p) => p.id));
        } catch (e: unknown) {
            setOrder(null);
            setError(errorMessage(e, 'We could not find that booking'));
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (initialPnr && shared.auth?.email) void find(initialPnr, shared.auth.email);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [initialPnr, shared.auth?.email]);

    const checkIn = async () => {
        if (!order) return;
        setChecking(true);
        setError('');
        try {
            const res = await api.post<{ data: FlightOrder }>(
                `${FS_API}/orders/${order.pnr}/check-in`,
                { passenger_ids: selected },
            );
            setOrder(res.data ?? null);
            toast.success('Checked in — your boarding passes are ready');
        } catch (e: unknown) {
            setError(errorMessage(e, 'Online check-in is not available yet'));
        } finally {
            setChecking(false);
        }
    };

    const remaining = order?.passengers.filter((p) => !p.checked_in) ?? [];

    return (
        <FlightShell
            title="Online check-in"
            description="Opens 24 hours before departure and closes at departure. Choose your passengers, check in and collect a mobile boarding pass."
            active="/flights/check-in"
        >
            <Panel className="mb-5">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        void find(pnr.trim().toUpperCase(), email.trim());
                    }}
                    className="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                >
                    <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Online check-in</h1>
                        <label htmlFor="ci-pnr" className={labelClass}>Booking reference (PNR)</label>
                        <input
                            id="ci-pnr"
                            className={`${inputClass} font-mono uppercase tracking-widest`}
                            placeholder="e.g. K7M2QP"
                            value={pnr}
                            maxLength={8}
                            onChange={(e) => setPnr(e.target.value.toUpperCase())}
                        />
                    </div>
                    <div>
                        <label htmlFor="ci-email" className={labelClass}>Email (guests only)</label>
                        <input
                            id="ci-email"
                            type="email"
                            className={inputClass}
                            value={email}
                            disabled={Boolean(shared.auth?.email)}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder="you@example.com"
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={loading}
                        className="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                    >
                        <Search className="h-4 w-4" /> {loading ? 'Finding…' : 'Find booking'}
                    </button>
                </form>
                <div className="mt-3 flex flex-wrap gap-3 text-xs text-muted-foreground">
                    <Link href="/flights/my-trips" className="inline-flex items-center gap-1 text-primary hover:underline">
                        <Plane className="h-3.5 w-3.5" /> My trips
                    </Link>
                    <Link href="/flights/manage" className="inline-flex items-center gap-1 text-primary hover:underline">
                        <Ticket className="h-3.5 w-3.5" /> Manage booking
                    </Link>
                </div>
            </Panel>

            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Loading your booking…" />}

            {!loading && !order && !error && (
                <div className="grid gap-4 sm:grid-cols-3">
                    <Stat label="Check-in opens" value="24h" hint="Before scheduled departure" />
                    <Stat label="Check-in closes" value="60m" hint="Before scheduled departure" />
                    <Stat label="Boarding" value="40m" hint="Before scheduled departure" />
                    <div className="sm:col-span-3">
                        <Empty
                            icon={<CircleCheck className="h-10 w-10" />}
                            title="Enter your PNR to begin"
                            hint="Your booking reference is in the confirmation email. Signed-in travellers can also start from My trips."
                        />
                    </div>
                </div>
            )}

            {!loading && order && (
                <div className="space-y-5">
                    <div className="grid gap-3 sm:grid-cols-3">
                        <Stat label="PNR" value={order.pnr} />
                        <Stat label="Status" value={<Badge tone={order.status === 'checked_in' ? 'good' : 'warn'}>{order.status}</Badge>} />
                        <Stat
                            label="Check-in window"
                            value={order.check_in_opens_at ? new Date(order.check_in_opens_at).toLocaleDateString() : '—'}
                            hint={order.check_in_opens_at ? new Date(order.check_in_opens_at).toLocaleTimeString() : undefined}
                        />
                    </div>

                    <Panel>
                        <PanelTitle
                            title="Who is checking in?"
                            hint="Uncheck anyone who is not ready to travel."
                            action={
                                <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                    <Clock3 className="h-3.5 w-3.5" /> {remaining.length} remaining
                                </span>
                            }
                        />
                        <div className="space-y-2">
                            {order.passengers.map((p) => (
                                <label
                                    key={p.id}
                                    className={`flex items-center justify-between gap-3 rounded-lg border p-3 ${p.checked_in ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/20' : 'border-border bg-background/60'}`}
                                >
                                    <span className="flex items-center gap-3">
                                        <input
                                            type="checkbox"
                                            className="h-4 w-4 accent-primary"
                                            disabled={Boolean(p.checked_in)}
                                            checked={p.checked_in || selected.includes(p.id)}
                                            onChange={(e) =>
                                                setSelected((list) =>
                                                    e.target.checked ? [...list, p.id] : list.filter((id) => id !== p.id),
                                                )
                                            }
                                        />
                                        <span>
                                            <span className="block text-sm font-medium">{p.full_name ?? `${p.first_name} ${p.last_name}`}</span>
                                            <span className="block text-xs text-muted-foreground">
                                                {p.ticket_number ?? 'Ticket pending'} · Seat {p.seat_number ?? 'auto'}
                                            </span>
                                        </span>
                                    </span>
                                    {p.checked_in && <Badge tone="good">Checked in</Badge>}
                                </label>
                            ))}
                        </div>

                        <div className="mt-4 flex flex-wrap gap-2">
                            <button
                                type="button"
                                disabled={!shared.auth?.email || checking || selected.length === 0 || !order.can_check_in}
                                onClick={checkIn}
                                className="inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                            >
                                <CircleCheck className="h-4 w-4" /> {checking ? 'Checking in…' : 'Check in now'}
                            </button>
                            {order.boarding_pass_available && (
                                <Link
                                    href={`/flights/boarding-pass/${order.pnr}`}
                                    className="inline-flex items-center gap-2 rounded-lg border border-border px-4 py-2.5 text-sm font-medium hover:text-primary"
                                >
                                    View boarding passes <ArrowRight className="h-4 w-4" />
                                </Link>
                            )}
                        </div>
                        {!shared.auth?.email && (
                            <p className="mt-3 text-xs text-muted-foreground">
                                Check-in requires an account. <Link href="/login" className="text-primary underline">Sign in</Link> to continue.
                            </p>
                        )}
                        {!order.can_check_in && order.status !== 'checked_in' && (
                            <p className="mt-3 text-xs text-muted-foreground">
                                Only ticketed bookings inside the check-in window can be checked in. Current status: {order.status}.
                            </p>
                        )}
                    </Panel>

                    <OrderView order={order} />
                </div>
            )}
        </FlightShell>
    );
}
