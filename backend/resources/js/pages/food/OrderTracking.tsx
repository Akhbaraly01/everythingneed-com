import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { api } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { UtensilsCrossed, ArrowLeft, MapPin, Phone, RefreshCcw, CalendarClock } from 'lucide-react';
import { useEffect, useState } from 'react';

interface FoodOrderItem {
    id: string;
    quantity: number;
    unit_price: string | number;
    special_instructions?: string | null;
    menu_item?: { id: string; name: string; price: string | number } | null;
}

interface FoodOrder {
    id: string;
    order_number: string;
    status: string;
    total_amount: string | number;
    delivery_fee?: string | number;
    delivery_address?: string | null;
    phone?: string | null;
    notes?: string | null;
    scheduled_for?: string | null;
    estimated_delivery_time?: string | null;
    created_at: string;
    restaurant?: { id: string; name: string } | null;
    items?: FoodOrderItem[];
}

interface FoodOrderTrackingProps {
    orderId: string;
}

const STATUS_STEPS = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'];

export default function FoodOrderTracking({ orderId }: FoodOrderTrackingProps) {
    const [order, setOrder] = useState<FoodOrder | null>(null);
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);

    useEffect(() => {
        let active = true;
        setLoading(true);
        api.get<{ data: FoodOrder }>(`/api/food/orders/${orderId}`)
            .then((res) => { if (active) setOrder(res.data); })
            .catch(() => { if (active) setOrder(null); })
            .finally(() => { if (active) setLoading(false); });

        return () => { active = false; };
    }, [orderId]);

    const refresh = () => {
        setRefreshing(true);
        api.get<{ data: FoodOrder }>(`/api/food/orders/${orderId}`)
            .then((res) => setOrder(res.data))
            .catch(() => setOrder(null))
            .finally(() => setRefreshing(false));
    };

    const currentStep = order ? STATUS_STEPS.indexOf(order.status) : -1;
    const cancelled = order?.status === 'cancelled';

    return (
        <AppLayout title="Track Order">
            <Head title="Track Order" />
            <div className="max-w-2xl mx-auto space-y-6">
                <div className="flex items-center justify-between gap-3">
                    <Link href="/food/order-history" className="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700">
                        <ArrowLeft className="h-4 w-4" /> Back to my food orders
                    </Link>
                    <button
                        type="button"
                        onClick={refresh}
                        disabled={refreshing}
                        aria-label="Refresh order status"
                        className="inline-flex items-center gap-1 rounded-md border border-gray-300 px-2 py-1 text-xs font-medium text-gray-600 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300"
                    >
                        <RefreshCcw className="h-3 w-3" /> {refreshing ? 'Refreshing...' : 'Refresh'}
                    </button>
                </div>

                {loading ? (
                    <p className="text-gray-500">Loading...</p>
                ) : !order ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                        <UtensilsCrossed className="mx-auto h-12 w-12 text-gray-400" />
                        <p className="mt-4 text-gray-500">Order not found</p>
                    </div>
                ) : (
                    <div className="space-y-6">
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <p className="text-sm text-gray-500">Order #{order.order_number}</p>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{order.restaurant?.name ?? 'Restaurant'}</h1>
                            <p className="text-lg font-semibold text-indigo-600">{formatPrice(Number(order.total_amount))}</p>
                        </div>

                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="font-semibold text-gray-900 dark:text-white mb-4">Order Status</h2>
                            {cancelled ? (
                                <p className="rounded-md bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-900/20 dark:text-red-300">
                                    This order was cancelled.
                                </p>
                            ) : (
                                <div className="flex items-center justify-between">
                                    {STATUS_STEPS.map((step, idx) => (
                                        <div key={step} className="flex flex-col items-center flex-1">
                                            <div className={`h-8 w-8 rounded-full flex items-center justify-center text-xs font-bold ${
                                                idx <= currentStep ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-500 dark:bg-gray-700'
                                            }`}>{idx + 1}</div>
                                            <p className="mt-1 text-[10px] text-center text-gray-500 capitalize">{step.replace(/_/g, ' ')}</p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="font-semibold text-gray-900 dark:text-white mb-3">Items</h2>
                            {(order.items ?? []).length === 0 ? (
                                <p className="text-sm text-gray-500">No items are attached to this order.</p>
                            ) : (
                                (order.items ?? []).map((item) => (
                                    <div key={item.id} className="flex justify-between text-sm py-1">
                                        <span>{item.quantity}x {item.menu_item?.name ?? 'Item'}</span>
                                        <span>{formatPrice(Number(item.unit_price) * item.quantity)}</span>
                                    </div>
                                ))
                            )}
                            {(order.items ?? []).some((item) => item.special_instructions) && (
                                <ul className="mt-3 space-y-1 border-t pt-3 text-xs text-gray-500 dark:border-gray-700">
                                    {(order.items ?? [])
                                        .filter((item) => item.special_instructions)
                                        .map((item) => (
                                            <li key={`note-${item.id}`}>
                                                {item.menu_item?.name ?? 'Item'}: {item.special_instructions}
                                            </li>
                                        ))}
                                </ul>
                            )}
                        </div>

                        {(order.delivery_address || order.phone || order.scheduled_for || order.notes) && (
                            <div className="rounded-lg bg-white p-4 shadow dark:bg-gray-800 space-y-2 text-sm text-gray-600 dark:text-gray-300">
                                {order.delivery_address && (
                                    <p className="flex items-center gap-2"><MapPin className="h-4 w-4" /> {order.delivery_address}</p>
                                )}
                                {order.phone && (
                                    <p className="flex items-center gap-2"><Phone className="h-4 w-4" /> {order.phone}</p>
                                )}
                                {order.scheduled_for && (
                                    <p className="flex items-center gap-2">
                                        <CalendarClock className="h-4 w-4" /> Scheduled for {new Date(order.scheduled_for).toLocaleString()}
                                    </p>
                                )}
                                {order.notes && <p className="text-xs text-gray-500">Notes: {order.notes}</p>}
                            </div>
                        )}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
