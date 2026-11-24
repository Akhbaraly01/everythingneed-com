import { useCallback, useEffect, useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Head } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { Button } from '@/components/shared/Button';
import { toast } from 'sonner';
import { MapPin, CheckCircle, History, Star, XCircle, Truck } from 'lucide-react';

interface TransportEvent {
    id: string;
    action: string;
    from_status: string | null;
    to_status: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
}

interface Quote {
    id: string;
    price: number | string;
    currency: string;
    note: string | null;
    status: string;
    created_at: string;
    driver: { id: string; full_name: string; rating: number | null; vehicle_type: string | null } | null;
}

interface TransportBooking {
    id: string;
    service_type: string | null;
    service_name: string | null;
    status: string;
    payment_status: string;
    pickup_address: string;
    dropoff_address: string;
    scheduled_date: string | null;
    cargo_weight_kg: number | null;
    quantity: number | null;
    notes: string | null;
    vehicle_type: string | null;
    distance_km: number | null;
    duration_minutes: number | null;
    fare: number | null;
    quoted_price: number | null;
    currency: string | null;
    driver: { id: string; full_name: string; phone: string; rating: number | null; vehicle_type: string | null } | null;
    vehicle: { id: string; make: string; model: string; license_plate: string } | null;
    events: TransportEvent[];
    quotes: Quote[];
    created_at: string;
    cancelled_at: string | null;
    cancelled_by: string | null;
}

interface LegacyRide {
    id: string;
    pickup_address: string;
    dropoff_address: string;
    status: string;
    fare: number | string | null;
    description?: string | null;
    vehicle_type?: string | null;
    driver: { full_name: string; phone: string } | null;
    distance_km: number | null;
    duration_minutes: number | null;
}

const STATUS_STEPS = ['requested', 'quoted', 'accepted', 'in_progress', 'completed'];

const STATUS_STYLES: Record<string, string> = {
    requested: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    quoted: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    accepted: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-200',
    in_progress: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    cancelled: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-200',
};

const EVENT_LABELS: Record<string, string> = {
    requested: 'Booking placed',
    quoted: 'Provider sent a quote',
    quote_updated: 'Provider revised the quote',
    quote_accepted: 'Quote accepted',
    quote_declined: 'Quote declined',
    quotes_cleared: 'All quotes declined - booking reopened',
    started: 'Provider started the job',
    completed: 'Booking completed',
    cancelled: 'Booking cancelled',
};

