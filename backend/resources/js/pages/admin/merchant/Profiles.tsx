import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { useConfirm } from '@/lib/confirm';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Building2, Package, ShieldCheck, User, RefreshCw } from 'lucide-react';

const NAV = [
    { label: 'Profiles', href: '/admin/merchant/profiles', icon: Building2, group: 'Merchant', permission: 'merchants.accounts.view' },
    { label: 'Suppliers', href: '/admin/merchant/suppliers', icon: User, group: 'Merchant', permission: 'suppliers.manage' },
    { label: 'Quotations', href: '/admin/merchant/quotes', icon: ShieldCheck, group: 'Merchant', permission: 'procurement.quotes.view' },
    { label: 'Orders', href: '/admin/merchant/orders', icon: Package, group: 'Merchant', permission: 'merchants.orders.view' },
    { label: 'Deliveries', href: '/admin/merchant/deliveries', icon: RefreshCw, group: 'Merchant', permission: 'delivery.deliveries.view' },
];

interface ProfileRow {
    id: string;
    user_id: string;
    business_name: string;
    business_type: string | null;
    verification_status: string;
    pricing_group: string | null;
    created_at: string;
    user: { name: string | null; email: string | null };
}

export default function AdminMerchantProfiles() {
    const ask = useConfirm();
    const [profiles, setProfiles] = useState<ProfileRow[]>([]);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState<string | null>(null);

    const load = () =>
        api.get<{ data: ProfileRow[] }>('/api/admin/merchant/profiles')
            .then((r) => setProfiles(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load profiles')))
            .finally(() => setLoading(false));

    useEffect(() => {
        load();
    }, []);

    const act = async (profile: ProfileRow, action: 'verify' | 'suspend') => {
        if (action === 'suspend') {
            const confirmed = await ask({
                title: `Suspend ${profile.business_name}?`,
                description: 'Wholesale access will be blocked.',
                confirmLabel: 'Suspend',
                danger: true,
            });
            if (!confirmed) return;
        }
        setBusy(profile.id);
        try {
            await api.post(`/api/admin/merchant/profiles/${profile.id}/${action}`, {});
            toast.success(action === 'verify' ? 'Merchant verified' : 'Merchant suspended');
            await load();
        } catch (e) {
            toast.error(errorMessage(e, `Could not ${action} merchant`));
        } finally {
            setBusy(null);
        }
    };

    const tone = (status: string) => {
        switch (status) {
            case 'verified': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'suspended': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            case 'rejected': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
        }
    };

    const nav = NAV.map((n) => ({ ...n, icon: n.icon }));

    return (
        <ConsoleLayout title="Merchant Profiles" nav={nav} kind="admin">
            <Head title="Merchant Profiles" />
            <div className="space-y-6">
                <div>
                    <h2 className="text-lg font-bold text-gray-900 dark:text-white">Merchant Profiles</h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400">Verify and suspend business accounts for B2B procurement.</p>
                </div>
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Business</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Contact</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Type</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Pricing group</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Created</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 dark:divide-gray-700">
                                {loading ? (
                                    <tr><td colSpan={7} className="p-4 text-center text-gray-500 dark:text-gray-400">Loading…</td></tr>
                                ) : profiles.length === 0 ? (
                                    <tr><td colSpan={7} className="p-4 text-center text-gray-500 dark:text-gray-400">No merchant profiles.</td></tr>
                                ) : (
                                    profiles.map((p) => (
                                        <tr key={p.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <div className="font-medium text-gray-900 dark:text-white">{p.business_name}</div>
                                                <div className="text-xs text-gray-500 dark:text-gray-400">{p.user_id}</div>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {p.user?.name ?? '—'} ({p.user?.email ?? '—'})
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400 capitalize">
                                                {p.business_type}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${tone(p.verification_status)}`}>
                                                    {p.verification_status}
                                                </span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {p.pricing_group ?? '—'}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-500 dark:text-gray-400 font-mono text-xs">
                                                {p.created_at}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                                {p.verification_status === 'verified' ? (
                                                    <button
                                                        onClick={() => act(p, 'suspend')}
                                                        disabled={busy === p.id}
                                                        className="rounded-lg border border-rose-300 px-3 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-700 dark:text-rose-300 dark:hover:bg-rose-900/30"
                                                    >
                                                        Suspend
                                                    </button>
                                                ) : (
                                                    <button
                                                        onClick={() => act(p, 'verify')}
                                                        disabled={busy === p.id}
                                                        className="rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                                                    >
                                                        Verify
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </ConsoleLayout>
    );
}

