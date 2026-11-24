import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Truck, RefreshCw } from 'lucide-react';

const NAV = [
    { label: 'Profiles', href: '/admin/merchant/profiles', icon: Truck, group: 'Merchant', permission: 'delivery.deliveries.view' },
    { label: 'Suppliers', href: '/admin/merchant/suppliers', icon: Truck, group: 'Merchant', permission: 'delivery.deliveries.view' },
    { label: 'Quotations', href: '/admin/merchant/quotes', icon: Truck, group: 'Merchant', permission: 'delivery.deliveries.view' },
    { label: 'Orders', href: '/admin/merchant/orders', icon: Truck, group: 'Merchant', permission: 'delivery.deliveries.view' },
    { label: 'Deliveries', href: '/admin/merchant/deliveries', icon: Truck, group: 'Merchant', permission: 'delivery.deliveries.view' },
];

interface DeliveryRow {
    id: string;
    carrier: string | null;
    tracking_number: string | null;
    status: string;
    estimated_delivery: string | null;
    delivered_at: string | null;
    failure_reason: string | null;
    order: { reference: string; total: number; user: { name: string | null; email: string | null } };
}

export default function AdminMerchantDeliveries() {
    const [deliveries, setDeliveries] = useState<DeliveryRow[]>([]);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState<string | null>(null);
    const [drafts, setDrafts] = useState<Record<string, { carrier: string; tracking: string }>>({});

    const load = () =>
        api.get<{ data: DeliveryRow[] }>('/api/admin/merchant/deliveries')
            .then((r) => setDeliveries(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load deliveries')))
            .finally(() => setLoading(false));

    useEffect(() => {
        load();
    }, []);

    const setDraft = (id: string, key: 'carrier' | 'tracking', value: string) =>
        setDrafts((d) => ({ ...d, [id]: { carrier: d[id]?.carrier ?? '', tracking: d[id]?.tracking ?? '', [key]: value } }));

    const assign = async (d: DeliveryRow) => {
        const carrier = (drafts[d.id]?.carrier ?? '').trim();
        if (!carrier) {
            toast.error('Enter a carrier name first');
            return;
        }
        setBusy(d.id);
        try {
            await api.put(`/api/admin/merchant/deliveries/${d.id}/assign`, { carrier });
            toast.success('Delivery assigned');
            setDrafts((prev) => ({ ...prev, [d.id]: { carrier: '', tracking: '' } }));
            await load();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not assign delivery'));
        } finally {
            setBusy(null);
        }
    };

    const deliver = async (d: DeliveryRow) => {
        const tracking = (drafts[d.id]?.tracking ?? '').trim();
        if (!tracking) {
            toast.error('Enter a tracking number first');
            return;
        }
        setBusy(d.id);
        try {
            await api.post(`/api/admin/merchant/deliveries/${d.id}/deliver`, { tracking_number: tracking });
            toast.success('Delivery completed');
            setDrafts((prev) => ({ ...prev, [d.id]: { carrier: '', tracking: '' } }));
            await load();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not complete delivery'));
        } finally {
            setBusy(null);
        }
    };

    const tone = (status: string) => {
        switch (status) {
            case 'delivered': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'in_transit': case 'dispatched': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'assigned': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'failed': case 'returned': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };

    return (
        <ConsoleLayout title="Deliveries" nav={NAV} kind="admin">
            <Head title="Deliveries" />
            <div className="space-y-6">
                <div>
                    <h2 className="text-lg font-bold text-gray-900 dark:text-white">Deliveries</h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400">Assign carriers, track shipments and confirm delivery to the specified destination.</p>
                </div>
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Order</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Customer</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Carrier</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Tracking</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                                    <th className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 dark:divide-gray-700">
                                {loading ? (
                                    <tr><td colSpan={7} className="p-4 text-center text-gray-500 dark:text-gray-400">Loading…</td></tr>
                                ) : deliveries.length === 0 ? (
                                    <tr><td colSpan={7} className="p-4 text-center text-gray-500 dark:text-gray-400">No deliveries.</td></tr>
                                ) : (
                                    deliveries.map((d) => (
                                        <tr key={d.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <div className="font-medium text-gray-900 dark:text-white font-mono text-xs">{d.order.reference}</div>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {d.order.user?.name ?? '—'} ({d.order.user?.email ?? '—'})
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${tone(d.status)}`}>
                                                    {d.status.replace(/_/g, ' ')}
                                                </span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {d.carrier ?? '—'}
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                <span className="text-sm font-mono text-gray-900 dark:text-white">{d.tracking_number ?? '—'}</span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                                <span className="font-medium text-gray-900 dark:text-white">{d.order.total}</span>
                                            </td>
                                            <td className="border-b border-gray-200 dark:border-gray-600 px-4 py-3">
                                                {d.status === 'delivered' ? (
                                                    <span className="text-xs text-gray-400">Complete</span>
                                                ) : (
                                                    <div className="space-y-2">
                                                        <div className="flex gap-2">
                                                            <input
                                                                type="text"
                                                                placeholder="Carrier"
                                                                value={drafts[d.id]?.carrier ?? ''}
                                                                onChange={(e) => setDraft(d.id, 'carrier', e.target.value)}
                                                                className="w-28 rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                            />
                                                            <button
                                                                onClick={() => assign(d)}
                                                                disabled={busy === d.id}
                                                                className="rounded bg-indigo-600 px-2 py-1 text-xs font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                                                            >
                                                                Assign
                                                            </button>
                                                        </div>
                                                        <div className="flex gap-2">
                                                            <input
                                                                type="text"
                                                                placeholder="Tracking #"
                                                                value={drafts[d.id]?.tracking ?? ''}
                                                                onChange={(e) => setDraft(d.id, 'tracking', e.target.value)}
                                                                className="w-28 rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                            />
                                                            <button
                                                                onClick={() => deliver(d)}
                                                                disabled={busy === d.id}
                                                                className="rounded bg-emerald-600 px-2 py-1 text-xs font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                                                            >
                                                                Deliver
                                                            </button>
                                                        </div>
                                                    </div>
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

