import { Head, Link, usePage } from '@inertiajs/react';
import MarketplaceLayout from '@/layouts/MarketplaceLayout';
import { api, errorMessage } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { Button } from '@/components/shared/Button';
import { toast } from 'sonner';
import { useCallback, useEffect, useState } from 'react';
import {
    Search, Filter, Package, MapPin, ShoppingCart, ChevronLeft,
    ChevronRight, HelpCircle, Wrench,
} from 'lucide-react';

interface SparePart {
    id: string;
    title: string;
    slug: string;
    part_number: string | null;
    category: string | null;
    condition: string;
    compatible_makes: string[] | null;
    compatible_models: string[] | null;
    compatible_years: string | null;
    compatible_vehicle_types: string[] | null;
    stock_quantity: number;
    price: number;
    currency: string;
    description: string | null;
    image_url: string | null;
    brand: string | null;
    vendor: { id: string; store_name: string } | null;
}

interface SparePartsPageProps {
    parts?: SparePart[];
    meta?: { current_page: number; last_page: number; per_page: number; total: number };
    filters?: {
        categories: string[];
        category_labels: Record<string, string>;
        conditions: string[];
        currency: string;
    };
}

const CONDITION_LABELS: Record<string, string> = {
    new: 'New',
    used: 'Used',
    refurbished: 'Refurbished',
};

const PartIcon = ({ className }: { className?: string }) => (
    <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M20 7l-8-4v16l8-4V7zM4 7l8-4v16l-8-4V7z" />
    </svg>
);

