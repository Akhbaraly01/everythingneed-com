import AppLayout from '@/layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { useEffect, useState } from 'react';
import {ArrowRight} from 'lucide-react';
import { formatPrice } from '@/lib/currency';

interface CartItem {
    id: string;
    menu_item: { id?: string; name: string; price: number; image_url: string };
    quantity: number;
    special_instructions: string;
}

interface Restaurant {
    id: string;
    name: string;
}

interface StoredCartItem {
    id: string;
    menu_item_id: string;
    menu_item?: { id: string; name: string; price: number; image_url?: string | null };
    unit_price: number;
    quantity: number;
    special_instructions?: string;
}

interface StoredCart {
    restaurant_id?: string;
    restaurant_name?: string;
    items: StoredCartItem[];
}

export default function FoodCheckout() {
    const [cartItems, setCartItems] = useState<CartItem[]>([]);
    const [restaurant, setRestaurant] = useState<Restaurant | null>(null);
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [form, setForm] = useState({ delivery_address: '', phone: '', notes: '', scheduled_for: '' });

    useEffect(() => {
        // The food cart lives client-side (localStorage), same store Cart.tsx uses.
        try {
            const stored = localStorage.getItem('food_cart');
            if (stored) {
                const cart = JSON.parse(stored) as StoredCart;
                const items = (cart.items ?? []).map((item) => ({
                    id: item.id,
                    menu_item: {
                        id: item.menu_item?.id ?? item.menu_item_id,
                        name: item.menu_item?.name ?? 'Item',
                        price: item.menu_item?.price ?? item.unit_price,
                        image_url: item.menu_item?.image_url ?? '',
                    },
                    quantity: item.quantity,
                    special_instructions: item.special_instructions ?? '',
                }));
                setCartItems(items);
                if (cart.restaurant_id) {
                    setRestaurant({ id: cart.restaurant_id, name: cart.restaurant_name ?? 'Restaurant' });
                }
            }
        } catch {
            toast.warning('Your saved cart could not be read and has been cleared.');
            try { localStorage.removeItem('food_cart'); } catch { /* storage unavailable */ }
        }
        setLoading(false);
    }, []);

    const subtotal = cartItems.reduce((sum, i) => sum + i.menu_item.price * i.quantity, 0);
    const total = subtotal;

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!restaurant) {
            toast.error('Your cart is missing the restaurant. Open the restaurant again and add your items.');
            return;
        }
        setSubmitting(true);
        try {
            const res = await api.post<{ data: { id: string } }>('/api/food/orders', {
                restaurant_id: restaurant.id,
                items: cartItems.map((i) => ({ menu_item_id: i.menu_item.id || i.id, quantity: i.quantity, special_instructions: i.special_instructions })),
                delivery_address: form.delivery_address,
                phone: form.phone,
                notes: form.notes,
                scheduled_for: form.scheduled_for ? new Date(form.scheduled_for).toISOString() : undefined,
            });
            localStorage.removeItem('food_cart');
            router.visit(`/food/orders/${res.data.id}`);
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to place your order'));
            setSubmitting(false);
        }
    };

    if (loading) return <AppLayout title="Food Checkout"><p className="p-12 text-center text-gray-500">Loading...</p></AppLayout>;
    if (cartItems.length === 0) return (
        <AppLayout title="Food Checkout">
            <p className="p-12 text-center text-gray-500">Your cart is empty</p>
            <p className="p-4 text-center"><Link href="/food" className="text-sm font-medium text-indigo-600">Browse Restaurants</Link></p>
        </AppLayout>
    );
    if (!restaurant) return (
        <AppLayout title="Food Checkout">
            <p className="p-12 text-center text-gray-500">Your saved cart is missing the restaurant it belongs to.</p>
            <p className="p-4 text-center"><Link href="/food" className="text-sm font-medium text-indigo-600">Browse Restaurants</Link></p>
        </AppLayout>
    );

    return (
        <AppLayout title="Food Checkout">
            <Head title="Food Checkout" />
            <form onSubmit={handleSubmit} className="mx-auto max-w-3xl space-y-6">
                

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800 space-y-4">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Food Checkout</h1>
                    <h2 className="font-semibold text-gray-900 dark:text-white">Delivery Details</h2>
                    <div>
                        <label htmlFor="food-delivery-address" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Delivery Address</label>
                        <input
                            id="food-delivery-address"
                            required
                            value={form.delivery_address}
                            onChange={(e) => setForm({ ...form, delivery_address: e.target.value })}
                            className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                            placeholder="Full delivery address"
                        />
                    </div>
                    <div>
                        <label htmlFor="food-phone" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Delivery Phone</label>
                        <input
                            id="food-phone"
                            type="tel"
                            required
                            value={form.phone}
                            onChange={(e) => setForm({ ...form, phone: e.target.value })}
                            className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                            placeholder="Contact phone number"
                        />
                    </div>
                    <div>
                        <label htmlFor="food-notes" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Special Instructions</label>
                        <textarea
                            id="food-notes"
                            value={form.notes}
                            onChange={(e) => setForm({ ...form, notes: e.target.value })}
                            rows={2}
                            className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                            placeholder="Any special instructions for delivery..."
                        />
                        <p className="mt-1 text-xs text-gray-500">Saved with your order and shown to the restaurant.</p>
                    </div>
                    <div>
                        <label htmlFor="food-scheduled-for" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Schedule delivery (optional)</label>
                        <input
                            id="food-scheduled-for"
                            type="datetime-local"
                            value={form.scheduled_for}
                            min={new Date(Date.now() + 60 * 60 * 1000).toISOString().slice(0, 16)}
                            onChange={(e) => setForm({ ...form, scheduled_for: e.target.value })}
                            className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                        />
                        <p className="mt-1 text-xs text-gray-500">Leave empty for the earliest delivery. Scheduled slots must be at least 1 hour out (max 7 days).</p>
                    </div>
                    <p className="rounded-lg bg-blue-50 p-3 text-xs text-blue-800 dark:bg-blue-900/20 dark:text-blue-200">
                        No online payment is taken for food orders.
                    </p>
                </div>

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 className="font-semibold text-gray-900 dark:text-white mb-4">Order Summary</h2>
                    <div className="divide-y dark:divide-gray-700">
                        {cartItems.map((item) => (
                            <div key={item.id} className="flex items-center justify-between py-3">
                                <div>
                                    <p className="font-medium text-gray-900 dark:text-white">{item.menu_item.name}</p>
                                    <p className="text-sm text-gray-500">Qty: {item.quantity}</p>
                                    {item.special_instructions && (
                                        <p className="text-xs text-gray-500">Note: {item.special_instructions}</p>
                                    )}
                                </div>
                                <span className="font-semibold text-gray-900 dark:text-white">{formatPrice(item.menu_item.price * item.quantity)}</span>
                            </div>
                        ))}
                    </div>
                    <div className="mt-4 space-y-2 border-t pt-4 dark:border-gray-700">
                        <div className="flex justify-between text-sm">
                            <span className="text-gray-500">Subtotal</span>
                            <span className="text-gray-900 dark:text-white">{formatPrice(subtotal)}</span>
                        </div>
                        <div className="flex justify-between font-semibold">
                            <span className="text-gray-900 dark:text-white">Total</span>
                            <span className="text-gray-900 dark:text-white">{formatPrice(total)}</span>
                        </div>
                    </div>
                </div>

                <button
                    type="submit"
                    disabled={submitting}
                    className="w-full rounded-lg bg-blue-600 px-4 py-3 text-white hover:bg-blue-700 disabled:opacity-50 flex items-center justify-center gap-2"
                >
                    {submitting ? 'Placing Order...' : 'Place Order'} <ArrowRight className="h-4 w-4" />
                </button>
            </form>
        </AppLayout>
    );
}
