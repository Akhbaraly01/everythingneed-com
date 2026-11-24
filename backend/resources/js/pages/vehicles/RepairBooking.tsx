import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { toast } from 'sonner';
import { useState } from 'react';
import {
    ArrowRight, Wrench, Loader2,
    Truck, Home, Building2, HelpCircle,
} from 'lucide-react';

const SERVICE_TYPES = [
    { value: 'oil_change', label: 'Oil Change' },
    { value: 'brake_service', label: 'Brake Service' },
    { value: 'engine_repair', label: 'Engine Repair' },
    { value: 'transmission_repair', label: 'Transmission Repair' },
    { value: 'electrical_repair', label: 'Electrical Repair' },
    { value: 'bodywork', label: 'Bodywork' },
    { value: 'painting', label: 'Painting' },
    { value: 'tyre_replacement', label: 'Tyre Replacement' },
    { value: 'battery_service', label: 'Battery Service' },
    { value: 'air_conditioning', label: 'Air Conditioning' },
    { value: 'general_servicing', label: 'General Servicing' },
    { value: 'diagnostic', label: 'Diagnostic Check' },
    { value: 'towing_service', label: 'Towing Service' },
    { value: 'other', label: 'Other' },
];

const LOCATION_TYPES = [
    { value: 'mobile', label: 'Mobile — Provider comes to you', icon: Home },
    { value: 'workshop', label: 'Workshop — Bring vehicle to provider', icon: Building2 },
    { value: 'towing', label: 'Towing — Vehicle towed to workshop', icon: Truck },
];

interface FormData {
    vehicle_make: string;
    vehicle_model: string;
    vehicle_year: string;
    service_type: string;
    issue_description: string;
    location: string;
    service_location_type: 'mobile' | 'workshop' | 'towing';
    service_coverage_area: string;
    preferred_date: string;
    preferred_time: string;
}

