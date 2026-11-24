import { useCallback, useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import OrderView from '@/components/flights/OrderView';
import { Badge, Busy, Empty, Notice, Panel, inputClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import { FS_API, type FlightOrder } from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import { toast } from 'sonner';
import { Luggage, Plane, RefreshCw, XCircle, Ticket, Armchair, ChevronLeft, ChevronRight } from 'lucide-react';

const STATUSES = [
    { code: '', label: 'All trips' },
    { code: 'pending', label: 'Pending' },
    { code: 'ticketed', label: 'Ticketed' },
    { code: 'checked_in', label: 'Checked in' },
    { code: 'completed', label: 'Completed' },
    { code: 'cancelled', label: 'Cancelled' },
    { code: 'refunded', label: 'Refunded' },
];

interface Meta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export default function MyTrips() {
    const [orders, setOrders] = useState<FlightOrder[]>([]);
    const [meta, setMeta] = useState<Meta | null>(null);
    const [status, setStatus] = useState('');
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [busyPnr, setBusyPnr] = useState('');
    const [cancelPnr, setCancelPnr] = useState('');
    const [cancelReason, setCancelReason] = useState('');

    const load = useCallback(() => {
        setLoading(true);
        setError('');
        const params = new URLSearchParams({ page: String(page), per_page: '12' });
        if (status) params.set('status', status);
        api.get<{ data: FlightOrder[]; meta: Meta }>(`${FS_API}/orders?${params}`)
            .then((res) => {
                setOrders(res.data ?? []);
                setMeta(res.meta ?? null);
            })
            .catch((e: unknown) => setError(errorMessage(e, 'Could not load your trips')))
            .finally(() => setLoading(false));
    }, [page, status]);

    useEffect(() => {
        load();
    }, [load]);

    const act = async (pnr: string, url: string, body: unknown, success: string) => {
        setBusyPnr(pnr);
        try {
            await api.post(url, body);
            toast.success(success);
            load();
        } catch (e: unknown) {
            toast.error(errorMessage(e, 'Action failed'));
        } finally {
            setBusyPnr('');
        }
    };

    const cancel = async () => {
        if (!cancelPnr) return;
        await act(cancelPnr, `${FS_API}/orders/${cancelPnr}/cancel`, { reason: cancelReason || undefined }, 'Booking cancelled and refund requested');
        setCancelPnr('');
        setCancelReason('');
    };

    return (
        <FlightShell
            title="My trips"
            description="Every PNR in one place — pay a held fare, check in, download a boarding pass, or cancel and request a refund."
            active="/flights/my-trips"
            heroAside={meta && (
                <div className="rounded-xl bg-white/15 px-4 py-3 text-sm backdrop-blur">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">My trips</h1>
                    <span className="font-semibold">{meta.total}</span> booking{meta.total === 1 ? '' : 's'}
                </div>
            )}
        >
            <div className="mb-5 flex flex-wrap gap-2">
                {STATUSES.map((s) => (
                    <button
                        key={s.code}
                        type="button"
                        onClick={() => {
                            setStatus(s.code);
                            setPage(1);
                        }}
                        className={cn(
                            'rounded-full border px-3.5 py-2 text-xs font-medium transition sm:text-sm',
                            status === s.code
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-card text-muted-foreground hover:text-primary',
                        )}
                    >
                        {s.label}
                    </button>
                ))}
                <button
                    type="button"
                    onClick={load}
                    aria-label="Refresh trips"
                    className="ml-auto inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3.5 py-2 text-xs font-medium hover:text-primary"
                >
                    <RefreshCw className="h-3.5 w-3.5" /> Refresh
                </button>
            </div>

            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Loading your bookings…" />}

            {!loading && orders.length === 0 && (
                <Empty
                    icon={<Luggage className="h-10 w-10" />}
                    title="No bookings here yet"
                    hint={status ? `You have no ${status.replace('_', ' ')} bookings. Try another filter or start a new search.` : 'Search flights, pick a fare and your PNR will appear here.'}
                    action={
                        <Link href="/flights" className="rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">
                            Search flights
                        </Link>
                    }
                />
            )}

            {!loading && orders.length > 0 && (
                <div className="space-y-6">
                    {orders.map((order) => (
                        <div key={order.id}>
                            <OrderView
                                order={order}
                                actions={
                                    <>
                                        <Link
                                            href={`/flights/manage?pnr=${order.pnr}`}
                                            className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary"
                                        >
                                            <Plane className="h-3.5 w-3.5" /> Manage booking
                                        </Link>
                                        {order.status === 'pending' && (
                                            <button
                                                type="button"
                                                disabled={busyPnr === order.pnr}
                                                onClick={() => act(order.pnr, `${FS_API}/orders/${order.pnr}/confirm`, { payment_method: 'card' }, 'Payment successful — tickets issued')}
                                                className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-primary-foreground disabled:opacity-50"
                                            >
                                                <Ticket className="h-3.5 w-3.5" /> Complete payment
                                            </button>
                                        )}
                                        {order.can_check_in && (
                                            <button
                                                type="button"
                                                disabled={busyPnr === order.pnr}
                                                onClick={() => act(order.pnr, `${FS_API}/orders/${order.pnr}/check-in`, {}, 'Checked in — boarding passes are ready')}
                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary disabled:opacity-50"
                                            >
                                                <Armchair className="h-3.5 w-3.5" /> Check in
                                            </button>
                                        )}
                                        {order.boarding_pass_available && (
                                            <Link
                                                href={`/flights/boarding-pass/${order.pnr}`}
                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium hover:text-primary"
                                            >
                                                <Ticket className="h-3.5 w-3.5" /> Boarding pass
                                            </Link>
                                        )}
                                        {order.can_cancel && (
                                            <button
                                                type="button"
                                                onClick={() => setCancelPnr(order.pnr)}
                                                className="inline-flex items-center gap-1.5 rounded-lg border border-red-300 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30"
                                            >
                                                <XCircle className="h-3.5 w-3.5" /> Cancel booking
                                            </button>
                                        )}
                                        <Badge tone="neutral" className="ml-auto">PNR {order.pnr}</Badge>
                                    </>
                                }
                            />
                        </div>
                    ))}

                    {meta && meta.last_page > 1 && (
                        <div className="flex items-center justify-center gap-3">
                            <button
                                type="button"
                                disabled={page <= 1}
                                onClick={() => setPage((p) => p - 1)}
                                className="inline-flex items-center gap-1 rounded-lg border border-border px-3 py-2 text-sm disabled:opacity-40"
                            >
                                <ChevronLeft className="h-4 w-4" /> Previous
                            </button>
                            <span className="text-sm text-muted-foreground">Page {meta.current_page} of {meta.last_page}</span>
                            <button
                                type="button"
                                disabled={page >= meta.last_page}
                                onClick={() => setPage((p) => p + 1)}
                                className="inline-flex items-center gap-1 rounded-lg border border-border px-3 py-2 text-sm disabled:opacity-40"
                            >
                                Next <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>
                    )}
                </div>
            )}

            {cancelPnr && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
                    <Panel className="w-full max-w-md">
                        <h2 className="text-lg font-semibold">Cancel booking {cancelPnr}?</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Inventory is released immediately and a refund request is calculated from your fare rules.
                        </p>
                        <label htmlFor="cancel-reason" className="mt-4 mb-1.5 block text-xs font-medium text-muted-foreground">Reason (optional)</label>
                        <input
                            id="cancel-reason"
                            className={inputClass}
                            value={cancelReason}
                            onChange={(e) => setCancelReason(e.target.value)}
                            placeholder="Plans changed"
                        />
                        <div className="mt-5 flex justify-end gap-2">
                            <button type="button" onClick={() => setCancelPnr('')} className="rounded-lg border border-border px-4 py-2 text-sm">Keep booking</button>
                            <button
                                type="button"
                                disabled={busyPnr === cancelPnr}
                                onClick={cancel}
                                className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                            >
                                Confirm cancellation
                            </button>
                        </div>
                    </Panel>
                </div>
            )}
        </FlightShell>
    );
}
