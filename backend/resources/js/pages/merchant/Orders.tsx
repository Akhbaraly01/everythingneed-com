import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { EmptyState } from '@/components/shared/Ui';
import { api, errorMessage, rows } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Package, RefreshCw, Truck } from 'lucide-react';

interface MerchantOrder {
    id: string;
    reference: string;
    status: string;
    total: number;
    currency: string;
    created_at: string;
    items: unknown[];
    delivery?: { id?: string };
}

export default function MerchantOrders() {
    const [orders, setOrders] = useState<MerchantOrder[]>([]);
    const [refreshing, setRefreshing] = useState(false);
    const list = orders;

    const load = async () => {
        setRefreshing(true);
        try {
            const response = await api.get<{ data: MerchantOrder[] }>('/api/merchant/orders');
            setOrders(rows<MerchantOrder>(response));
        } catch (e) {
            toast.error(errorMessage(e, 'Could not load orders'));
        } finally {
            setRefreshing(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const reload = () => load();

    const statusTone = (status: string) => {
        switch (status) {
            case 'delivered': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'pending': case 'confirmed': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'assigned': case 'dispatched': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'failed': case 'cancelled': case 'refunded': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };

    return (
        <AppLayout title="My Bulk Orders">
            <Head title="Bulk Orders" />

            <div className="space-y-6">
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Bulk Orders</h1>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            B2B procurement orders — tracked end to end with delivery confirmation.
                        </p>
                    </div>
                    <button
                        onClick={reload}
                        disabled={refreshing}
                        className={`inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 focus:ring-2 focus:ring-indigo-500 focus:outline-none disabled:opacity-50 ${refreshing ? 'animate-none' : ''}`}
                    >
                        <RefreshCw className={`h-4 w-4 ${refreshing ? 'animate-spin' : ''}`} />
                        Refresh
                    </button>
                </div>

                {list.length === 0 ? (
                    <EmptyState
                        icon={<Package className="h-10 w-10 text-gray-300" />}
                        title="No bulk orders yet"
                        description="Place your first procurement order from the merchant catalogue."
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
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Reference</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Placed</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Items</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">Delivery</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {list.map((order) => (
                                    <tr key={order.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className="font-medium text-gray-900 dark:text-white">{order.reference}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                            {order.created_at ? new Date(order.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className={`rounded-full px-3 py-1 text-xs font-medium ${statusTone(order.status)}`}>
                                                {order.status.replace(/_/g, ' ')}
                                            </span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                            <span className="font-medium text-gray-900 dark:text-white">{formatPrice(order.total)} {order.currency}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                            {Array.isArray(order.items) ? order.items.length : 0}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                            {order.delivery ? (
                                                <Link
                                                    href="/merchant/deliveries"
                                                    className="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300"
                                                >
                                                    <Truck className="h-3 w-3 mr-1" />
                                                    Track
                                                </Link>
                                            ) : (
                                                <span className="text-xs text-gray-400">—</span>
                                            )}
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
