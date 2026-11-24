import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Package, ShoppingCart, Truck, Users, ShieldCheck } from 'lucide-react';

export default function MerchantDashboard() {
    const [stats, setStats] = useState<{
        orders: number;
        pending: number;
        spent: number;
        deliveries: number;
    }>({ orders: 0, pending: 0, spent: 0, deliveries: 0 });
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        api.get<{ data: { id: string; status: string; total: number; currency: string }[] }>('/api/merchant/orders')
            .then((r) => {
                const list = r.data ?? [];
                const spent = list.reduce((acc, o) => acc + Number(o.total || 0), 0);
                setStats({
                    orders: list.length,
                    pending: list.filter((o) => o.status === 'pending').length,
                    spent,
                    deliveries: list.filter((o) => o.status === 'delivered').length,
                });
            })
            .catch((e) => toast.error(errorMessage(e, 'Could not load dashboard')))
            .finally(() => setLoading(false));
    }, []);

    if (loading) {
        return (
            <AppLayout title="Merchant Dashboard">
                <Head title="Dashboard" />
                <div className="flex h-screen items-center justify-center">
                    <p className="text-gray-500 dark:text-gray-400">Loading…</p>
                </div>
            </AppLayout>
        );
    }

    return (
        <AppLayout title="Merchant Dashboard">
            <Head title="Dashboard" />

            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Merchant Dashboard</h1>
                    <p className="text-sm text-gray-500 dark:text-gray-400">
                        Manage your wholesale catalogue, bulk orders, quotations and deliveries.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {[{
                        title: 'Total Orders',
                        value: stats.orders,
                        icon: <Package className="h-5 w-5" />,
                        tone: 'text-gray-900 dark:text-white',
                    }, {
                        title: 'Pending',
                        value: stats.pending,
                        icon: <Truck className="h-5 w-5" />,
                        tone: 'text-amber-700 dark:text-amber-300',
                    }, {
                        title: 'Spent',
                        value: formatPrice(stats.spent),
                        icon: <ShoppingCart className="h-5 w-5" />,
                        tone: 'text-indigo-700 dark:text-indigo-300',
                    }, {
                        title: 'Delivered',
                        value: stats.deliveries,
                        icon: <ShieldCheck className="h-5 w-5" />,
                        tone: 'text-green-700 dark:text-green-300',
                    }].map((card) => (
                        <div key={card.title} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">{card.title}</p>
                                    <p className="text-2xl font-bold {card.tone}">{card.value}</p>
                                </div>
                                <div className="p-2 rounded-lg bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500">
                                    {card.icon}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        href="/merchant/catalog"
                        className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 hover:shadow-md transition flex flex-col gap-3"
                    >
                        <div className="p-2 rounded-lg bg-indigo-100 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400">
                            <ShoppingCart className="h-5 w-5" />
                        </div>
                        <h3 className="font-semibold text-gray-900 dark:text-white">Browse Catalogue</h3>
                        <p className="text-xs text-gray-500 dark:text-gray-400">Wholesale products with tiered pricing</p>
                    </Link>
                    <Link
                        href="/merchant/procurement"
                        className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 hover:shadow-md transition flex flex-col gap-3"
                    >
                        <div className="p-2 rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                            <Package className="h-5 w-5" />
                        </div>
                        <h3 className="font-semibold text-gray-900 dark:text-white">Procurement List</h3>
                        <p className="text-xs text-gray-500 dark:text-gray-400">Submit items &amp; match suppliers</p>
                    </Link>
                    <Link
                        href="/merchant/quotes"
                        className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 hover:shadow-md transition flex flex-col gap-3"
                    >
                        <div className="p-2 rounded-lg bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400">
                            <Users className="h-5 w-5" />
                        </div>
                        <h3 className="font-semibold text-gray-900 dark:text-white">Quotations</h3>
                        <p className="text-xs text-gray-500 dark:text-gray-400">Supplier RFQs &amp; negotiation</p>
                    </Link>
                </div>
            </div>
        </AppLayout>
    );
}
