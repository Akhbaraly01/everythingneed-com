import { Head, Link, usePage } from '@inertiajs/react';
import MarketplaceLayout from '@/layouts/MarketplaceLayout';
import { api } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import Image from '@/components/shared/Image';
import { useEffect, useState } from 'react';
import {
    MapPin, Fuel as FuelIcon, Calendar, Phone, ChevronLeft,
    Truck, Wrench, Eye as EyeIcon, Package, Shield, Users, Weight,
    HelpCircle, CheckCircle2, Hash,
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
    service_history: string | null;
    description: string | null;
    image_url: string | null;
    images: string[] | null;
    video_url: string | null;
    specifications: Record<string, unknown> | null;
    is_active: boolean;
    is_sold: boolean;
    vendor: { id: string; store_name: string } | null;
    created_at: string;
}

const CONDITION_LABELS: Record<string, string> = {
    new: 'New',
    used: 'Used',
    certified_pre_owned: 'Certified Pre-Owned',
    salvage: 'Salvage',
};

const FUEL_LABELS: Record<string, string> = {
    petrol: 'Petrol', diesel: 'Diesel', electric: 'Electric', hybrid: 'Hybrid', cng: 'CNG',
};

const TRANSMISSION_LABELS: Record<string, string> = {
    manual: 'Manual', automatic: 'Automatic', cvt: 'CVT',
};

const VEHICLE_TYPE_LABELS: Record<string, string> = {
    car: 'Car', suv: 'SUV', truck: 'Truck/Lorry', van: 'Van', bus: 'Bus',
    motorcycle: 'Motorcycle', tricycle: 'Tricycle', tractor: 'Tractor',
    heavy_machinery: 'Heavy Machinery', trailer: 'Trailer',
};

const CarFallback = ({ className }: { className?: string }) => (
    <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.127-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.127-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
    </svg>
);

interface VehicleShowProps {
    vehicle?: Vehicle;
    vehicle_id?: string;
}

