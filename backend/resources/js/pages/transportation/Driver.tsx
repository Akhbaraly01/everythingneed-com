import AppLayout from '@/layouts/AppLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { api, ApiError, errorMessage, rows } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import {
    CarTaxiFront, Power, CheckCircle2, MapPin, Truck, Plus, ShieldCheck, Ban,
} from 'lucide-react';

interface Vehicle {
    id: string;
    make: string;
    model: string;
    year: number | null;
    color: string | null;
    license_plate: string;
    vehicle_type: string | null;
    capacity_passengers: number | null;
    capacity_kg: number | null;
    is_active: boolean;
    verification_status: string | null;
}

interface DriverProfile {
    id: string;
    full_name: string;
    phone: string;
    license_number: string;
    vehicle_type: string;
    is_available: boolean;
    rating?: number | string | null;
    total_rides?: number;
    bio?: string | null;
    home_city?: string | null;
    service_types?: string[];
    verification_status?: string;
}

interface Ride {
    id: string;
    pickup_address: string;
    dropoff_address: string;
    status: string;
    driver?: { full_name: string | null } | null;
    ride_type?: string | null;
    vehicle_type?: string | null;
    fare?: number | string | null;
    currency?: string | null;
    distance_km?: number | string | null;
    scheduled_for?: string | null;
    fare_note?: string | null;
}

interface TransportBooking {
    id: string;
    service_type: string | null;
    service_name: string | null;
    status: string;
    pickup_address: string;
    dropoff_address: string;
    fare: number | string | null;
    quoted_price: number | string | null;
    currency: string | null;
    cargo_weight_kg: number | null;
    quantity: number | null;
    scheduled_date: string | null;
    created_at: string;
}

const inputClass = 'w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700';

const VERIFICATION_LABELS: Record<string, { label: string; className: string }> = {
    approved: {
        label: 'Verified provider',
        className: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    },
    pending: {
        label: 'Awaiting verification',
        className: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    },
    rejected: {
        label: 'Verification declined',
        className: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-200',
    },
};

