import { Head, Link, usePage } from '@inertiajs/react';
import MarketplaceLayout from '@/layouts/MarketplaceLayout';
import { api } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import Image from '@/components/shared/Image';
import { Button } from '@/components/shared/Button';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import {
    Search, MapPin, Filter, ArrowRight, ChevronLeft, ChevronRight,
    Wrench, Package, HelpCircle,
    Car as CarIcon, Truck as TruckIcon, Bike as BikeIcon, Bus as BusIcon,
    Tractor, Cog, TrendingUp,
} from 'lucide-react';

interface Vehicle {
    id: string;
    title: string;
    make: string;
    model: string;
    year: number;
    condition: string;
    vehicle_type: string | null;
    body_type: string | null;
    color: string | null;
    trim: string | null;
    mileage_km: number | null;
    fuel_type: string | null;
    transmission: string | null;
    engine_cc: string | null;
    seating_capacity: number | null;
    load_capacity_kg: number | null;
    registration_status: string | null;
    vin: string | null;
    location: string;
    price: number;
    currency: string;
    is_negotiable: boolean;
    warranty_info: string | null;
    description: string | null;
    image_url: string | null;
    images: string[] | null;
    is_active: boolean;
    is_sold: boolean;
    vendor: { id: string; store_name: string } | null;
    created_at: string;
}

interface VehiclesPageProps {
    vehicles?: Vehicle[];
    meta?: { current_page: number; last_page: number; per_page: number; total: number };
    filters?: {
        conditions: string[];
        vehicle_types: string[];
        vehicle_type_labels: Record<string, string>;
        body_types: string[];
        currency: string;
    };
}

const CONDITION_LABELS: Record<string, string> = {
    new: 'New',
    used: 'Used',
    certified_pre_owned: 'Certified Pre-Owned',
    salvage: 'Salvage',
};

const FUEL_LABELS: Record<string, string> = {
    petrol: 'Petrol',
    diesel: 'Diesel',
    electric: 'Electric',
    hybrid: 'Hybrid',
    cng: 'CNG',
};

const VEHICLE_TYPE_ICONS: Record<string, typeof CarIcon> = {
    car: CarIcon,
    suv: CarIcon,
    truck: TruckIcon,
    van: TruckIcon,
    bus: BusIcon,
    motorcycle: BikeIcon,
    tricycle: BikeIcon,
    tractor: Tractor,
    heavy_machinery: Cog,
    trailer: TruckIcon,
};

const CarFallback = ({ className }: { className?: string }) => (
    <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.127-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.127-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
    </svg>
);

