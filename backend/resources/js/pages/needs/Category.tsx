import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { formatPrice } from '@/lib/currency';
import { NEED_STATUS_LABELS, needStatusClasses } from '@/lib/needs';
import { ArrowLeft, ArrowRight, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { NeedStatus } from '@/types';
import Image from '@/components/shared/Image';
import CategoryAdminContact from '@/components/needs/CategoryAdminContact';

type Sort = 'newest' | 'oldest' | 'price-low' | 'price-high';

interface CategoryRequest {
    id: string;
    title: string;
    description?: string;
    status?: string;
    budget_min?: number | string | null;
    budget_max?: number | string | null;
    currency?: string;
    location?: string | null;
    deadline?: string | null;
    created_at?: string;
    category_name?: string | null;
    category_slug?: string | null;
    url: string;
}

interface CategoryItem {
    id: string;
    name: string;
    description?: string;
    price?: number | string | null;
    image_url?: string | null;
    category_name?: string | null;
    category_slug?: string | null;
    url: string;
}

interface Subcategory {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    icon?: string | null;
    color?: string | null;
    requests_count: number;
    items_count: number;
}

interface NeedsCategoryProps {
    slug: string;
    category?: { id: string; name: string; slug: string; description?: string | null } | null;
    subcategories?: Subcategory[];
    requests?: CategoryRequest[];
    items?: CategoryItem[];
}

const FALLBACK_COLORS = ['#3B82F6', '#8B5CF6', '#10B981', '#F59E0B', '#EF4444', '#6366F1', '#EC4899', '#14B8A6'];

export default function NeedsCategory({ slug, category, subcategories = [], requests = [], items = [] }: NeedsCategoryProps) {
    const categoryName = category?.name ?? slug.replace(/-/g, ' ');
    const [subFilter, setSubFilter] = useState<string>('all');
    const [search, setSearch] = useState('');
    const [sort, setSort] = useState<Sort>('newest');
    const [itemPage, setItemPage] = useState(1);
    const [loading, setLoading] = useState(false);

    const ITEMS_PER_PAGE = 12;

    const visibleRequests = useMemo(
        () => (subFilter === 'all' ? requests : requests.filter((r) => r.category_slug === subFilter)),
        [requests, subFilter]
    );

    const visibleItems = useMemo(
        () => (subFilter === 'all' ? items : items.filter((i) => i.category_slug === subFilter)),
        [items, subFilter]
    );

    const searchFilteredRequests = useMemo(() => {
        const term = search.toLowerCase();
        return visibleRequests.filter((r) =>
            r.title.toLowerCase().includes(term) ||
            (r.description ?? '').toLowerCase().includes(term) ||
            (r.category_name ?? '').toLowerCase().includes(term)
        );
    }, [visibleRequests, search]);

    const searchFilteredItems = useMemo(() => {
        const term = search.toLowerCase();
        return visibleItems.filter((i) =>
            i.name.toLowerCase().includes(term) ||
            (i.description ?? '').toLowerCase().includes(term) ||
            (i.category_name ?? '').toLowerCase().includes(term)
        );
    }, [visibleItems, search]);

    const sortedRequests = useMemo(() => {
        return [...searchFilteredRequests].sort((a, b) => {
            if (sort === 'newest') return new Date(b.created_at ?? 0).getTime() - new Date(a.created_at ?? 0).getTime();
            if (sort === 'oldest') return new Date(a.created_at ?? 0).getTime() - new Date(b.created_at ?? 0).getTime();
            if (sort === 'price-low') return (Number(a.budget_min ?? a.budget_max ?? 0) || 0) - (Number(b.budget_min ?? b.budget_max ?? 0) || 0);
            if (sort === 'price-high') return (Number(b.budget_min ?? b.budget_max ?? 0) || 0) - (Number(a.budget_min ?? a.budget_max ?? 0) || 0);
            return 0;
        });
    }, [searchFilteredRequests, sort]);

    const sortedItems = useMemo(() => {
        return [...searchFilteredItems].sort((a, b) => {
            if (sort === 'price-low') return (Number(a.price ?? 0) || 0) - (Number(b.price ?? 0) || 0);
            if (sort === 'price-high') return (Number(b.price ?? 0) || 0) - (Number(a.price ?? 0) || 0);
            return 0;
        });
    }, [searchFilteredItems, sort]);

    const paginatedItems = useMemo(() => {
        const start = (itemPage - 1) * ITEMS_PER_PAGE;
        return sortedItems.slice(start, start + ITEMS_PER_PAGE);
    }, [sortedItems, itemPage]);

    const itemPageCount = Math.ceil(sortedItems.length / ITEMS_PER_PAGE);

    return (
        <AppLayout title={categoryName}>
            <Head title={categoryName} />
            <div className="space-y-6 px-3 py-4">
                <Link href="/needs" className="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700">
                    <ArrowLeft className="h-4 w-4" /> All Categories
                </Link>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-foreground">{categoryName}</h1>
                        {category?.description && <p className="mt-1 text-sm text-gray-500">{category.description}</p>}
                    </div>
                    <Link
                        href={`/needs/create?category=${encodeURIComponent(slug)}`}
                        className="inline-flex h-9 items-center gap-2 rounded-md bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        <Plus className="h-4 w-4" /> Request Your Need
                    </Link>
                </div>

                <CategoryAdminContact slug={slug} categoryName={categoryName} />

                <div className="relative">
                    <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        type="text"
                        placeholder="Search requests & items…"
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            setItemPage(1);
                        }}
                        className="h-10 w-full rounded-full border border-border bg-muted/50 pl-9 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    />
                </div>

                <div className="flex items-center gap-2" data-testid="need-sort">
                    <select
                        value={sort}
                        onChange={(e) => setSort(e.target.value as Sort)}
                        className="text-sm rounded-lg border border-input bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-ring"
                    >
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                        <option value="price-low">Price: low to high</option>
                        <option value="price-high">Price: high to low</option>
                    </select>
                </div>

                {subcategories.length > 0 && (
                    <section aria-label="Service categories" data-testid="need-subcategories">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-gray-500">
                            Service categories ({subcategories.length})
                        </h2>
                        <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {subcategories.map((sub, i) => (
                                <Link
                                    key={sub.id}
                                    href={`/needs/${sub.slug}`}
                                    className="group rounded-xl border border-border bg-card p-6 shadow-sm transition hover:shadow-md"
                                    data-testid={`need-subcategory-${sub.slug}`}
                                >
                                    <div className="flex items-center gap-3">
                                        <span
                                            className="flex h-12 w-12 items-center justify-center rounded-xl text-lg font-bold text-white"
                                            style={{ background: sub.color ?? FALLBACK_COLORS[i % FALLBACK_COLORS.length] }}
                                        >
                                            {sub.name[0]}
                                        </span>
                                        <div>
                                            <h3 className="font-semibold group-hover:text-primary">{sub.name}</h3>
                                            <p className="text-xs text-muted-foreground">
                                                {sub.requests_count} request{sub.requests_count === 1 ? '' : 's'} · {sub.items_count} item{sub.items_count === 1 ? '' : 's'}
                                            </p>
                                        </div>
                                    </div>
                                    {sub.description && (
                                        <p className="mt-2 line-clamp-2 text-sm text-muted-foreground">{sub.description}</p>
                                    )}
                                    <span className="mt-4 inline-flex items-center gap-1 text-sm text-primary">
                                        View <ArrowRight className="h-3 w-3" />
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}

                {subcategories.length > 1 && (
                    <div className="flex flex-wrap items-center gap-2" data-testid="need-subcategory-filter">
                        <button
                            type="button"
                            onClick={() => setSubFilter('all')}
                            className={`rounded-full px-3 py-1.5 text-sm font-medium transition ${
                                subFilter === 'all'
                                    ? 'bg-indigo-600 text-white'
                                    : 'border border-gray-200 bg-white text-gray-600 hover:border-indigo-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'
                            }`}
                        >
                            All categories
                        </button>
                        {subcategories.map((sub) => (
                            <button
                                key={sub.id}
                                type="button"
                                onClick={() => setSubFilter(sub.slug)}
                                className={`rounded-full px-3 py-1.5 text-sm font-medium transition ${
                                    subFilter === sub.slug
                                        ? 'bg-indigo-600 text-white'
                                        : 'border border-gray-200 bg-white text-gray-600 hover:border-indigo-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                }`}
                            >
                                {sub.name}
                            </button>
                        ))}
                    </div>
                )}

                <section aria-label="Open requests">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-gray-500">
                        Open requests ({searchFilteredRequests.length})
                    </h2>
                    {searchFilteredRequests.length === 0 ? (
                        <div className="mt-3 rounded-lg bg-white p-8 text-center shadow dark:bg-gray-800">
                            <p className="text-sm text-gray-500">
                                {search ? 'No open requests match your search.' : 'No open requests in this category yet.'}
                            </p>
                            {!search && (
                                <Link href={`/needs/create?category=${encodeURIComponent(slug)}`} className="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">
                                    Be the first - request your need
                                </Link>
                            )}
                        </div>
                    ) : (
                        <ul className="mt-3 space-y-3">
                            {sortedRequests.map((r) => (
                                <li key={r.id}>
                                    <Link
                                        href={r.url}
                                        className="block rounded-lg border border-gray-200 bg-white p-4 transition hover:border-indigo-300 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            {r.status && (
                                                <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${needStatusClasses(r.status as NeedStatus)}`}>
                                                    {NEED_STATUS_LABELS[r.status as NeedStatus] ?? r.status}
                                                </span>
                                            )}
                                            {r.category_name && (
                                                <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                                    {r.category_name}
                                                </span>
                                            )}
                                            {r.location && <span className="text-xs text-gray-500">{r.location}</span>}
                                        </div>
                                        <h3 className="mt-1 font-medium text-gray-900 dark:text-white">{r.title}</h3>
                                        {r.description && <p className="mt-1 line-clamp-2 text-sm text-gray-500">{r.description}</p>}
                                        <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                                            <span>
                                                {r.budget_max != null
                                                    ? `Budget ${r.currency} ${r.budget_min ?? 0} - ${r.budget_max}`
                                                    : 'Open budget'}
                                            </span>
                                            {r.created_at && <span>{new Date(r.created_at).toLocaleDateString()}</span>}
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section aria-label="Available items">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-gray-500">
                        Available items ({searchFilteredItems.length})
                    </h2>
                    {searchFilteredItems.length === 0 ? (
                        <div className="mt-3 rounded-lg bg-white p-8 text-center shadow dark:bg-gray-800">
                            <p className="text-sm text-gray-500">
                                {search ? 'No items match your search.' : 'No items available in this category yet.'}
                            </p>
                        </div>
                    ) : (
                        <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {paginatedItems.map((item) => (
                                <Link
                                    key={item.id}
                                    href={item.url}
                                    className="group rounded-lg bg-white p-4 shadow transition hover:shadow-md dark:bg-gray-800"
                                >
                                    {item.image_url && (
                                        <div className="h-40 overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-700">
                                            <Image src={item.image_url} alt="" className="h-full w-full object-cover" loading="lazy" />
                                        </div>
                                    )}
                                    {item.category_name && (
                                        <span className="mt-2 inline-block rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-medium text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                            {item.category_name}
                                        </span>
                                    )}
                                    <h3 className="mt-1 font-semibold text-gray-900 group-hover:text-indigo-600 dark:text-white">{item.name}</h3>
                                    {item.description && <p className="mt-1 text-sm text-gray-500 line-clamp-2">{item.description}</p>}
                                    {item.price != null && <p className="mt-2 font-bold text-gray-900 dark:text-white">{formatPrice(Number(item.price))}</p>}
                                </Link>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
