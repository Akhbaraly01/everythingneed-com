import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { User } from 'lucide-react';

const NAV = [
    { label: 'Profiles', href: '/admin/merchant/profiles', icon: User, group: 'Merchant', permission: 'merchants.accounts.view' },
    { label: 'Suppliers', href: '/admin/merchant/suppliers', icon: User, group: 'Merchant', permission: 'suppliers.manage' },
    { label: 'Quotations', href: '/admin/merchant/quotes', icon: User, group: 'Merchant', permission: 'procurement.quotes.view' },
];

interface SupplierRow {
    id: string;
    user_id: string;
    business_name: string;
    business_type: string | null;
    verification_status: string;
    contact_email: string | null;
    created_at: string;
    user: { name: string | null; email: string | null };
}

export default function AdminMerchantSuppliers() {
    const [suppliers, setSuppliers] = useState<SupplierRow[]>([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        api.get<{ data: SupplierRow[] }>('/api/admin/merchant/suppliers')
            .then((r) => setSuppliers(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load suppliers')))
            .finally(() => setLoading(false));
    }, []);

    const tone = (status: string) => {
        switch (status) {
            case 'verified': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'suspended': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
        }
    };

    return (
        <ConsoleLayout title="Suppliers" nav={NAV} kind="admin">
            <Head title="Suppliers" />
            <div className="space-y-6">
                <div>
                    <h2 className="text-lg font-bold text-gray-900 dark:text-white">Suppliers</h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400">Approved supplier and manufacturer accounts for merchant quotations.</p>
                </div>
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Supplier</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Type</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Contact</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Created</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 dark:divide-gray-700">
                                {loading ? (
                                    <tr><td colSpan={5} className="p-4 text-center text-gray-500 dark:text-gray-400">Loading…</td></tr>
                                ) : suppliers.length === 0 ? (
                                    <tr><td colSpan={5} className="p-4 text-center text-gray-500 dark:text-gray-400">No suppliers.</td></tr>
                                ) : (
                                    suppliers.map((s) => (
                                        <tr key={s.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <div className="font-medium text-gray-900 dark:text-white">{s.business_name}</div>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400 capitalize">
                                                {s.business_type}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${tone(s.verification_status)}`}>
                                                    {s.verification_status}
                                                </span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {s.user?.name ?? '—'} <span className="font-mono text-xs">{s.user?.email ?? '—'}</span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-500 dark:text-gray-400 font-mono text-xs">
                                                {s.created_at}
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

