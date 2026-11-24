import AppLayout from '@/layouts/AppLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { api, ApiError, errorMessage } from '@/lib/api';
import type { Product } from '@/types';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { ChevronDown, Package, Search, ShoppingCart, SlidersHorizontal, Star, X } from 'lucide-react';
import Image from '@/components/shared/Image';
import SearchBrandLogo from '@/components/brand/SearchBrandLogo';
import { useEffect, useState } from 'react';

interface ActiveFilters {
    category?: string | null;
    search?: string | null;
    sort?: string | null;
    brand_id?: string | null;
    subcategory?: string | null;
    condition?: string | null;
    min_price?: number | null;
    max_price?: number | null;
    min_rating?: number | null;
    in_stock?: boolean;
}

interface FacetOption {
    value: string;
    label: string;
    count: number;
}

interface Facets {
    price: { min: number; max: number };
    conditions: FacetOption[];
    categories: string[];
    subcategories: string[];
    brands: { id: string; name: string }[];
    ratings: number[];
}

interface ProductsProps {
    products: {
        data: Product[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
        };
    };
    filters?: ActiveFilters;
    facets?: Facets;
}

type QueryValue = string | number | boolean | null | undefined;

const SORT_OPTIONS = [
    { value: 'newest', label: 'Newest' },
    { value: 'price_asc', label: 'Price: Low to High' },
    { value: 'price_desc', label: 'Price: High to Low' },
    { value: 'rating', label: 'Top Rated' },
    { value: 'popular', label: 'Most Popular' },
    { value: 'name_asc', label: 'Name: A-Z' },
];

const CONDITION_LABELS: Record<string, string> = {
    new: 'New',
    used: 'Used',
    refurbished: 'Refurbished',
    for_parts: 'For parts',
};

const inputClass =
    'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white';

function labelClass() {
    return 'mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400';
}

