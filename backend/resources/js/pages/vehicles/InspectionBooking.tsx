import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { Button } from '@/components/shared/Button';
import Image from '@/components/shared/Image';
import { toast } from 'sonner';
import { useEffect, useState } from 'react';
import {
    ArrowRight, Calendar, MapPin, Info, Loader2, Phone,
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
}

interface InspectionPageProps {
    vehicle?: Vehicle;
}

const CarIcon = ({ className }: { className?: string }) => (
    <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.127-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.127-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
    </svg>
);

export default function VehicleInspectionBooking({ vehicle: vehicleProp }: InspectionPageProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string; name?: string; email?: string; phone?: string } | null } };
    const [vehicle, setVehicle] = useState<Vehicle | null>(vehicleProp ?? null);
    const [loading, setLoading] = useState(!vehicleProp);
    const [submitting, setSubmitting] = useState(false);

    const [form, setForm] = useState({
        name: auth?.user?.name ?? '',
        email: auth?.user?.email ?? '',
        phone: auth?.user?.phone ?? '',
        preferred_date: '',
        preferred_time: '',
        location: '',
        notes: '',
    });

    useEffect(() => {
        if (vehicleProp) {
            setVehicle(vehicleProp);
            setLoading(false);
        }
    }, [vehicleProp]);

    const minDate = new Date().toISOString().split('T')[0];

    if (loading) {
        return (
            <AppLayout title="Book Inspection">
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
            await api.post('/api/vehicle-inspections', {
                vehicle_listing_id: vehicle.id,
                name: form.name,
                email: form.email,
                phone: form.phone,
                preferred_date: form.preferred_date,
                preferred_time: form.preferred_time,
                location: form.location,
                notes: form.notes,
            });
            toast.success('Inspection requested successfully');
            setForm({
                name: auth?.user?.name ?? '',
                email: auth?.user?.email ?? '',
                phone: auth?.user?.phone ?? '',
                preferred_date: '',
                preferred_time: '',
                location: '',
                notes: '',
            });
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to request inspection'));
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AppLayout title="Book Vehicle Inspection">
            <Head title={`Inspection: ${vehicle.title}`} />
            <div className="container mx-auto space-y-8 px-3 py-4 max-w-3xl">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Book Inspection</h1>
                <section className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center gap-3 mb-4">
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                            <Info className="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <h2 className="font-semibold text-foreground">Book a Vehicle Inspection</h2>
                            <p className="text-sm text-muted-foreground">
                                Schedule an inspection for {vehicle.title} before you buy.
                            </p>
                        </div>
                    </div>

                    <div className="relative aspect-video rounded-xl overflow-hidden bg-muted mb-4">
                        {vehicle.image_url ? (
                            <img src={vehicle.image_url} alt={vehicle.title} className="h-full w-full object-cover" />
                        ) : (
                            <div className="h-full flex items-center justify-center">
                                <CarIcon className="h-12 w-12 text-muted-foreground" />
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
                    </div>
                </section>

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

                    <h2 className="text-lg font-bold text-foreground mb-2 mt-6">Inspection Details</h2>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Preferred Date</label>
                            <input
                                required
                                type="date"
                                min={minDate}
                                value={form.preferred_date}
                                onChange={(e) => setForm({ ...form, preferred_date: e.target.value })}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Preferred Time</label>
                            <input
                                type="time"
                                value={form.preferred_time}
                                onChange={(e) => setForm({ ...form, preferred_time: e.target.value })}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                        <div className="col-span-full">
                            <label className="block text-sm font-medium text-foreground mb-1">Inspection Location</label>
                            <input
                                value={form.location}
                                onChange={(e) => setForm({ ...form, location: e.target.value })}
                                placeholder="Where should the inspection take place?"
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-foreground mb-1">Additional Notes</label>
                        <textarea
                            rows={3}
                            value={form.notes}
                            onChange={(e) => setForm({ ...form, notes: e.target.value })}
                            placeholder="Any specific areas you want the inspector to check?…"
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                        />
                    </div>

                    <div className="mt-6 flex items-center justify-between">
                        <Button type="button" variant="outline" onClick={(e) => { e.preventDefault(); }}>
                            <a href={`/vehicles/${vehicle.id}`}>Back to listing</a>
                        </Button>
                        <Button type="submit" loading={submitting} className="w-full md:w-auto">
                            {submitting ? (
                                <>
                                    <Loader2 className="h-4 w-4 mr-2 animate-spin" />
                                    Requesting…
                                </>
                            ) : (
                                <>
                                    <ArrowRight className="h-4 w-4 mr-2" />
                                    Request Inspection
                                </>
                            )}
                        </Button>
                    </div>
                </form>

                {!auth?.user && (
                    <section className="rounded-lg border border-border bg-muted/30 p-4">
                        <h3 className="text-sm font-semibold text-foreground mb-2">Sign in to book</h3>
                        <p className="text-xs text-muted-foreground mb-3">
                            Sign in to save your inspection booking and track its status.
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
