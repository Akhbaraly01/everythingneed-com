import { useEffect, useMemo, useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { api, errorMessage, rows } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { Button } from '@/components/shared/Button';
import { toast } from 'sonner';
import { ArrowRight, Info, Loader2 } from 'lucide-react';

interface Lane {
    slug: string;
    name: string;
}

interface PriceQuote {
    price: number;
    currency: string;
    service_type: string;
    breakdown: Record<string, number>;
    note?: string;
}

const VEHICLE_BY_LANE: Record<string, string[]> = {
    'passenger-transport': ['Car', 'Taxi', 'Bus', 'Motorcycle'],
    'moving-services': ['Van', 'Truck', 'Pickup', 'Bus'],
    'delivery-logistics': ['Motorcycle Courier', 'Van', 'Car', 'Truck'],
    'vehicle-equipment-hire': ['Van', 'Pickup', 'Bus', 'Truck'],
    'flight-services': ['Boeing 737', 'Airbus A320', 'Boeing 777', 'Airbus A350'],
};

/**
 * The transport booking form.
 *
 * The price shown here is always the server's estimate - the browser never
 * sends a price, and the booking may still be re-priced by a provider whose
 * quote the customer then accepts.
 */
export default function CustomTransportRequest() {
    const initialLane = (() => {
        if (typeof window === 'undefined') return 'moving-services';
        const params = new URLSearchParams(window.location.search);
        const lane = params.get('lane');
        return lane && lane !== '' ? lane : 'moving-services';
    })();

    const initialVehicle = (() => {
        if (typeof window === 'undefined') return '';
        const vehicle = new URLSearchParams(window.location.search).get('vehicle');
        if (!vehicle) return '';
        const known = ['car', 'truck', 'motorcycle', 'lorry', 'van', 'bus', 'pickup', 'other'];
        if (!known.includes(vehicle)) return '';
        return vehicle.charAt(0).toUpperCase() + vehicle.slice(1);
    })();

    const [lanes, setLanes] = useState<Lane[]>([]);
    const [form, setForm] = useState({
        service_type: initialLane,
        pickup_address: '',
        dropoff_address: '',
        cargo_weight_kg: '',
        quantity: '1',
        scheduled_date: '',
        vehicle_type: initialVehicle,
        notes: '',
    });
    const [estimate, setEstimate] = useState<PriceQuote | null>(null);
    const [estimating, setEstimating] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);

    // A retry of the same submission must not create a second booking, so
    // the key is generated once per form and reused until the form changes.
    const [idempotencyKey] = useState(() =>
        `tn-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`,
    );

    useEffect(() => {
        api
            .get<{ data: Lane[] }>('/api/transport/verticals')
            .then((res) => setLanes(rows<Lane>(res)))
            .catch(() => setLanes([]));
    }, []);

    const vehicleOptions = useMemo(
        () => VEHICLE_BY_LANE[form.service_type] ?? ['Car', 'Van', 'Truck', 'Motorcycle'],
        [form.service_type],
    );

    // Ask the server what the booking will cost. Debounced so typing an
    // address does not flood the endpoint.
    useEffect(() => {
        const weight = form.cargo_weight_kg === '' ? null : Number(form.cargo_weight_kg);
        const quantity = Number(form.quantity || 1);

        if (weight === null && quantity <= 1) {
            setEstimate(null);
            return;
        }

        let active = true;
        setEstimating(true);

        const timer = setTimeout(() => {
            api
                .post<{ data: PriceQuote }>('/api/transport/quote', {
                    service_type: form.service_type,
                    cargo_weight_kg: weight,
                    quantity,
                })
                .then((res) => {
                    if (active) setEstimate(res.data);
                })
                .catch(() => {
                    if (active) setEstimate(null);
                })
                .finally(() => {
                    if (active) setEstimating(false);
                });
        }, 350);

        return () => {
            active = false;
            clearTimeout(timer);
        };
    }, [form.service_type, form.cargo_weight_kg, form.quantity]);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        setError(null);

        try {
            const res = await api.post<{ data: { id: string }; idempotent_replay?: boolean }>(
                '/api/transport/bookings',
                {
                    service_type: form.service_type,
                    pickup_address: form.pickup_address,
                    dropoff_address: form.dropoff_address,
                    cargo_weight_kg: form.cargo_weight_kg === '' ? null : Number(form.cargo_weight_kg),
                    quantity: Number(form.quantity || 1),
                    scheduled_date: form.scheduled_date || null,
                    vehicle_type: form.vehicle_type || null,
                    notes: form.notes || null,
                    idempotency_key: idempotencyKey,
                },
            );

            toast.success(
                res.idempotent_replay
                    ? 'This booking was already placed'
                    : 'Booking placed - providers will send you a quote',
            );
            router.visit(`/transportation/tracking/${res.data.id}`);
        } catch (err) {
            const message = errorMessage(err, 'Failed to place the booking');
            setError(message);
            toast.error(message);
            setSubmitting(false);
        }
    };

    return (
        <AppLayout title="Book transport">
            <Head title="Book transport" />
            <div className="mx-auto max-w-2xl space-y-6 px-4 py-8">
                <div>
                    <h1 className="text-xl font-bold text-gray-900 dark:text-white">Book a transport provider</h1>
                    <p className="mt-1 text-sm text-gray-500">
                        Tell us what needs moving and where. Verified providers send quotes, and you pick the one you want.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="space-y-4 rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <div>
                            <label htmlFor="cr-lane" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                What do you need?
                            </label>
                            <select
                                id="cr-lane"
                                data-testid="cr-lane"
                                value={form.service_type}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        service_type: e.target.value,
                                        vehicle_type: VEHICLE_BY_LANE[e.target.value]?.includes(form.vehicle_type)
                                            ? form.vehicle_type
                                            : '',
                                    })
                                }
                                className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                            >
                                {lanes.length === 0 && <option value="moving-services">Moving services</option>}
                                {lanes.map((lane) => (
                                    <option key={lane.slug} value={lane.slug}>
                                        {lane.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label htmlFor="cr-pickup" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                Pickup address
                            </label>
                            <input
                                id="cr-pickup"
                                required
                                data-testid="cr-pickup"
                                value={form.pickup_address}
                                onChange={(e) => setForm({ ...form, pickup_address: e.target.value })}
                                className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                placeholder="Where should we collect?"
                            />
                        </div>

                        <div>
                            <label htmlFor="cr-dropoff" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                Drop-off address
                            </label>
                            <input
                                id="cr-dropoff"
                                required
                                data-testid="cr-dropoff"
                                value={form.dropoff_address}
                                onChange={(e) => setForm({ ...form, dropoff_address: e.target.value })}
                                className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                placeholder="Where is it going?"
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label htmlFor="cr-weight" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                    Cargo weight (kg)
                                </label>
                                <input
                                    id="cr-weight"
                                    type="number"
                                    min="0"
                                    step="1"
                                    data-testid="cr-weight"
                                    value={form.cargo_weight_kg}
                                    onChange={(e) => setForm({ ...form, cargo_weight_kg: e.target.value })}
                                    className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                    placeholder="e.g. 250"
                                />
                            </div>
                            <div>
                                <label htmlFor="cr-quantity" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                    Items / trips
                                </label>
                                <input
                                    id="cr-quantity"
                                    type="number"
                                    min="1"
                                    step="1"
                                    data-testid="cr-quantity"
                                    value={form.quantity}
                                    onChange={(e) => setForm({ ...form, quantity: e.target.value })}
                                    className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label htmlFor="cr-vehicle" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                    Vehicle type
                                </label>
                                <select
                                    id="cr-vehicle"
                                    data-testid="cr-vehicle"
                                    value={form.vehicle_type}
                                    onChange={(e) => setForm({ ...form, vehicle_type: e.target.value })}
                                    className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                >
                                    <option value="">No preference</option>
                                    {vehicleOptions.map((v) => (
                                        <option key={v} value={v}>
                                            {v}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="cr-date" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                    Preferred date
                                </label>
                                <input
                                    id="cr-date"
                                    type="date"
                                    data-testid="cr-date"
                                    min={new Date().toISOString().slice(0, 10)}
                                    value={form.scheduled_date}
                                    onChange={(e) => setForm({ ...form, scheduled_date: e.target.value })}
                                    className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                />
                            </div>
                        </div>

                        <div>
                            <label htmlFor="cr-notes" className="mb-1 block text-sm font-medium dark:text-gray-300">
                                Notes for the provider
                            </label>
                            <textarea
                                id="cr-notes"
                                rows={3}
                                data-testid="cr-notes"
                                value={form.notes}
                                onChange={(e) => setForm({ ...form, notes: e.target.value })}
                                className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                placeholder="Anything the provider should know - stairs, fragile items, loading restrictions…"
                            />
                        </div>
                    </div>

                    {/* The estimate is the server's own number. */}
                    <div className="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-900 dark:bg-blue-950/30">
                        <div className="flex items-center justify-between gap-3">
                            <p className="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200">
                                {estimating ? (
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                ) : (
                                    <Info className="h-4 w-4 text-blue-600" />
                                )}
                                {estimating
                                    ? 'Pricing your booking…'
                                    : estimate
                                      ? 'Estimated platform price'
                                      : 'Platform price is confirmed when a provider quotes'}
                            </p>
                            {estimate && (
                                <span className="text-lg font-bold text-blue-700 dark:text-blue-300">
                                    {formatCurrency(Number(estimate.price), estimate.currency)}
                                </span>
                            )}
                        </div>
                        {estimate && (
                            <p className="mt-2 text-xs text-gray-600 dark:text-gray-400">
                                {Object.entries(estimate.breakdown)
                                    .filter(([, v]) => Number(v) > 0)
                                    .map(([k, v]) => `${k}: ${formatCurrency(Number(v), estimate.currency)}`)
                                    .join(' · ')}
                            </p>
                        )}
                        <p className="mt-2 text-xs text-gray-500">
                            Providers quote their own price; you accept the one you want before anything is charged.
                        </p>
                    </div>

                    {error && (
                        <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-200">
                            {error}
                        </p>
                    )}

                    <Button
                        type="submit"
                        fullWidth
                        loading={submitting}
                        data-testid="cr-submit"
                        iconLeft={<ArrowRight className="h-4 w-4" />}
                    >
                        {submitting ? 'Placing booking…' : 'Place booking'}
                    </Button>
                </form>
            </div>
        </AppLayout>
    );
}