export default function Products({ products, filters, facets }: ProductsProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } } | null };
    const [search, setSearch] = useState(filters?.search ?? '');
    const [cartMessage, setCartMessage] = useState<string | null>(null);
    const [showFilters, setShowFilters] = useState(false);

    const [draft, setDraft] = useState(() => ({
        min_price: filters?.min_price != null ? String(filters.min_price) : '',
        max_price: filters?.max_price != null ? String(filters.max_price) : '',
        condition: filters?.condition ?? '',
        subcategory: filters?.subcategory ?? '',
        brand_id: filters?.brand_id ?? '',
        min_rating: filters?.min_rating != null ? String(filters.min_rating) : '',
        in_stock: Boolean(filters?.in_stock),
    }));

    // Inertia preserves component state across visits; keep the filter form
    // in sync when the server echoes back normalised/clamped values.
    useEffect(() => {
        setDraft({
            min_price: filters?.min_price != null ? String(filters.min_price) : '',
            max_price: filters?.max_price != null ? String(filters.max_price) : '',
            condition: filters?.condition ?? '',
            subcategory: filters?.subcategory ?? '',
            brand_id: filters?.brand_id ?? '',
            min_rating: filters?.min_rating != null ? String(filters.min_rating) : '',
            in_stock: Boolean(filters?.in_stock),
        });
        setSearch(filters?.search ?? '');
    }, [
        filters?.min_price,
        filters?.max_price,
        filters?.condition,
        filters?.subcategory,
        filters?.brand_id,
        filters?.min_rating,
        filters?.in_stock,
        filters?.search,
    ]);

    /** Every navigation keeps all active filters except the keys overridden. */
    const navigate = (overrides: Record<string, QueryValue> = {}) => {
        const query: Record<string, string> = {};
        const put = (key: string, value: QueryValue) => {
            if (value !== null && value !== undefined && value !== '' && value !== false) {
                query[key] = String(value);
            }
        };

        put('search', filters?.search);
        put('category', filters?.category);
        put('sort', filters?.sort && filters.sort !== 'newest' ? filters.sort : null);
        put('brand_id', filters?.brand_id);
        put('subcategory', filters?.subcategory);
        put('condition', filters?.condition);
        put('min_price', filters?.min_price);
        put('max_price', filters?.max_price);
        put('min_rating', filters?.min_rating);
        put('in_stock', filters?.in_stock);
        put('page', products.meta.current_page > 1 ? products.meta.current_page : null);

        for (const [key, value] of Object.entries(overrides)) {
            delete query[key];
            put(key, value);
        }

        router.get('/products', query, { preserveState: true });
    };

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        navigate({ search: search.trim() || null, page: null });
    };

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        navigate({
            min_price: draft.min_price || null,
            max_price: draft.max_price || null,
            condition: draft.condition || null,
            subcategory: draft.subcategory || null,
            brand_id: draft.brand_id || null,
            min_rating: draft.min_rating || null,
            in_stock: draft.in_stock ? '1' : null,
            page: null,
        });
        setShowFilters(false);
    };

    const clearFilters = () => {
        setDraft({
            min_price: '', max_price: '', condition: '', subcategory: '',
            brand_id: '', min_rating: '', in_stock: false,
        });
        setSearch('');
        router.get('/products', {}, { preserveState: true });
    };

    const activeCount = [
        filters?.min_price, filters?.max_price, filters?.condition,
        filters?.subcategory, filters?.brand_id, filters?.min_rating,
        filters?.in_stock,
    ].filter((value) => value !== null && value !== undefined && value !== '' && value !== false).length;

    const categories = facets?.categories?.length
        ? facets.categories.slice(0, 8)
        : ['Electronics', 'Clothing', 'Home', 'Beauty'];

    const priceBounds = facets?.price ?? null;

    const handleAddToCart = async (productId: string, e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        // The cart API is behind auth:sanctum - guests get a sign-in prompt
        // instead of a generic failure toast.
        if (!auth?.user) {
            router.visit('/login');
            return;
        }
        try {
            await api.post('/api/cart/items', { product_id: productId, quantity: 1 });
            setCartMessage('Added to cart!');
            setTimeout(() => setCartMessage(null), 2000);
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                router.visit('/login');
                return;
            }
            toast.error(errorMessage(err, 'Could not add to cart. Please try again.'));
        }
    };

    return (
        <AppLayout title="Products">
            <Head title="Products" />

            <div className="space-y-6">
                <h1 className="sr-only text-2xl font-bold text-gray-900 dark:text-white">Products</h1>
                {cartMessage && (
                    <div className="fixed bottom-4 right-4 z-50 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-lg">
                        {cartMessage}
                    </div>
                )}

                {/* Search + category rail */}
                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <form onSubmit={handleSearch} className="flex gap-2" role="search">
                        <div className="relative flex-1 lg:w-72">
                            <label htmlFor="product-search" className="sr-only">Search products</label>
                            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                id="product-search"
                                type="text"
                                placeholder="Search products..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className={`${inputClass} pl-10`}
                            />
                        </div>
                        <button type="submit" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                            Search
                        </button>
                    </form>
                    <div className="flex gap-2 overflow-x-auto pb-1 max-w-full" style={{ scrollbarWidth: 'none' }}>
                        <Link
                            href="/products"
                            className={`flex-shrink-0 rounded-lg px-4 py-2 text-sm font-medium ${
                                !filters?.category ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'
                            }`}
                        >
                            All
                        </Link>
                        {categories.map((cat) => (
                            <button
                                key={cat}
                                type="button"
                                onClick={() => navigate({ category: cat, page: null })}
                                className={`flex-shrink-0 rounded-lg px-4 py-2 text-sm font-medium ${
                                    filters?.category?.toLowerCase() === cat.toLowerCase()
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'
                                }`}
                            >
                                {cat}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="flex flex-col gap-6 lg:flex-row">
                    {/* Filter panel (G1) */}
                    <aside className="lg:w-72 lg:flex-shrink-0">
                        <button
                            type="button"
                            onClick={() => setShowFilters((v) => !v)}
                            aria-expanded={showFilters}
                            aria-controls="product-filters"
                            className="flex w-full items-center justify-between rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-600 dark:text-gray-200 lg:hidden"
                        >
                            <span className="flex items-center gap-2">
                                <SlidersHorizontal className="h-4 w-4" /> Filters
                                {activeCount > 0 && (
                                    <span className="rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">{activeCount}</span>
                                )}
                            </span>
                            <ChevronDown className={`h-4 w-4 transition-transform ${showFilters ? 'rotate-180' : ''}`} />
                        </button>

                        <form
                            id="product-filters"
                            onSubmit={applyFilters}
                            className={`${showFilters ? 'block' : 'hidden'} mt-3 space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:mt-0 lg:block`}
                        >
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex min-w-0 items-center gap-2">
                                    {/* The official search logo heads the filter
                                        panel. Decorative - the "Filters"
                                        heading carries the meaning. */}
                                    <SearchBrandLogo height={24} title={null} />
                                    <h2 className="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                        Filters
                                    </h2>
                                </div>
                                {activeCount > 0 && (
                                    <button type="button" onClick={clearFilters} className="flex shrink-0 items-center gap-1 text-xs text-indigo-600 hover:underline">
                                        <X className="h-3 w-3" /> Clear all
                                    </button>
                                )}
                            </div>

                            {/* Price range */}
                            <fieldset>
                                <legend className={labelClass()}>Price range</legend>
                                <div className="flex items-center gap-2">
                                    <input
                                        id="filter-min-price"
                                        aria-label="Minimum price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder={facets?.price?.min != null ? String(Math.floor(facets.price.min)) : 'Min'}
                                        value={draft.min_price}
                                        onChange={(e) => setDraft({ ...draft, min_price: e.target.value })}
                                        className={inputClass}
                                    />
                                    <span className="text-xs text-gray-400">–</span>
                                    <input
                                        id="filter-max-price"
                                        aria-label="Maximum price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder={facets?.price?.max != null ? String(Math.ceil(facets.price.max)) : 'Max'}
                                        value={draft.max_price}
                                        onChange={(e) => setDraft({ ...draft, max_price: e.target.value })}
                                        className={inputClass}
                                    />
                                </div>
                                {priceBounds && priceBounds.max > 0 && (
                                    <p className="mt-1 text-[11px] text-gray-400">
                                        Catalogue: {formatPrice(priceBounds.min)} – {formatPrice(priceBounds.max)}
                                    </p>
                                )}
                            </fieldset>

                            {/* Condition */}
                            <div>
                                <label htmlFor="filter-condition" className={labelClass()}>Condition</label>
                                <select
                                    id="filter-condition"
                                    value={draft.condition}
                                    onChange={(e) => setDraft({ ...draft, condition: e.target.value })}
                                    className={inputClass}
                                >
                                    <option value="">Any condition</option>
                                    {(facets?.conditions?.length
                                        ? facets.conditions.map((c) => ({ value: c.value, label: c.label }))
                                        : Object.entries(CONDITION_LABELS).map(([value, label]) => ({ value, label }))
                                    ).map((option) => (
                                        <option key={option.value} value={option.value}>{option.label}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Brand */}
                            {!!facets?.brands?.length && (
                                <div>
                                    <label htmlFor="filter-brand" className={labelClass()}>Brand</label>
                                    <select
                                        id="filter-brand"
                                        value={draft.brand_id}
                                        onChange={(e) => setDraft({ ...draft, brand_id: e.target.value })}
                                        className={inputClass}
                                    >
                                        <option value="">All brands</option>
                                        {facets.brands.map((brand) => (
                                            <option key={brand.id} value={brand.id}>{brand.name}</option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {/* Subcategory */}
                            {!!facets?.subcategories?.length && (
                                <div>
                                    <label htmlFor="filter-subcategory" className={labelClass()}>Subcategory</label>
                                    <select
                                        id="filter-subcategory"
                                        value={draft.subcategory}
                                        onChange={(e) => setDraft({ ...draft, subcategory: e.target.value })}
                                        className={inputClass}
                                    >
                                        <option value="">All subcategories</option>
                                        {facets.subcategories.map((sub) => (
                                            <option key={sub} value={sub}>{sub}</option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {/* Rating */}
                            <div>
                                <label htmlFor="filter-rating" className={labelClass()}>Minimum rating</label>
                                <select
                                    id="filter-rating"
                                    value={draft.min_rating}
                                    onChange={(e) => setDraft({ ...draft, min_rating: e.target.value })}
                                    className={inputClass}
                                >
                                    <option value="">Any rating</option>
                                    {(facets?.ratings ?? [4, 3, 2, 1]).map((rating) => (
                                        <option key={rating} value={rating}>{rating} stars &amp; up</option>
                                    ))}
                                </select>
                            </div>

                            {/* Availability */}
                            <label className="flex cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input
                                    type="checkbox"
                                    checked={draft.in_stock}
                                    onChange={(e) => setDraft({ ...draft, in_stock: e.target.checked })}
                                    className="h-4 w-4 rounded border-gray-300"
                                />
                                In stock only
                            </label>

                            <button type="submit" className="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                                Apply filters
                            </button>
                        </form>
                    </aside>

                    {/* Results */}
                    <div className="min-w-0 flex-1">
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm text-gray-500 dark:text-gray-400" aria-live="polite">
                                {products.meta.total} product{products.meta.total !== 1 ? 's' : ''} found
                            </p>
                            <div className="flex items-center gap-2">
                                <label htmlFor="product-sort" className="text-sm text-gray-500 dark:text-gray-400">Sort:</label>
                                <select
                                    id="product-sort"
                                    value={filters?.sort ?? 'newest'}
                                    onChange={(e) => navigate({ sort: e.target.value === 'newest' ? null : e.target.value, page: null })}
                                    className="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                >
                                    {SORT_OPTIONS.map((option) => (
                                        <option key={option.value} value={option.value}>{option.label}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        {activeCount > 0 && (
                            <div className="mt-2 flex flex-wrap gap-2" aria-label="Active filters">
                                {filters?.min_price != null && <span className="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200">Min {formatPrice(Number(filters.min_price))}</span>}
                                {filters?.max_price != null && <span className="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200">Max {formatPrice(Number(filters.max_price))}</span>}
                                {filters?.condition && <span className="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200">{CONDITION_LABELS[filters.condition] ?? filters.condition}</span>}
                                {filters?.min_rating != null && <span className="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200">{filters.min_rating}+ stars</span>}
                                {filters?.in_stock && <span className="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200">In stock</span>}
                                <button type="button" onClick={clearFilters} className="text-xs text-gray-500 underline hover:text-indigo-600">Clear all</button>
                            </div>
                        )}

                        <div className="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                            {products.data.map((product) => (
                                <Link
                                    key={product.id}
                                    href={`/products/${product.slug ?? product.id}`}
                                    className="group rounded-lg bg-white shadow transition hover:shadow-md dark:bg-gray-800"
                                >
                                    <div className="relative aspect-square overflow-hidden rounded-t-lg bg-gray-100 dark:bg-gray-700">
                                        <Image
                                            src={product.image_url ?? null}
                                            alt={product.name}
                                            className="h-full w-full object-cover"
                                            fallbackNode={<Package className="h-12 w-12 text-gray-400" />}
                                        />
                                        <button
                                            onClick={(e) => handleAddToCart(product.id, e)}
                                            aria-label={`Add ${product.name} to cart`}
                                            className="absolute right-2 top-2 rounded-full bg-white p-2 shadow-md opacity-70 transition hover:bg-indigo-50 hover:opacity-100 focus:opacity-100 focus-visible:opacity-100"
                                            title="Add to cart"
                                        >
                                            <ShoppingCart className="h-4 w-4 text-indigo-600" />
                                        </button>
                                    </div>
                                    <div className="p-4">
                                        <div className="flex flex-wrap items-center gap-2">
                                            {product.condition && product.condition !== 'new' && (
                                                <span className="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wide text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                                                    {CONDITION_LABELS[product.condition] ?? product.condition}
                                                </span>
                                            )}
                                            {product.stock_quantity === 0 && (
                                                <span className="rounded bg-gray-200 px-2 py-0.5 text-[10px] font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">Out of stock</span>
                                            )}
                                        </div>
                                        <h3 className="mt-1 text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-white">{product.name}</h3>
                                        <p className="mt-1 text-xs text-gray-500">{product.category}{product.subcategory ? ` · ${product.subcategory}` : ''}</p>
                                        <div className="mt-2 flex items-center gap-1">
                                            <Star className="h-3 w-3 fill-yellow-400 text-yellow-400" />
                                            <span className="text-xs text-gray-600 dark:text-gray-300">{product.rating ?? 'N/A'}</span>
                                            <span className="text-xs text-gray-400">({product.reviews_count ?? 0})</span>
                                        </div>
                                        <div className="mt-3 flex items-center justify-between">
                                            <div>
                                                <span className="text-lg font-bold text-gray-900 dark:text-white">{formatPrice(product.price)}</span>
                                                {product.compare_price && (
                                                    <span className="ml-2 text-sm text-gray-400 line-through">{formatPrice(product.compare_price)}</span>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            ))}
                        </div>

                        {products.data.length === 0 && (
                            <div className="rounded-xl border border-dashed border-gray-300 py-16 text-center dark:border-gray-600">
                                <p className="text-sm font-medium text-gray-700 dark:text-gray-200">No products match these filters.</p>
                                <button type="button" onClick={clearFilters} className="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                                    Clear filters
                                </button>
                            </div>
                        )}

                        {products.meta.last_page > 1 && (
                            <nav className="mt-6 flex flex-wrap justify-center gap-2" aria-label="Product pages">
                                {Array.from({ length: products.meta.last_page }, (_, i) => i + 1).map((page) => (
                                    <button
                                        key={page}
                                        type="button"
                                        onClick={() => navigate({ page })}
                                        aria-current={page === products.meta.current_page ? 'page' : undefined}
                                        className={`rounded-lg px-4 py-2 text-sm font-medium ${
                                            page === products.meta.current_page
                                                ? 'bg-indigo-600 text-white'
                                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'
                                        }`}
                                    >
                                        {page}
                                    </button>
                                ))}
                            </nav>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
