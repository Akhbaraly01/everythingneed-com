import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { Button } from '@/components/shared/Button';
import Image from '@/components/shared/Image';
import { toast } from 'sonner';
import { useEffect, useState } from 'react';
import {
    ArrowRight, Phone, Mail, MapPin, Info, Loader2,
} from 'lucide-react';

interface Vehicle {
    id: string;
    title: string;
    make: string;
    model: string;
    year: number;
    price: number;
    currency: string;
    location: string;
    image_url: string | null;
    vendor: { id: string; store_name: string } | null;
}

interface EnquiryPageProps {
    vehicle?: Vehicle;
}

const ENQUIRY_TYPES = [
    { value: 'general', label: 'General enquiry' },
    { value: 'price', label: 'Price negotiation' },
    { value: 'inspection', label: 'Request inspection' },
    { value: 'purchase', label: 'Ready to purchase' },
];

export default function VehicleEnquiry({ vehicle: vehicleProp }: EnquiryPageProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string; name?: string; email?: string } | null } };
    const [vehicle, setVehicle] = useState<Vehicle | null>(vehicleProp ?? null);
    const [loading, setLoading] = useState(!vehicleProp);
    const [submitting, setSubmitting] = useState(false);

    const [form, setForm] = useState<{
        name: string;
        email: string;
        phone: string;
        message: string;
        enquiry_type: 'general' | 'price' | 'inspection' | 'purchase';
    }>({
        name: auth?.user?.name ?? '',
        email: auth?.user?.email ?? '',
        phone: '',
        message: '',
        enquiry_type: 'general',
    });

    useEffect(() => {
        if (vehicleProp) {
            setVehicle(vehicleProp);
            setLoading(false);
        }
    }, [vehicleProp]);

    if (loading) {
        return (
            <AppLayout title="Make an Enquiry">
                <div className="p-12 text-center text-muted-foreground">Loading vehicle…</div>
            </AppLayout>
        );
    }

    if (!vehicle) {
        return (
            <AppLayout title="Vehicle Not Found">
                <div className="p-12 text-center">
                    <h2 className="text-xl font-semibold text-foreground">Vehicle not found</h2>
                    <Link href="/vehicles" className="mt-4 text-primary hover:underline">
                        Browse vehicles
                    </Link>
                </div>
            </AppLayout>
        );
    }

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            await api.post('/api/vehicle-enquiries', {
                vehicle_listing_id: vehicle.id,
                name: form.name,
                email: form.email,
                phone: form.phone,
                message: form.message,
                enquiry_type: form.enquiry_type,
            });
            toast.success('Enquiry submitted successfully');
            setForm({
                name: auth?.user?.name ?? '',
                email: auth?.user?.email ?? '',
                phone: '',
                message: '',
                enquiry_type: 'general',
            });
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to submit enquiry'));
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AppLayout title="Make an Enquiry">
            <Head title={`Enquire about ${vehicle.title}`} />
            <div className="container mx-auto space-y-8 px-3 py-4 max-w-3xl">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Make an Enquiry</h1>
                <section className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center gap-3 mb-4">
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                            <Info className="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <h2 className="font-semibold text-foreground">Vehicle Enquiry</h2>
                            <p className="text-sm text-muted-foreground">
                                Send a message to the seller about {vehicle.title}.
                            </p>
                        </div>
                    </div>

                    <div className="relative aspect-video rounded-xl overflow-hidden bg-muted mb-4">
                        {vehicle.image_url ? (
                            <Image
                                src={vehicle.image_url}
                                alt={vehicle.title}
                                className="h-full w-full object-cover"
                                fallbackNode={<div className="h-full flex items-center justify-center"><Car className="h-12 w-12 text-muted-foreground" /></div>}
                            />
                        ) : (
                            <div className="h-full flex items-center justify-center">
                                <Car className="h-12 w-12 text-muted-foreground" />
                            </div>
                        )}
                        <div className="absolute inset-0 flex items-end justify-end p-3">
                            <span className="bg-green-100 px-2 py-1 rounded text-xs font-semibold text-green-800">
                                Available
                            </span>
                        </div>
                    </div>

                    <div className="space-y-3">
                        <h3 className="text-lg font-bold text-foreground">{vehicle.title}</h3>
                        <p className="text-sm text-muted-foreground capitalize">
                            {vehicle.year} {vehicle.make} {vehicle.model}
                        </p>
                        <div className="flex items-baseline gap-1 mt-1">
                            <span className="text-xl font-bold text-foreground">
                                {formatCurrency(vehicle.price, vehicle.currency)}
                            </span>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            <MapPin className="h-4 w-4 inline mr-1" /> {vehicle.location}
                        </p>
                        {vehicle.vendor && (
                            <p className="text-sm text-muted-foreground">
                                <Phone className="h-4 w-4 inline mr-1" />
                                {vehicle.vendor.store_name}
                            </p>
                        )}
                    </div>
                </section>

                {/* Enquiry form */}
                <form onSubmit={handleSubmit} className="space-y-4 rounded-xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="text-lg font-bold text-foreground mb-2">Your Details</h2>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="col-span-full">
                            <label className="block text-sm font-medium text-foreground mb-1">Full Name</label>
                            <input
                                required
                                value={form.name}
                                onChange={(e) => setForm({ ...form, name: e.target.value })}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Email</label>
                            <input
                                required
                                type="email"
                                value={form.email}
                                onChange={(e) => setForm({ ...form, email: e.target.value })}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Phone</label>
                            <input
                                type="tel"
                                value={form.phone}
                                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                    </div>

                    <h2 className="text-lg font-bold text-foreground mb-2 mt-6">Your Message</h2>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Enquiry Type</label>
                            <select
                                required
                                value={form.enquiry_type}
                                onChange={(e) => setForm({ ...form, enquiry_type: (e.target.value as 'general' | 'price' | 'inspection' | 'purchase') })}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                {ENQUIRY_TYPES.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="col-span-full">
                            <label className="block text-sm font-medium text-foreground mb-1">Message</label>
                            <textarea
                                required
                                rows={4}
                                value={form.message}
                                onChange={(e) => setForm({ ...form, message: e.target.value })}
                                placeholder="Tell the seller what you would like to know…"
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                    </div>

                    <div className="mt-6 flex items-center justify-between">
                        <Button type="button" variant="outline" onClick={(e) => { e.preventDefault(); }}>
                            <a href={`/vehicles/${vehicle.id}`}>Back to listing</a>
                        </Button>
                        <Button type="submit" loading={submitting} className="w-full md:w-auto">
                            {submitting ? (
                                <>
                                    <Loader2 className="h-4 w-4 mr-2 animate-spin" />
                                    Sending…
                                </>
                            ) : (
                                <>
                                    <ArrowRight className="h-4 w-4 mr-2" />
                                    Send Enquiry
                                </>
                            )}
                        </Button>
                    </div>
                </form>

                {!auth?.user && (
                    <section className="rounded-lg border border-border bg-muted/30 p-4">
                        <h3 className="text-sm font-semibold text-foreground mb-2">Sign in to enquire</h3>
                        <p className="text-xs text-muted-foreground mb-3">
                            Sign in to pre-fill your details and track your enquiries.
                        </p>
                        <Link href="/login" className="text-sm text-primary hover:underline">
                            Sign in
                        </Link>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}

// Car icon fallback
const Car = ({ className }: { className?: string }) => (
    <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.127-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.127-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
    </svg>
);