export default function VehicleRepairBooking() {
    const { auth } = usePage().props as { auth?: { user?: { id: string; name?: string; email?: string; phone?: string } | null } };
    const [submitting, setSubmitting] = useState(false);

    const [form, setForm] = useState<FormData>({
        vehicle_make: '',
        vehicle_model: '',
        vehicle_year: '',
        service_type: 'general_servicing',
        issue_description: '',
        location: '',
        service_location_type: 'workshop',
        service_coverage_area: '',
        preferred_date: '',
        preferred_time: '',
    });

    const minDate = new Date().toISOString().split('T')[0];

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            await api.post('/api/vehicle-repairs', {
                vehicle_make: form.vehicle_make,
                vehicle_model: form.vehicle_model,
                vehicle_year: Number(form.vehicle_year),
                service_type: form.service_type,
                issue_description: form.issue_description,
                location: form.location,
                service_location_type: form.service_location_type,
                service_coverage_area: form.service_coverage_area || null,
                preferred_date: form.preferred_date || null,
                preferred_time: form.preferred_time || null,
            });
            toast.success('Repair request submitted successfully. Providers will review and send quotes.');
            setForm({
                vehicle_make: '', vehicle_model: '', vehicle_year: '',
                service_type: 'general_servicing', issue_description: '',
                location: '', service_location_type: 'workshop',
                service_coverage_area: '', preferred_date: '', preferred_time: '',
            });
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to submit repair request'));
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AppLayout title="Book Repair Service">
            <Head title="Vehicle Repair & Maintenance" />
            <div className="container mx-auto space-y-6 px-3 py-4 sm:px-4 sm:py-6 max-w-3xl">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Book Repair Service</h1>
                {/* Header */}
                <section className="rounded-xl border border-border bg-card p-5 sm:p-6 shadow-sm">
                    <div className="flex items-center gap-3 mb-4">
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                            <Wrench className="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <h2 className="font-semibold text-foreground">Vehicle Repair &amp; Maintenance</h2>
                            <p className="text-sm text-muted-foreground">
                                Book a service with verified providers. Choose mobile, workshop, or towing.
                            </p>
                        </div>
                    </div>

                    <div className="rounded-lg border border-border bg-muted/30 p-4">
                        <h3 className="text-sm font-semibold text-foreground mb-2">Available Service Types</h3>
                        <div className="flex flex-wrap gap-1.5">
                            {SERVICE_TYPES.map((t) => (
                                <span key={t.value} className="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium bg-blue-50 text-blue-700">
                                    <Wrench className="h-3 w-3" /> {t.label}
                                </span>
                            ))}
                        </div>
                        <p className="mt-3 text-xs text-muted-foreground">
                            Select your vehicle details, describe the issue, and choose your preferred service location. A verified provider will review your request and send a quote.
                        </p>
                    </div>
                </section>

                {/* Form */}
                <form onSubmit={handleSubmit} className="space-y-5 rounded-xl border border-border bg-card p-5 sm:p-6 shadow-sm">
                    <h2 className="text-base sm:text-lg font-bold text-foreground">Vehicle Details</h2>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Make</label>
                            <input required value={form.vehicle_make} onChange={(e) => setForm({ ...form, vehicle_make: e.target.value })} placeholder="Toyota, Ford…" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Model</label>
                            <input required value={form.vehicle_model} onChange={(e) => setForm({ ...form, vehicle_model: e.target.value })} placeholder="Corolla, Ranger…" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Year</label>
                            <input required type="number" min="1900" max={new Date().getFullYear() + 1} value={form.vehicle_year} onChange={(e) => setForm({ ...form, vehicle_year: e.target.value })} className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Service Type</label>
                            <select required value={form.service_type} onChange={(e) => setForm({ ...form, service_type: e.target.value })} className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring">
                                {SERVICE_TYPES.map((t) => <option key={t.value} value={t.value}>{t.label}</option>)}
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-foreground mb-1">Describe the Issue</label>
                        <textarea required rows={4} value={form.issue_description} onChange={(e) => setForm({ ...form, issue_description: e.target.value })} placeholder="What is wrong with the vehicle? Any unusual noises, warning lights, or performance issues?…" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                    </div>

                    {/* Service Location Type */}
                    <div>
                        <h2 className="text-base sm:text-lg font-bold text-foreground mb-3">Service Location</h2>
                        <div className="grid gap-3 sm:grid-cols-3">
                            {LOCATION_TYPES.map((lt) => {
                                const Icon = lt.icon;
                                const selected = form.service_location_type === lt.value;
                                return (
                                    <button
                                        key={lt.value}
                                        type="button"
                                        onClick={() => setForm({ ...form, service_location_type: lt.value as FormData['service_location_type'] })}
                                        className={`flex flex-col items-center gap-2 rounded-lg border p-4 text-center transition ${selected ? 'border-primary bg-primary/5' : 'border-border bg-background hover:border-primary/50'}`}
                                    >
                                        <Icon className={`h-6 w-6 ${selected ? 'text-primary' : 'text-muted-foreground'}`} />
                                        <span className="text-xs font-medium text-foreground">{lt.label}</span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">
                                {form.service_location_type === 'mobile' ? 'Your Location' : form.service_location_type === 'towing' ? 'Pickup Location' : 'Workshop Location'}
                            </label>
                            <input required value={form.location} onChange={(e) => setForm({ ...form, location: e.target.value })} placeholder="Address or area…" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Coverage Area (optional)</label>
                            <input value={form.service_coverage_area} onChange={(e) => setForm({ ...form, service_coverage_area: e.target.value })} placeholder="City or region" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Preferred Date</label>
                            <input type="date" min={minDate} value={form.preferred_date} onChange={(e) => setForm({ ...form, preferred_date: e.target.value })} className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-foreground mb-1">Preferred Time</label>
                            <input type="time" value={form.preferred_time} onChange={(e) => setForm({ ...form, preferred_time: e.target.value })} className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                        </div>
                    </div>

                    <div className="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                        <Link href="/vehicles" className="inline-flex items-center justify-center gap-2 rounded-md border border-input bg-background px-4 py-2 text-sm font-medium text-foreground hover:bg-muted">
                            Back to listings
                        </Link>
                        <Button type="submit" loading={submitting} className="w-full sm:w-auto">
                            {submitting ? (
                                <><Loader2 className="h-4 w-4 mr-2 animate-spin" /> Submitting…</>
                            ) : (
                                <><ArrowRight className="h-4 w-4 mr-2" /> Submit Repair Request</>
                            )}
                        </Button>
                    </div>
                </form>

                {/* Info */}
                <section className="rounded-lg border border-blue-200 bg-blue-50/30 p-4">
                    <h3 className="text-sm font-semibold text-foreground mb-2">How it works</h3>
                    <ol className="space-y-1.5 text-xs text-muted-foreground">
                        <li>1. Submit your repair request with vehicle details and issue description.</li>
                        <li>2. Verified providers review your request and send quotes.</li>
                        <li>3. Accept a quote that works for you.</li>
                        <li>4. The provider is assigned and performs the service.</li>
                        <li>5. Track the status from requested → quoted → accepted → in progress → completed.</li>
                    </ol>
                </section>

                {/* Request Your Need CTA */}
                <section className="rounded-xl border border-primary/30 bg-primary/5 p-5 text-center">
                    <h2 className="text-base font-bold text-foreground">Need a specific vehicle service?</h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        If your repair needs are specialized, Request Your Need and we'll find the right provider.
                    </p>
                    <Link href="/needs/request?category=vehicles" className="mt-3 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                        <HelpCircle className="h-4 w-4" /> Request Your Need
                    </Link>
                </section>

                {!auth?.user && (
                    <section className="rounded-lg border border-border bg-muted/30 p-4">
                        <h3 className="text-sm font-semibold text-foreground mb-2">Sign in to book</h3>
                        <p className="text-xs text-muted-foreground mb-3">
                            Sign in to save your repair booking and track its status.
                        </p>
                        <Link href="/login" className="text-sm text-primary hover:underline">Sign in</Link>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
