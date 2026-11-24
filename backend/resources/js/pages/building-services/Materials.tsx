import { useEffect, useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Package, Plus, Search } from 'lucide-react';
import Image from '@/components/shared/Image';
import { Button } from '@/components/shared/Button';

/**
 * Product projection served by GET /api/products (same shape the
 * building-services index page already consumes).
 */
interface BuildingMaterial {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    subcategory?: string | null;
    price: number | string;
    currency: string;
    stock_quantity: number;
    is_active: boolean;
    image_url?: string | null;
    images?: string[] | null;
    specifications?: Record<string, unknown> | null;
    attributes?: Record<string, unknown> | null;
}

const SUBCATEGORY_LABELS: Record<string, string> = {
    cement: 'Cement',
    blocks: 'Blocks & Bricks',
    sand: 'Sand & Aggregates',
    granite: 'Granite & Stones',
    steel: 'Reinforcement & Steel',
    roofing: 'Roofing Sheets',
    timber: 'Timber & Wood',
    doors: 'Doors & Windows',
    glass: 'Glass & Aluminium',
    tiles: 'Tiles & Flooring',
    paint: 'Paints & Coatings',
    plumbing: 'Plumbing Materials',
    electrical: 'Electrical Materials',
    ceiling: 'Ceiling & POP',
    waterproofing: 'Waterproofing',
    insulation: 'Insulation',
    finishing: 'Finishing Materials',
    tools: 'Construction Tools',
};

const subcategoryLabel = (value?: string | null) =>
    (value && (SUBCATEGORY_LABELS[value] ?? value)) || 'Building Materials';

/**
 * Building materials catalogue: purchasable construction supplies. Items
 * come live from the products API and are added to the shared cart.
 */
export default function MaterialsPage() {
    const [materials, setMaterials] = useState<BuildingMaterial[]>([]);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [adding, setAdding] = useState<string | null>(null);
    const [search, setSearch] = useState('');
    const [subcategory, setSubcategory] = useState('all');

    useEffect(() => {
        let active = true;
        setLoading(true);
        setFailed(false);

        api
            .get<{ data: BuildingMaterial[] }>(
                '/api/products?category=building-materials&is_active=true&per_page=24',
            )
            .then((res) => {
                if (active) setMaterials(res.data ?? []);
            })
            .catch((err) => {
                if (active) {
                    setFailed(true);
                    toast.error(errorMessage(err, 'Could not load materials'));
                }
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, []);

    const subcategories = useMemo(
        () =>
            [...new Set(materials.map((m) => m.subcategory).filter((s): s is string => Boolean(s)))].sort(),
        [materials],
    );

    const filtered = useMemo(() => {
        const needle = search.trim().toLowerCase();
        return materials.filter((m) => {
            if (subcategory !== 'all' && m.subcategory !== subcategory) return false;
            if (!needle) return true;
            const unit = m.specifications?.['unit_of_sale'];
            return `${m.name} ${m.description ?? ''} ${unit ? String(unit) : ''}`.toLowerCase().includes(needle);
        });
    }, [materials, search, subcategory]);

    const addToCart = async (m: BuildingMaterial) => {
        setAdding(m.id);
        try {
            await api.post('/api/cart/items', { product_id: m.id, quantity: 1 });
            toast.success('Added to cart', { description: m.name });
        } catch (err) {
            toast.error(errorMessage(err, 'Could not add to cart'));
        } finally {
            setAdding(null);
        }
    };

    return (
        <div className="mx-auto max-w-6xl px-4 py-8">
            <Head title="Building Materials" />
            <div className="mb-8 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100">
                        <Package className="h-6 w-6 text-orange-600" />
                    </span>
                    <div>
                        <h1 className="text-xl font-bold text-gray-900 dark:text-white">Building Materials</h1>
                        <p className="text-sm text-gray-500">
                            Cement, blocks, roofing, tiles, paint and supplies — add to cart and check out.
                        </p>
                    </div>
                </div>
                <Link href="/building-services" className="text-sm text-orange-600 hover:underline">
                    &larr; Back to building services
                </Link>
            </div>

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-bold text-gray-900 dark:text-white">Materials ({filtered.length})</h2>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search materials"
                            data-testid="materials-search"
                            className="w-56 rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm dark:border-gray-600 dark:bg-gray-800"
                        />
                    </div>
                    <select
                        value={subcategory}
                        onChange={(e) => setSubcategory(e.target.value)}
                        data-testid="materials-subcategory"
                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm capitalize dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="all">All categories</option>
                        {subcategories.map((s) => (
                            <option key={s} value={s}>{subcategoryLabel(s)}</option>
                        ))}
                    </select>
                </div>
            </div>

            {loading ? (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {[0, 1, 2, 3].map((i) => (
                        <div key={i} className="h-64 animate-pulse rounded-xl bg-gray-100 dark:bg-gray-800" />
                    ))}
                </div>
            ) : failed ? (
                <div className="rounded-xl border border-dashed border-red-300 p-12 text-center dark:border-red-700">
                    <Package className="mx-auto mb-3 h-9 w-9 text-red-300" />
                    <p className="text-sm text-gray-500">Materials could not be loaded. Please retry shortly.</p>
                </div>
            ) : filtered.length === 0 ? (
                <div className="rounded-xl border border-dashed border-gray-300 p-12 text-center dark:border-gray-600">
                    <Package className="mx-auto mb-3 h-9 w-9 text-gray-300" />
                    <p className="text-sm text-gray-500">No materials match this search yet.</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" data-testid="materials-grid">
                    {filtered.map((m) => {
                        const outOfStock = m.stock_quantity === 0 || !m.is_active;
                        const unit = m.specifications?.['unit_of_sale'];

                        return (
                            <div
                                key={m.id}
                                className="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800"
                                data-testid={`material-card-${m.id}`}
                            >
                                <div className="relative mb-3 aspect-square overflow-hidden rounded-t-lg bg-gray-100">
                                    {m.image_url ? (
                                        <Image src={m.image_url} alt={m.name} className="h-full w-full object-cover" />
                                    ) : (
                                        <div className="flex h-full items-center justify-center text-gray-400">
                                            <Package className="h-10 w-10" />
                                        </div>
                                    )}
                                </div>
                                <h3 className="line-clamp-1 text-sm font-semibold text-gray-900 dark:text-white">{m.name}</h3>
                                <p className="mt-1 text-xs capitalize text-gray-500">{subcategoryLabel(m.subcategory)}</p>
                                {m.description && <p className="mt-1 line-clamp-2 text-xs text-gray-500">{m.description}</p>}
                                <div className="mt-3 flex items-baseline justify-between">
                                    <span className="text-lg font-bold text-orange-600">{formatPrice(Number(m.price))}</span>
                                    <span className="text-xs text-gray-500">{m.currency}</span>
                                </div>
                                <p className="mt-1 text-xs text-gray-500">
                                    {unit ? String(unit) : 'piece'} · {m.stock_quantity} in stock
                                </p>
                                <Button
                                    fullWidth
                                    size="sm"
                                    className="mt-3"
                                    loading={adding === m.id}
                                    disabled={outOfStock}
                                    onClick={() => void addToCart(m)}
                                    data-testid={`add-material-${m.id}`}
                                >
                                    {outOfStock ? (
                                        'Out of stock'
                                    ) : (
                                        <>
                                            <Plus className="h-4 w-4" /> Add to cart
                                        </>
                                    )}
                                </Button>
                                <Link
                                    href={`/products/${m.slug}`}
                                    className="mt-2 block text-center text-xs font-medium text-orange-600 hover:underline"
                                >
                                    View details &rarr;
                                </Link>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
