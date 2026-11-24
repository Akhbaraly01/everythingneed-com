import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Package, RefreshCw } from 'lucide-react';

const NAV = [
    { label: 'Profiles', href: '/admin/merchant/profiles', icon: Package, group: 'Merchant', permission: 'merchants.orders.view' },
    { label: 'Suppliers', href: '/admin/merchant/suppliers', icon: Package, group: 'Merchant', permission: 'suppliers.manage' },
    { label: 'Quotations', href: '/admin/merchant/quotes', icon: Package, group: 'Merchant', permission: 'procurement.quotes.view' },
    { label: 'Orders', href: '/admin/merchant/orders', icon: Package, group: 'Merchant', permission: 'merchants.orders.view' },
    { label: 'Deliveries', href: '/admin/merchant/deliveries', icon: RefreshCw, group: 'Merchant', permission: 'delivery.deliveries.view' },
];

interface OrderRow {
    id: string;
    reference: string;
    status: string;
    total: number;
    currency: string;
    payment_status: string;
    created_at: string;
    user: { name: string | null; email: string | null };
}

const STATUSES = ['pending', 'confirmed', 'assigned', 'dispatched', 'delivered', 'failed', 'cancelled', 'refunded'];

export default function AdminMerchantOrders() {
    const [orders, setOrders] = useState<OrderRow[]>([]);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState<string | null>(null);

    const load = () =>
        api.get<{ data: OrderRow[] }>('/api/admin/merchant/orders')
            .then((r) => setOrders(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load orders')))
            .finally(() => setLoading(false));

    useEffect(() => {
        load();
    }, []);

    const setStatus = async (order: OrderRow, status: string) => {
        if (status === order.status) return;
        setBusy(order.id);
        try {
            await api.put(`/api/admin/merchant/orders/${order.id}`, { status });
            toast.success(`Order marked ${status}`);
            await load();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not update order'));
        } finally {
            setBusy(null);
        }
    };

    const tone = (status: string) => {
        switch (status) {
            case 'delivered': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'dispatched': case 'assigned': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'pending': case 'confirmed': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'failed': case 'cancelled': case 'refunded': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };

    return (
        <ConsoleLayout title="Merchant Orders" nav={NAV} kind="admin">
            <Head title="Orders" />
            <div className="space-y-6">
                <div>
                    <h2 className="text-lg font-bold text-gray-900 dark:text-white">Merchant Orders</h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400">B2B procurement orders across all merchant accounts.</p>
                </div>
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Reference</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Customer</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Payment</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Created</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 dark:divide-gray-700">
                                {loading ? (
                                    <tr><td colSpan={6} className="p-4 text-center text-gray-500 dark:text-gray-400">Loading…</td></tr>
                                ) : orders.length === 0 ? (
                                    <tr><td colSpan={6} className="p-4 text-center text-gray-500 dark:text-gray-400">No orders.</td></tr>
                                ) : (
                                    orders.map((o) => (
                                        <tr key={o.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <div className="font-medium text-gray-900 dark:text-white font-mono text-xs">{o.reference}</div>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {o.user?.name ?? '—'} ({o.user?.email ?? '—'})
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <select
                                                    value={o.status}
                                                    disabled={busy === o.id}
                                                    onChange={(e) => setStatus(o, e.target.value)}
                                                    className={`cursor-pointer rounded-full border-0 px-2.5 py-0.5 text-xs font-medium capitalize outline-none disabled:opacity-50 ${tone(o.status)}`}
                                                >
                                                    {STATUSES.map((s) => (
                                                        <option key={s} value={s} className="bg-white text-gray-900 dark:bg-gray-800 dark:text-white">
                                                            {s.replace(/_/g, ' ')}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400 capitalize text-xs">
                                                {o.payment_status}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                                <span className="font-medium text-gray-900 dark:text-white">{formatPrice(o.total)} {o.currency}</span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">
                                                {o.created_at ? new Date(o.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'}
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