export default function DriverConsole() {
    const { auth } = usePage().props as { auth?: { user?: { name?: string } } };
    const [driver, setDriver] = useState<DriverProfile | null>(null);
    const [checking, setChecking] = useState(true);
    const [pageError, setPageError] = useState<string | null>(null);
    const [reg, setReg] = useState({ full_name: '', phone: '', license_number: '', vehicle_type: '' });
    const [registering, setRegistering] = useState(false);
    const [available, setAvailable] = useState<Ride[]>([]);
    const [activeRide, setActiveRide] = useState<Ride | null>(null);
    const [loadingConsole, setLoadingConsole] = useState(false);
    const [toggling, setToggling] = useState(false);
    const [pendingId, setPendingId] = useState<string | null>(null);

    // The transportation vertical.
    const [openTransport, setOpenTransport] = useState<TransportBooking[]>([]);
    const [myTransport, setMyTransport] = useState<TransportBooking[]>([]);
    const [vehicles, setVehicles] = useState<Vehicle[]>([]);
    const [quoteTarget, setQuoteTarget] = useState<TransportBooking | null>(null);
    const [quotePrice, setQuotePrice] = useState('');
    const [quoteNote, setQuoteNote] = useState('');
    const [quoteBusy, setQuoteBusy] = useState(false);
    const [vehicleForm, setVehicleForm] = useState({
        make: '',
        model: '',
        year: '',
        color: '',
        license_plate: '',
        vehicle_type: 'Van',
        capacity_passengers: '',
        capacity_kg: '',
    });
    const [vehicleBusy, setVehicleBusy] = useState(false);
    const [showVehicleForm, setShowVehicleForm] = useState(false);

    useEffect(() => {
        setReg((prev) =>
            prev.full_name === '' && auth?.user?.name ? { ...prev, full_name: auth.user.name } : prev,
        );
    }, [auth?.user?.name]);

    const loadDriver = useCallback(() => {
        setChecking(true);
        setPageError(null);
        api.get<{ data: DriverProfile }>('/api/drivers/me')
            .then((res) => setDriver(res.data))
            .catch((e) => {
                if (e instanceof ApiError && e.status === 404) {
                    setDriver(null);
                } else {
                    setPageError(errorMessage(e, 'Failed to load driver profile'));
                }
            })
            .finally(() => setChecking(false));
    }, []);

    const loadConsole = useCallback(() => {
        setLoadingConsole(true);
        Promise.all([
            api.get<{ data: Ride[] }>('/api/drivers/rides/open', { params: { per_page: 50 } }),
            api.get<{ data: Ride[] }>('/api/drivers/rides', { params: { per_page: 50 } }),
        ])
            .then(([openRes, ridesRes]) => {
                setAvailable(rows<Ride>(openRes));
                setActiveRide(
                    ridesRes.data.find((r) => r.status === 'accepted' || r.status === 'in_progress') ?? null,
                );
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load rides')))
            .finally(() => setLoadingConsole(false));
    }, []);

    const loadTransport = useCallback(() => {
        Promise.all([
            api.get<{ data: TransportBooking[] }>('/api/drivers/transport/open', {
                params: { per_page: 50 },
            }),
            api.get<{ data: TransportBooking[] }>('/api/drivers/transport', {
                params: { per_page: 50 },
            }),
            api.get<{ data: Vehicle[] }>('/api/drivers/me/vehicles'),
        ])
            .then(([openRes, mineRes, vehicleRes]) => {
                setOpenTransport(rows<TransportBooking>(openRes));
                setMyTransport(rows<TransportBooking>(mineRes));
                setVehicles(rows<Vehicle>(vehicleRes));
            })
            .catch(() => {
                // A driver who is offline is refused the open feed; their own
                // bookings and fleet still load.
                api.get<{ data: TransportBooking[] }>('/api/drivers/transport', { params: { per_page: 50 } })
                    .then((res) => setMyTransport(rows<TransportBooking>(res)))
                    .catch(() => undefined);
                api.get<{ data: Vehicle[] }>('/api/drivers/me/vehicles')
                    .then((res) => setVehicles(rows<Vehicle>(res)))
                    .catch(() => undefined);
            });
    }, []);

    useEffect(loadDriver, [loadDriver]);
    useEffect(() => {
        if (driver) loadConsole();
    }, [driver, loadConsole]);
    useEffect(() => {
        if (driver) loadTransport();
    }, [driver, loadTransport]);

    const submitRegistration = async (e: FormEvent) => {
        e.preventDefault();
        setRegistering(true);
        try {
            const res = await api.post<{ message?: string }>('/api/drivers', reg);
            toast.success(res.message ?? 'Registered as a driver');
            setReg({ full_name: '', phone: '', license_number: '', vehicle_type: '' });
            loadDriver();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to register as a driver'));
            if (err instanceof ApiError && err.status === 409) loadDriver();
        } finally {
            setRegistering(false);
        }
    };

    const toggleAvailability = async () => {
        if (!driver) return;
        setToggling(true);
        const next = !driver.is_available;
        try {
            const res = await api.put<{ message?: string; data: DriverProfile }>(
                '/api/drivers/me/availability',
                { is_available: next },
            );
            setDriver(res.data);
            toast.success(res.message ?? (next ? 'You are online' : 'You are offline'));
            loadConsole();
            loadTransport();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to update availability'));
        } finally {
            setToggling(false);
        }
    };

    const acceptRide = async (id: string) => {
        setPendingId(id);
        try {
            const res = await api.post<{ message?: string }>(`/api/rides/${id}/accept`);
            toast.success(res.message ?? 'Ride accepted');
            loadConsole();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to accept the ride'));
        } finally {
            setPendingId(null);
        }
    };

    const completeRide = async () => {
        if (!activeRide) return;
        setPendingId(activeRide.id);
        try {
            const res = await api.post<{ message?: string }>(`/api/rides/${activeRide.id}/complete`);
            toast.success(res.message ?? 'Ride completed');
            loadConsole();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to complete the ride'));
        } finally {
            setPendingId(null);
        }
    };

    const sendQuote = async (e: FormEvent) => {
        e.preventDefault();
        if (!quoteTarget) return;
        setQuoteBusy(true);
        try {
            await api.post(`/api/transport/bookings/${quoteTarget.id}/quote`, {
                price: Number(quotePrice),
                note: quoteNote || null,
            });
            toast.success('Quote sent to the customer');
            setQuoteTarget(null);
            setQuotePrice('');
            setQuoteNote('');
            loadTransport();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to send the quote'));
        } finally {
            setQuoteBusy(false);
        }
    };

    const advanceTransport = async (booking: TransportBooking, action: 'start' | 'complete') => {
        setPendingId(booking.id);
        try {
            await api.post(`/api/transport/bookings/${booking.id}/${action}`);
            toast.success(action === 'start' ? 'Booking started' : 'Booking completed');
            loadTransport();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to update the booking'));
        } finally {
            setPendingId(null);
        }
    };

    const addVehicle = async (e: FormEvent) => {
        e.preventDefault();
        setVehicleBusy(true);
        try {
            await api.post('/api/drivers/me/vehicles', {
                make: vehicleForm.make,
                model: vehicleForm.model,
                year: Number(vehicleForm.year),
                color: vehicleForm.color,
                license_plate: vehicleForm.license_plate,
                vehicle_type: vehicleForm.vehicle_type,
                capacity_passengers: vehicleForm.capacity_passengers
                    ? Number(vehicleForm.capacity_passengers)
                    : null,
                capacity_kg: vehicleForm.capacity_kg ? Number(vehicleForm.capacity_kg) : null,
            });
            toast.success('Vehicle added');
            setVehicleForm({
                make: '',
                model: '',
                year: '',
                color: '',
                license_plate: '',
                vehicle_type: 'Van',
                capacity_passengers: '',
                capacity_kg: '',
            });
            setShowVehicleForm(false);
            loadTransport();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to add the vehicle'));
        } finally {
            setVehicleBusy(false);
        }
    };

    const retireVehicle = async (vehicle: Vehicle) => {
        setPendingId(vehicle.id);
        try {
            await api.del(`/api/drivers/me/vehicles/${vehicle.id}`);
            toast.success('Vehicle taken out of service');
            loadTransport();
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to take the vehicle out of service'));
        } finally {
            setPendingId(null);
        }
    };

    const verification = VERIFICATION_LABELS[driver?.verification_status ?? 'pending'] ?? VERIFICATION_LABELS.pending;

    return (
        <AppLayout title="Driver Console">
            <Head title="Driver Console" />
            <div className="mx-auto max-w-3xl space-y-6 px-4 py-8">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Driver Console</h1>
                <div className="flex items-center justify-between">
                    <Link href="/transportation/driver/earnings" className="text-sm text-blue-600 hover:underline">
                        View earnings
                    </Link>
                </div>

                {checking ? (
                    <p className="text-gray-500">Loading...</p>
                ) : pageError ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                        <p className="font-medium text-red-600">{pageError}</p>
                        <Button onClick={loadDriver} variant="ghost" size="sm" className="mt-4">
                            Retry
                        </Button>
                    </div>
                ) : !driver ? (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Become a driver</h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Register once to start accepting rides and quoting transport bookings.
                        </p>
                        <form onSubmit={submitRegistration} className="mt-4 space-y-4">
                            <div>
                                <label htmlFor="driver-full-name" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Full name
                                </label>
                                <input
                                    id="driver-full-name"
                                    required
                                    value={reg.full_name}
                                    onChange={(e) => setReg({ ...reg, full_name: e.target.value })}
                                    className={inputClass}
                                    placeholder="Your full name"
                                />
                            </div>
                            <div>
                                <label htmlFor="driver-phone" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Phone
                                </label>
                                <input
                                    id="driver-phone"
                                    required
                                    value={reg.phone}
                                    onChange={(e) => setReg({ ...reg, phone: e.target.value })}
                                    className={inputClass}
                                    placeholder="Contact number"
                                />
                            </div>
                            <div>
                                <label htmlFor="driver-license" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    License number
                                </label>
                                <input
                                    id="driver-license"
                                    required
                                    value={reg.license_number}
                                    onChange={(e) => setReg({ ...reg, license_number: e.target.value })}
                                    className={inputClass}
                                    placeholder="Driving license number"
                                />
                            </div>
                            <div>
                                <label htmlFor="driver-vehicle" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Vehicle type
                                </label>
                                <input
                                    id="driver-vehicle"
                                    required
                                    value={reg.vehicle_type}
                                    onChange={(e) => setReg({ ...reg, vehicle_type: e.target.value })}
                                    className={inputClass}
                                    placeholder="e.g. Sedan, SUV, Minibus"
                                />
                            </div>
                            <Button type="submit" loading={registering} fullWidth>
                                Register as driver
                            </Button>
                        </form>
                    </div>
                ) : (
                    <>
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div className="min-w-0">
                                    <p className="font-semibold text-gray-900 dark:text-white">{driver.full_name}</p>
                                    <p className="mt-1 text-sm text-gray-500">
                                        {driver.vehicle_type} · License {driver.license_number} · {driver.phone}
                                    </p>
                                    <p className="mt-1 text-sm text-gray-500">
                                        {driver.rating != null ? `★ ${driver.rating}` : 'New driver'} ·{' '}
                                        {driver.total_rides ?? 0} ride(s) completed
                                    </p>
                                    {driver.service_types && driver.service_types.length > 0 && (
                                        <p className="mt-1 text-xs text-gray-500">
                                            Serves: {driver.service_types.join(', ').replace(/-/g, ' ')}
                                        </p>
                                    )}
                                </div>
                                <div className="flex flex-col items-end gap-2">
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${verification.className}`}
                                        data-testid="verification-badge"
                                    >
                                        {verification.label}
                                    </span>
                                    <Button
                                        variant={driver.is_available ? 'success' : 'outline'}
                                        size="sm"
                                        onClick={toggleAvailability}
                                        loading={toggling}
                                        iconLeft={<Power className="h-4 w-4" />}
                                    >
                                        {driver.is_available ? 'Online' : 'Offline'}
                                    </Button>
                                </div>
                            </div>
                            {driver.verification_status !== 'approved' && (
                                <p className="mt-3 rounded bg-amber-50 p-2 text-xs text-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                                    <ShieldCheck className="mr-1 inline h-3.5 w-3.5" />
                                    An administrator verifies each provider before they can quote or serve bookings.
                                </p>
                            )}
                        </div>

                        {/* The fleet the provider serves with. */}
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <div className="flex items-center justify-between">
                                <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                    <Truck className="h-4 w-4" /> My fleet
                                </h2>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setShowVehicleForm((v) => !v)}
                                    iconLeft={<Plus className="h-4 w-4" />}
                                >
                                    Add vehicle
                                </Button>
                            </div>

                            {showVehicleForm && (
                                <form onSubmit={addVehicle} className="mt-4 space-y-3 rounded-lg bg-gray-50 p-4 dark:bg-gray-700/40">
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <input
                                            required
                                            placeholder="Make"
                                            value={vehicleForm.make}
                                            onChange={(e) => setVehicleForm({ ...vehicleForm, make: e.target.value })}
                                            className={inputClass}
                                        />
                                        <input
                                            required
                                            placeholder="Model"
                                            value={vehicleForm.model}
                                            onChange={(e) => setVehicleForm({ ...vehicleForm, model: e.target.value })}
                                            className={inputClass}
                                        />
                                        <input
                                            required
                                            type="number"
                                            placeholder="Year"
                                            value={vehicleForm.year}
                                            onChange={(e) => setVehicleForm({ ...vehicleForm, year: e.target.value })}
                                            className={inputClass}
                                        />
                                        <input
                                            required
                                            placeholder="Colour"
                                            value={vehicleForm.color}
                                            onChange={(e) => setVehicleForm({ ...vehicleForm, color: e.target.value })}
                                            className={inputClass}
                                        />
                                        <input
                                            required
                                            placeholder="Licence plate"
                                            value={vehicleForm.license_plate}
                                            onChange={(e) =>
                                                setVehicleForm({ ...vehicleForm, license_plate: e.target.value })
                                            }
                                            className={inputClass}
                                        />
                                        <select
                                            value={vehicleForm.vehicle_type}
                                            onChange={(e) =>
                                                setVehicleForm({ ...vehicleForm, vehicle_type: e.target.value })
                                            }
                                            className={inputClass}
                                        >
                                            {['Car', 'Van', 'Truck', 'Pickup', 'Bus', 'Motorcycle', 'Flatbed Truck'].map(
                                                (t) => (
                                                    <option key={t} value={t}>
                                                        {t}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <input
                                            type="number"
                                            min="1"
                                            placeholder="Passengers"
                                            value={vehicleForm.capacity_passengers}
                                            onChange={(e) =>
                                                setVehicleForm({ ...vehicleForm, capacity_passengers: e.target.value })
                                            }
                                            className={inputClass}
                                        />
                                        <input
                                            type="number"
                                            min="0"
                                            placeholder="Cargo capacity (kg)"
                                            value={vehicleForm.capacity_kg}
                                            onChange={(e) =>
                                                setVehicleForm({ ...vehicleForm, capacity_kg: e.target.value })
                                            }
                                            className={inputClass}
                                        />
                                    </div>
                                    <Button type="submit" size="sm" loading={vehicleBusy}>
                                        Save vehicle
                                    </Button>
                                </form>
                            )}

                            {vehicles.length === 0 ? (
                                <p className="mt-3 text-sm text-gray-500">
                                    No vehicles yet. Add the vehicle you will serve bookings with.
                                </p>
                            ) : (
                                <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-700">
                                    {vehicles.map((v) => (
                                        <li key={v.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                                            <div>
                                                <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                    {v.make} {v.model}
                                                    <span className="ml-2 font-mono text-xs text-gray-400">
                                                        {v.license_plate}
                                                    </span>
                                                </p>
                                                <p className="text-xs text-gray-500">
                                                    {v.vehicle_type}
                                                    {v.capacity_passengers ? ` · ${v.capacity_passengers} seats` : ''}
                                                    {v.capacity_kg ? ` · ${Number(v.capacity_kg).toLocaleString()} kg` : ''}
                                                    {!v.is_active ? ' · out of service' : ''}
                                                </p>
                                            </div>
                                            {v.is_active && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    loading={pendingId === v.id}
                                                    onClick={() => retireVehicle(v)}
                                                    iconLeft={<Ban className="h-4 w-4" />}
                                                >
                                                    Retire
                                                </Button>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        {/* Transport bookings waiting for a quote. */}
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                <Truck className="h-4 w-4" /> Transport bookings needing a provider
                            </h2>
                            {!driver.is_available ? (
                                <p className="mt-3 text-sm text-gray-500">
                                    You&apos;re offline. Go online to see transport bookings.
                                </p>
                            ) : openTransport.length === 0 ? (
                                <p className="mt-3 text-sm text-gray-500">
                                    No transport bookings are waiting for a quote right now.
                                </p>
                            ) : (
                                <ul className="mt-2 divide-y divide-gray-100 dark:divide-gray-700">
                                    {openTransport.map((b) => (
                                        <li key={b.id} className="py-3">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="min-w-0">
                                                    <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                        {b.service_name ?? b.service_type ?? 'Transport booking'}
                                                    </p>
                                                    <p className="truncate text-xs text-gray-500">
                                                        {b.pickup_address} → {b.dropoff_address}
                                                    </p>
                                                    <p className="text-xs text-gray-400">
                                                        Platform price {b.fare != null ? Number(b.fare).toFixed(2) : '—'}
                                                        {b.cargo_weight_kg ? ` · ${Number(b.cargo_weight_kg)} kg` : ''}
                                                        {b.quantity && Number(b.quantity) > 1 ? ` · ${b.quantity} items` : ''}
                                                    </p>
                                                </div>
                                                <Button
                                                    size="sm"
                                                    onClick={() => {
                                                        setQuoteTarget(b);
                                                        setQuotePrice(
                                                            b.fare != null ? String(Number(b.fare)) : '',
                                                        );
                                                        setQuoteNote('');
                                                    }}
                                                    data-testid={`quote-${b.id}`}
                                                >
                                                    Send a quote
                                                </Button>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        {/* The bookings this provider is working on. */}
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                <CheckCircle2 className="h-4 w-4" /> My transport bookings
                            </h2>
                            {myTransport.length === 0 ? (
                                <p className="mt-3 text-sm text-gray-500">No transport bookings yet.</p>
                            ) : (
                                <ul className="mt-2 divide-y divide-gray-100 dark:divide-gray-700">
                                    {myTransport.map((b) => (
                                        <li key={b.id} className="py-3">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="min-w-0">
                                                    <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                        {b.service_name ?? b.service_type ?? 'Transport booking'}
                                                    </p>
                                                    <p className="flex items-center gap-1 truncate text-xs text-gray-500">
                                                        <MapPin className="h-3 w-3 shrink-0" />
                                                        {b.pickup_address} → {b.dropoff_address}
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <span className="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                        {b.status.replace('_', ' ')}
                                                    </span>
                                                    {b.status === 'accepted' && (
                                                        <Button
                                                            size="sm"
                                                            loading={pendingId === b.id}
                                                            onClick={() => advanceTransport(b, 'start')}
                                                        >
                                                            Start
                                                        </Button>
                                                    )}
                                                    {(b.status === 'accepted' || b.status === 'in_progress') && (
                                                        <Button
                                                            size="sm"
                                                            variant="success"
                                                            loading={pendingId === b.id}
                                                            onClick={() => advanceTransport(b, 'complete')}
                                                        >
                                                            Complete
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        {/* The legacy on-demand ride console. */}
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                <CarTaxiFront className="h-4 w-4" /> Current ride
                            </h2>
                            {loadingConsole ? (
                                <p className="mt-3 text-sm text-gray-500">Loading...</p>
                            ) : activeRide ? (
                                <div className="mt-3 space-y-3">
                                    <div className="flex items-center gap-3 text-sm">
                                        <MapPin className="h-4 w-4 shrink-0 text-green-500" />
                                        <span>{activeRide.pickup_address}</span>
                                    </div>
                                    <div className="flex items-center gap-3 text-sm">
                                        <MapPin className="h-4 w-4 shrink-0 text-red-500" />
                                        <span>{activeRide.dropoff_address}</span>
                                    </div>
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="rounded bg-blue-50 px-2 py-1 text-xs font-medium capitalize text-blue-700 dark:bg-blue-900/20 dark:text-blue-300">
                                            {activeRide.status.replace('_', ' ')}
                                        </span>
                                        <Button
                                            size="sm"
                                            variant="success"
                                            onClick={completeRide}
                                            loading={pendingId === activeRide.id}
                                            iconLeft={<CheckCircle2 className="h-4 w-4" />}
                                        >
                                            Complete ride
                                        </Button>
                                    </div>
                                </div>
                            ) : (
                                <p className="mt-3 text-sm text-gray-500">No active ride right now.</p>
                            )}
                        </div>

                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                <CarTaxiFront className="h-4 w-4" /> Available ride requests
                            </h2>
                            {!driver.is_available ? (
                                <p className="mt-3 text-sm text-gray-500">
                                    You&apos;re offline. Go online to see ride requests.
                                </p>
                            ) : loadingConsole ? (
                                <p className="mt-3 text-sm text-gray-500">Loading...</p>
                            ) : available.length === 0 ? (
                                <p className="mt-3 text-sm text-gray-500">No ride requests available right now.</p>
                            ) : (
                                <ul className="mt-2 divide-y divide-gray-100 dark:divide-gray-700">
                                    {available.map((r) => (
                                        <li key={r.id} className="flex items-center justify-between gap-3 py-3">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium text-gray-900 dark:text-white">
                                                    {r.pickup_address
                                                        ? `${r.pickup_address} → ${r.dropoff_address ?? ''}`
                                                        : `${r.driver?.full_name ?? 'Ride request'}${
                                                              r.vehicle_type ? ` · ${r.vehicle_type}` : ''
                                                          }`}
                                                </p>
                                                <p className="text-xs text-gray-400">
                                                    {r.fare_note ??
                                                        (r.ride_type ? r.ride_type : 'Fare confirmed on completion')}
                                                </p>
                                            </div>
                                            <Button
                                                size="sm"
                                                onClick={() => acceptRide(r.id)}
                                                loading={pendingId === r.id}
                                                disabled={!!activeRide}
                                            >
                                                Accept
                                            </Button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {activeRide && driver.is_available && (
                                <p className="mt-3 rounded bg-amber-50 p-2 text-xs text-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                                    Finish your current ride before accepting another.
                                </p>
                            )}
                        </div>
                    </>
                )}
            </div>

            {/* The quote dialog */}
            {quoteTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div className="absolute inset-0 bg-black/50" onClick={() => !quoteBusy && setQuoteTarget(null)} />
                    <form
                        onSubmit={sendQuote}
                        className="relative w-full max-w-md space-y-3 rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-700 dark:bg-gray-800"
                    >
                        <h2 className="flex items-center gap-2 font-bold text-gray-900 dark:text-white">
                            <Truck className="h-5 w-5 text-blue-600" />
                            Quote this booking
                        </h2>
                        <p className="text-xs text-gray-500">
                            {quoteTarget.service_name ?? quoteTarget.service_type} · {quoteTarget.pickup_address} →{' '}
                            {quoteTarget.dropoff_address}
                        </p>
                        <div>
                            <label htmlFor="quote-price" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Your price
                            </label>
                            <input
                                id="quote-price"
                                required
                                type="number"
                                min="0"
                                step="0.01"
                                data-testid="quote-price"
                                value={quotePrice}
                                onChange={(e) => setQuotePrice(e.target.value)}
                                className={inputClass}
                            />
                        </div>
                        <div>
                            <label htmlFor="quote-note" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Note to the customer (optional)
                            </label>
                            <textarea
                                id="quote-note"
                                rows={2}
                                data-testid="quote-note"
                                value={quoteNote}
                                onChange={(e) => setQuoteNote(e.target.value)}
                                className={inputClass}
                                placeholder="What is included in this price?"
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-1">
                            <Button type="button" variant="ghost" size="sm" onClick={() => setQuoteTarget(null)}>
                                Cancel
                            </Button>
                            <Button type="submit" size="sm" loading={quoteBusy} data-testid="quote-submit">
                                Send quote
                            </Button>
                        </div>
                    </form>
                </div>
            )}
        </AppLayout>
    );
}
