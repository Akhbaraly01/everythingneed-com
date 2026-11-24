import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { ShieldCheck } from 'lucide-react';

export default function MerchantProfile() {
    const [profile, setProfile] = useState<{
        business_name: string;
        business_type: string;
        verification_status: string;
        pricing_group: string | null;
        tax_id: string | null;
        contact_name: string | null;
        contact_email: string | null;
        contact_phone: string | null;
        website: string | null;
    } | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [form, setForm] = useState({
        business_name: '',
        business_type: 'retailer',
        pricing_group: '',
        tax_id: '',
        contact_name: '',
        contact_email: '',
        contact_phone: '',
        website: '',
    });

    useEffect(() => {
        api.get<{ data: { business_name: string; business_type: string; verification_status: string; pricing_group: string | null; tax_id: string | null; contact_name: string | null; contact_email: string | null; contact_phone: string | null; website: string | null } }>('/api/merchant/profile')
            .then((r) => {
                setProfile(r.data);
                setForm({ business_name: r.data.business_name, business_type: r.data.business_type, pricing_group: r.data.pricing_group ?? '', tax_id: r.data.tax_id ?? '', contact_name: r.data.contact_name ?? '', contact_email: r.data.contact_email ?? '', contact_phone: r.data.contact_phone ?? '', website: r.data.website ?? '' });
            })
            .catch((e) => {
                if (e instanceof Error && e.message.includes('404')) {
                    // No profile yet — show the create form with empty values.
                    setProfile(null);
                } else {
                    toast.error(errorMessage(e, 'Could not load profile'));
                }
            });
    }, []);

    const save = async (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            await api.post('/api/merchant/profile', {
                business_name: form.business_name,
                business_type: form.business_type,
                pricing_group: form.pricing_group || undefined,
                tax_id: form.tax_id || undefined,
                contact_name: form.contact_name || undefined,
                contact_email: form.contact_email || undefined,
                contact_phone: form.contact_phone || undefined,
                website: form.website || undefined,
            });
            toast.success('Merchant profile saved');
            setProfile({ ...form, verification_status: 'pending' } as { business_name: string; business_type: string; verification_status: string; pricing_group: string | null; tax_id: string | null; contact_name: string | null; contact_email: string | null; contact_phone: string | null; website: string | null });
        } catch (err) {
            toast.error(errorMessage(err, 'Could not save profile'));
        } finally {
            setSubmitting(false);
        }
    };

    const p = profile;

    return (
        <AppLayout title="Merchant Profile">
            <Head title="Merchant Profile" />

            <div className="space-y-6">
                {!p ? (
                    <div className="max-w-2xl space-y-6">
                        <div className="rounded-xl border border-gray-200 bg-white p-8 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <h2 className="text-lg font-bold text-gray-900 dark:text-white mb-2">Request a Merchant Account</h2>
                            <p className="text-gray-500 dark:text-gray-400">
                                Wholesalers, retailers, resellers and institutions can procure at tiered prices with bulk delivery.
                            </p>
                            <form onSubmit={save} className="mt-6 space-y-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Business name</label>
                                        <input
                                            name="business_name"
                                            required
                                            onChange={(e) => setForm({ ...form, business_name: e.target.value })}
                                            value={form.business_name}
                                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Business type</label>
                                        <select
                                            name="business_type"
                                            onChange={(e) => setForm({ ...form, business_type: e.target.value })}
                                            value={form.business_type}
                                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                        >
                                            {['wholesaler', 'retailer', 'reseller', 'distributor', 'institution', 'supplier', 'manufacturer'].map((t) => (
                                                <option key={t} value={t}>
                                                    {t.charAt(0).toUpperCase() + t.slice(1)}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="space-y-2 sm:col-span-2">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact email</label>
                                        <input
                                            name="contact_email"
                                            type="email"
                                            onChange={(e) => setForm({ ...form, contact_email: e.target.value })}
                                            value={form.contact_email}
                                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                        />
                                    </div>
                                    <button
                                        disabled={submitting}
                                        className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600 disabled:opacity-60"
                                    >
                                        {submitting ? 'Saving…' : 'Request Account'}
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div className="rounded-lg border border-gray-200 bg-gray-50 p-6 dark:border-gray-700 dark:bg-gray-900">
                            <h3 className="text-sm font-semibold text-gray-900 dark:text-white">What happens next</h3>
                            <ul className="mt-3 space-y-2 text-sm text-gray-600 dark:text-gray-400 list-disc list-inside">
                                <li>An administrator reviews and verifies your business.</li>
                                <li>Once verified, you unlock tiered wholesale pricing and bulk ordering.</li>
                                <li>All prices are calculated server-side; nothing you type can change a charge.</li>
                            </ul>
                        </div>
                    </div>
                ) : (
                    <div>
                        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div>
                                <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Merchant Profile</h1>
                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                    Manage your business account and wholesale pricing group.
                                </p>
                            </div>
                            <span className={`inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium ${
                                p.verification_status === 'verified'
                                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300'
                                    : p.verification_status === 'suspended'
                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300'
                                    : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
                            }`}>
                                <ShieldCheck className="h-3 w-3" />
                                {p.verification_status}
                            </span>
                        </div>

                        <form onSubmit={save} className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Business name</label>
                                    <input
                                        name="business_name"
                                        required
                                        onChange={(e) => setForm({ ...form, business_name: e.target.value })}
                                        value={form.business_name}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                </div>
                                <div className="space-y-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Business type</label>
                                    <select
                                        name="business_type"
                                        onChange={(e) => setForm({ ...form, business_type: e.target.value })}
                                        value={form.business_type}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    >
                                        {['wholesaler', 'retailer', 'reseller', 'distributor', 'institution', 'supplier', 'manufacturer'].map((t) => (
                                            <option key={t} value={t}>
                                                {t.charAt(0).toUpperCase() + t.slice(1)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Pricing group</label>
                                    <input
                                        name="pricing_group"
                                        placeholder="e.g. wholesale-tier-a"
                                        onChange={(e) => setForm({ ...form, pricing_group: e.target.value })}
                                        value={form.pricing_group}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                    <p className="text-xs text-gray-500 dark:text-gray-400">Assigned by an administrator; controls your tiered prices.</p>
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Tax ID</label>
                                    <input
                                        name="tax_id"
                                        onChange={(e) => setForm({ ...form, tax_id: e.target.value })}
                                        value={form.tax_id}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact name</label>
                                    <input
                                        name="contact_name"
                                        onChange={(e) => setForm({ ...form, contact_name: e.target.value })}
                                        value={form.contact_name}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact email</label>
                                    <input
                                        name="contact_email"
                                        type="email"
                                        onChange={(e) => setForm({ ...form, contact_email: e.target.value })}
                                        value={form.contact_email}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact phone</label>
                                    <input
                                        name="contact_phone"
                                        onChange={(e) => setForm({ ...form, contact_phone: e.target.value })}
                                        value={form.contact_phone}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Website</label>
                                    <input
                                        name="website"
                                        type="url"
                                        onChange={(e) => setForm({ ...form, website: e.target.value })}
                                        value={form.website}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
                                </div>
                            </div>
                            <button
                                disabled={submitting}
                                className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600 disabled:opacity-60"
                            >
                                {submitting ? 'Saving…' : 'Save changes'}
                            </button>
                        </form>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
