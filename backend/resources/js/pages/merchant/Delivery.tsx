import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { EmptyState } from '@/components/shared/Ui';
import { api, errorMessage, rows } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Truck, RefreshCw } from 'lucide-react';

interface MerchantDeliveryRow {
    id: string;
    carrier: string | null;
    tracking_number: string | null;
    status: string;
    estimated_delivery: string | null;
    delivered_at: string | null;
    order: { reference: string; total: number };
}

export default function MerchantDelivery() {
    const [deliveries, setDeliveries] = useState<MerchantDeliveryRow[]>([]);
    const [refreshing, setRefreshing] = useState(false);
    const list = deliveries;

    const load = async () => {
        setRefreshing(true);
        try {
            const response = await api.get<{ data: MerchantDeliveryRow[] }>('/api/merchant/deliveries');
            setDeliveries(rows<MerchantDeliveryRow>(response));
        } catch (e) {
            toast.error(errorMessage(e, 'Could not load deliveries'));
        } finally {
            setRefreshing(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const statusTone = (status: string) => {
        switch (status) {
            case 'delivered': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'in_transit': case 'dispatched': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'assigned': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'failed': case 'returned': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };

    return (
        <AppLayout title="Deliveries">
            <Head title="Deliveries" />

            <div className="space-y-6">
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Deliveries</h1>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            End-to-end delivery to your specified destination with tracking.
                        </p>
                    </div>
                    <button
                        onClick={() => load()}
                        disabled={refreshing}
                        className={`inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 focus:ring-2 focus:ring-indigo-500 focus:outline-none disabled:opacity-50 ${refreshing ? 'animate-none' : ''}`}
                    >
                        <RefreshCw className={`h-4 w-4 ${refreshing ? 'animate-spin' : ''}`} />
                        Refresh
                    </button>
                </div>

                {list.length === 0 ? (
                    <EmptyState
                        icon={<Truck className="h-10 w-10 text-gray-300" />}
                        title="No deliveries yet"
                        description="Place an order from the merchant catalogue to track its delivery."
                        action={
                            <Link href="/merchant/catalog" className="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600">
                                Browse Catalogue
                            </Link>
                        }
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse border border-gray-200 dark:border-gray-700">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Order</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Carrier</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Tracking</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Estimated</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {list.map((d) => (
                                    <tr key={d.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className="font-medium text-gray-900 dark:text-white">{d.order.reference}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className={`rounded-full px-3 py-1 text-xs font-medium ${statusTone(d.status)}`}>
                                                {d.status.replace(/_/g, ' ')}
                                            </span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                            {d.carrier ?? '—'}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className="text-sm font-mono text-gray-900 dark:text-white">{d.tracking_number ?? '—'}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-500 dark:text-gray-400">
                                            {d.estimated_delivery ?? '—'}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                            <span className="font-medium text-gray-900 dark:text-white">{formatPrice(d.order.total)}</span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
