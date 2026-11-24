import { useEffect, useMemo, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage, rows } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { formatCurrency } from '@/lib/utils';
import { toast } from 'sonner';
import PaySheet from '@/components/shared/PaySheet';
import { Button } from '@/components/shared/Button';
import Image from '@/components/shared/Image';
import VerticalGrid from '@/components/shared/VerticalGrid';
import {
    HardHat, Star, Briefcase, CalendarClock,
    MapPin, Wrench, ClipboardList, Search,
} from 'lucide-react';

const TRADES = [
    'all', 'plumber', 'electrician', 'carpenter', 'mason', 'painter', 'welder',
    'general', 'construction', 'architect', 'contractor', 'roofer', 'tiler',
    'hvac', 'landscaper', 'inspector',
];

interface ServiceWorker {
    id: string;
    full_name: string;
    worker_type: string;
    bio?: string;
    avatar_url?: string | null;
    hourly_rate?: number | string;
    experience_years?: number;
    completed_jobs?: number;
    rating?: number | string;
}

interface Booking {
    id: string;
    worker_type: string;
    service_category?: string;
    address: string;
    scheduled_date: string;
    scheduled_time?: string;
    estimated_cost?: number | string | null;
    quoted_price?: number | string | null;
    currency?: string;
    status: string;
}

interface ServiceDef {
    id: string;
    name: string;
    category: string;
    description: string | null;
    provider: string | null;
    pricing_mode: string;
    base_price: number | string;
    currency: string;
    location: string | null;
    availability: { days?: string; hours?: string } | null;
    requires_booking: boolean;
    requires_payment: boolean;
    booking_fields: Array<{ label: string; type: string; required: boolean }> | null;
    cancellation_rules: string | null;
    delivery_rules: string | null;
    status: string;
}

interface ServiceBookingRow {
    id: string;
    booking_number: string;
    status: string;
    payment_status: string;
    amount: number | string;
    currency: string;
    created_at: string;
    service?: { id: string; name: string } | null;
}

interface Material {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    subcategory?: string | null;
    price: number | string;
    currency: string;
    stock_quantity: number;
    is_active: boolean;
    image_url?: string | null;
    images?: string[] | null;
    specifications?: Record<string, unknown> | null;
    attributes?: Record<string, unknown> | null;
}

interface Props {
    services: ServiceWorker[];
    myBookings: Booking[];
}

const bookingStatusStyles: Record<string, string> = {
    pending: 'bg-amber-100 text-amber-800',
    assigned: 'bg-blue-100 text-blue-800',
    in_progress: 'bg-cyan-100 text-cyan-800',
    completed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-700',
};