export default function RideTracking({ ride_id }: { ride_id?: string }) {
    const [booking, setBooking] = useState<TransportBooking | null>(null);
    const [legacy, setLegacy] = useState<LegacyRide | null>(null);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState<string | null>(null);

    const load = useCallback(() => {
        if (!ride_id) {
            setLoading(false);
            return;
        }

        setLoading(true);

        api
            .get<{ data: TransportBooking }>(`/api/transport/bookings/${ride_id}`)
            .then((res) => {
                setBooking(res.data);
                setLegacy(null);
            })
            .catch(() =>
                // Older on-demand rides are served by the legacy endpoint.
                api
                    .get<{ data: LegacyRide }>(`/api/rides/${ride_id}`)
                    .then((res) => {
                        setLegacy(res.data);
                        setBooking(null);
                    })
                    .catch(() => {
                        setBooking(null);
                        setLegacy(null);
                    }),
            )
            .finally(() => setLoading(false));
    }, [ride_id]);

    useEffect(load, [load]);

    const acceptQuote = async (quoteId: string) => {
        if (!booking) return;
        setBusy(quoteId);
        try {
            await api.post(`/api/transport/bookings/${booking.id}/quote/accept`, { quote_id: quoteId });
            toast.success('Quote accepted');
            load();
        } catch (err) {
            toast.error(errorMessage(err, 'Could not accept the quote'));
        } finally {
            setBusy(null);
        }
    };

    const declineQuote = async (quoteId: string) => {
        if (!booking) return;
        setBusy(quoteId);
        try {
            await api.post(`/api/transport/bookings/${booking.id}/quote/decline`, { quote_id: quoteId });
            toast.success('Quote declined');
            load();
        } catch (err) {
            toast.error(errorMessage(err, 'Could not decline the quote'));
        } finally {
            setBusy(null);
        }
    };

    const cancelBooking = async () => {
        if (!booking) return;
        setBusy('cancel');
        try {
            await api.post(`/api/transport/bookings/${booking.id}/cancel`);
            toast.success('Booking cancelled');
            load();
        } catch (err) {
            toast.error(errorMessage(err, 'Could not cancel the booking'));
        } finally {
            setBusy(null);
        }
    };

    if (loading) {
        return (
            <AppLayout title="Booking tracking">
                <p className="p-12 text-center text-gray-500">Loading...</p>
            </AppLayout>
        );
    }

    if (!booking && !legacy) {
        return (
            <AppLayout title="Booking tracking">
                <p className="p-12 text-center text-red-500">Booking not found</p>
            </AppLayout>
        );
    }

    if (legacy) {
        return (
            <AppLayout title="Ride tracking">
                <Head title="Ride tracking" />
                <div className="mx-auto max-w-2xl space-y-6 px-4 py-8">
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <h2 className="font-semibold text-gray-900 dark:text-white">On-demand ride</h2>
                        <div className="mt-3 space-y-3">
                            <div className="flex items-center gap-3">
                                <MapPin className="h-5 w-5 shrink-0 text-green-500" />
                                <span>{legacy.pickup_address}</span>
                            </div>
                            <div className="flex items-center gap-3">
                                <MapPin className="h-5 w-5 shrink-0 text-red-500" />
                                <span>{legacy.dropoff_address}</span>
                            </div>
                            {legacy.description && (
                                <p className="border-t pt-3 text-sm text-gray-500 dark:border-gray-700">
                                    {legacy.description}
                                </p>
                            )}
                            {legacy.driver && (
                                <div className="border-t pt-3 dark:border-gray-700">
                                    <p className="font-medium text-gray-900 dark:text-white">{legacy.driver.full_name}</p>
                                    <p className="text-sm text-gray-500">{legacy.driver.phone}</p>
                                </div>
                            )}
                            <div className="flex justify-between border-t pt-3 dark:border-gray-700">
                                <span className="text-gray-500">
                                    {legacy.distance_km != null && legacy.duration_minutes != null
                                        ? `${legacy.distance_km}km • ${legacy.duration_minutes}min`
                                        : 'Fare confirmed on completion'}
                                </span>
                                <span className="font-bold text-gray-900 dark:text-white">
                                    {legacy.fare != null ? `$${legacy.fare}` : ''}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </AppLayout>
        );
    }

    const booking_ = booking as TransportBooking;
    const currentStep = STATUS_STEPS.indexOf(booking_.status);
    const openQuotes = booking_.quotes.filter((q) => q.status === 'pending');
    const canCancel = ['requested', 'quoted', 'accepted'].includes(booking_.status);

    return (
        <AppLayout title="Booking tracking">
            <Head title="Booking tracking" />
            <div className="mx-auto max-w-2xl space-y-6 px-4 py-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-gray-900 dark:text-white">
                            {booking_.service_name ?? booking_.service_type ?? 'Transport booking'}
                        </h1>
                        <p className="mt-1 text-xs text-gray-500">
                            Placed {new Date(booking_.created_at).toLocaleString()}
                        </p>
                    </div>
                    <span
                        data-testid="booking-status"
                        className={`rounded-full px-3 py-1 text-xs font-medium ${STATUS_STYLES[booking_.status] ?? 'bg-gray-100 text-gray-700'}`}
                    >
                        {booking_.status.replace('_', ' ')}
                    </span>
                </div>

                {/* The lifecycle */}
                {booking_.status !== 'cancelled' && (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <div className="flex items-center justify-between">
                            {STATUS_STEPS.map((step, i) => (
                                <div key={step} className="flex items-center">
                                    <div
                                        className={`flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold ${i <= currentStep ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-500 dark:bg-gray-700'}`}
                                    >
                                        {i <= currentStep ? <CheckCircle className="h-4 w-4" /> : i + 1}
                                    </div>
                                    {i < STATUS_STEPS.length - 1 && (
                                        <div
                                            className={`h-1 w-10 ${i < currentStep ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700'}`}
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                        <div className="mt-2 flex justify-between text-[11px] text-gray-500">
                            {STATUS_STEPS.map((s) => (
                                <span key={s} className="capitalize">
                                    {s.replace('_', ' ')}
                                </span>
                            ))}
                        </div>
                    </div>
                )}

                {/* The booking details */}
                <div className="space-y-3 rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <div className="flex items-center gap-3">
                        <MapPin className="h-5 w-5 shrink-0 text-green-500" />
                        <span>{booking_.pickup_address}</span>
                    </div>
                    <div className="flex items-center gap-3">
                        <MapPin className="h-5 w-5 shrink-0 text-red-500" />
                        <span>{booking_.dropoff_address}</span>
                    </div>

                    {booking_.vehicle_type && (
                        <p className="flex items-center gap-2 text-sm text-gray-500">
                            <Truck className="h-4 w-4" /> {booking_.vehicle_type}
                        </p>
                    )}

                    {booking_.cargo_weight_kg != null && (
                        <p className="text-sm text-gray-500">
                            {booking_.cargo_weight_kg} kg · {booking_.quantity ?? 1} item(s)
                        </p>
                    )}

                    {booking_.scheduled_date && (
                        <p className="text-sm text-gray-500">Preferred date: {booking_.scheduled_date}</p>
                    )}

                    {booking_.notes && (
                        <p className="border-t pt-3 text-sm text-gray-500 dark:border-gray-700">{booking_.notes}</p>
                    )}

                    {booking_.driver && (
                        <div className="border-t pt-3 dark:border-gray-700">
                            <p className="font-medium text-gray-900 dark:text-white">{booking_.driver.full_name}</p>
                            <p className="text-sm text-gray-500">
                                {booking_.driver.phone}
                                {booking_.driver.rating != null && (
                                    <span className="ml-2 inline-flex items-center gap-1">
                                        <Star className="h-3 w-3 fill-yellow-400 text-yellow-400" />
                                        {booking_.driver.rating}
                                    </span>
                                )}
                            </p>
                            {booking_.vehicle && (
                                <p className="text-xs text-gray-500">
                                    {booking_.vehicle.make} {booking_.vehicle.model} ({booking_.vehicle.license_plate})
                                </p>
                            )}
                        </div>
                    )}

                    <div className="flex justify-between border-t pt-3 dark:border-gray-700">
                        <span className="text-gray-500">
                            {booking_.distance_km != null && booking_.duration_minutes != null
                                ? `${booking_.distance_km}km • ${booking_.duration_minutes}min`
                                : 'The provider confirms the final details on completion'}
                        </span>
                        <span className="font-bold text-gray-900 dark:text-white">
                            {booking_.quoted_price != null
                                ? formatCurrency(Number(booking_.quoted_price), booking_.currency ?? 'USD')
                                : booking_.fare != null
                                  ? formatCurrency(Number(booking_.fare), booking_.currency ?? 'USD')
                                  : '—'}
                        </span>
                    </div>

                    {canCancel && (
                        <div className="flex justify-end border-t pt-3 dark:border-gray-700">
                            <Button
                                variant="danger"
                                size="sm"
                                loading={busy === 'cancel'}
                                onClick={cancelBooking}
                                data-testid="cancel-booking"
                            >
                                Cancel booking
                            </Button>
                        </div>
                    )}
                </div>

                {/* The quotes the customer chooses from */}
                {booking_.quotes.length > 0 && (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <h2 className="font-semibold text-gray-900 dark:text-white">Provider quotes</h2>
                        {openQuotes.length === 0 ? (
                            <p className="mt-2 text-sm text-gray-500">
                                The quotes on this booking have all been answered.
                            </p>
                        ) : (
                            <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-700">
                                {openQuotes.map((quote) => (
                                    <li key={quote.id} className="py-3" data-testid={`quote-${quote.id}`}>
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                    {quote.driver?.full_name ?? 'Provider'}
                                                    {quote.driver?.rating != null && (
                                                        <span className="ml-2 inline-flex items-center gap-1 text-xs text-gray-500">
                                                            <Star className="h-3 w-3 fill-yellow-400 text-yellow-400" />
                                                            {quote.driver.rating}
                                                        </span>
                                                    )}
                                                </p>
                                                {quote.note && <p className="mt-0.5 text-xs text-gray-500">{quote.note}</p>}
                                            </div>
                                            <span className="text-base font-bold text-blue-600">
                                                {formatCurrency(Number(quote.price), quote.currency)}
                                            </span>
                                        </div>
                                        <div className="mt-2 flex gap-2">
                                            <Button
                                                size="sm"
                                                loading={busy === quote.id}
                                                onClick={() => acceptQuote(quote.id)}
                                                data-testid="accept-quote"
                                            >
                                                Accept this quote
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                loading={busy === quote.id}
                                                onClick={() => declineQuote(quote.id)}
                                                iconLeft={<XCircle className="h-4 w-4" />}
                                            >
                                                Decline
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                )}

                {/* The event trail - who changed what, and when */}
                {booking_.events.length > 0 && (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                            <History className="h-4 w-4" /> Activity
                        </h2>
                        <ol className="mt-3 space-y-3">
                            {booking_.events.map((event) => (
                                <li key={event.id} className="flex gap-3 text-sm">
                                    <span className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-blue-500" />
                                    <div>
                                        <p className="text-gray-900 dark:text-white">
                                            {EVENT_LABELS[event.action] ?? event.action.replace(/_/g, ' ')}
                                        </p>
                                        <p className="text-xs text-gray-500">
                                            {new Date(event.created_at).toLocaleString()}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