export default function SparePartsIndex({ parts: initialParts = [], meta: initialMeta, filters: initialFilters }: SparePartsPageProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } | null } };

    const [parts, setParts] = useState<SparePart[]>(initialParts);
    const [meta, setMeta] = useState(initialMeta ?? { current_page: 1, last_page: 1, per_page: 15, total: 0 });
    const [filters, setFilters] = useState(initialFilters ?? {
        categories: [],
        category_labels: {},
        conditions: ['new', 'used', 'refurbished'],
        currency: 'USD',
    });

    const [search, setSearch] = useState('');
    const [category, setCategory] = useState('');
    const [condition, setCondition] = useState('');
    const [brand, setBrand] = useState('');
    const [make, setMake] = useState('');
    const [minPrice, setMinPrice] = useState('');
    const [maxPrice, setMaxPrice] = useState('');
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(false);
    const [showFilters, setShowFilters] = useState(false);

    const fetchParts = useCallback(async (pageNum: number) => {
        setLoading(true);
        try {
            const params = new URLSearchParams();
            params.set('page', String(pageNum));
            params.set('per_page', '15');
            if (search) params.set('search', search);
            if (category) params.set('category', category);
            if (condition) params.set('condition', condition);
            if (brand) params.set('brand', brand);
            if (make) params.set('make', make);
            if (minPrice) params.set('min_price', minPrice);
            if (maxPrice) params.set('max_price', maxPrice);

            const res = await api.get<{
                data: SparePart[];
                meta: typeof meta;
                filters: typeof filters;
            }>(`/api/vehicle-spare-parts?${params.toString()}`);
            const data = res;
            setParts(data.data ?? []);
            if (data.meta) setMeta(data.meta);
            if (data.filters) setFilters(data.filters);
        } catch {
            toast.error('Failed to load spare parts');
        } finally {
            setLoading(false);
        }
    }, [search, category, condition, brand, make, minPrice, maxPrice]);

    useEffect(() => {
        const timer = setTimeout(() => fetchParts(1), 350);
        return () => clearTimeout(timer);
    }, [fetchParts]);

    const handlePageChange = (newPage: number) => {
        if (newPage < 1 || newPage > meta.last_page) return;
        setPage(newPage);
        fetchParts(newPage);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const handleAddToCart = async (partId: string) => {
        try {
            await api.post('/api/cart/items', {
                product_type: 'vehicle_spare_part',
                product_id: partId,
                quantity: 1,
            });
            toast.success('Added to cart');
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to add to cart'));
        }
    };

    const categoryEntries = filters.categories.map((c) => [c, (filters.category_labels ?? {})[c] ?? c]);

    return (
        <MarketplaceLayout title="Vehicle Spare Parts">
            <Head title="Vehicle Spare Parts" />
            <div className="container mx-auto space-y-6 px-3 py-4 sm:px-4 sm:py-6">
                {/* Hero */}
                <section className="rounded-xl border border-border bg-gradient-to-br from-orange-50/50 to-card p-5 sm:p-6 shadow-sm">
                    <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div>
                            <h1 className="text-xl sm:text-2xl font-bold text-foreground">Vehicle Spare Parts</h1>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Genuine and aftermarket parts for cars, trucks, motorcycles, tractors &amp; heavy machinery.
                            </p>
                        </div>
                        <Link href="/vehicles" className="inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-semibold text-foreground hover:bg-muted">
                            <Wrench className="h-4 w-4" /> Browse Vehicles
                        </Link>
                    </div>
                </section>

                {/* Category Browse */}
                <section>
                    <h2 className="text-base sm:text-lg font-bold text-foreground mb-3">Browse Categories</h2>
                    <div className="flex flex-wrap gap-2">
                        <button
                            onClick={() => setCategory('')}
                            className={`rounded-lg border px-3 py-1.5 text-sm font-medium transition ${!category ? 'border-primary bg-primary/5 text-primary' : 'border-border bg-card text-foreground hover:border-primary'}`}
                        >
                            All Categories
                        </button>
                        {categoryEntries.map(([code, label]) => (
                            <button
                                key={code}
                                onClick={() => setCategory(code === category ? '' : code)}
                                className={`rounded-lg border px-3 py-1.5 text-sm font-medium transition ${category === code ? 'border-primary bg-primary/5 text-primary' : 'border-border bg-card text-foreground hover:border-primary'}`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </section>

                {/* Search & Filters */}
                <section className="rounded-xl border border-border bg-card p-4 sm:p-5 shadow-sm">
                    <div className="flex flex-col gap-3">
                        <div className="flex gap-2">
                            <div className="flex-1">
                                <div className="relative">
                                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                                    <input
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="Search part name, number, brand…"
                                        className="w-full rounded-md border border-input bg-background pl-10 pr-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                    />
                                </div>
                            </div>
                            <Button variant="outline" size="sm" onClick={() => setShowFilters(!showFilters)} className="lg:hidden">
                                <Filter className="h-4 w-4" /> Filters
                            </Button>
                        </div>

                        <div className={`grid gap-3 ${showFilters ? 'grid-cols-1' : 'hidden'} lg:grid-cols-4 lg:gap-3`}>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Condition</label>
                                <select value={condition} onChange={(e) => setCondition(e.target.value)} className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring">
                                    <option value="">Any condition</option>
                                    {filters.conditions.map((c) => <option key={c} value={c}>{CONDITION_LABELS[c] ?? c}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Brand</label>
                                <input value={brand} onChange={(e) => setBrand(e.target.value)} placeholder="Bosch, Michelin…" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-muted-foreground mb-1">Vehicle Make</label>
                                <input value={make} onChange={(e) => setMake(e.target.value)} placeholder="Toyota, Honda…" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <label className="block text-xs font-medium text-muted-foreground mb-1">Min Price</label>
                                    <input type="number" value={minPrice} onChange={(e) => setMinPrice(e.target.value)} placeholder="0" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-muted-foreground mb-1">Max Price</label>
                                    <input type="number" value={maxPrice} onChange={(e) => setMaxPrice(e.target.value)} placeholder="∞" className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring" />
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Showing {parts.length} of {meta.total} parts</span>
                            {(search || category || condition || brand || make || minPrice || maxPrice) && (
                                <button onClick={() => { setSearch(''); setCategory(''); setCondition(''); setBrand(''); setMake(''); setMinPrice(''); setMaxPrice(''); }} className="text-primary hover:underline">Clear all</button>
                            )}
                        </div>
                    </div>
                </section>

                {/* Parts Grid */}
                <section>
                    {loading && parts.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-border bg-muted/30 p-16 text-center">
                            <p className="text-sm text-muted-foreground">Loading spare parts…</p>
                        </div>
                    ) : parts.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-border bg-muted/30 p-8 sm:p-16 text-center">
                            <Package className="mx-auto mb-3 h-8 w-8 text-muted-foreground" />
                            <h3 className="font-medium text-foreground">No spare parts found</h3>
                            <p className="text-sm text-muted-foreground mt-1">Try adjusting your filters.</p>
                            <Link href="/needs/request?category=vehicles" className="mt-4 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                                <HelpCircle className="h-4 w-4" /> Request a Part
                            </Link>
                        </div>
                    ) : (
                        <div className="grid gap-3 sm:gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            {parts.map((p) => (
                                <div key={p.id} className="rounded-xl border border-border bg-card p-3 sm:p-4 shadow-sm hover:shadow-md transition">
                                    <div className="relative aspect-square rounded-lg overflow-hidden bg-muted mb-3">
                                        {p.image_url ? (
                                            <img src={p.image_url} alt={p.title} className="h-full w-full object-cover" />
                                        ) : (
                                            <div className="h-full flex items-center justify-center">
                                                <PartIcon className="h-12 w-12 text-muted-foreground" />
                                            </div>
                                        )}
                                        <span className="absolute top-2 left-2 bg-blue-500/90 px-2 py-0.5 rounded text-xs font-medium text-white">
                                            {CONDITION_LABELS[p.condition] ?? p.condition}
                                        </span>
                                        {p.stock_quantity > 0 ? (
                                            <span className="absolute top-2 right-2 bg-green-500/90 px-2 py-0.5 rounded text-xs font-medium text-white">In Stock</span>
                                        ) : (
                                            <span className="absolute top-2 right-2 bg-red-500/90 px-2 py-0.5 rounded text-xs font-medium text-white">Out of Stock</span>
                                        )}
                                    </div>
                                    <h3 className="font-semibold text-foreground text-sm sm:text-base">{p.title}</h3>
                                    {p.brand && <p className="text-xs text-muted-foreground mt-0.5">{p.brand}</p>}
                                    {p.part_number && <p className="text-xs font-mono text-muted-foreground">PN: {p.part_number}</p>}
                                    {p.category && (
                                        <span className="inline-block mt-1 rounded px-2 py-0.5 bg-muted text-xs text-muted-foreground">
                                            {(filters.category_labels ?? {})[p.category] ?? p.category}
                                        </span>
                                    )}
                                    {p.compatible_makes && p.compatible_makes.length > 0 && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Fits: {p.compatible_makes.slice(0, 3).join(', ')}{p.compatible_makes.length > 3 ? '…' : ''}
                                        </p>
                                    )}
                                    <div className="mt-2 flex items-baseline gap-1">
                                        <span className="text-base sm:text-lg font-bold text-foreground">{formatCurrency(Number(p.price), p.currency)}</span>
                                    </div>
                                    {p.vendor && (
                                        <p className="mt-1 text-xs text-muted-foreground flex items-center gap-1">
                                            <MapPin className="h-3 w-3" /> {p.vendor.store_name}
                                        </p>
                                    )}
                                    <div className="mt-3 flex gap-2">
                                        {auth?.user && p.stock_quantity > 0 && (
                                            <Button size="sm" className="flex-1" onClick={() => handleAddToCart(p.id)}>
                                                <ShoppingCart className="h-3 w-3" /> Add to Cart
                                            </Button>
                                        )}
                                        {!auth?.user && (
                                            <Link href="/login" className="flex-1 text-center text-xs text-primary hover:underline py-2">
                                                Sign in to buy
                                            </Link>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                {/* Pagination */}
                {meta.last_page > 1 && (
                    <section className="flex justify-center pt-2">
                        <div className="flex items-center gap-2 text-sm">
                            <Button size="sm" variant="outline" disabled={page <= 1 || loading} onClick={() => handlePageChange(page - 1)}>
                                <ChevronLeft className="h-4 w-4" /> Prev
                            </Button>
                            <span className="text-muted-foreground">Page {page} of {meta.last_page}</span>
                            <Button size="sm" variant="outline" disabled={page >= meta.last_page || loading} onClick={() => handlePageChange(page + 1)}>
                                Next <ChevronRight className="h-4 w-4" />
                            </Button>
                        </div>
                    </section>
                )}

                {/* Request Your Need CTA */}
                <section className="rounded-xl border border-primary/30 bg-primary/5 p-5 sm:p-6 text-center">
                    <h2 className="text-base sm:text-lg font-bold text-foreground">Need a specific part?</h2>
                    <p className="mt-1 text-sm text-muted-foreground max-w-2xl mx-auto">
                        Request Your Need with the part details. Our admin will check availability and connect you with suppliers.
                    </p>
                    <Link href="/needs/request?category=vehicles" className="mt-3 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90">
                        <HelpCircle className="h-4 w-4" /> Request a Part
                    </Link>
                </section>
            </div>
        </MarketplaceLayout>
    );
}