export default function BuildingServicesIndex({ services, myBookings }: Props) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } | null } };
    const [selected, setSelected] = useState<ServiceWorker | null>(null);
    const [busy, setBusy] = useState(false);
    const [search, setSearch] = useState('');
    const [trade, setTrade] = useState('all');

    const [form, setForm] = useState({
        worker_type: '',
        scheduled_date: '',
        scheduled_time: '',
        address: '',
        description: '',
    });

    // Admin-created services (spec 39/100): discoverable + bookable here.
    const [serviceDefs, setServiceDefs] = useState<ServiceDef[]>([]);
    const [serviceBookings, setServiceBookings] = useState<ServiceBookingRow[]>([]);
    const [bookTarget, setBookTarget] = useState<ServiceDef | null>(null);
    const [bookStep, setBookStep] = useState<'form' | 'pay'>('form');
    const [createdBooking, setCreatedBooking] = useState<ServiceBookingRow | null>(null);
    const [payTarget, setPayTarget] = useState<ServiceBookingRow | null>(null);
    const [serviceNotes, setServiceNotes] = useState('');
    const [serviceAnswers, setServiceAnswers] = useState<Record<string, string>>({});
    const [serviceBusy, setServiceBusy] = useState(false);
    const [materialsBusy, setMaterialsBusy] = useState(false);
    const [materials, setMaterials] = useState<{ data: Material[]; meta: { current_page: number; last_page: number; per_page: number; total: number } } | null>(null);

    const loadMaterials = async () => {
        try {
            setMaterialsBusy(true);
            const res = await api.get<{ data: Material[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }>('/api/products?category=building-materials&is_active=true&per_page=12');
            setMaterials(res);
        } catch {
            /* materials section is best-effort */
        } finally {
            setMaterialsBusy(false);
        }
    };

    const loadServiceDefs = async () => {
        try {
            const res = await api.get<{ data: ServiceDef[] }>('/api/services?category=building&per_page=12');
            setServiceDefs(rows<ServiceDef>(res));
        } catch {
            /* discovery section is best-effort */
        }
    };

    const loadServiceBookings = async () => {
        try {
            const res = await api.get<{ data: ServiceBookingRow[] }>('/api/services/bookings/mine?per_page=20');
            setServiceBookings(rows<ServiceBookingRow>(res));
        } catch {
            /* requires auth - section hidden for guests */
        }
    };

    useEffect(() => {
        void loadServiceDefs();
        // Guests have no bookings - skip the auth-only call (avoids a 401).
        if (auth?.user) {
            void loadServiceBookings();
        }
        void loadMaterials();
    }, [auth?.user]);

    const openServiceBooking = (svc: ServiceDef) => {
        setBookTarget(svc);
        setBookStep('form');
        setCreatedBooking(null);
        setServiceNotes('');
        setServiceAnswers({});
    };

    const submitServiceBooking = async () => {
        if (!bookTarget) return;
        setServiceBusy(true);
        try {
            const res = await api.post<{ data: ServiceBookingRow }>(`/api/services/${bookTarget.id}/book`, {
                notes: serviceNotes || null,
                answers: Object.keys(serviceAnswers).length ? serviceAnswers : null,
            });
            const booking = res.data;
            setCreatedBooking(booking);
            if (bookTarget.requires_payment && Number(booking.amount) > 0) {
                setBookStep('pay');
            } else {
                toast.success('Booking created', { description: `Reference ${booking.booking_number}` });
                setBookTarget(null);
                void loadServiceBookings();
            }
        } catch (err) {
            toast.error(errorMessage(err, 'Booking failed'));
        } finally {
            setServiceBusy(false);
        }
    };

    const cancelServiceBooking = async (booking: ServiceBookingRow) => {
        try {
            await api.post(`/api/services/bookings/${booking.id}/cancel`);
            toast.success(`Booking ${booking.booking_number} cancelled.`);
            void loadServiceBookings();
        } catch (err) {
            toast.error(errorMessage(err, 'Could not cancel booking'));
        }
    };

    const openBooking = (w: ServiceWorker) => {
        setSelected(w);
        setForm((f) => ({ ...f, worker_type: w.worker_type }));
    };

    const book = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        try {
            await api.post('/api/building-services/book', {
                // Honour the provider the rider picked instead of letting the
                // backend reassign any worker of that type.
                worker_id: selected?.id,
                worker_type: form.worker_type || selected?.worker_type || 'general',
                scheduled_date: form.scheduled_date,
                scheduled_time: form.scheduled_time || null,
                address: form.address,
                description: form.description || null,
            });
            toast.success('Request sent', { description: 'The provider will confirm your slot.' });
            setSelected(null);
            router.reload({ only: ['myBookings'] });
        } catch (err) {
            toast.error(errorMessage(err, 'Booking failed'));
        } finally {
            setBusy(false);
        }
    };

    const filteredServices = useMemo(() => {
        const needle = search.trim().toLowerCase();
        return services.filter((worker) => {
            if (trade !== 'all' && worker.worker_type !== trade) return false;
            if (!needle) return true;
            return `${worker.full_name} ${worker.worker_type} ${worker.bio ?? ''}`.toLowerCase().includes(needle);
        });
    }, [services, search, trade]);

    return (
        <AppLayout title="Building services">
            <Head title="Building & construction services" />
            <div className="mx-auto max-w-6xl px-4 py-8">
                <div className="mb-8 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100"><HardHat className="h-6 w-6 text-orange-600" /></span>
                        <div>
                            <h1 className="text-xl font-bold text-gray-900 dark:text-white">Building & construction services</h1>
                            <p className="text-sm text-gray-500">Vetted masons, electricians, welders and general contractors</p>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-4 text-sm font-medium">
                        <Link href="/building-services/worker/jobs" className="text-orange-600 hover:underline">
                            Provider? View your jobs
                        </Link>
                        <Link href="/building-services/worker/register" className="text-gray-600 hover:underline dark:text-gray-300">
                            Join as a provider
                        </Link>
                    </div>
                </div>

                {/* The nine building verticals (architectural design, trades,
                    renovation, equipment hire, emergency repair, ...) with the
                    listings and requests that really exist in each one. */}
                <VerticalGrid
                    slug="building-services"
                    title="Building verticals"
                    subtitle="Pick the part of the project you need - every vertical lists its own providers, prices and open briefs."
                />

                {/* Providers */}
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 className="font-bold text-gray-900 dark:text-white">Available providers ({filteredServices.length})</h2>
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search providers"
                                className="w-56 rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm dark:border-gray-600 dark:bg-gray-800"
                            />
                        </div>
                        <select
                            value={trade}
                            onChange={(e) => setTrade(e.target.value)}
                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm capitalize dark:border-gray-600 dark:bg-gray-800"
                        >
                            {TRADES.map((type) => <option key={type} value={type}>{type === 'all' ? 'All trades' : type}</option>)}
                        </select>
                    </div>
                </div>
                {filteredServices.length === 0 ? (
                    <div className="mb-8 rounded-xl border border-dashed border-gray-300 p-12 text-center dark:border-gray-600">
                        <Wrench className="mx-auto mb-3 h-9 w-9 text-gray-300" />
                        <p className="text-sm text-gray-500">No providers match this search.</p>
                    </div>
                ) : (
                    <div className="mb-10 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {filteredServices.map((w) => (
                            <div key={w.id} className="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                                <div className="mb-2 flex items-start justify-between">
                                    <span className="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full bg-orange-100">
                                        <Image
                                            src={w.avatar_url ?? null}
                                            alt={w.full_name}
                                            className="h-10 w-10 rounded-full object-cover"
                                            fallbackNode={<HardHat className="h-5 w-5 text-orange-600" />}
                                        />
                                    </span>
                                    {Number(w.rating ?? 0) > 0 && (
                                        <span className="flex items-center gap-1 text-sm font-medium text-gray-900 dark:text-white">
                                            <Star className="h-4 w-4 fill-yellow-400 text-yellow-400" /> {Number(w.rating).toFixed(1)}
                                        </span>
                                    )}
                                </div>
                                <h3 className="font-semibold text-gray-900 dark:text-white">{w.full_name}</h3>
                                <p className="text-xs capitalize text-gray-500">{String(w.worker_type).replace('_', ' ')}</p>
                                {w.bio && <p className="mt-1.5 line-clamp-2 text-xs text-gray-500">{w.bio}</p>}
                                <div className="mt-3 flex items-center gap-3 text-[11px] text-gray-400">
                                    {w.hourly_rate && <span>{formatPrice(Number(w.hourly_rate))}/hr</span>}
                                    <span>{w.experience_years ?? 0} yrs exp</span>
                                    <span>{w.completed_jobs ?? 0} jobs</span>
                                </div>
                                <Button
                                    fullWidth
                                    className="mt-4"
                                    onClick={() => openBooking(w)}
                                >
                                    Request this provider
                                </Button>
                            </div>
                        ))}
                    </div>
                )}

                {/* Admin-created services (spec 100: auto-discoverable) */}
                <h2 className="mb-4 font-bold text-gray-900 dark:text-white">Building services ({serviceDefs.length})</h2>
                {serviceDefs.length === 0 ? (
                    <p className="mb-10 rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-400 dark:bg-gray-700/40">
                        No bookable services published yet.
                    </p>
                ) : (
                    <div className="mb-10 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {serviceDefs.map((svc) => (
                            <div key={svc.id} className="flex flex-col rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                                <div className="mb-2 flex items-start justify-between gap-2">
                                    <h3 className="font-semibold text-gray-900 dark:text-white">{svc.name}</h3>
                                    <div className="flex shrink-0 gap-1">
                                        {svc.requires_booking && (
                                            <span className="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-medium text-blue-700">Booking required</span>
                                        )}
                                        {svc.requires_payment && (
                                            <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-700">Payment required</span>
                                        )}
                                    </div>
                                </div>
                                {svc.description && <p className="line-clamp-2 text-xs text-gray-500">{svc.description}</p>}
                                <div className="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-gray-400">
                                    {svc.provider && <span>{svc.provider}</span>}
                                    {svc.location && <span>{svc.location}</span>}
                                    {svc.availability?.days && <span>{svc.availability.days}{svc.availability.hours ? ` · ${svc.availability.hours}` : ''}</span>}
                                </div>
                                <div className="mt-3 flex items-center justify-between">
                                    <span className="text-sm font-semibold text-orange-600">
                                        {formatPrice(Number(svc.base_price))}
                                        <span className="text-xs font-normal text-gray-400"> / {svc.pricing_mode}</span>
                                    </span>
                                    <Button
                                        size="sm"
                                        onClick={() => openServiceBooking(svc)}
                                    >
                                        Book service
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {/* Building Materials catalogue (purchasable via cart/checkout) */}
                <h2 className="mb-4 font-bold text-gray-900 dark:text-white">Building Materials</h2>
                {materialsBusy ? (
                    <p className="mb-10 rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-400 dark:bg-gray-700/40">Loading materials…</p>
                ) : !materials ? (
                    <p className="mb-10 rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-400 dark:bg-gray-700/40">
                        No building materials published yet.
                    </p>
                ) : materials.data.length === 0 ? (
                    <p className="mb-10 rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-400 dark:bg-gray-700/40">
                        No building materials published yet.
                    </p>
                ) : (
                    <>
                        <p className="mb-3 text-sm text-gray-500">
                            Cement, blocks, roofing, tiles, paint and supplies — add to cart and check out.
                        </p>
                        <div className="mb-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            {materials.data.map((m) => (
                                <div key={m.id} className="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                                    <div className="relative aspect-square overflow-hidden rounded-t-lg bg-gray-100 mb-3">
                                        {m.image_url ? (
                                            <img src={m.image_url} alt={m.name} className="h-full w-full object-cover" />
                                        ) : (
                                            <div className="flex h-full items-center justify-center text-gray-400 text-xs">No image</div>
                                        )}
                                    </div>
                                    <h3 className="text-sm font-semibold text-gray-900 dark:text-white line-clamp-1">{m.name}</h3>
                                    <p className="mt-1 text-xs text-gray-500 capitalize">{m.subcategory ?? 'Building Materials'}</p>
                                    <div className="mt-3 flex items-center justify-between">
                                        <span className="text-lg font-bold text-orange-600">
                                            {formatPrice(Number(m.price))}
                                        </span>
                                        <span className="text-xs text-gray-500">{m.currency}</span>
                                    </div>
                                    <p className="mt-1 text-xs text-gray-500">
                                        {m.specifications?.['unit_of_sale'] ? String(m.specifications['unit_of_sale']) : 'piece'} ·
                                        {m.stock_quantity} in stock
                                    </p>
                                    <Button
                                        size="sm"
                                        disabled={m.stock_quantity === 0 || !m.is_active}
                                        onClick={() => {
                                            void api.post('/api/cart/items', { product_id: m.id, quantity: 1 });
                                            toast.success('Added to cart');
                                        }}
                                    >
                                        {m.stock_quantity === 0 ? 'Out of stock' : 'Add to cart'}
                                    </Button>
                                </div>
                            ))}
                        </div>
                        {materials.meta.last_page > 1 && (
                            <p className="mt-3 text-xs text-gray-500">
                                Page {materials.meta.current_page} of {materials.meta.last_page}
                            </p>
                        )}
                    </>
                )}

                <div className="mb-10 rounded-xl border border-blue-200 bg-blue-50 p-5 dark:border-blue-900 dark:bg-blue-950/30">
                    <h2 className="font-bold text-gray-900 dark:text-white">Planning a larger project?</h2>
                    <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Post a brief through EverythingNeed and receive competing quotes from building providers.
                    </p>
                    <div className="mt-3 flex flex-wrap gap-3">
                        <Link href="/needs/create?category=building-trades&title=Building%20trades%20project" className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            Post a trades project
                        </Link>
                        <Link href="/needs/create?category=building-contractors&title=Building%20contracting%20project" className="rounded-lg border border-blue-300 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-700 dark:text-blue-300 dark:hover:bg-blue-900/30">
                            Post a contracting project
                        </Link>
                        <Link href="/needs/cost-guides" className="rounded-lg border border-blue-300 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-700 dark:text-blue-300 dark:hover:bg-blue-900/30">
                            Compare cost guides
                        </Link>
                    </div>
                </div>

                {/* My bookings */}
                <h2 className="mb-4 flex items-center gap-2 font-bold text-gray-900 dark:text-white"><ClipboardList className="h-5 w-5" /> My bookings</h2>
                {myBookings.length === 0 ? (
                    <p className="rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-400 dark:bg-gray-700/40">No building-service bookings yet.</p>
                ) : (
                    <div className="space-y-2">
                        {myBookings.map((b) => (
                            <Link
                                key={b.id}
                                href={`/building-services/bookings/${b.id}`}
                                className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white p-4 hover:border-orange-300 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800"
                                data-testid={`building-booking-${b.id}`}
                            >
                                <div>
                                    <p className="text-sm font-medium capitalize text-gray-900 dark:text-white">{String(b.worker_type).replace('_', ' ')}{b.service_category ? ` — ${b.service_category}` : ''}</p>
                                    <p className="mt-0.5 flex items-center gap-2 text-xs text-gray-500">
                                        <CalendarClock className="h-3.5 w-3.5" /> {b.scheduled_date}{b.scheduled_time ? ` ${b.scheduled_time}` : ''}
                                        · <MapPin className="h-3.5 w-3.5" /> {b.address}
                                    </p>
                                </div>
                                <div className="flex items-center gap-3">
                                    {b.quoted_price != null ? (
                                        <span className="text-sm font-semibold text-orange-600">{formatCurrency(Number(b.quoted_price), b.currency || 'USD')}</span>
                                    ) : b.estimated_cost != null ? (
                                        <span className="text-sm font-semibold text-orange-600">{formatPrice(Number(b.estimated_cost))}</span>
                                    ) : null}
                                    <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${bookingStatusStyles[b.status] ?? ''}`}>{b.status}</span>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}

                {/* My service bookings (admin-created services) */}
                {serviceBookings.length > 0 && (
                    <>
                        <h2 className="mb-4 flex items-center gap-2 font-bold text-gray-900 dark:text-white"><ClipboardList className="h-5 w-5" /> My service bookings</h2>
                        <div className="mb-10 space-y-2">
                            {serviceBookings.map((b) => (
                                <div key={b.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                                    <div>
                                        <p className="text-sm font-medium text-gray-900 dark:text-white">{b.service?.name ?? 'Service'} <span className="font-mono text-xs text-gray-400">({b.booking_number})</span></p>
                                        <p className="mt-0.5 text-xs text-gray-500">{new Date(b.created_at).toLocaleString()}</p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-sm font-semibold text-orange-600">{formatPrice(Number(b.amount))}</span>
                                        <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${bookingStatusStyles[b.status] ?? ''}`}>{b.status}</span>
                                        <span className="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">{b.payment_status}</span>
                                        {b.payment_status === 'unpaid' && Number(b.amount) > 0 && b.status !== 'cancelled' && (
                                            <Button
                                                size="sm"
                                                onClick={() => setPayTarget(b)}
                                            >
                                                Pay now
                                            </Button>
                                        )}
                                        {(b.status === 'pending' || b.status === 'confirmed') && (
                                            <Button
                                                variant="danger"
                                                size="sm"
                                                onClick={() => void cancelServiceBooking(b)}
                                            >
                                                Cancel
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </>
                )}

                {/* Booking modal */}
                {selected && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div className="absolute inset-0 bg-black/50" onClick={() => setSelected(null)} />
                        <form onSubmit={book} className="relative w-full max-w-md space-y-3 rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-700 dark:bg-gray-800">
                            <div className="flex items-center justify-between">
                                <h2 className="flex items-center gap-2 font-bold text-gray-900 dark:text-white"><Briefcase className="h-5 w-5 text-orange-600" /> Book {selected.full_name}</h2>
                            </div>
                            <input required type="date" data-testid="bs-date" value={form.scheduled_date} min={new Date().toISOString().slice(0, 10)} onChange={(e) => setForm((f) => ({ ...f, scheduled_date: e.target.value }))} className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                            <input type="time" data-testid="bs-time" value={form.scheduled_time} onChange={(e) => setForm((f) => ({ ...f, scheduled_time: e.target.value }))} className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                            <textarea required data-testid="bs-address" rows={2} value={form.address} onChange={(e) => setForm((f) => ({ ...f, address: e.target.value }))} placeholder="Site address" className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                            <textarea data-testid="bs-description" rows={2} value={form.description} onChange={(e) => setForm((f) => ({ ...f, description: e.target.value }))} placeholder="Describe the work…" className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                            <div className="flex justify-end gap-2 pt-1">
                                <Button type="button" variant="ghost" size="sm" onClick={() => setSelected(null)}>Cancel</Button>
                                <Button type="submit" size="sm" data-testid="bs-submit" disabled={busy}>
                                    {busy ? 'Sending…' : 'Send request'}
                                </Button>
                            </div>
                        </form>
                    </div>
                )}

                {/* Admin service booking modal (form -> pay) */}
                {bookTarget && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div className="absolute inset-0 bg-black/50" onClick={() => !serviceBusy && setBookTarget(null)} />
                        <div className="relative w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-700 dark:bg-gray-800">
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className="flex items-center gap-2 font-bold text-gray-900 dark:text-white">
                                    <ClipboardList className="h-5 w-5 text-orange-600" />
                                    {bookStep === 'form' ? `Book ${bookTarget.name}` : 'Complete payment'}
                                </h2>
                                <Button type="button" variant="icon" iconOnly size="sm" onClick={() => setBookTarget(null)} aria-label="Close">✕</Button>
                            </div>

                            {bookStep === 'form' ? (
                                <div className="space-y-3">
                                    <p className="text-xs text-gray-500">
                                        {formatPrice(Number(bookTarget.base_price))} · {bookTarget.pricing_mode}
                                        {bookTarget.cancellation_rules ? ` · ${bookTarget.cancellation_rules}` : ''}
                                    </p>
                                    {(bookTarget.booking_fields ?? []).map((f) => (
                                        <label key={f.label} className="block text-sm">
                                            <span className="text-xs text-gray-500">{f.label}{f.required ? ' *' : ''}</span>
                                            <input
                                                required={f.required}
                                                value={serviceAnswers[f.label] ?? ''}
                                                onChange={(e) => setServiceAnswers((a) => ({ ...a, [f.label]: e.target.value }))}
                                                className="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                            />
                                        </label>
                                    ))}
                                    <textarea
                                        rows={2}
                                        value={serviceNotes}
                                        onChange={(e) => setServiceNotes(e.target.value)}
                                        placeholder="Notes for the provider (optional)"
                                        className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                    />
                                    <div className="flex justify-end gap-2 pt-1">
                                        <Button type="button" variant="ghost" size="sm" onClick={() => setBookTarget(null)}>Cancel</Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => void submitServiceBooking()}
                                            disabled={serviceBusy}
                                        >
                                            {serviceBusy ? 'Booking…' : 'Book'}
                                        </Button>
                                    </div>
                                </div>
                            ) : createdBooking ? (
                                <PaySheet
                                    endpoint={`/api/services/bookings/${createdBooking.id}/pay`}
                                    amount={Number(createdBooking.amount)}
                                    title={`Pay for ${createdBooking.booking_number}`}
                                    onPaid={() => {
                                        setBookTarget(null);
                                        void loadServiceBookings();
                                    }}
                                />
                            ) : null}
                        </div>
                    </div>
                )}

                {/* Pay an existing service booking */}
                {payTarget && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div className="absolute inset-0 bg-black/50" onClick={() => setPayTarget(null)} />
                        <div className="relative w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-700 dark:bg-gray-800">
                            <PaySheet
                                endpoint={`/api/services/bookings/${payTarget.id}/pay`}
                                amount={Number(payTarget.amount)}
                                title={`Pay for ${payTarget.booking_number}`}
                                onPaid={() => {
                                    setPayTarget(null);
                                    void loadServiceBookings();
                                }}
                            />
                        </div>
                    </div>
                )}

                <section className="rounded-xl border border-primary/30 bg-primary/5 p-5 text-center">
                    <h2 className="text-base font-bold text-foreground">Can't find the service you need?</h2>
                    <p className="mt-1 text-sm text-muted-foreground max-w-2xl mx-auto">
                        Request Your Need describing what you need. Our admin will check availability and publish it for providers to see.
                    </p>
                    <Link href="/needs/request?category=building-services" className="mt-3 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                        Request Your Need
                    </Link>
                </section>
            </div>
        </AppLayout>
    );
}
