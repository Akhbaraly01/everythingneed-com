import { useState, type FormEvent } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { ArrowLeft, BadgeCheck, HardHat } from 'lucide-react';

const WORKER_TYPES = [
    'plumber', 'electrician', 'carpenter', 'mason', 'painter', 'welder',
    'general', 'construction', 'architect', 'contractor', 'roofer', 'tiler',
    'hvac', 'landscaper', 'inspector',
];

export default function WorkerRegister() {
    const [form, setForm] = useState({
        full_name: '',
        phone: '',
        worker_type: 'plumber',
        bio: '',
        hourly_rate: '',
        experience_years: '',
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [done, setDone] = useState(false);

    const update = (key: keyof typeof form, value: string) => setForm((f) => ({ ...f, [key]: value }));

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        try {
            await api.post('/api/building-services/workers/register', {
                ...form,
                hourly_rate: form.hourly_rate === '' ? null : Number(form.hourly_rate),
                experience_years: form.experience_years === '' ? null : Number(form.experience_years),
            });
            setDone(true);
            toast.success('Registration submitted');
        } catch (e) {
            setError(errorMessage(e, 'Could not submit your registration'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <AppLayout title="Join as a provider">
            <Head title="Join as a building-services provider" />
            <div className="mx-auto max-w-xl px-4 py-8">
                <Link href="/building-services" className="mb-5 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-800">
                    <ArrowLeft className="h-4 w-4" /> Back to building services
                </Link>

                {done ? (
                    <div className="rounded-xl border border-green-200 bg-green-50 p-6 text-center dark:border-green-900 dark:bg-green-950/30">
                        <BadgeCheck className="mx-auto mb-3 h-10 w-10 text-green-600" />
                        <h1 className="text-lg font-bold text-green-900 dark:text-green-200">Registration submitted</h1>
                        <p className="mt-2 text-sm text-green-800 dark:text-green-300">
                            An operator will review your details. Your profile stays private and cannot receive jobs until it is approved.
                        </p>
                        <Link href="/building-services/worker/jobs" className="mt-4 inline-block rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">
                            View my jobs
                        </Link>
                    </div>
                ) : (
                    <div className="rounded-xl bg-white p-6 shadow dark:bg-gray-800">
                        <div className="mb-5 flex items-center gap-3">
                            <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-100">
                                <HardHat className="h-6 w-6 text-orange-600" />
                            </span>
                            <div>
                                <h1 className="text-lg font-bold text-gray-900 dark:text-white">Join as a provider</h1>
                                <p className="text-sm text-gray-500">Register your trade for building-services jobs.</p>
                            </div>
                        </div>

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Full name</label>
                                <input value={form.full_name} onChange={(e) => update('full_name', e.target.value)} required
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900" />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                                    <input value={form.phone} onChange={(e) => update('phone', e.target.value)} required
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900" />
                                </div>
                                <div>
                                    <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Trade</label>
                                    <select value={form.worker_type} onChange={(e) => update('worker_type', e.target.value)}
                                        className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm capitalize dark:border-gray-600 dark:bg-gray-900">
                                        {WORKER_TYPES.map((type) => <option key={type} value={type}>{type}</option>)}
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">About your work</label>
                                <textarea value={form.bio} onChange={(e) => update('bio', e.target.value)} rows={3}
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900" />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Hourly rate (USD)</label>
                                    <input type="number" min="0" step="0.01" value={form.hourly_rate} onChange={(e) => update('hourly_rate', e.target.value)}
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900" />
                                </div>
                                <div>
                                    <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Years of experience</label>
                                    <input type="number" min="0" max="70" value={form.experience_years} onChange={(e) => update('experience_years', e.target.value)}
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900" />
                                </div>
                            </div>

                            {error && <p className="text-sm text-red-600">{error}</p>}

                            <button type="submit" disabled={busy}
                                className="w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-orange-700 disabled:opacity-50">
                                {busy ? 'Submitting...' : 'Submit for review'}
                            </button>
                        </form>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