export default function VehicleShow({ vehicle: vehicleProp, vehicle_id }: VehicleShowProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } | null } };
    const [vehicle, setVehicle] = useState<Vehicle | null>(vehicleProp ?? null);
    const [loading, setLoading] = useState(!vehicleProp && !!vehicle_id);
    const [activeImage, setActiveImage] = useState(0);

    useEffect(() => {
        if (vehicleProp) {
            setVehicle(vehicleProp);
            setLoading(false);
            return;
        }
        if (vehicle_id) {
            api.get<{ data: Vehicle }>(`/api/vehicles/${vehicle_id}`).then((res) => {
                setVehicle(res.data ?? null);
            }).catch(() => setVehicle(null)).finally(() => setLoading(false));
        }
    }, [vehicleProp, vehicle_id]);

    if (loading) {
        return (
            <MarketplaceLayout title="Loading…">
                <div className="p-12 text-center text-muted-foreground">Loading vehicle details…</div>
            </MarketplaceLayout>
        );
    }

    if (!vehicle) {
        return (
            <MarketplaceLayout title="Not Found">
                <div className="p-8 sm:p-12 text-center">
                    <h2 className="text-xl font-semibold text-foreground">Vehicle not found</h2>
                    <p className="text-muted-foreground mt-1">The vehicle may have been removed or sold.</p>
                    <Link href="/vehicles" className="mt-4 inline-flex items-center gap-2 text-primary hover:underline">
                        <ChevronLeft className="h-4 w-4" /> Browse all vehicles
                    </Link>
                </div>
            </MarketplaceLayout>
        );
    }

    const allImages = [vehicle.image_url, ...(vehicle.images ?? [])].filter(Boolean) as string[];
    const specs = vehicle.specifications ?? {};

    return (
        <MarketplaceLayout title={vehicle.title}>
            <Head title={vehicle.title} />
            <div className="container mx-auto space-y-6 px-3 py-4 sm:px-4 sm:py-6">
                {/* Breadcrumb */}
                <nav className="flex items-center gap-2 text-xs text-muted-foreground">
                    <Link href="/vehicles" className="hover:text-primary hover:underline">Vehicles</Link>
                    <ChevronLeft className="h-3 w-3 rotate-180" />
                    <span className="text-foreground truncate">{vehicle.title}</span>
                </nav>

                <div className="flex flex-col lg:flex-row gap-6">
                    {/* Image Gallery */}
                    <div className="lg:w-3/5">
                        <div className="relative aspect-video sm:aspect-[4/3] rounded-xl overflow-hidden bg-muted">
                            {allImages[activeImage] ? (
                                <Image
                                    src={allImages[activeImage]}
                                    alt={vehicle.title}
                                    className="h-full w-full object-cover"
                                    fallbackNode={<div className="h-full flex items-center justify-center"><CarFallback className="h-16 w-16 text-muted-foreground" /></div>}
                                />
                            ) : (
                                <div className="h-full flex items-center justify-center">
                                    <CarFallback className="h-16 w-16 text-muted-foreground" />
                                </div>
                            )}
                            {vehicle.is_sold && (
                                <span className="absolute inset-0 flex items-center justify-center bg-black/50">
                                    <span className="bg-red-500/90 px-3 py-1.5 rounded text-sm font-semibold text-white">Sold</span>
                                </span>
                            )}
                            {vehicle.vehicle_type && (
                                <span className="absolute top-3 left-3 bg-blue-500/90 px-2.5 py-1 rounded text-xs font-semibold text-white">
                                    {VEHICLE_TYPE_LABELS[vehicle.vehicle_type] ?? vehicle.vehicle_type}
                                </span>
                            )}
                        </div>
                        {allImages.length > 1 && (
                            <div className="mt-3 flex gap-2 overflow-x-auto pb-2">
                                {allImages.map((img, i) => (
                                    <button
                                        key={i}
                                        onClick={() => setActiveImage(i)}
                                        className={`flex-shrink-0 h-16 w-24 rounded-lg overflow-hidden border-2 cursor-pointer ${activeImage === i ? 'border-primary' : 'border-border'}`}
                                    >
                                        <img src={img} alt="" className="h-full w-full object-cover" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* Vehicle Info Sidebar */}
                    <div className="lg:w-2/5 space-y-5">
                        {/* Title & Price */}
                        <div>
                            <h1 className="text-xl sm:text-2xl font-bold text-foreground">{vehicle.title}</h1>
                            <p className="mt-1 text-sm text-muted-foreground capitalize">
                                {vehicle.year} {vehicle.make} {vehicle.model}
                                {vehicle.trim && ` • ${vehicle.trim}`}
                            </p>
                            {vehicle.vin && (
                                <p className="mt-1 text-xs font-mono text-muted-foreground flex items-center gap-1">
                                    <Hash className="h-3 w-3" /> VIN: {vehicle.vin}
                                </p>
                            )}
                            <div className="mt-3 rounded-lg border border-border bg-muted/30 p-4">
                                <div className="flex items-baseline gap-2">
                                    <span className="text-2xl sm:text-3xl font-bold text-foreground">
                                        {formatCurrency(Number(vehicle.price), vehicle.currency)}
                                    </span>
                                    {vehicle.is_negotiable && (
                                        <span className="rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">Negotiable</span>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* Quick Specs */}
                        <div className="grid grid-cols-2 gap-2">
                            <SpecCard icon={Calendar} label="Year" value={String(vehicle.year)} />
                            <SpecCard icon={EyeIcon} label="Condition" value={CONDITION_LABELS[vehicle.condition] ?? vehicle.condition} />
                            {vehicle.fuel_type && <SpecCard icon={FuelIcon} label="Fuel" value={FUEL_LABELS[vehicle.fuel_type] ?? vehicle.fuel_type} />}
                            {vehicle.transmission && <SpecCard icon={Truck} label="Transmission" value={TRANSMISSION_LABELS[vehicle.transmission] ?? vehicle.transmission} />}
                            {vehicle.color && <SpecCard icon={EyeIcon} label="Color" value={vehicle.color} />}
                            {vehicle.mileage_km != null && <SpecCard icon={MapPin} label="Mileage" value={`${vehicle.mileage_km.toLocaleString()} km`} />}
                            {vehicle.seating_capacity && <SpecCard icon={Users} label="Seats" value={String(vehicle.seating_capacity)} />}
                            {vehicle.load_capacity_kg && <SpecCard icon={Weight} label="Load Capacity" value={`${Number(vehicle.load_capacity_kg).toLocaleString()} kg`} />}
                            {vehicle.engine_cc && <SpecCard icon={Truck} label="Engine" value={vehicle.engine_cc} />}
                            {vehicle.registration_status && <SpecCard icon={Shield} label="Registration" value={vehicle.registration_status.replace(/_/g, ' ')} />}
                        </div>

                        {/* Location & Seller */}
                        <div className="flex items-center gap-2 rounded-md px-3 py-2 bg-background border border-border">
                            <MapPin className="h-4 w-4 text-muted-foreground" />
                            <span className="text-sm text-muted-foreground">{vehicle.location}</span>
                        </div>

                        {vehicle.vendor && (
                            <div className="rounded-lg border border-border bg-card p-4">
                                <h3 className="text-sm font-semibold text-foreground mb-2">Seller</h3>
                                <div className="flex items-center gap-3">
                                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-muted">
                                        <CarFallback className="h-5 w-5 text-muted-foreground" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold text-foreground">{vehicle.vendor.store_name}</p>
                                        <p className="text-xs text-muted-foreground">Verified provider</p>
                                    </div>
                                </div>
                            </div>
                        )}

                        {/* Actions */}
                        <div className="space-y-2">
                            {auth?.user && !vehicle.is_sold ? (
                                <>
                                    <Link href={`/vehicles/${vehicle.id}/enquiry`} className="w-full flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                                        <Phone className="h-4 w-4" /> Make an Enquiry
                                    </Link>
                                    <Link href={`/vehicles/${vehicle.id}/inspection`} className="w-full flex items-center justify-center gap-2 rounded-md border border-input bg-background px-4 py-2.5 text-sm font-semibold text-foreground hover:bg-muted">
                                        <Calendar className="h-4 w-4" /> Request Inspection
                                    </Link>
                                </>
                            ) : vehicle.is_sold ? (
                                <div className="rounded-md bg-amber-50/50 px-3 py-2 text-xs text-amber-700 text-center">
                                    This vehicle has been sold.
                                </div>
                            ) : (
                                <div className="rounded-md bg-muted/50 px-3 py-2 text-xs text-muted-foreground text-center">
                                    Please sign in to enquire about this vehicle.
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* Description */}
                {vehicle.description && (
                    <section className="rounded-xl border border-border bg-card p-5 sm:p-6 shadow-sm">
                        <h2 className="text-base sm:text-lg font-bold text-foreground mb-3">Description</h2>
                        <p className="text-sm text-muted-foreground whitespace-pre-wrap">{vehicle.description}</p>
                    </section>
                )}

                {/* Additional Details */}
                <section className="rounded-xl border border-border bg-card p-5 sm:p-6 shadow-sm">
                    <h2 className="text-base sm:text-lg font-bold text-foreground mb-4">Vehicle Details</h2>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {vehicle.warranty_info && (
                            <DetailRow icon={Shield} label="Warranty" value={vehicle.warranty_info} />
                        )}
                        {vehicle.service_history && (
                            <DetailRow icon={CheckCircle2} label="Service History" value={vehicle.service_history} />
                        )}
                        {vehicle.body_type && (
                            <DetailRow icon={Truck} label="Body Type" value={vehicle.body_type.replace(/_/g, ' ')} />
                        )}
                        {vehicle.trim && (
                            <DetailRow icon={Truck} label="Trim" value={vehicle.trim} />
                        )}
                        {Object.entries(specs).map(([key, val]) => (
                            <DetailRow key={key} icon={Package} label={key.replace(/_/g, ' ')} value={String(val)} />
                        ))}
                    </div>
                </section>

                {/* Related Services */}
                <section className="rounded-xl border border-border bg-card p-5 sm:p-6 shadow-sm">
                    <h2 className="text-base sm:text-lg font-bold text-foreground mb-4">Related Services</h2>
                    <div className="grid gap-3 sm:grid-cols-3">
                        <Link href="/vehicles/repair" className="flex items-center gap-3 rounded-lg border border-border p-4 hover:border-primary hover:shadow-sm transition">
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                                <Wrench className="h-5 w-5 text-blue-600" />
                            </div>
                            <div>
                                <p className="text-sm font-semibold text-foreground">Repair &amp; Maintenance</p>
                                <p className="text-xs text-muted-foreground">Book a service</p>
                            </div>
                        </Link>
                        <Link href="/vehicles/spare-parts" className="flex items-center gap-3 rounded-lg border border-border p-4 hover:border-primary hover:shadow-sm transition">
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                                <Package className="h-5 w-5 text-blue-600" />
                            </div>
                            <div>
                                <p className="text-sm font-semibold text-foreground">Spare Parts</p>
                                <p className="text-xs text-muted-foreground">Browse parts catalogue</p>
                            </div>
                        </Link>
                        <Link href="/needs/request?category=vehicles" className="flex items-center gap-3 rounded-lg border border-border p-4 hover:border-primary hover:shadow-sm transition">
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                                <HelpCircle className="h-5 w-5 text-blue-600" />
                            </div>
                            <div>
                                <p className="text-sm font-semibold text-foreground">Request Your Need</p>
                                <p className="text-xs text-muted-foreground">Can't find it? Request Your Need</p>
                            </div>
                        </Link>
                    </div>
                </section>
            </div>
        </MarketplaceLayout>
    );
}

function SpecCard({ icon: Icon, label, value }: { icon: typeof Calendar; label: string; value: string }) {
    return (
        <div className="flex items-center gap-2 rounded-md px-2.5 py-2 bg-background border border-border">
            <Icon className="h-4 w-4 text-muted-foreground flex-shrink-0" />
            <div className="min-w-0">
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="text-sm text-foreground capitalize truncate">{value}</p>
            </div>
        </div>
    );
}

function DetailRow({ icon: Icon, label, value }: { icon: typeof Calendar; label: string; value: string }) {
    return (
        <div className="flex items-start gap-2 rounded-md px-3 py-2 bg-background border border-border">
            <Icon className="h-4 w-4 text-muted-foreground mt-0.5 flex-shrink-0" />
            <div>
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="text-sm text-foreground">{value}</p>
            </div>
        </div>
    );
}
