import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { EmptyState } from '@/components/shared/Ui';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { ShoppingCart, Trash2, ArrowRight, AlertCircle, CheckCircle2 } from 'lucide-react';

interface CartItem {
    id: string;
    product_id: string;
    name: string | null;
    image_url: string | null;
    quantity: number;
    unit_price: number;
    line_total: number;
}

interface CartData {
    cart_id?: string;
    status?: string;
    items: CartItem[];
}

interface PlacedOrder {
    id: string;
    reference: string;
    total: number;
    status: string;
}

export default function MerchantCart() {
    const [items, setItems] = useState<CartItem[]>([]);
    const [total, setTotal] = useState(0);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [placed, setPlaced] = useState<PlacedOrder | null>(null);
    const [address, setAddress] = useState({
        country: 'GH',
        city: '',
        district: '',
        region: '',
        address_line_1: '',
        address_line_2: '',
    });

    const load = async () => {
        setLoading(true);
        try {
            const response = await api.get<{ data: CartData | CartItem[]; meta?: { total?: number; items?: number } }>('/api/merchant/cart');
            const payload = response?.data;
            const list = Array.isArray(payload) ? [] : (payload?.items ?? []);
            setItems(list);
            setTotal(Number(response?.meta?.total ?? 0));
        } catch (e) {
            toast.error(errorMessage(e, 'Could not load bulk cart'));
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const updateQuantity = async (itemId: string, quantity: number) => {
        if (quantity < 1) return;
        setBusy(true);
        try {
            await api.put(`/api/merchant/cart/${itemId}`, { quantity });
            await load();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not update quantity'));
            await load();
        } finally {
            setBusy(false);
        }
    };

    const removeItem = async (itemId: string) => {
        setBusy(true);
        try {
            await api.del(`/api/merchant/cart/${itemId}`);
            toast.success('Item removed');
            await load();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not remove item'));
        } finally {
            setBusy(false);
        }
    };

    const clearCart = async () => {
        setBusy(true);
        try {
            await api.del('/api/merchant/cart');
            setItems([]);
            setTotal(0);
            toast.success('Cart cleared');
        } catch (e) {
            toast.error(errorMessage(e, 'Could not clear cart'));
        } finally {
            setBusy(false);
        }
    };

    const placeOrder = async () => {
        if (!address.country || !address.city || !address.address_line_1) {
            toast.error('Country, city and address line 1 are required');
            return;
        }
        setBusy(true);
        try {
            const response = await api.post<{ data: PlacedOrder }>('/api/merchant/orders', {
                delivery_address: address,
            });
            const order = response?.data;
            if (order) {
                setPlaced(order);
                setItems([]);
                setTotal(0);
                toast.success('Purchase order placed');
            } else {
                await load();
            }
        } catch (e) {
            toast.error(errorMessage(e, 'Could not place the order'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <AppLayout title="Bulk Cart - B2B Procurement">
            <Head title="Bulk Cart" />

            <div className="space-y-6">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Bulk Cart</h1>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            Quantities and prices are re-validated server-side when the purchase order is placed.
                        </p>
                    </div>
                    <Link
                        href="/merchant/catalog"
                        className="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                    >
                        Continue shopping
                    </Link>
                </div>

                {placed ? (
                    <div className="rounded-xl border border-green-200 bg-green-50 p-6 dark:border-green-900/30 dark:bg-green-900/10">
                        <div className="flex items-center gap-3">
                            <CheckCircle2 className="h-8 w-8 text-green-600 dark:text-green-400" />
                            <div>
                                <h2 className="text-lg font-semibold text-green-800 dark:text-green-200">
                                    Purchase order {placed.reference} created
                                </h2>
                                <p className="text-sm text-green-700 dark:text-green-300">
                                    Total {formatPrice(Number(placed.total))}. Fulfilment and invoicing are handled by the merchant desk.
                                </p>
                            </div>
                        </div>
                        <div className="mt-4 flex flex-wrap gap-3">
                            <Link
                                href="/merchant/orders"
                                className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                            >
                                View my orders <ArrowRight className="h-4 w-4" />
                            </Link>
                            <Link
                                href="/merchant/catalog"
                                className="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                Buy more
                            </Link>
                        </div>
                    </div>
                ) : null}

                {!placed && items.length === 0 && !loading ? (
                    <EmptyState
                        icon={<ShoppingCart className="h-10 w-10 text-gray-300" />}
                        title="Your bulk cart is empty"
                        description="Add products from the merchant catalogue to start a purchase order."
                    />
                ) : null}

                {items.length > 0 ? (
                    <div className="grid gap-6 lg:grid-cols-3">
                        <div className="lg:col-span-2 overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                            <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Product</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Unit price</th>
                                        <th className="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Quantity</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Line total</th>
                                        <th className="px-4 py-3" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 dark:divide-gray-700">
                                    {items.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    <div className="h-12 w-12 rounded-lg border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-700 overflow-hidden">
                                                        {item.image_url ? (
                                                            <img src={item.image_url} alt={item.name ?? 'Product'} className="h-full w-full object-cover" loading="lazy" />
                                                        ) : null}
                                                    </div>
                                                    <span className="text-sm font-medium text-gray-900 dark:text-white">{item.name ?? 'Product'}</span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-300">{formatPrice(Number(item.unit_price))}</td>
                                            <td className="px-4 py-3 text-center">
                                                <input
                                                    type="number"
                                                    min={1}
                                                    value={item.quantity}
                                                    disabled={busy}
                                                    onChange={(e) => {
                                                        const next = parseInt(e.target.value, 10);
                                                        if (!Number.isNaN(next) && next > 0) {
                                                            updateQuantity(item.id, next);
                                                        }
                                                    }}
                                                    className="w-16 rounded-lg border border-gray-300 bg-white px-2 py-1 text-center text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                                />
                                            </td>
                                            <td className="px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">{formatPrice(Number(item.line_total))}</td>
                                            <td className="px-4 py-3 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => removeItem(item.id)}
                                                    disabled={busy}
                                                    className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:opacity-50 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                                >
                                                    <Trash2 className="h-4 w-4" /> Remove
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                            <div className="flex items-center justify-between border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                                <button
                                    type="button"
                                    onClick={clearCart}
                                    disabled={busy}
                                    className="text-sm font-medium text-gray-500 hover:text-rose-600 disabled:opacity-50 dark:text-gray-400"
                                >
                                    Clear cart
                                </button>
                                <span className="text-sm text-gray-500 dark:text-gray-400">{items.length} line(s)</span>
                            </div>
                        </div>

                        <div className="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Delivery and checkout</h2>
                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                A purchase order is created; no card is charged online. Your merchant desk confirms invoicing and delivery.
                            </p>
                            <div className="mt-4 space-y-3">
                                <div>
                                    <label className="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Country *</label>
                                    <input
                                        value={address.country}
                                        onChange={(e) => setAddress({ ...address, country: e.target.value })}
                                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">City *</label>
                                    <input
                                        value={address.city}
                                        onChange={(e) => setAddress({ ...address, city: e.target.value })}
                                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">District</label>
                                    <input
                                        value={address.district}
                                        onChange={(e) => setAddress({ ...address, district: e.target.value })}
                                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Region</label>
                                    <input
                                        value={address.region}
                                        onChange={(e) => setAddress({ ...address, region: e.target.value })}
                                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Address line 1 *</label>
                                    <input
                                        value={address.address_line_1}
                                        onChange={(e) => setAddress({ ...address, address_line_1: e.target.value })}
                                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Address line 2</label>
                                    <input
                                        value={address.address_line_2}
                                        onChange={(e) => setAddress({ ...address, address_line_2: e.target.value })}
                                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div className="mt-4 flex items-center justify-between border-t border-gray-200 pt-4 dark:border-gray-700">
                                <span className="text-sm font-medium text-gray-500 dark:text-gray-400">Cart total</span>
                                <span className="text-xl font-bold text-gray-900 dark:text-white">{formatPrice(total)}</span>
                            </div>

                            <button
                                type="button"
                                onClick={placeOrder}
                                disabled={busy || items.length === 0}
                                className={`mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold ${
                                    busy || items.length === 0
                                        ? 'cursor-not-allowed bg-gray-300 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                                        : 'bg-indigo-600 text-white hover:bg-indigo-500'
                                }`}
                            >
                                {busy ? 'Placing order...' : (<><AlertCircle className="h-4 w-4" />Place purchase order</>)}
                            </button>
                        </div>
                    </div>
                ) : null}
            </div>
        </AppLayout>
    );
}
