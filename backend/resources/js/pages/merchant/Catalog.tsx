import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { EmptyState } from '@/components/shared/Ui';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { ShoppingCart, Plus, AlertCircle, Truck } from 'lucide-react';

interface CatalogProduct {
    id: string;
    name: string;
    slug: string;
    category: string;
    image_url: string | null;
    price: number;
    compare_price: number | null;
    stock_quantity: number;
    is_active: boolean;
    wholesale_price: number | null;
    wholesale_min_quantity: number | null;
    unit_price: number;
    vendor: unknown;
}

export default function MerchantCatalog() {
    const [data, setData] = useState<CatalogProduct[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 20, total: 0 });
    const [pricingGroup, setPricingGroup] = useState<string | null>(null);
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState('');
    const [loading, setLoading] = useState(false);
    const [cartCount, setCartCount] = useState(0);

    const load = async () => {
        setLoading(true);
        try {
            const qs = new URLSearchParams();
            if (query) qs.set('search', query);
            if (category) qs.set('category', category);
            const response = await api.get<{ data: CatalogProduct[]; meta: { current_page: number; last_page: number; per_page: number; total: number }; pricing_group: string | null }>(`/api/merchant/catalog?${qs}`);
            setData(response.data ?? []);
            setMeta(response.meta ?? { current_page: 1, last_page: 1, per_page: 20, total: 0 });
            setPricingGroup(response.pricing_group ?? null);
        } catch (e) {
            toast.error(errorMessage(e, 'Could not load catalogue'));
        } finally {
            setLoading(false);
        }
    };

    const loadCart = async () => {
        try {
            const response = await api.get<{ meta?: { items?: number } }>('/api/merchant/cart');
            setCartCount(response?.meta?.items ?? 0);
        } catch {
            // Cart may not exist yet.
        }
    };

    useEffect(() => {
        load();
        loadCart();
    }, [query, category]);

    const categories = Array.from(new Set(data.map((d) => d.category).filter(Boolean)));

    const filtered = data.filter((d) => {
        const match = query.toLowerCase().split(' ').every((term) => d.name.toLowerCase().includes(term.toLowerCase()));
        return match && (!category || d.category === category);
    });

    const addToCart = async (productId: string, qtyEl: HTMLInputElement | null) => {
        const quantity = Math.max(1, parseInt(qtyEl?.value ?? '1', 10) || 1);
        setLoading(true);
        try {
            await api.post('/api/merchant/cart', { product_id: productId, quantity });
            toast.success('Added to bulk cart');
            await loadCart();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not add item to cart'));
        } finally {
            setLoading(false);
        }
    };

    return (
        <AppLayout title="Merchant Catalogue — B2B Procurement">
            <Head title="Merchant Catalogue" />

            <div className="space-y-6">
                <div className="flex flex-col lg:flex-row lg:items-end gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            Merchant Catalogue
                        </h1>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            Wholesale pricing with quantity tiers. Prices are confirmed server-side at checkout.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <input
                            id="search"
                            type="search"
                            placeholder="Search products…"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        />
                        <select
                            value={category}
                            onChange={(e) => setCategory(e.target.value)}
                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        >
                            <option value="">All categories</option>
                            {categories.map((c) => (
                                <option key={c} value={c}>
                                    {c}
                                </option>
                            ))}
                        </select>
                        <Link
                            href="/merchant/cart"
                            className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600"
                        >
                            <ShoppingCart className="h-4 w-4" />
                            Bulk cart ({cartCount})
                        </Link>
                    </div>
                </div>

                {pricingGroup ? (
                    <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-200">
                        Wholesale pricing group:{' '}
                        <span className="font-semibold">{pricingGroup}</span>{' '}
                        — quantity-tier prices apply when the order minimum is met.
                    </div>
                ) : (
                    <div className="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-900/30 dark:bg-blue-900/10 dark:text-blue-200">
                        No wholesale pricing group assigned. Ask an administrator to verify your merchant account for tiered pricing.
                    </div>
                )}

                {filtered.length === 0 ? (
                    <EmptyState
                        icon={<AlertCircle className="h-10 w-10 text-gray-300" />}
                        title="No products match"
                        description="Try adjusting your search or category filter."
                    />
                ) : (
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {filtered.map((p) => {
                            const onSale = p.wholesale_price != null && p.wholesale_price < p.unit_price;
                            return (
                                <div
                                    key={p.id}
                                    className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 hover:shadow-md transition"
                                >
                                    <div className="flex items-center justify-between mb-3">
                                        <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                            p.stock_quantity > 0
                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300'
                                                : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400'
                                        }`}>
                                            {p.stock_quantity > 0 ? 'In stock' : 'Out of stock'}
                                        </span>
                                        {onSale && (
                                            <span className="rounded-full px-2.5 py-0.5 text-xs font-medium bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">
                                                Wholesale
                                            </span>
                                        )}
                                    </div>
                                    <Link
                                        href={`/products/${p.slug || p.id}`}
                                        className="block"
                                    >
                                        <div className="aspect-square rounded-lg border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-700 mb-3">
                                            {p.image_url ? (
                                                <img
                                                    src={p.image_url}
                                                    alt={p.name}
                                                    className="rounded-lg h-full w-full object-cover"
                                                    loading="lazy"
                                                    decoding="async"
                                                />
                                            ) : (
                                                <div className="h-full w-full flex items-center justify-center text-gray-400 text-sm">
                                                    <Truck className="h-6 w-6" />
                                                </div>
                                            )}
                                        </div>
                                        <h3 className="font-semibold text-gray-900 dark:text-white leading-snug">
                                            {p.name}
                                        </h3>
                                        <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            {p.category}
                                        </p>
                                    </Link>
                                    <div className="mt-2 flex items-end gap-2">
                                        <span className="text-lg font-bold text-gray-900 dark:text-white">
                                            {formatPrice(p.unit_price)}
                                        </span>
                                        {onSale && (
                                            <span className="text-sm text-gray-400 line-through dark:text-gray-500">
                                                {formatPrice(p.price)}
                                            </span>
                                        )}
                                        {p.wholesale_min_quantity != null && (
                                            <span className="text-xs text-indigo-600 font-medium dark:text-indigo-400">
                                                Min {p.wholesale_min_quantity}
                                            </span>
                                        )}
                                    </div>
                                    <div className="mt-4 flex items-center gap-2">
                                        <input
                                            type="number"
                                            min="1"
                                            defaultValue="1"
                                            className="w-16 rounded-lg border border-gray-300 bg-white px-2 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none text-center"
                                        />
                                        <button
                                            onClick={(e) => {
                                                e.preventDefault();
                                                const input = e.currentTarget.closest('div')?.querySelector('input');
                                                addToCart(p.id, input as HTMLInputElement | null);
                                            }}
                                            disabled={p.stock_quantity <= 0 || loading}
                                            className={`flex-1 rounded-lg px-4 py-2 text-sm font-semibold ${
                                                p.stock_quantity <= 0 || loading
                                                    ? 'bg-gray-300 text-gray-500 dark:bg-gray-700 dark:text-gray-400 cursor-not-allowed'
                                                    : 'bg-indigo-600 text-white hover:bg-indigo-500 dark:bg-indigo-600'
                                            }`}
                                        >
                                            {loading ? 'Adding…' : (<><Plus className="h-4 w-4 mr-1.5" />Add</>)}
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
                <div className="text-xs text-gray-500 dark:text-gray-400">
                    Showing {filtered.length} of {meta.total} products (page {meta.current_page} of {meta.last_page})
                </div>
            </div>
        </AppLayout>
    );
}