export default function VehiclesIndex({ vehicles: initialVehicles = [], meta: initialMeta, filters: initialFilters }: VehiclesPageProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } | null } };

    const [vehicles, setVehicles] = useState<Vehicle[]>(initialVehicles);
    const [meta, setMeta] = useState(initialMeta ?? { current_page: 1, last_page: 1, per_page: 15, total: initialVehicles.length });
    const [filters, setFilters] = useState(initialFilters ?? {
        conditions: ['new', 'used', 'certified_pre_owned', 'salvage'],
        vehicle_types: ['car', 'suv', 'truck', 'van', 'bus', 'motorcycle', 'tricycle', 'tractor', 'heavy_machinery', 'trailer'],
        vehicle_type_labels: {},
        body_types: [],
        currency: 'USD',
    });

    const [search, setSearch] = useState('');
    const [vehicleType, setVehicleType] = useState('');
    const [make, setMake] = useState('');
    const [condition, setCondition] = useState('');
    const [fuelType, setFuelType] = useState('');
    const [transmission, setTransmission] = useState('');
    const [minPrice, setMinPrice] = useState('');
    const [maxPrice, setMaxPrice] = useState('');
    const [location, setLocation] = useState('');
    const [isNegotiable, setIsNegotiable] = useState('');
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(false);
    const [showFilters, setShowFilters] = useState(false);

    const fetchVehicles = useCallback(async (pageNum: number) => {
        setLoading(true);
        try {
            const params = new URLSearchParams();
            params.set('page', String(pageNum));
            params.set('per_page', '15');
            if (search) params.set('search', search);
            if (vehicleType) params.set('vehicle_type', vehicleType);
            if (make) params.set('make', make);
            if (condition) params.set('condition', condition);
            if (fuelType) params.set('fuel_type', fuelType);
            if (transmission) params.set('transmission', transmission);
            if (minPrice) params.set('min_price', minPrice);
            if (maxPrice) params.set('max_price', maxPrice);
            if (location) params.set('location', location);
            if (isNegotiable) params.set('is_negotiable', isNegotiable);

            const res = await api.get<{
                data: Vehicle[];
                meta: typeof meta;
                filters: typeof filters;
            }>(`/api/vehicles?${params.toString()}`);
            const data = res;
            setVehicles(data.data ?? []);
            if (data.meta) setMeta(data.meta);
            if (data.filters) setFilters(data.filters);
        } catch {
            toast.error('Failed to load vehicles');
        } finally {
            setLoading(false);
        }
    }, [search, vehicleType, make, condition, fuelType, transmission, minPrice, maxPrice, location, isNegotiable]);

    useEffect(() => {
        const timer = setTimeout(() => fetchVehicles(1), 350);
        return () => clearTimeout(timer);
    }, [fetchVehicles]);

    const handlePageChange = (newPage: number) => {
        if (newPage < 1 || newPage > meta.last_page) return;
        setPage(newPage);
        fetchVehicles(newPage);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const vehicleTypeOptions = filters.vehicle_types.map((t) => ({
        value: t,
        label: (filters.vehicle_type_labels ?? {})[t] ?? t,
    }));

    return (
        <MarketplaceLayout title="Vehicle Sales & Services">
            <Head title="Vehicle Sales & Services" />
            <div className="container mx-auto space-y-6 px-3 py-4 sm:px-4 sm:py-6">
                {/* Hero */}
                <section className="rounded-xl border border-border bg-gradient-to-br from-blue-50/50 to-card p-5 sm:p-6 shadow-sm">
                    <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div>
                            <h1 className="text-xl sm:text-2xl font-bold text-foreground">Vehicle Sales &amp; Services</h1>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Buy, sell, inspect and service any vehicle type — cars, trucks, motorcycles, tractors, buses &amp; heavy machinery.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Link href="/vehicles/repair" className="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                                <Wrench className="h-4 w-4" /> Repair Service
                            </Link>
                            <Link href="/vehicles/spare-parts" className="inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-semibold text-foreground hover:bg-muted">
                                <Package className="h-4 w-4" /> Spare Parts
                            </Link>
                        </div>
                    </div>
                </section>

                {/* Vehicle Type Browse */}
                <section>
                    <h2 className="text-base sm:text-lg font-bold text-foreground mb-3">Browse by Vehicle Type</h2>
                    <div className="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-10 gap-2 sm:gap-3">
                        <button
                            onClick={() => setVehicleType('')}
                            className={`flex flex-col items-center gap-1 rounded-lg border p-2 sm:p-3 text-center transition hover:shadow-md ${!vehicleType ? 'border-primary bg-primary/5' : 'border-border bg-card'}`}
                        >
                            <TrendingUp className="h-5 w-5 sm:h-6 sm:w-6 text-primary" />
                            <span className="text-xs font-medium text-foreground">All</span>
                        </button>
                        {vehicleTypeOptions.map((t) => {
                            const Icon = VEHICLE_TYPE_ICONS[t.value] ?? CarIcon;
                            return (
                                <button
                                    key={t.value}
                                    onClick={() => setVehicleType(t.value === vehicleType ? '' : t.value)}
                                    className={`flex flex-col items-center gap-1 rounded-lg border p-2 sm:p-3 text-center transition hover:shadow-md ${vehicleType === t.value ? 'border-primary bg-primary/5' : 'border-border bg-card'}`}
                                >
                                    <Icon className="h-5 w-5 sm:h-6 sm:w-6 text-muted-foreground" />
                                    <span className="text-xs font-medium text-foreground truncate w-full">{t.label}</span>
                                </button>
                            );
                        })}
                    </div>
                </section>

                {/* Search & Filters */}
                <section className="rounded-xl border border-border bg-card p-4 sm:p-5 shadow-sm">
                    <div className="flex flex-col gap-3">
                        <div className="flex gap-2">
                            <div className="flex-1">
                                <div className="relative">
                                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                                    <input
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="Search make, model, keyword…"
                                        className="w-full rounded-md border border-input bg-background pl-10 pr-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                    />
                                </div>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setShowFilters(!showFilters)}
                                className="lg:hidden"
                            >
                                <Filter className="h-4 w-4" /> Filters
                            </Button>
                        </div>

                        <div className={`grid gap-3 ${showFilters ? 'grid-cols-1' : 'hidden'} lg:grid-cols-4 lg:gap-3`}>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Make</label>
                                <input
                                    value={make}
                                    onChange={(e) => setMake(e.target.value)}
                                    placeholder="Toyota, Ford…"
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Condition</label>
                                <select
                                    value={condition}
                                    onChange={(e) => setCondition(e.target.value)}
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                >
                                    <option value="">Any condition</option>
                                    {filters.conditions.map((c) => (
                                        <option key={c} value={c}>{CONDITION_LABELS[c] ?? c}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Fuel Type</label>
                                <select
                                    value={fuelType}
                                    onChange={(e) => setFuelType(e.target.value)}
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                >
                                    <option value="">Any fuel</option>
                                    <option value="petrol">Petrol</option>
                                    <option value="diesel">Diesel</option>
                                    <option value="electric">Electric</option>
                                    <option value="hybrid">Hybrid</option>
                                    <option value="cng">CNG</option>
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Transmission</label>
                                <select
                                    value={transmission}
                                    onChange={(e) => setTransmission(e.target.value)}
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                >
                                    <option value="">Any transmission</option>
                                    <option value="manual">Manual</option>
                                    <option value="automatic">Automatic</option>
                                    <option value="cvt">CVT</option>
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Min Price</label>
                                <input
                                    type="number"
                                    value={minPrice}
                                    onChange={(e) => setMinPrice(e.target.value)}
                                    placeholder="0"
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Max Price</label>
                                <input
                                    type="number"
                                    value={maxPrice}
                                    onChange={(e) => setMaxPrice(e.target.value)}
                                    placeholder="∞"
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Location</label>
                                <input
                                    value={location}
                                    onChange={(e) => setLocation(e.target.value)}
                                    placeholder="City, country…"
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Negotiable</label>
                                <select
                                    value={isNegotiable}
                                    onChange={(e) => setIsNegotiable(e.target.value)}
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                >
                                    <option value="">Any</option>
                                    <option value="true">Negotiable only</option>
                                    <option value="false">Fixed price</option>
                                </select>
                            </div>
                        </div>

                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>
                                Showing {vehicles.length} of {meta.total} vehicles
                                {vehicleType && ` in ${(filters.vehicle_type_labels ?? {})[vehicleType] ?? vehicleType}`}
                            </span>
                            {(search || vehicleType || make || condition || fuelType || transmission || minPrice || maxPrice || location || isNegotiable) && (
                                <button
                                    onClick={() => {
                                        setSearch(''); setVehicleType(''); setMake(''); setCondition('');
                                        setFuelType(''); setTransmission(''); setMinPrice(''); setMaxPrice('');
                                        setLocation(''); setIsNegotiable('');
                                    }}
                                    className="text-primary hover:underline"
                                >
                                    Clear all filters
                                </button>
                            )}
                        </div>
                    </div>
                </section>

                {/* Vehicle Grid */}
                <section>
                    {loading && vehicles.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-border bg-muted/30 p-16 text-center">
                            <p className="text-sm text-muted-foreground">Loading vehicles…</p>
                        </div>
                    ) : vehicles.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-border bg-muted/30 p-8 sm:p-16 text-center">
                            <Search className="mx-auto mb-3 h-8 w-8 text-muted-foreground" />
                            <h3 className="font-medium text-foreground">No vehicles found</h3>
                            <p className="text-sm text-muted-foreground mt-1">
                                Try adjusting your filters or check back soon for new listings.
                            </p>
                            <Link
                                href="/needs/request?category=vehicles"
                                className="mt-4 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                            >
                                <HelpCircle className="h-4 w-4" /> Request Your Need
                            </Link>
                        </div>
                    ) : (
                        <div className="grid gap-3 sm:gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            {vehicles.map((v) => (
                                <Link
                                    key={v.id}
                                    href={`/vehicles/${v.id}`}
                                    className="group block rounded-xl border border-border bg-card p-3 sm:p-4 shadow-sm hover:shadow-md transition"
                                >
                                    <div className="relative aspect-video rounded-lg overflow-hidden bg-muted mb-3">
                                        {v.image_url ? (
                                            <Image
                                                src={v.image_url}
                                                alt={v.title}
                                                className="h-full w-full object-cover"
                                                fallbackNode={<div className="h-full flex items-center justify-center"><CarFallback className="h-12 w-12 text-muted-foreground" /></div>}
                                            />
                                        ) : (
                                            <div className="h-full flex items-center justify-center">
                                                <CarFallback className="h-12 w-12 text-muted-foreground" />
                                            </div>
                                        )}
                                        {v.is_sold && (
                                            <span className="absolute inset-0 flex items-center justify-center bg-black/40">
                                                <span className="bg-red-500/90 px-2 py-1 rounded text-xs font-semibold text-white">Sold</span>
                                            </span>
                                        )}
                                        {v.is_negotiable && !v.is_sold && (
                                            <span className="absolute top-2 right-2 bg-green-500/90 px-2 py-0.5 rounded text-xs font-semibold text-white">Negotiable</span>
                                        )}
                                        {v.vehicle_type && (
                                            <span className="absolute top-2 left-2 bg-blue-500/90 px-2 py-0.5 rounded text-xs font-medium text-white capitalize">
                                                {(filters.vehicle_type_labels ?? {})[v.vehicle_type] ?? v.vehicle_type}
                                            </span>
                                        )}
                                    </div>
                                    <div>
                                        <h3 className="font-semibold text-foreground group-hover:text-primary text-sm sm:text-base">{v.title}</h3>
                                        <p className="mt-0.5 text-xs sm:text-sm text-muted-foreground capitalize">
                                            {v.year} {v.make} {v.model}
                                        </p>
                                        <div className="mt-1.5 flex flex-wrap gap-1 text-xs">
                                            <span className="rounded px-1.5 py-0.5 bg-muted text-muted-foreground">{CONDITION_LABELS[v.condition] ?? v.condition}</span>
                                            {v.fuel_type && <span className="rounded px-1.5 py-0.5 bg-muted text-muted-foreground">{FUEL_LABELS[v.fuel_type] ?? v.fuel_type}</span>}
                                            {v.color && <span className="rounded px-1.5 py-0.5 bg-muted text-muted-foreground">{v.color}</span>}
                                        </div>
                                        <div className="mt-2 flex items-baseline gap-1">
                                            <span className="text-base sm:text-lg font-bold text-foreground">{formatCurrency(Number(v.price), v.currency)}</span>
                                        </div>
                                        <p className="mt-0.5 text-xs text-muted-foreground truncate flex items-center gap-1">
                                            <MapPin className="h-3 w-3" /> {v.location}
                                        </p>
                                        <div className="mt-2 flex items-center gap-2">
                                            <span className="flex items-center gap-1 text-xs text-primary hover:underline">
                                                View details <ArrowRight className="h-3 w-3" />
                                            </span>
                                            {auth?.user && !v.is_sold && (
                                                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                                    <Link href={`/vehicles/${v.id}/enquiry`} className="hover:text-primary hover:underline">Enquire</Link>
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </section>

                {/* Pagination */}
                {meta.last_page > 1 && (
                    <section className="flex justify-center pt-2">
                        <div className="flex items-center gap-2 text-sm">
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={page <= 1 || loading}
                                onClick={() => handlePageChange(page - 1)}
                            >
                                <ChevronLeft className="h-4 w-4" /> Prev
                            </Button>
                            <span className="text-muted-foreground">Page {page} of {meta.last_page}</span>
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={page >= meta.last_page || loading}
                                onClick={() => handlePageChange(page + 1)}
                            >
                                Next <ChevronRight className="h-4 w-4" />
                            </Button>
                        </div>
                    </section>
                )}

                {/* Request Your Need CTA */}
                <section className="rounded-xl border border-primary/30 bg-primary/5 p-5 sm:p-6 text-center">
                    <h2 className="text-base sm:text-lg font-bold text-foreground">Can't find what you're looking for?</h2>
                    <p className="mt-1 text-sm text-muted-foreground max-w-2xl mx-auto">
                        Request Your Need describing the vehicle you want. Our admin will check availability and publish it for providers worldwide to see.
                    </p>
                    <Link
                        href="/needs/request?category=vehicles"
                        className="mt-3 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                    >
                        <HelpCircle className="h-4 w-4" /> Request Your Need
                    </Link>
                </section>
            </div>
        </MarketplaceLayout>
    );
}
