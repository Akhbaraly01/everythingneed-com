import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { ShieldCheck } from 'lucide-react';

const NAV = [
    { label: 'Profiles', href: '/admin/merchant/profiles', icon: ShieldCheck, group: 'Merchant', permission: 'merchants.accounts.view' },
    { label: 'Suppliers', href: '/admin/merchant/suppliers', icon: ShieldCheck, group: 'Merchant', permission: 'suppliers.manage' },
    { label: 'Quotations', href: '/admin/merchant/quotes', icon: ShieldCheck, group: 'Merchant', permission: 'procurement.quotes.view' },
];

interface QuoteRow {
    id: string;
    reference: string;
    status: string;
    total: number;
    currency: string;
    valid_until: string | null;
    created_at: string;
    user: { name: string | null; email: string | null };
}

export default function AdminMerchantQuotes() {
    const [quotes, setQuotes] = useState<QuoteRow[]>([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        api.get<{ data: QuoteRow[] }>('/api/admin/merchant/quotes')
            .then((r) => setQuotes(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load quotations')))
            .finally(() => setLoading(false));
    }, []);

    const tone = (status: string) => {
        switch (status) {
            case 'accepted': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'quoted': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'open': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'rejected': case 'expired': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };

    return (
        <ConsoleLayout title="Supplier Quotations" nav={NAV} kind="admin">
            <Head title="Quotations" />
            <div className="space-y-6">
                <div>
                    <h2 className="text-lg font-bold text-gray-900 dark:text-white">Supplier Quotations</h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400">Review RFQs, supplier responses and quote conversions.</p>
                </div>
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Reference</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Customer</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Valid until</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Created</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 dark:divide-gray-700">
                                {loading ? (
                                    <tr><td colSpan={6} className="p-4 text-center text-gray-500 dark:text-gray-400">Loading…</td></tr>
                                ) : quotes.length === 0 ? (
                                    <tr><td colSpan={6} className="p-4 text-center text-gray-500 dark:text-gray-400">No quotations.</td></tr>
                                ) : (
                                    quotes.map((q) => (
                                        <tr key={q.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <div className="font-medium text-gray-900 dark:text-white font-mono text-xs">{q.reference}</div>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {q.user?.name ?? '—'} ({q.user?.email ?? '—'})
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${tone(q.status)}`}>
                                                    {q.status.replace(/_/g, ' ')}
                                                </span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                                <span className="font-medium text-gray-900 dark:text-white">{formatPrice(q.total)} {q.currency}</span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-500 dark:text-gray-400 text-xs">
                                                {q.valid_until ?? '—'}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">
                                                {q.created_at}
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

