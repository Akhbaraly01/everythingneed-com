import { useEffect, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, rows } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import VerticalGrid from '@/components/shared/VerticalGrid';
import { Button } from '@/components/shared/Button';
import {
    Plane, Car, Truck, Bike, Package, MapPin, Wallet, CarTaxiFront,
    Route, ClipboardList, ArrowRight,
} from 'lucide-react';

const SERVICES = [
    { name: 'Flights', href: '/flights', icon: Plane, desc: 'Search and book flights', color: 'bg-blue-500' },
    { name: 'Ride Booking', href: '/transportation/ride-booking', icon: Car, desc: 'Book an on-demand car ride', color: 'bg-green-500' },
    { name: 'Logistics', href: '/deliveries', icon: Package, desc: 'Track deliveries', color: 'bg-indigo-500' },
    { name: 'Driver Console', href: '/transportation/driver', icon: CarTaxiFront, desc: 'Quote and serve transport bookings', color: 'bg-cyan-600' },
    { name: 'Driver Earnings', href: '/transportation/driver/earnings', icon: Wallet, desc: 'Your completed-ride payouts', color: 'bg-emerald-600' },
];

interface Lane {
    slug: string;
    name: string;
    description?: string | null;
    icon?: string | null;
    items_count: number;
    requests_count: number;
    bookings_count: number;
}

interface TransportBooking {
    id: string;
    service_type: string | null;
    service_name: string | null;
    status: string;
    pickup_address: string;
    dropoff_address: string;
    fare: number | string | null;
    currency: string | null;
    quoted_price: number | string | null;
    created_at: string;
}

const BOOKING_STATUS_STYLES: Record<string, string> = {
    requested: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    quoted: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    accepted: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-200',
    in_progress: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    cancelled: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-200',
};

export default function TransportationIndex() {
    const { auth } = usePage().props as { auth?: { user?: { id: string } | null } };
    const [lanes, setLanes] = useState<Lane[]>([]);
    const [bookings, setBookings] = useState<TransportBooking[]>([]);
    const [loadingLanes, setLoadingLanes] = useState(true);
    const [loadingBookings, setLoadingBookings] = useState(false);

    useEffect(() => {
        let active = true;

        api
            .get<{ data: Lane[] }>('/api/transport/verticals')
            .then((res) => {
                if (active) setLanes(rows<Lane>(res));
            })
            .catch(() => {
                /* lane cards are best-effort */
            })
            .finally(() => {
                if (active) setLoadingLanes(false);
            });

        // Guests have no bookings - skip the auth-only call (avoids a 401).
        if (!auth?.user) {
            setLoadingBookings(false);
            return () => {
                active = false;
            };
        }

        api
            .get<{ data: TransportBooking[] }>('/api/transport/bookings', { params: { per_page: 10 } })
            .then((res) => {
                if (active) setBookings(rows<TransportBooking>(res));
            })
            .catch(() => {
                /* the section stays hidden when the call fails */
            })
            .finally(() => {
                if (active) setLoadingBookings(false);
            });

        return () => {
            active = false;
        };
    }, [auth?.user]);

    return (
        <AppLayout title="Transportation">
            <Head title="Transportation" />
            <div className="mx-auto max-w-6xl px-4 py-8">
                <div className="mb-8 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100">
                            <Route className="h-6 w-6 text-blue-600" />
                        </span>
                        <div>
                            <h1 className="text-xl font-bold text-gray-900 dark:text-white">Transportation</h1>
                            <p className="text-sm text-gray-500">
                                Passenger trips, moving, deliveries, vehicle hire and freight
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-4 text-sm font-medium">
                        <Link href="/transportation/custom-request" className="text-blue-600 hover:underline">
                            Book a transport provider
                        </Link>
                        <Link href="/transportation/driver" className="text-gray-600 hover:underline dark:text-gray-300">
                            Drive with us
                        </Link>
                    </div>
                </div>

                {/* The five transport lanes, each with the listings, open
                    requests and live bookings that really exist in it. */}
                <VerticalGrid
                    slug="transportation"
                    title="Transport lanes"
                    subtitle="Every lane lists its own providers, prices and open briefs - pick one to see what is available."
                    accent="text-blue-600"
                />

                {/* Live lane cards with booking counts */}
                <h2 className="mb-4 flex items-center gap-2 font-bold text-gray-900 dark:text-white">
                    <MapPin className="h-5 w-5 text-blue-600" /> Book by lane
                </h2>
                {loadingLanes ? (
                    <div className="mb-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {[0, 1, 2].map((i) => (
                            <div key={i} className="h-32 animate-pulse rounded-xl bg-gray-100 dark:bg-gray-800" />
                        ))}
                    </div>
                ) : lanes.length === 0 ? (
                    <p className="mb-10 rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-400 dark:bg-gray-700/40">
                        Transport lanes are not available right now.
                    </p>
                ) : (
                    <div className="mb-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {lanes.map((lane) => (
                            <div
                                key={lane.slug}
                                data-testid={`transport-lane-${lane.slug}`}
                                className="flex flex-col rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800"
                            >
                                <h3 className="font-semibold text-gray-900 dark:text-white">{lane.name}</h3>
                                {lane.description && (
                                    <p className="mt-1 line-clamp-2 text-xs text-gray-500">{lane.description}</p>
                                )}
                                <div className="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-gray-500">
                                    <span>{lane.items_count} listings</span>
                                    <span>·</span>
                                    <span>{lane.requests_count} open requests</span>
                                    <span>·</span>
                                    <span className="font-medium text-blue-700 dark:text-blue-300">
                                        {lane.bookings_count} live bookings
                                    </span>
                                </div>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    <Link href={`/transportation/custom-request?lane=${lane.slug}`}>
                                        <Button size="sm" iconLeft={<ArrowRight className="h-4 w-4" />}>
                                            Book this lane
                                        </Button>
                                    </Link>
                                    <Link href={`/needs/${lane.slug}`}>
                                        <Button size="sm" variant="ghost">
                                            Browse listings
                                        </Button>
                                    </Link>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {/* Other transportation services */}
                <h2 className="mb-4 font-bold text-gray-900 dark:text-white">More transportation services</h2>
                <div className="mb-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {SERVICES.map((s) => (
                        <Link
                            key={s.name}
                            href={s.href}
                            className="rounded-lg bg-white p-6 shadow hover:ring-2 hover:ring-blue-500 dark:bg-gray-800"
                        >
                            <div className={`flex h-12 w-12 items-center justify-center rounded-lg ${s.color}`}>
                                <s.icon className="h-6 w-6 text-white" />
                            </div>
                            <h3 className="mt-4 font-semibold text-gray-900 dark:text-white">{s.name}</h3>
                            <p className="text-sm text-gray-500">{s.desc}</p>
                        </Link>
                    ))}
                </div>

                {/* Deep links kept from the old page so existing bookmarks work. */}
                <div className="mb-10 flex flex-wrap gap-3">
                    <Link
                        href="/transportation/custom-request?vehicle=boeing-737&lane=flight-services"
                        className="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:border-blue-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                    >
                        <Truck className="mr-2 inline h-4 w-4" /> Truck & lorry transport
                    </Link>
                    <Link
                        href="/transportation/custom-request?vehicle=motorcycle&lane=delivery-logistics"
                        className="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:border-blue-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                    >
                        <Bike className="mr-2 inline h-4 w-4" /> Motorcycle courier
                    </Link>
                </div>

                {/* My transport bookings */}
                {bookings.length > 0 && (
                    <>
                        <h2 className="mb-4 flex items-center gap-2 font-bold text-gray-900 dark:text-white">
                            <ClipboardList className="h-5 w-5" /> My transport bookings
                        </h2>
                        <div className="mb-10 space-y-2">
                            {bookings.map((b) => (
                                <Link
                                    key={b.id}
                                    href={`/transportation/tracking/${b.id}`}
                                    data-testid={`transport-booking-${b.id}`}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white p-4 hover:border-blue-300 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800"
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium text-gray-900 dark:text-white">
                                            {b.service_name ?? b.service_type ?? 'Transport booking'}
                                        </p>
                                        <p className="mt-0.5 truncate text-xs text-gray-500">
                                            {b.pickup_address} → {b.dropoff_address}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="text-sm font-semibold text-blue-600">
                                            {b.quoted_price != null
                                                ? formatCurrency(Number(b.quoted_price), b.currency ?? 'USD')
                                                : b.fare != null
                                                  ? formatCurrency(Number(b.fare), b.currency ?? 'USD')
                                                  : '—'}
                                        </span>
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${BOOKING_STATUS_STYLES[b.status] ?? 'bg-gray-100 text-gray-700'}`}
                                        >
                                            {b.status.replace('_', ' ')}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </>
                )}

                {loadingBookings && (
                    <p className="mb-10 text-center text-sm text-gray-400">Loading your bookings…</p>
                )}

                <section className="rounded-xl border border-primary/30 bg-primary/5 p-5 text-center">
                    <h2 className="text-base font-bold text-foreground">Need something specific?</h2>
                    <p className="mt-1 text-sm text-muted-foreground max-w-2xl mx-auto">
                        Request Your Need for custom transport, freight, or delivery requirements. Our admin will check availability.
                    </p>
                    <Link href="/needs/request?category=transportation" className="mt-3 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                        Request Your Need
                    </Link>
                </section>
            </div>
        </AppLayout>
    );
}
